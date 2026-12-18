<?php

declare(strict_types=1);

use libphonenumber\PhoneNumberUtil;
use Sirius\Utils\Exceptions\InvalidInputException;
use Sirius\Utils\Exceptions\MissingDependencyException;
use Sirius\Utils\Support\SiriusString;

it('recognizes fragments without parsing a full phone number', function (string $text, bool $expected): void {
    expect(sString($text)->isPhoneNumberFragment())->toBe($expected);
})->with([
    ['+62', true],
    ['(021) 123-456', true],
    ['8', true],
    ['0', true],
    ['+', false],
    [' -- () ', false],
    ['', false],
    ['123abc', false],
    ["12\t3", false],
    ["123\n", false],
    ['12.3', false],
]);

it('explains how to install the missing phone dependency', function (): void {
    $phone = sString('081234567890');
    expect(fn (): SiriusString => $phone->toPhoneNumber())->toThrow(MissingDependencyException::class, 'composer require giggsey/libphonenumber-for-php')
        ->and(fn (): SiriusString => $phone->sanitizePhoneNumber())->toThrow(MissingDependencyException::class);
})->skip(fn (): bool => class_exists(PhoneNumberUtil::class), 'Phone support is installed.');

describe('with phone support', function (): void {
    it('formats Indonesian numbers and preserves the original input', function (): void {
        $phone = sString('081234567890');
        expect($phone->toPhoneNumber()->value())->toBe('+62 812-3456-7890')
            ->and($phone->toPhoneNumber(true)->value())->toBe('0812-3456-7890')
            ->and($phone->sanitizePhoneNumber()->value())->toBe('6281234567890')
            ->and($phone->toPhoneNumber()->sanitizePhoneNumber(true)->value())->toBe('081234567890')
            ->and($phone->getOriginal())->toBe('081234567890');
    });

    it('respects the configured region, explicit overrides and international prefixes', function (): void {
        config(['sirius-utils.country_code' => 'SG']);
        expect(sString('61234567')->toPhoneNumber()->value())->toBe('+65 6123 4567')
            ->and(sString('61234567')->sanitizePhoneNumber(true)->value())->toBe('61234567')
            ->and(sString('2025550123')->toPhoneNumber(true, 'us')->value())->toBe('(202) 555-0123')
            ->and(sString('+44 20 7946 0018')->sanitizePhoneNumber(true)->value())->toBe('02079460018')
            ->and(sString('+1 202-555-0123 ext. 99')->sanitizePhoneNumber()->value())->toBe('12025550123')
            ->and(sString('+6281234567890')->sanitizePhoneNumber()->value())->toBe('6281234567890');
    });

    it('rejects invalid regions, unparseable input and invalid numbers', function (): void {
        expect(fn (): SiriusString => sString('081234567890')->toPhoneNumber(false, 'XX'))->toThrow(InvalidInputException::class)
            ->and(fn (): SiriusString => sString('abc')->toPhoneNumber())->toThrow(InvalidInputException::class)
            ->and(fn (): SiriusString => sString('123')->sanitizePhoneNumber())->toThrow(InvalidInputException::class);
    });
})->skip(fn (): bool => !class_exists(PhoneNumberUtil::class), 'Phone support is optional.');
