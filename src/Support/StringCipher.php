<?php

declare(strict_types=1);

namespace Sirius\Utils\Support;

use Exception;
use Illuminate\Encryption\Encrypter;
use SensitiveParameter;
use Sirius\Utils\Exceptions\EncryptionException;

/** @internal */
final class StringCipher
{
    private const string VERSION = "\x01";

    private const int SALT_BYTES = 32;

    public static function encrypt(#[SensitiveParameter] string $plaintext, #[SensitiveParameter] ?string $context): string
    {
        $key = self::key();

        try {
            $salt = random_bytes(self::SALT_BYTES);
            $payload = self::cipher($key, $salt, $context)->encryptString($plaintext);

            // Replace Laravel's outer Base64 layer with a versioned Base64URL envelope.
            return Base64Url::encode(self::VERSION . $salt . base64_decode($payload, true));
        } catch (Exception) {
            throw new EncryptionException('Unable to encrypt the supplied value.');
        }
    }

    public static function decrypt(#[SensitiveParameter] string $encoded, #[SensitiveParameter] ?string $context): string
    {
        $key = self::key();

        try {
            $bytes = Base64Url::decode($encoded);
            if (!str_starts_with($bytes, self::VERSION) || strlen($bytes) <= 1 + self::SALT_BYTES) {
                throw new EncryptionException;
            }

            $salt = substr($bytes, 1, self::SALT_BYTES);
            $json = substr($bytes, 1 + self::SALT_BYTES);
            $payload = json_decode($json, true, 4, JSON_THROW_ON_ERROR);

            // CBC authenticates IV and ciphertext. Reject alternate JSON encodings and unsigned extra fields.
            if (!is_array($payload) || array_keys($payload) !== ['iv', 'value', 'mac', 'tag']
                || $payload['tag'] !== '' || json_encode($payload, JSON_UNESCAPED_SLASHES) !== $json) {
                throw new EncryptionException;
            }

            return self::cipher($key, $salt, $context)->decryptString(base64_encode($json));
        } catch (Exception) {
            throw new EncryptionException('Unable to decrypt the supplied value.');
        }
    }

    private static function key(): string
    {
        $key = config('app.key');
        if (is_string($key) && str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7), true);
        }

        if (!is_string($key) || strlen($key) !== 32) {
            throw new EncryptionException('A valid 32-byte application key is required.');
        }

        return $key;
    }

    private static function cipher(#[SensitiveParameter] string $key, string $salt, #[SensitiveParameter] ?string $context): Encrypter
    {
        $info = 'sirius/utils:aes-256-cbc:' . self::VERSION . ($context ?? '');

        return new Encrypter(hash_hkdf('sha256', $key, 32, $info, $salt), 'aes-256-cbc');
    }
}
