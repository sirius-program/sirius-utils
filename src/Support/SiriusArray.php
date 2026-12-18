<?php

declare(strict_types=1);

namespace Sirius\Utils\Support;

use Sirius\Utils\Exceptions\InvalidInputException;

/** @extends Value<array<array-key, mixed>> */
final readonly class SiriusArray extends Value
{
    /** @return array<array-key, mixed> */
    protected static function normalize(mixed $data): array
    {
        if (!is_array($data)) {
            throw new InvalidInputException('Expected an array.');
        }

        return $data;
    }
}
