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

    public function urlSafe(): self
    {
        return $this->map(Base64Url::encode(...));
    }

    public function urlUnsafe(): self
    {
        return $this->map(Base64Url::decode(...));
    }

    public function toInitials(int $length = 2): self
    {
        if ($length < 0) {
            throw new InvalidInputException('Initials length cannot be negative.');
        }

        return $this->map(static function (string $text) use ($length): string {
            $words = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
            if ($words === false) {
                throw new InvalidInputException('Initials require valid UTF-8 text.');
            }

            $initials = '';
            foreach ($words as $index => $word) {
                if ($length > 0 && $index >= $length) {
                    break;
                }
                $initials .= grapheme_substr($word, 0, 1);
            }

            return mb_strtoupper($initials, 'UTF-8');
        });
    }

    public function aesEncrypt(#[\SensitiveParameter] ?string $salt = null): self
    {
        return $this->map(static fn (#[\SensitiveParameter] string $value): string => StringCipher::encrypt($value, $salt));
    }

    public function aesDecrypt(#[\SensitiveParameter] ?string $salt = null): self
    {
        return $this->map(static fn (#[\SensitiveParameter] string $value): string => StringCipher::decrypt($value, $salt));
    }

    public function isPhoneNumberFragment(): bool
    {
        return preg_match('/\A[0-9+() -]+\z/', $this->value()) === 1
            && preg_match('/[0-9]/', $this->value()) === 1;
    }

    public function toPhoneNumber(bool $zeroPrefix = false, ?string $countryCode = null): self
    {
        return $this->map(static fn (string $text): string => PhoneFormatter::format($text, $zeroPrefix, $countryCode));
    }

    public function sanitizePhoneNumber(bool $zeroPrefix = false, ?string $countryCode = null): self
    {
        return $this->map(static fn (string $text): string => PhoneFormatter::format($text, $zeroPrefix, $countryCode, true));
    }
}
