<?php

declare(strict_types=1);

use Sirius\Utils\Exceptions\ConversionException;
use Sirius\Utils\Exceptions\InvalidInputException;
use Sirius\Utils\Facades\Sirius as Facade;
use Sirius\Utils\Sirius;
use Sirius\Utils\Support\SiriusArray;
use Sirius\Utils\Support\SiriusDateTime;
use Sirius\Utils\Support\SiriusNumber;
use Sirius\Utils\Support\SiriusString;

it('uses the same factory at every entry point', function (string $method, string $type, string $helper, mixed $data): void {
    $expected = $type::make($data);

    foreach ([
        $helper($data), Sirius::$method($data), Facade::$method($data),
        app(Sirius::class)->$method($data), sirius($data)->$method(), sirius()->$method($data),
        sirius('ignored')->$method(data: $data),
    ] as $wrapper) {
        expect($wrapper)->toBeInstanceOf($type)
            ->and($wrapper->value())->toEqual($expected->value());
    }
})->with([
    ['string', SiriusString::class, 'sString', 'Ada'],
    ['number', SiriusNumber::class, 'sNumber', '0.00'],
    ['dateTime', SiriusDateTime::class, 'sDateTime', '2026-01-02'],
    ['array', SiriusArray::class, 'sArray', ['x' => 0]],
]);

it('keeps input local and distinguishes omitted arguments from null', function (): void {
    $first = sirius('Ada');
    expect(sirius('Grace')->string()->value())->toBe('Grace')
        ->and($first->string(null)->getOriginal())->toBeNull()
        ->and($first->string()->value())->toBe('Ada')
        ->and(sirius()->string()->value())->toBe('')
        ->and(sirius()->number()->value())->toBe(0)
        ->and(sirius()->array()->value())->toBe([])
        ->and(fn (): SiriusArray => sirius(null)->array())->toThrow(InvalidInputException::class)
        ->and(fn (): SiriusNumber => sirius(5)->number(null))->toThrow(InvalidInputException::class)
        ->and(fn (): SiriusDateTime => sirius()->dateTime(null))->toThrow(InvalidInputException::class);
});

it('keeps chains and terminal results consistent across entry points', function (string $entry): void {
    config(['app.key' => 'base64:' . base64_encode(random_bytes(32))]);
    app()->setLocale('en');

    $make = static function (string $method, mixed $input) use ($entry) {
        $suffix = ucfirst($method);
        $type = 'Sirius\\Utils\\Support\\Sirius' . $suffix;
        $helper = 's' . $suffix;

        return match ($entry) {
            'wrapper'   => $type::make($input),
            'helper'    => $helper($input),
            'static'    => Sirius::$method($input),
            'facade'    => Facade::$method($input),
            'container' => app(Sirius::class)->$method($input),
            'bound'     => sirius($input)->$method(),
            'explicit'  => sirius()->$method($input),
        };
    };

    $text = $make('string', 'Ada Lovelace');
    $encoded = $text->aesEncrypt('example')->urlSafe()->urlUnsafe()->aesDecrypt('example');
    expect($encoded->toInitials()->toStr()->toString())->toBe('AL')
        ->and($text->value())->toBe('Ada Lovelace')
        ->and($text->isPhoneNumberFragment())->toBeFalse()
        ->and(fn () => $text->asNumber())->toThrow(ConversionException::class, 'Invalid decimal string.');

    $number = $make('number', '12.50');
    $money = $number->toCent()->fromCent()->toCurrency('en_US', 'USD');
    expect($money->spell()->toString())->toBe('twelve dollars and fifty cents')
        ->and($money->toDecimal())->toBe('12.50')
        ->and($money->asNumber()->toNumber())->toBe(12.5)
        ->and($money->toInt()->toRoman()->asString()->value())->toBe('XII')
        ->and($number->toFloat()->round(1)->ceil()->floor()->format('en_US')->value())->toBe('13')
        ->and($number->toDecimal())->toBe('12.50');

    $date = $make('dateTime', '2024-02-29');
    $label = $date->toLongMonth()->toShortMonth()->toLongDay()->toShortDay();
    expect($label->toString())->toBe('Thu')
        ->and($label->toCarbon()->addDay()->toDateString())->toBe('2024-03-01')
        ->and($label->asDateTime()->format('Y-m-d')->value())->toBe($date->getOriginal());

    $items = $make('array', ['a' => 1, 4 => null]);
    $selected = $items->sortKeyByListOf([4, 'a'])->sortKeysBy([4]);
    expect($selected->collect()->all())->toBe([4 => null])
        ->and($selected->asString()->asArray()->toArr())->toBe(iterator_to_array($selected))
        ->and($selected->reset()->toArr())->toBe($items->value())
        ->and(count($selected))->toBe(1);
})->with(['wrapper', 'helper', 'static', 'facade', 'container', 'bound', 'explicit']);
