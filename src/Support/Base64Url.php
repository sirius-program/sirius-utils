<?php

declare(strict_types=1);

namespace Sirius\Utils\Support;

use Sirius\Utils\Exceptions\InvalidInputException;

/** @internal */
final class Base64Url
{
    public static function encode(#[\SensitiveParameter] string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    public static function decode(#[\SensitiveParameter] string $text): string
    {
        $bytes = base64_decode(strtr($text, '-_', '+/'), true);

        // Re-encoding rejects padding, whitespace, alternate alphabets and non-zero trailing bits.
        if ($bytes === false || self::encode($bytes) !== $text) {
            throw new InvalidInputException('Expected canonical unpadded Base64URL.');
        }

        return $bytes;
    }
}
