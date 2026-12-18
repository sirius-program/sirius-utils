<?php

declare(strict_types=1);

namespace Sirius\Utils\Support;

use Sirius\Utils\Exceptions\InvalidInputException;

/** @extends Value<int|float|string> */
final readonly class SiriusNumber extends Value
{
    protected static function normalize(mixed $data): int|float|string
    {
        if (is_int($data) || (is_float($data) && is_finite($data)) || (is_string($data) && preg_match('/^[+-]?[0-9]+(?:\.[0-9]+)?$/D', $data))) {
            return $data;
        }

        throw new InvalidInputException('Expected a finite number or decimal string.');
    }
}
