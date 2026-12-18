<?php

declare(strict_types=1);

use Sirius\Utils\Exceptions\ConversionException;
use Sirius\Utils\Exceptions\InvalidInputException;
use Sirius\Utils\Support\SiriusNumber;

it('parses complete localized decimal strings without float conversion', function (string $text, string $locale, string $expected): void {
    $number = SiriusNumber::parseLocalized($text, $locale);
    expect($number->toDecimal())->toBe($expected)
        ->and($number->getOriginal())->toBe($expected);
})->with([
    ['1.234,56', 'id_ID', '1234.56'],
    ['-1,234.50', 'en-US', '-1234.50'],
    ['12,34,567.89', 'en_IN', '1234567.89'],
    ['9007199254740993,01', 'de_DE', '9007199254740993.01'],
    ["1\u{202f}234,50", 'fr_FR', '1234.50'],
    ['١٢٣٫٥', 'ar_EG', '123.5'],
]);

it('rejects malformed numbers and invalid locale fallbacks', function (string $text, string $locale): void {
    expect(fn (): SiriusNumber => SiriusNumber::parseLocalized($text, $locale))->toThrow(InvalidInputException::class);
})->with([
    ['12,34', 'en_US'],
    ['1,000.0 USD', 'en_US'],
    ['1.2.3', 'id_ID'],
    [' 12', 'en'],
    ['1,23.45', 'en_US'],
    ['1e5', 'en'],
    ['1.', 'en'],
    ['12', 'xx_YY'],
    ['12', 'en_ZZ'],
    ['12', 'invalid'],
    ['12', ''],
]);

it('converts native numbers explicitly and retains exact decimal input', function (): void {
    $value = sNumber('-12.90');
    expect($value->toInt()->value())->toBe(-12)
        ->and($value->toFloat()->value())->toBe(-12.9)
        ->and($value->toNumber())->toBe(-12.9)
        ->and(sNumber('42')->toNumber())->toBe(42)
        ->and(sNumber(12.0)->toNumber())->toBe(12.0)
        ->and($value->toDecimal())->toBe('-12.90')
        ->and(sNumber('9007199254740993.01')->toDecimal())->toBe('9007199254740993.01')
        ->and(sNumber(0.125)->toDecimal())->toBe('0.125')
        ->and(sNumber(1e-7)->toDecimal())->toBe('0.0000001');
});

it('does not silently overflow native numbers', function (): void {
    $large = sNumber(str_repeat('9', 400));
    expect(fn (): SiriusNumber => $large->toInt())->toThrow(ConversionException::class)
        ->and(fn (): SiriusNumber => $large->toFloat())->toThrow(ConversionException::class)
        ->and(fn (): int|float => $large->toNumber())->toThrow(ConversionException::class)
        ->and(fn (): SiriusNumber => sNumber('0.' . str_repeat('0', 350) . '1')->toFloat())->toThrow(ConversionException::class)
        ->and(fn (): SiriusNumber => sNumber(NAN))->toThrow(InvalidInputException::class);
});

it('rounds ties and directional values at signed precision', function (string $input, int $decimal, float $rounded, float $up, float $down): void {
    $n = sNumber($input);
    expect($n->round($decimal)->value())->toBe($rounded)
        ->and($n->ceil($decimal)->value())->toBe($up)
        ->and($n->floor($decimal)->value())->toBe($down)
        ->and($n->value())->toBe($input);
})->with([
    ['1250.555', 2, 1250.56, 1250.56, 1250.55],
    ['-1.255', 2, -1.26, -1.25, -1.26],
    ['-1.25', 0, -1.0, -1.0, -2.0],
    ['1250', -2, 1300.0, 1300.0, 1200.0],
    ['-1250', -2, -1300.0, -1200.0, -1300.0],
]);

it('keeps decimal precision through cents and avoids overflow', function (): void {
    expect(sNumber('12.50')->toCent()->value())->toBe(1250)
        ->and(sNumber(1250)->fromCent()->toDecimal())->toBe('12.50')
        ->and(sNumber('-1.005')->toCent()->value())->toBe(-101)
        ->and(sNumber('1.004')->toCent()->value())->toBe(100)
        ->and(sNumber('-56')->fromCent()->toDecimal())->toBe('-0.56')
        ->and(sNumber('9007199254740993.015')->round(2)->toCent()->fromCent()->toDecimal())->toBe('9007199254740993.02')
        ->and(sNumber('999999999999999999999.01')->toCent()->toDecimal())->toBe('99999999999999999999901')
        ->and(fn (): SiriusNumber => sNumber(1)->floor(PHP_INT_MIN))->toThrow(InvalidInputException::class);
});

it('formats Roman numerals without destroying the numeric state', function (): void {
    $roman = sNumber('1994')->toRoman();
    expect($roman->value())->toBe('MCMXCIV')
        ->and($roman->toNumber())->toBe(1994)
        ->and($roman->asNumber()->value())->toBe('1994')
        ->and($roman->toCent()->value())->toBe(199400)
        ->and(sNumber(1)->toRoman()->value())->toBe('I')
        ->and(sNumber(3999)->toRoman()->value())->toBe('MMMCMXCIX');

    foreach ([0, -1, 4000, '1.25'] as $invalid) {
        expect(fn (): SiriusNumber => sNumber($invalid)->toRoman())->toThrow(InvalidInputException::class);
    }
});
