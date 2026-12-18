<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Sirius\Utils\Exceptions\InvalidInputException;
use Sirius\Utils\Support\SiriusArray;

it('selects keys in caller order without changing the original or reindexing', function (): void {
    $input = ['name' => 'Ayu', 8 => null, '08' => 'code', -1 => false, 'unused' => 1];
    $source = sArray($input);
    $keys = ['8', 'missing', -1, 8, 'name', '08', 'name'];
    $expected = [8 => null, -1 => false, 'name' => 'Ayu', '08' => 'code'];
    $sorted = $source->sortKeysBy($keys);

    expect($sorted->value())->toBe($expected)
        ->and($source->sortKeyByListOf($keys)->value())->toBe($expected)
        ->and($sorted->sortKeysBy()->value())->toBe($expected)
        ->and($sorted->sortKeyByListOf([])->value())->toBe($expected)
        ->and($sorted->sortKeysBy(['unused'])->value())->toBe([])
        ->and($source->value())->toBe($input)
        ->and(sArray()->sortKeysBy(['a'])->value())->toBe([]);
});

it('rejects ambiguous key types instead of coercing them', function (mixed $key): void {
    expect(fn (): SiriusArray => sArray([1])->sortKeysBy([$key]))->toThrow(InvalidInputException::class);
})->with([null, false, 0.5, [[]]]);

it('exports the current array and collection independently and resets to the first input', function (): void {
    $input = ['a' => 1, 'b' => null, 'c' => ['id' => 2]];
    $row = sArray($input)->sortKeysBy(['c', 'b']);
    $array = $row->toArr();
    $collection = $row->collect();

    expect($collection)->toBeInstanceOf(Collection::class)
        ->and($collection->all())->toBe($array)
        ->and($array)->toBe(['c' => ['id' => 2], 'b' => null]);

    $array['c']['id'] = 99;
    $collection->forget('b');

    expect($row->collect()->all())->toBe(['c' => ['id' => 2], 'b' => null])
        ->and($row->getOriginal())->toBe($input)
        ->and($row->reset()->toArr())->toBe($input)
        ->and($row->toString())->toBe('{"c":{"id":2},"b":null}')
        ->and($row->asString()->asArray()->toArr())->toBe($row->toArr());
});

it('iterates the current values with independent cursors and preserves sparse keys', function (): void {
    $row = sArray(['x' => 7, 4 => null, 'skip' => 3])->sortKeysBy([4, 'x']);
    $seen = [];
    foreach ($row as $key => $value) {
        $seen[$key] = $value;
    }

    $first = $row->getIterator();
    $second = $row->getIterator();
    $viaWhile = [];
    while ($first->valid()) {
        $viaWhile[$first->key()] = $first->current();
        $first->next();
    }

    expect($row)->toBeInstanceOf(IteratorAggregate::class)
        ->and(count($row))->toBe(2)
        ->and($seen)->toBe([4 => null, 'x' => 7])
        ->and($viaWhile)->toBe($seen)
        ->and($second->key())->toBe(4)
        ->and(iterator_to_array($row))->toBe($seen)
        ->and(count(sArray()))->toBe(0)
        ->and(sArray()->getIterator()->valid())->toBeFalse();
});

it('distinguishes null entries from missing offsets and rejects writes', function (): void {
    $row = sArray([3 => null, 'valid' => false, '' => 'empty key']);

    expect(isset($row[3]))->toBeTrue()
        ->and($row['3'])->toBeNull()
        ->and($row['valid'])->toBeFalse()
        ->and(isset($row['missing']))->toBeFalse()
        ->and($row['missing'])->toBeNull()
        ->and(isset($row[null]))->toBeFalse()
        ->and($row[null])->toBeNull()
        ->and($row[''])->toBe('empty key')
        ->and(function () use ($row): void {
            $row[3] = 1;
        })->toThrow(LogicException::class)
        ->and(function () use ($row): void {
            $row[] = 1;
        })->toThrow(LogicException::class)
        ->and(function () use ($row): void {
            unset($row['valid']);
        })->toThrow(LogicException::class)
        ->and($row->toArr())->toBe($row->getOriginal());
});

it('serializes only the current values following PHP list and object rules', function (): void {
    $row = sArray(['name' => 'Ayu', 'hidden' => true, 5 => null])->sortKeysBy([5, 'name']);

    expect($row)->toBeInstanceOf(JsonSerializable::class)
        ->and(json_encode($row, JSON_THROW_ON_ERROR))->toBe('{"5":null,"name":"Ayu"}')
        ->and(json_encode(sArray([0, false, null]), JSON_THROW_ON_ERROR))->toBe('[0,false,null]')
        ->and(json_encode(sArray(), JSON_THROW_ON_ERROR))->toBe('[]')
        ->and(sArray(['row' => $row])->toString())->toBe('{"row":{"5":null,"name":"Ayu"}}');
});
