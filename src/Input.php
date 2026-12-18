<?php

declare(strict_types=1);

namespace Sirius\Utils;

use DateTimeInterface;
use SensitiveParameterValue;
use Sirius\Utils\Support\InputSource;
use Sirius\Utils\Support\SiriusArray;
use Sirius\Utils\Support\SiriusDateTime;
use Sirius\Utils\Support\SiriusNumber;
use Sirius\Utils\Support\SiriusString;

final readonly class Input
{
    private ?SensitiveParameterValue $input;

    public function __construct(mixed $data = null)
    {
        $this->input = func_num_args() === 0 ? null : new SensitiveParameterValue(
            $data instanceof DateTimeInterface ? clone $data : $data
        );
    }

    public function string(mixed $data = null): SiriusString
    {
        if (func_num_args() > 0) {
            return Sirius::string($data);
        }

        return $this->input instanceof SensitiveParameterValue ? Sirius::string($this->input->getValue()) : Sirius::string();
    }

    public function number(mixed $data = null): SiriusNumber
    {
        if (func_num_args() > 0) {
            return Sirius::number($data);
        }

        return $this->input instanceof SensitiveParameterValue ? Sirius::number($this->input->getValue()) : Sirius::number();
    }

    public function dateTime(mixed $data = null): SiriusDateTime
    {
        if (func_num_args() > 0) {
            return Sirius::dateTime($data);
        }

        return $this->input instanceof SensitiveParameterValue ? Sirius::dateTime($this->input->getValue()) : Sirius::dateTime();
    }

    public function array(mixed $data = null): SiriusArray
    {
        if (func_num_args() > 0) {
            return Sirius::array($data);
        }

        return $this->input instanceof SensitiveParameterValue ? Sirius::array($this->input->getValue()) : Sirius::array();
    }

    public function calculateDistanceInMeters(
        float $latitudeFrom,
        float $longitudeFrom,
        float $latitudeTo,
        float $longitudeTo,
        float $earthRadius = 6371000,
    ): float {
        return Sirius::calculateDistanceInMeters($latitudeFrom, $longitudeFrom, $latitudeTo, $longitudeTo, $earthRadius);
    }

    public function setNullIfBlank(
        mixed $data = InputSource::Bound,
        bool $keepZero = false,
        bool $keepEmptyArray = false,
        bool $keepEmptyString = false,
    ): mixed {
        return Sirius::setNullIfBlank(
            $data === InputSource::Bound ? $this->input?->getValue() : $data,
            $keepZero,
            $keepEmptyArray,
            $keepEmptyString,
        );
    }

    /** @return array<string, mixed> */
    public function getCountry(string $countryCode): array
    {
        return Sirius::getCountry($countryCode);
    }

    public function forgetCountry(string $countryCode): bool
    {
        return Sirius::forgetCountry($countryCode);
    }
}
