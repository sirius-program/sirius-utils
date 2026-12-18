<?php

declare(strict_types=1);

namespace Sirius\Utils\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Sirius\Utils\Exceptions\InvalidInputException;

/** @extends Value<CarbonImmutable|int> */
final readonly class SiriusDateTime extends Value
{
    protected static function normalize(mixed $data): CarbonImmutable|int
    {
        if ($data instanceof DateTimeInterface) {
            return CarbonImmutable::instance($data);
        }

        if (is_int($data) && $data >= 1 && $data <= 12) {
            return $data;
        }

        if (is_string($data) && preg_match('/^\d{4}-\d{2}-\d{2}(?:[T ]\d{2}:\d{2}(?::\d{2}(?:\.\d{1,6})?)?(?:Z|[+-](?:[01]\d|2[0-3]):[0-5]\d)?)?$/D', $data)) {
            $parts = date_parse($data);
            if ($parts['error_count'] === 0 && $parts['warning_count'] === 0) {
                return CarbonImmutable::parse($data);
            }
        }

        throw new InvalidInputException('Expected an ISO date, DateTimeInterface or calendar index from 1 to 12.');
    }
}
