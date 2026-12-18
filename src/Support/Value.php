<?php

declare(strict_types=1);

namespace Sirius\Utils\Support;

use DateTimeInterface;
use Illuminate\Support\Str;
use Illuminate\Support\Stringable;
use JsonException;
use SensitiveParameterValue;
use Sirius\Utils\Exceptions\ConversionException;
use Sirius\Utils\Exceptions\InvalidInputException;

/**
 * @template T
 *
 * @phpstan-consistent-constructor
 */
abstract readonly class Value implements \Stringable
{
    private SensitiveParameterValue $original;

    private SensitiveParameterValue $current;

    /** @param T $current */
    protected function __construct(mixed $original, mixed $current)
    {
        $this->original = new SensitiveParameterValue($original);
        $this->current = new SensitiveParameterValue($current);
    }

    public static function make(mixed $data): static
    {
        $snapshot = $data instanceof DateTimeInterface ? clone $data : $data;

        return new static($snapshot, static::normalize($snapshot));
    }

    /** @return T */
    abstract protected static function normalize(mixed $data): mixed;

    /** @return T */
    public function value(): mixed
    {
        return $this->current->getValue();
    }

    public function getOriginal(): mixed
    {
        $value = $this->original->getValue();

        return $value instanceof DateTimeInterface ? clone $value : $value;
    }

    /** @param callable(T): mixed $transform */
    public function map(callable $transform): static
    {
        return $this->withValue($transform($this->current->getValue()));
    }

    protected function withValue(mixed $value): static
    {
        return new static($this->getOriginal(), static::normalize($value));
    }

    public function reset(): static
    {
        return static::make($this->getOriginal());
    }

    public function toString(): string
    {
        $value = $this->value();
        if (is_array($value)) {
            try {
                return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
            } catch (JsonException $exception) {
                throw new ConversionException('Unable to encode the array as JSON.', previous: $exception);
            }
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if (!is_scalar($value)) {
            throw new ConversionException('This value cannot be rendered as text.');
        }

        return (string) $value;
    }

    public function __toString(): string
    {
        return $this->toString();
    }

    public function toStr(): Stringable
    {
        return Str::of($this->toString());
    }

    public function asString(): SiriusString
    {
        return SiriusString::make($this->toString());
    }

    public function asNumber(): SiriusNumber
    {
        if (!$this instanceof SiriusString && !$this instanceof SiriusNumber) {
            throw new ConversionException('Only numbers and decimal strings can become numbers.');
        }

        try {
            return SiriusNumber::make($this->current->getValue());
        } catch (InvalidInputException $exception) {
            throw new ConversionException('Invalid decimal string.', previous: $exception);
        }
    }

    public function asDateTime(): SiriusDateTime
    {
        if (!$this instanceof SiriusString && !$this instanceof SiriusDateTime) {
            throw new ConversionException('Use an ISO string to convert to a date.');
        }

        try {
            return SiriusDateTime::make($this->current->getValue());
        } catch (InvalidInputException $exception) {
            throw new ConversionException('Invalid date string.', previous: $exception);
        }
    }

    public function asArray(): SiriusArray
    {
        if ($this instanceof SiriusArray) {
            return SiriusArray::make($this->value());
        }

        if ($this instanceof SiriusString) {
            try {
                $decoded = json_decode($this->value(), true, flags: JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
                if (is_array($decoded)) {
                    return SiriusArray::make($decoded);
                }
            } catch (JsonException $exception) {
                throw new ConversionException('Invalid JSON.', previous: $exception);
            }
        }

        throw new ConversionException('Expected an array or a JSON array or object.');
    }

    /** @return array{wrapper: class-string, type: string} */
    public function __debugInfo(): array
    {
        return ['wrapper' => static::class, 'type' => get_debug_type($this->value())];
    }

    public function dump(): static
    {
        dump($this->__debugInfo());

        return $this;
    }

    public function dd(): never
    {
        dd($this->__debugInfo());
    }
}
