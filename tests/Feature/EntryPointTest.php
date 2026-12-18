<?php

declare(strict_types=1);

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
