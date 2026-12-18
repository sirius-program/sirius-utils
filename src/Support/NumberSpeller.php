<?php

declare(strict_types=1);

namespace Sirius\Utils\Support;

use Brick\Math\BigDecimal;
use Brick\Math\Exception\MathException;
use Brick\Math\RoundingMode;
use Illuminate\Translation\Translator;
use Locale;
use NumberFormatter;
use Sirius\Utils\Exceptions\ConversionException;

/** @internal */
final readonly class NumberSpeller
{
    private NumberFormatter $formatter;

    private string $language;

    public function __construct(NumberLocale $locale)
    {
        $this->formatter = $locale->formatter(NumberFormatter::SPELLOUT);
        $this->language = (string) Locale::getPrimaryLanguage($locale->name);
    }

    public function plain(BigDecimal $amount): string
    {
        if ($amount->strippedOfTrailingZeros()->getScale() === 0) {
            return $this->words($this->whole($amount));
        }

        $float = $amount->toFloat();
        if (!is_finite($float) || !$amount->isEqualTo(json_encode($float, JSON_THROW_ON_ERROR))) {
            throw new ConversionException('Number cannot be spelled without losing precision.');
        }

        return $this->words($float);
    }

    public function money(BigDecimal $amount, string $currency, int $precision): string
    {
        if ($precision < 0) {
            throw new ConversionException('Currency precision must be non-negative.');
        }

        $rounded = $amount->toScale($precision, RoundingMode::HalfUp);
        if ($rounded->strippedOfTrailingZeros()->getScale() > 2) {
            throw new ConversionException('Currency words support up to two fractional digits.');
        }

        [$units, $cents] = explode('.', (string) $rounded->abs()->toScale(2));
        $major = $this->whole(BigDecimal::of($units));
        $minor = (int) $cents;
        $text = $rounded->isNegative() ? $this->translation('negative') . ' ' : '';
        $text .= $this->unit($major, $currency . '.major');
        if ($minor > 0) {
            $text .= ' ' . $this->translation('and') . ' ' . $this->unit($minor, $currency . '.minor');
        }

        return $text;
    }

    private function whole(BigDecimal $amount): int
    {
        try {
            return $amount->toInt();
        } catch (MathException) {
            throw new ConversionException('Number exceeds the native integer range for spellout.');
        }
    }

    private function words(int|float $number): string
    {
        $words = $this->formatter->format($number, is_int($number) ? NumberFormatter::TYPE_INT64 : NumberFormatter::TYPE_DOUBLE);
        if ($words === false || preg_match('/\p{Nd}/u', $words)) {
            throw new ConversionException('Intl cannot spell this number in the requested locale.');
        }

        // Match ICU 77.1 Indonesian spellout on older ICU releases.
        return $this->language === 'id'
            ? strtr($words, ['kosong' => 'nol', 'titik' => 'koma'])
            : $words;
    }

    private function unit(int $count, string $unit): string
    {
        return $this->words($count) . ' ' . $this->translation($unit . ($count === 1 ? '.one' : '.other'));
    }

    private function translation(string $key): string
    {
        $path = 'sirius-utils::currency.' . $key;
        $text = app(Translator::class)->get($path, [], $this->language, false);
        if (!is_string($text) || $text === $path || $text === '') {
            throw new ConversionException('Currency words are unavailable for this language or currency.');
        }

        return $text;
    }
}
