<?php

declare(strict_types=1);

namespace Sirius\Utils;

use Sirius\Utils\Exceptions\InvalidInputException;
use Sirius\Utils\Support\CountryLookup;
use Sirius\Utils\Support\SiriusArray;
use Sirius\Utils\Support\SiriusDateTime;
use Sirius\Utils\Support\SiriusNumber;
use Sirius\Utils\Support\SiriusString;

final class Sirius
{
    public static function string(mixed $data = ''): SiriusString
    {
        return SiriusString::make($data);
    }

    public static function number(mixed $data = 0): SiriusNumber
    {
        return SiriusNumber::make($data);
    }

    public static function dateTime(mixed $data = null): SiriusDateTime
    {
        return func_num_args() === 0 ? SiriusDateTime::now() : SiriusDateTime::make($data);
    }

    public static function array(mixed $data = []): SiriusArray
    {
        return SiriusArray::make($data);
    }

    public static function calculateDistanceInMeters(
        float $latitudeFrom,
        float $longitudeFrom,
        float $latitudeTo,
        float $longitudeTo,
        float $earthRadius = 6371000,
    ): float {
        foreach ([$latitudeFrom, $latitudeTo] as $latitude) {
            if (!is_finite($latitude) || abs($latitude) > 90) {
                throw new InvalidInputException('Latitude must be between -90 and 90 degrees.');
            }
        }

        foreach ([$longitudeFrom, $longitudeTo] as $longitude) {
            if (!is_finite($longitude) || abs($longitude) > 180) {
                throw new InvalidInputException('Longitude must be between -180 and 180 degrees.');
            }
        }

        if (!is_finite($earthRadius) || $earthRadius <= 0) {
            throw new InvalidInputException('Radius must be finite and positive.');
        }

        $latitudeDelta = deg2rad($latitudeTo - $latitudeFrom);
        $longitudeDelta = deg2rad(fmod($longitudeTo - $longitudeFrom, 360));
        $haversine = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($latitudeFrom)) * cos(deg2rad($latitudeTo)) * sin($longitudeDelta / 2) ** 2;

        // Floating-point rounding can push antipodal results just above one.
        return $earthRadius * (2 * asin(sqrt(min(1.0, $haversine))));
    }

    public static function setNullIfBlank(
        mixed $data,
        bool $keepZero = false,
        bool $keepEmptyArray = false,
        bool $keepEmptyString = false,
    ): mixed {
        if (is_array($data)) {
            if ($data === [] && !$keepEmptyArray) {
                return null;
            }

            return array_map(
                static fn (mixed $value): mixed => self::setNullIfBlank($value, $keepZero, $keepEmptyArray, $keepEmptyString),
                $data,
            );
        }

        if (!$keepZero && in_array($data, [0, 0.0, '0'], true)) {
            return null;
        }

        if (!$keepEmptyString && is_string($data) && preg_match('/^\s*$/uD', $data)) {
            return null;
        }

        return $data;
    }

    /** @return array<string, mixed> */
    public static function getCountry(string $countryCode): array
    {
        return (new CountryLookup($countryCode))->get();
    }

    public static function forgetCountry(string $countryCode): bool
    {
        return (new CountryLookup($countryCode))->forget();
    }
}
