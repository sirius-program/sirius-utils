<?php

declare(strict_types=1);

use Sirius\Utils\Exceptions\InvalidInputException;
use Sirius\Utils\Support\SiriusNumber;

it('resolves locales and currencies independently in priority order', function (): void {
    app()->setLocale('id_ID');
    $number = sNumber('1234.50');
    expect($number->format()->value())->toBe('1.234,50')
        ->and($number->toCurrency()->value())->toContain('Rp', '1.234,50');

    config(['sirius-utils.currency_locale' => 'en_US', 'sirius-utils.currency' => 'EUR']);
    expect($number->format()->value())->toBe('1,234.50')
        ->and(SiriusNumber::parseLocalized('1,234.50')->value())->toBe('1234.50')
        ->and($number->toCurrency()->value())->toContain('€')
        ->and($number->toCurrency('id_ID', 'usd')->value())->toContain('US$', '1.234,50')
        ->and($number->toCurrency('id_ID')->value())->toContain('€', '1.234,50');
});

it('keeps sen for IDR across locales unless precision is explicit', function (): void {
    config(['sirius-utils.currency' => 'idr']);
    $amount = sNumber('1.504');
    $money = $amount->toCurrency('en_US');
    $whole = $amount->toCurrency('id_ID', 'IDR', 0);

    expect($money->value())->toContain('1.50')
        ->and($money->spell()->value())->toBe('one rupiah and fifty sen')
        ->and($whole->spell()->value())->toBe('dua rupiah')
        ->and($whole->toDecimal())->toBe('1.504')
        ->and($amount->toCurrency('id_ID', 'IDR', 3)->value())->toContain('1,504');
});

it('uses the configured fallback only for locales without a region', function (): void {
    config(['sirius-utils.fallback_currency' => 'EUR']);
    expect(sNumber(1)->toCurrency('en')->value())->toContain('€')
        ->and(sNumber(1)->toCurrency('en_US')->value())->toBe('$1.00')
        ->and(sNumber(1)->toCurrency('id_ID')->value())->toContain('Rp');
});

it('formats exact monetary values and keeps a separate numeric state', function (): void {
    $amount = sNumber('9007199254740993.015');
    $display = $amount->toCurrency('en_US');
    expect($display->value())->toBe('$9,007,199,254,740,993.02')
        ->and($display->toDecimal())->toBe('9007199254740993.015')
        ->and($display->getOriginal())->toBe($amount->value())
        ->and($display->format('id_ID', 3)->value())->toBe('9.007.199.254.740.993,015')
        ->and($display->toCent()->toDecimal())->toBe('900719925474099302')
        ->and($amount->value())->toBe('9007199254740993.015');
});

it('respects grouping patterns, regional digits and currency precision', function (): void {
    expect(sNumber(12345678)->format('en_IN')->toString())->toBe('1,23,45,678')
        ->and(sNumber('12.50')->format('ar_EG')->value())->toBe('١٢٫٥٠')
        ->and(sNumber('-0.125')->format('en_US', 2)->value())->toBe('-0.13')
        ->and(sNumber('12.50')->toCurrency('en_US', 'JPY')->value())->toBe('¥13')
        ->and(sNumber('12.50')->toCurrency('en_US', 'USD', 0)->value())->toBe('$13')
        ->and(sNumber(50)->toCurrency('en_US', 'KWD')->value())->toContain('50.000')
        ->and(sNumber(12)->format('en_US', 4)->value())->toBe('12.0000');
});

it('rejects invalid precision, currency syntax and locale', function (): void {
    expect(fn (): SiriusNumber => sNumber(1)->toCurrency('en_US', 'US'))->toThrow(InvalidInputException::class)
        ->and(fn (): SiriusNumber => sNumber(1)->format('en_US', -1))->toThrow(InvalidInputException::class)
        ->and(fn (): SiriusNumber => sNumber(1)->format('xx_ZZ'))->toThrow(InvalidInputException::class);
});
