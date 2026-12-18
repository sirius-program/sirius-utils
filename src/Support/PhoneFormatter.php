<?php

declare(strict_types=1);

namespace Sirius\Utils\Support;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;
use Sirius\Utils\Exceptions\InvalidInputException;
use Sirius\Utils\Exceptions\MissingDependencyException;

/** @internal */
final class PhoneFormatter
{
    public static function format(string $text, bool $national, ?string $region, bool $digitsOnly = false): string
    {
        if (!class_exists(PhoneNumberUtil::class)) {
            throw new MissingDependencyException('Phone formatting requires: composer require giggsey/libphonenumber-for-php');
        }

        $util = PhoneNumberUtil::getInstance();
        $region ??= config('sirius-utils.country_code', 'ID');
        if (!is_string($region) || !in_array(strtoupper($region), $util->getSupportedRegions(), true)) {
            throw new InvalidInputException('Expected a supported ISO alpha-2 region.');
        }

        try {
            $number = $util->parse($text, strtoupper($region));
        } catch (NumberParseException) {
            throw new InvalidInputException('Unable to parse the phone number.');
        }

        if (!$util->isValidNumber($number)) {
            throw new InvalidInputException('Invalid phone number.');
        }

        if ($digitsOnly) {
            // Extension digits must not become part of the subscriber number.
            $number->clearExtension();
        }

        $format = $national ? PhoneNumberFormat::NATIONAL : PhoneNumberFormat::INTERNATIONAL;
        $formatted = $util->format($number, $format);

        return $digitsOnly ? (string) preg_replace('/[^0-9]/', '', $formatted) : $formatted;
    }
}
