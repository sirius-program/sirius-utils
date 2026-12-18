<?php

declare(strict_types=1);

namespace Sirius\Utils\Support;

use ArrayAccess;
use Countable;
use Generator;
use Illuminate\Support\Collection;
use IteratorAggregate;
use JsonSerializable;
use LogicException;
use Sirius\Utils\Exceptions\InvalidInputException;

/**
 * @extends Value<array<array-key, mixed>>
 *
 * @implements IteratorAggregate<array-key, mixed>
 * @implements ArrayAccess<mixed, mixed>
 */
final readonly class SiriusArray extends Value implements ArrayAccess, Countable, IteratorAggregate, JsonSerializable
{
    /** @return array<array-key, mixed> */
    protected static function normalize(mixed $data): array
    {
        if (!is_array($data)) {
            throw new InvalidInputException('Expected an array.');
        }

        return $data;
    }

    /** @param array<array-key, mixed> $listOfKeys */
    public function sortKeysBy(array $listOfKeys = []): self
    {
        $current = $this->value();
        if ($listOfKeys === []) {
            return $this->withValue($current);
        }

        $ordered = [];
        foreach ($listOfKeys as $key) {
            if (!is_int($key) && !is_string($key)) {
                throw new InvalidInputException('Expected integer or string array keys.');
            }

            if (array_key_exists($key, $current)) {
                $ordered[$key] = $current[$key];
            }
        }

        return $this->withValue($ordered);
    }

    /** @param array<array-key, mixed> $listOfKeys */
    public function sortKeyByListOf(array $listOfKeys = []): self
    {
        return $this->sortKeysBy($listOfKeys);
    }

    /** @return array<array-key, mixed> */
    public function toArr(): array
    {
        return $this->value();
    }

    /** @return Collection<array-key, mixed> */
    public function collect(): Collection
    {
        return new Collection($this->value());
    }

    /** @return Generator<array-key, mixed> */
    public function getIterator(): Generator
    {
        yield from $this->value();
    }

    public function count(): int
    {
        return count($this->value());
    }

    /** @phpstan-assert-if-true array-key $offset */
    public function offsetExists(mixed $offset): bool
    {
        return (is_int($offset) || is_string($offset)) && array_key_exists($offset, $this->value());
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->offsetExists($offset) ? $this->value()[$offset] : null;
    }

    public function offsetSet(mixed $offset, mixed $value): never
    {
        throw new LogicException('SiriusArray is read-only. Use map() to create a new array.');
    }

    public function offsetUnset(mixed $offset): never
    {
        throw new LogicException('SiriusArray is read-only. Use map() to create a new array.');
    }

    /** @return array<array-key, mixed> */
    public function jsonSerialize(): array
    {
        return $this->value();
    }
}
