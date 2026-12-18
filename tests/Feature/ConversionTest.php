<?php

declare(strict_types=1);

use Illuminate\Support\Stringable;
use Sirius\Utils\Exceptions\ConversionException;
use Sirius\Utils\Exceptions\InvalidInputException;
use Sirius\Utils\Support\SiriusArray;
use Sirius\Utils\Support\SiriusDateTime;
use Sirius\Utils\Support\SiriusNumber;

it('renders consistent native and Laravel strings', function (): void {
    foreach ([
        [sString('é'), 'é'],
        [sNumber('123.00'), '123.00'],
        [sDateTime('2026-04-01'), '2026-04-01 00:00:00'],
        [sArray(['name' => '李']), '{"name":"李"}'],
    ] as [$value, $text]) {
        expect((string) $value)->toBe($text)
            ->and($value->toString())->toBe($text)
            ->and($value->toStr())->toBeInstanceOf(Stringable::class)
            ->and($value->toStr()->toString())->toBe($text);
    }
});

it('starts a new original on each cross-type conversion', function (): void {
    $number = sString('12')->map(fn ($s): string => $s . '.50')->asNumber();
    expect($number->getOriginal())->toBe('12.50')
        ->and($number->asString()->getOriginal())->toBe('12.50')
        ->and(sArray(['a' => 2])->asString()->asArray()->getOriginal())->toBe(['a' => 2])
        ->and(sString('2024-02-29')->asDateTime()->asString()->value())->toBe('2024-02-29 00:00:00')
        ->and(sString('[1,2]')->asArray()->value())->toBe([1, 2]);
});

it('rejects ambiguous conversions and unsafe JSON', function (): void {
    expect(fn (): SiriusNumber => sString('not a number')->asNumber())->toThrow(ConversionException::class)
        ->and(fn (): SiriusArray => sString('false')->asArray())->toThrow(ConversionException::class)
        ->and(fn (): SiriusArray => sString('{')->asArray())->toThrow(ConversionException::class)
        ->and(fn (): SiriusDateTime => sString('2025-02-29')->asDateTime())->toThrow(ConversionException::class)
        ->and(fn (): SiriusNumber => sArray([])->asNumber())->toThrow(ConversionException::class)
        ->and(fn (): SiriusDateTime => sNumber(1)->asDateTime())->toThrow(ConversionException::class)
        ->and(fn (): SiriusArray => sDateTime(1)->asArray())->toThrow(ConversionException::class)
        ->and(fn (): string => sArray(["\xff"])->toString())->toThrow(ConversionException::class)
        ->and(fn (): SiriusNumber => sNumber('abc'))->toThrow(InvalidInputException::class);
});
