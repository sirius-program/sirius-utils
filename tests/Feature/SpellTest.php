<?php

declare(strict_types=1);

use Sirius\Utils\Exceptions\ConversionException;
use Sirius\Utils\Support\SiriusNumber;

it('spells numbers with Intl using the active or explicit locale', function (): void {
    app()->setLocale('id');
    $number = sNumber('1000');
    expect($number->spell()->value())->toBe('seribu')
        ->and($number->format('en_US')->spell('en_US')->value())->toBe('one thousand')
        ->and(sNumber('12.05')->spell()->value())->toBe('dua belas koma nol lima')
        ->and(sNumber('1.25')->spell('en_US')->value())->toBe('one point two five')
        ->and(sNumber(0)->spell('en')->value())->toBe('zero')
        ->and(sNumber('1.50')->spell('en')->toDecimal())->toBe('1.50');
});

it('retains language and currency across the display chain', function (string $amount, string $locale, string $currency, string $expected): void {
    $money = sNumber($amount)->toCurrency($locale, $currency);
    expect($money->spell()->toString())->toBe($expected)
        ->and($money->spell()->toDecimal())->toBe($amount);
})->with([
    ['1000', 'id_ID', 'IDR', 'seribu rupiah'],
    ['1.01', 'en_US', 'USD', 'one dollar and one cent'],
    ['2.50', 'en_US', 'USD', 'two dollars and fifty cents'],
    ['-2.50', 'en_US', 'USD', 'minus two dollars and fifty cents'],
    ['-0.01', 'id_ID', 'IDR', 'negatif nol rupiah dan satu sen'],
    ['0', 'id_ID', 'IDR', 'nol rupiah'],
    ['1.995', 'en_US', 'USD', 'two dollars'],
    ['2.50', 'id_ID', 'USD', 'dua dolar dan lima puluh sen'],
    ['1.50', 'en', 'IDR', 'one rupiah and fifty sen'],
]);

it('uses explicit spell overrides, display precision and custom translations', function (): void {
    expect(sNumber(2)->toCurrency('en_US')->spell('id_ID')->value())->toBe('dua dolar')
        ->and(sNumber('1.50')->toCurrency('en_US', 'USD', 0)->spell()->value())->toBe('two dollars');

    app('translator')->addLines(['currency.USD.major.other' => 'bucks'], 'en', 'sirius-utils');
    expect(sNumber(2)->toCurrency('en_US')->spell()->value())->toBe('two bucks');
});

it('fails clearly when currency words or exact native spellout are unavailable', function (): void {
    expect(fn (): SiriusNumber => sNumber(10)->toCurrency('en_US', 'EUR')->spell())->toThrow(ConversionException::class)
        ->and(fn (): SiriusNumber => sNumber(10)->toCurrency('fr_FR', 'USD')->spell())->toThrow(ConversionException::class)
        ->and(fn (): SiriusNumber => sNumber('1.234')->toCurrency('en_US', 'USD', 3)->spell())->toThrow(ConversionException::class)
        ->and(fn (): SiriusNumber => sNumber('9007199254740993.01')->spell('en_US'))->toThrow(ConversionException::class);
});

it('uses nol and koma consistently in Indonesian spellout', function (string $locale): void {
    expect(sNumber(0)->spell($locale)->value())->toBe('nol')
        ->and(sNumber('0.05')->spell($locale)->value())->toBe('nol koma nol lima')
        ->and(sNumber('-1.25')->spell($locale)->value())->toBe('negatif satu koma dua lima')
        ->and(sNumber('1.05')->toCurrency($locale, 'IDR')->spell()->value())->toBe('satu rupiah dan lima sen');
})->with(['id', 'id_ID', 'id-ID']);
