<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Sirius\Utils\Exceptions\InvalidInputException;
use Sirius\Utils\Support\SiriusArray;
use Sirius\Utils\Support\SiriusDateTime;
use Sirius\Utils\Support\SiriusNumber;
use Sirius\Utils\Support\SiriusString;

it('constructs typed values without losing precision or keys', function (): void {
    expect(SiriusString::make(null)->value())->toBe('')
        ->and(SiriusNumber::make('12345678901234567890.01')->value())->toBe('12345678901234567890.01')
        ->and(SiriusArray::make([3 => null])->value())->toBe([3 => null])
        ->and(SiriusDateTime::make('2024-02-29')->value())->toBeInstanceOf(CarbonImmutable::class)
        ->and(SiriusDateTime::make(6)->value())->toBe(6);
});

it('rejects invalid inputs', function (string $type, mixed $input): void {
    expect(fn () => $type::make($input))->toThrow(InvalidInputException::class);
})->with([
    [SiriusString::class, []], [SiriusArray::class, null],
    [SiriusNumber::class, '1,20'], [SiriusNumber::class, INF], [SiriusNumber::class, true],
    [SiriusDateTime::class, '2025-02-29'], [SiriusDateTime::class, 'tomorrow'], [SiriusDateTime::class, 13],
]);

it('branches without changing the source and can reset the entire chain', function (): void {
    $source = SiriusNumber::make(4);
    $branch = $source->map(fn ($n): int|float => $n * 2)->map(fn ($n): int|float => $n + 1);
    expect($branch->value())->toBe(9)
        ->and($source->map(fn ($n): int|float => $n - 1)->value())->toBe(3)
        ->and($source->value())->toBe(4)
        ->and($branch->getOriginal())->toBe(4)
        ->and($branch->reset()->value())->toBe(4)
        ->and($branch->reset())->not->toBe($source)
        ->and(fn (): SiriusNumber => $source->map(fn (): array => []))->toThrow(InvalidInputException::class);
});

it('protects mutable dates and retains the initial string across transformations', function (): void {
    $date = new DateTime('2026-02-01');
    $wrapped = SiriusDateTime::make($date);
    $date->modify('+1 day');
    $wrapped->getOriginal()->modify('+1 day');

    expect($wrapped->getOriginal()->format('Y-m-d'))->toBe('2026-02-01')
        ->and($wrapped->value()->day)->toBe(1)
        ->and(SiriusDateTime::make('2026-02-01')->map(fn ($d) => $d->addDay())->getOriginal())->toBe('2026-02-01');
});
