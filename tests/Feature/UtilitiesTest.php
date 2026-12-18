<?php

declare(strict_types=1);

use Sirius\Utils\Exceptions\InvalidInputException;
use Sirius\Utils\Facades\Sirius as Facade;
use Sirius\Utils\Sirius;

it('measures unrounded great circle distances including the date line and polar limits', function (): void {
    $distance = Sirius::calculateDistanceInMeters(0, 179, 0, -179);
    expect($distance)->toEqualWithDelta(222389.853289, 0.000001)
        ->and(Facade::calculateDistanceInMeters(0, -179, 0, 179))->toEqualWithDelta($distance, 0.000001)
        ->and(Sirius::calculateDistanceInMeters(10, 20, 10, 20))->toBe(0.0)
        ->and(Sirius::calculateDistanceInMeters(90, 180, -90, -180, 1))->toEqualWithDelta(M_PI, 1e-12)
        ->and(Sirius::calculateDistanceInMeters(0, 0, 0, 179.99999, 1))->toEqualWithDelta(deg2rad(179.99999), 1e-8)
        ->and(sirius()->calculateDistanceInMeters(0, 0, 0, 90, 2))->toEqualWithDelta(M_PI, 1e-12);
});

it('rejects nonfinite and out of range coordinates or radii', function (...$args): void {
    expect(fn (): float => Sirius::calculateDistanceInMeters(...$args))->toThrow(InvalidInputException::class);
})->with([
    [91, 0, 0, 0],
    [0, -181, 0, 0],
    [0, 0, -91, 0],
    [0, 0, 0, 181],
    [NAN, 0, 0, 0],
    [0, INF, 0, 0],
    [0, 0, 0, 0, -1],
    [0, 0, 0, 0, 0],
    [0, 0, 0, 0, INF],
]);

it('normalizes nested blanks without losing keys, objects, booleans or original data', function (): void {
    $object = (object) ['empty' => ''];

    $input = [0, 1, '', 2, null, 3, ['', 2, []]];
    expect(Sirius::setNullIfBlank($input))->toBe([null, 1, null, 2, null, 3, [null, 2, null]])
        ->and($input)->toBe([0, 1, '', 2, null, 3, ['', 2, []]])
        ->and(Facade::setNullIfBlank(['obj' => $object, 5 => false, true, '  text ', '00', '0.0', 0.0, '0', "\t", "\u{00A0}"]))
        ->toBe(['obj' => $object, 5 => false, true, '  text ', '00', '0.0', null, null, null, null])
        ->and(sirius($input)->setNullIfBlank())->toBe(Sirius::setNullIfBlank($input))
        ->and(sirius([0, ''])->setNullIfBlank(keepZero: true))->toBe([0, null])
        ->and(sirius(1)->setNullIfBlank(null))->toBeNull()
        ->and(Sirius::setNullIfBlank([]))->toBeNull();
});

it('applies each preservation flag recursively', function (bool $zero, bool $array, bool $string, array $expected): void {
    $data = ['nested' => [0, 0.0, '0', [], '', ' ']];
    expect(Sirius::setNullIfBlank($data, $zero, $array, $string))->toBe(['nested' => $expected]);
})->with([
    [true, false, false, [0, 0.0, '0', null, null, null]],
    [false, true, false, [null, null, null, [], null, null]],
    [false, false, true, [null, null, null, null, '', ' ']],
    [true, true, true, [0, 0.0, '0', [], '', ' ']],
]);
