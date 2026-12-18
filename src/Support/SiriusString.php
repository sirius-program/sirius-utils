<?php

declare(strict_types=1);

namespace Sirius\Utils\Support;

use Sirius\Utils\Exceptions\InvalidInputException;

/** @extends Value<string> */
final readonly class SiriusString extends Value
{
    protected static function normalize(mixed $data): string
    {
        return match (true) {
            $data === null   => '',
            is_string($data) => $data,
            default          => throw new InvalidInputException('Expected a string or null.'),
        };
    }
}
