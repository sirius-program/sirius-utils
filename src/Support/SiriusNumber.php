<?php

declare(strict_types=1);

namespace Sirius\Utils\Support;

use Brick\Math\BigDecimal;
use Brick\Math\Exception\MathException;
use Brick\Math\RoundingMode;
use NumberFormatter;
use Sirius\Utils\Exceptions\ConversionException;
use Sirius\Utils\Exceptions\InvalidInputException;

/** @extends Value<int|float|string> */
final readonly class SiriusNumber extends Value
{
    /** @param int|float|string $current */
    protected function __construct(
        mixed $original,
        mixed $current,
        private string|float|null $display = null,
        private ?NumberLocale $locale = null,
        private ?string $currency = null,
        private ?int $precision = null,
    ) {
        parent::__construct($original, $current);
    }

    public static function parseLocalized(string $data, ?string $locale = null): self
    {
        return self::make((new NumberLocale($locale))->parse($data));
    }

    protected static function normalize(mixed $data): int|float|string
    {
        if (is_int($data) || (is_float($data) && is_finite($data)) || (is_string($data) && preg_match('/^[+-]?[0-9]+(?:\.[0-9]+)?$/D', $data))) {
            return $data;
        }

        throw new InvalidInputException('Expected a finite number or decimal string.');
    }

    public function value(): int|float|string
    {
        return $this->display ?? parent::value();
    }

    private function decimal(): BigDecimal
    {
        $raw = parent::value();

        return is_float($raw)
            ? BigDecimal::of(json_encode($raw, JSON_THROW_ON_ERROR))->strippedOfTrailingZeros()
            : BigDecimal::of($raw);
    }

    public function toDecimal(): string
    {
        return (string) $this->decimal();
    }

    public function toInt(): self
    {
        return $this->withValue(self::integer($this->decimal()->toScale(0, RoundingMode::Down)));
    }

    public function toFloat(): self
    {
        return $this->withValue(self::floating($this->decimal()));
    }

    public function toNumber(): int|float
    {
        $raw = parent::value();
        if (!is_string($raw)) {
            return $raw;
        }

        return str_contains($raw, '.') ? self::floating($this->decimal()) : self::integer($this->decimal());
    }

    private static function integer(BigDecimal $value): int
    {
        try {
            return $value->toInt();
        } catch (MathException) {
            throw new ConversionException('Value is outside the native integer range.');
        }
    }

    private static function floating(BigDecimal $value): float
    {
        $number = $value->toFloat();
        if (!is_finite($number) || ($number === 0.0 && !$value->isZero())) {
            throw new ConversionException('Value is outside the native float range.');
        }

        return $number;
    }

    private function present(string|float $display): self
    {
        return new self($this->getOriginal(), parent::value(), $display);
    }

    public function round(int $decimal = 0): self
    {
        return $this->rounded($decimal, RoundingMode::HalfUp);
    }

    public function ceil(int $decimal = 0): self
    {
        return $this->rounded($decimal, RoundingMode::Ceiling);
    }

    public function floor(int $decimal = 0): self
    {
        return $this->rounded($decimal, RoundingMode::Floor);
    }

    private function rounded(int $decimal, RoundingMode $mode): self
    {
        if ($decimal < -10000 || $decimal > 10000) {
            throw new InvalidInputException('Precision must be between -10000 and 10000.');
        }

        $value = $this->decimal();
        $result = $decimal >= 0
            ? $value->toScale($decimal, $mode)
            : $value->withPointMovedLeft(-$decimal)->toScale(0, $mode)->withPointMovedRight(-$decimal);

        return new self($this->getOriginal(), (string) $result, self::floating($result));
    }

    public function toCent(): self
    {
        $cents = $this->decimal()->multipliedBy(100)->toScale(0, RoundingMode::HalfUp);

        return $this->withValue($cents->isLessThan(PHP_INT_MIN) || $cents->isGreaterThan(PHP_INT_MAX)
            ? (string) $cents : $cents->toInt());
    }

    public function fromCent(): self
    {
        return $this->withValue((string) $this->decimal()->withPointMovedLeft(2));
    }

    public function toRoman(): self
    {
        $value = $this->decimal();
        if ($value->isLessThan(1) || $value->isGreaterThan(3999) || $value->strippedOfTrailingZeros()->getScale() > 0) {
            throw new InvalidInputException('Roman numerals require an integer between 1 and 3999.');
        }

        $number = $value->toInt();
        $roman = '';
        foreach ([1000 => 'M', 900 => 'CM', 500 => 'D', 400 => 'CD', 100 => 'C', 90 => 'XC', 50 => 'L', 40 => 'XL', 10 => 'X', 9 => 'IX', 5 => 'V', 4 => 'IV', 1 => 'I'] as $unit => $symbol) {
            $roman .= str_repeat($symbol, intdiv($number, $unit));
            $number %= $unit;
        }

        return $this->present($roman);
    }

    public function format(?string $locale = null, ?int $decimal = null): self
    {
        $region = new NumberLocale($locale);
        $value = $this->decimal();

        return $this->present($region->render($value, $region->formatter(NumberFormatter::DECIMAL), $decimal ?? $value->getScale()));
    }

    public function toCurrency(?string $locale = null, ?string $currency = null, ?int $decimal = null): self
    {
        $region = new NumberLocale($locale);
        $code = $region->currency($currency);
        $formatter = $region->formatter(NumberFormatter::CURRENCY);
        $formatter->setTextAttribute(NumberFormatter::CURRENCY_CODE, $code);
        // Some ICU builds default IDR to whole rupiah. Keep sen for both display and spellout.
        $decimal ??= $code === 'IDR' ? 2 : (int) $formatter->getAttribute(NumberFormatter::FRACTION_DIGITS);
        $display = $region->render($this->decimal(), $formatter, $decimal, money: true);

        return new self($this->getOriginal(), parent::value(), $display, $region, $code, $decimal);
    }

    public function spell(?string $locale = null): self
    {
        $region = $locale === null && $this->locale instanceof NumberLocale ? $this->locale : new NumberLocale($locale);
        $speller = new NumberSpeller($region);

        $words = $this->currency === null
            ? $speller->plain($this->decimal())
            : $speller->money($this->decimal(), $this->currency, $this->precision ?? 2);

        return new self($this->getOriginal(), parent::value(), $words, $region, $this->currency, $this->precision);
    }
}
