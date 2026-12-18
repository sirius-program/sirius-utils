<?php

declare(strict_types=1);

namespace Sirius\Utils\Support;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use IntlException;
use Locale;
use NumberFormatter;
use Sirius\Utils\Exceptions\InvalidInputException;
use ValueError;

/** @internal */
final readonly class NumberLocale
{
    public string $name;

    public function __construct(?string $locale)
    {
        $locale ??= config('sirius-utils.currency_locale') ?? app()->getLocale();
        if (!is_string($locale) || !preg_match('/^[a-z]{2,3}(?:[-_][a-z]{4})?(?:[-_](?:[a-z]{2}|\d{3}))?$/iD', $locale)) {
            throw new InvalidInputException('Expected a language and optional script and region.');
        }

        $this->name = Locale::canonicalize($locale) ?? throw new InvalidInputException('Invalid locale.');
        $actual = $this->formatter(NumberFormatter::DECIMAL)->getLocale(Locale::VALID_LOCALE);

        if (
            !$actual
            || Locale::getPrimaryLanguage($actual) !== Locale::getPrimaryLanguage($this->name)
            || Locale::getRegion($actual) !== Locale::getRegion($this->name)
            || (Locale::getScript($this->name) && Locale::getScript($actual) !== Locale::getScript($this->name))
        ) {
            throw new InvalidInputException('Unsupported number locale.');
        }
    }

    public function formatter(int $style): NumberFormatter
    {
        try {
            return new NumberFormatter($this->name, $style);
        } catch (IntlException|ValueError) {
            throw new InvalidInputException('Unsupported number locale.');
        }
    }

    public function parse(string $text): string
    {
        $formatter = $this->formatter(NumberFormatter::DECIMAL);
        $text = strtr($text, array_flip(self::digits($formatter)));

        foreach ([NumberFormatter::MINUS_SIGN_SYMBOL => '-', NumberFormatter::PLUS_SIGN_SYMBOL => '+'] as $symbol => $sign) {
            $prefix = $formatter->getSymbol($symbol);
            if ($prefix && str_starts_with($text, $prefix)) {
                $text = $sign . substr($text, strlen($prefix));
                break;
            }
        }

        $separator = preg_quote((string) $formatter->getSymbol(NumberFormatter::GROUPING_SEPARATOR_SYMBOL), '/');
        [$primary, $secondary] = self::groupSizes($formatter);
        $grouped = "[0-9]{1,$secondary}(?:{$separator}[0-9]{{$secondary}})*{$separator}[0-9]{{$primary}}";
        $point = preg_quote((string) $formatter->getSymbol(NumberFormatter::DECIMAL_SEPARATOR_SYMBOL), '/');
        if (!preg_match("/^([+-]?)([0-9]+|$grouped)(?:$point([0-9]+))?$/D", $text, $parts)) {
            throw new InvalidInputException('Invalid number or grouping for the selected locale.');
        }

        return $parts[1] . str_replace((string) $formatter->getSymbol(NumberFormatter::GROUPING_SEPARATOR_SYMBOL), '', $parts[2]) . (isset($parts[3]) ? '.' . $parts[3] : '');
    }

    /** @return array{positive-int,positive-int} */
    private static function groupSizes(NumberFormatter $formatter): array
    {
        $primary = max(1, (int) $formatter->getAttribute(NumberFormatter::GROUPING_SIZE));
        $secondary = (int) $formatter->getAttribute(NumberFormatter::SECONDARY_GROUPING_SIZE);

        return [$primary, $secondary > 0 ? $secondary : $primary];
    }

    /** @return list<string> */
    private static function digits(NumberFormatter $formatter): array
    {
        $zero = mb_ord((string) $formatter->getSymbol(NumberFormatter::ZERO_DIGIT_SYMBOL), 'UTF-8');

        return array_map(static fn (int $n): string => mb_chr($zero + $n, 'UTF-8'), range(0, 9));
    }

    public function currency(?string $currency): string
    {
        $currency ??= config('sirius-utils.currency');

        $currency ??= Locale::getRegion($this->name)
            ? $this->formatter(NumberFormatter::CURRENCY)->getTextAttribute(NumberFormatter::CURRENCY_CODE)
            : config('sirius-utils.fallback_currency', 'USD');

        if (!is_string($currency) || !preg_match('/^[A-Za-z]{3}$/D', $currency)) {
            throw new InvalidInputException('Expected a three-letter currency code.');
        }

        return strtoupper($currency);
    }

    public function render(BigDecimal $value, NumberFormatter $formatter, int $precision, bool $money = false): string
    {
        if ($precision < 0 || $precision > 10000) {
            throw new InvalidInputException('Display precision must be between 0 and 10000.');
        }

        // ICU supplies the currency affixes and sign. Keep the actual amount out of float APIs.
        $rounded = $value->toScale($precision, RoundingMode::HalfUp);
        $formatter->setAttribute(NumberFormatter::FRACTION_DIGITS, 0);
        $template = $formatter->format($rounded->isNegative() ? -1234 : 1234, NumberFormatter::TYPE_INT64);
        if ($template === false || !preg_match('/\p{Nd}.*\p{Nd}/u', $template, $match)) {
            throw new InvalidInputException('Unable to format a number for this locale.');
        }

        $point = $formatter->getSymbol($money ? NumberFormatter::MONETARY_SEPARATOR_SYMBOL : NumberFormatter::DECIMAL_SEPARATOR_SYMBOL);
        $separator = $formatter->getSymbol($money ? NumberFormatter::MONETARY_GROUPING_SEPARATOR_SYMBOL : NumberFormatter::GROUPING_SEPARATOR_SYMBOL);
        $parts = explode('.', (string) $rounded->abs());
        $whole = $parts[0];
        [$primary, $secondary] = self::groupSizes($formatter);

        if (
            $formatter->getAttribute(NumberFormatter::GROUPING_USED) && strlen($whole) > $primary
            && (strlen($whole) > 4 || str_contains($match[0], (string) $separator))
        ) {
            $first = (strlen($whole) - $primary) % $secondary ?: $secondary;
            $groups = str_split(substr($whole, $first, -$primary), $secondary);
            array_unshift($groups, substr($whole, 0, $first));
            $groups[] = substr($whole, -$primary);
            $whole = implode((string) $separator, $groups);
        }

        $digits = $whole . (isset($parts[1]) ? $point . $parts[1] : '');

        return str_replace($match[0], strtr($digits, self::digits($formatter)), $template);
    }
}
