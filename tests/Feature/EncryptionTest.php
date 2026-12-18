<?php

declare(strict_types=1);

use Sirius\Utils\Exceptions\EncryptionException;
use Sirius\Utils\Support\SiriusString;

beforeEach(function (): void {
    config(['app.key' => 'base64:' . base64_encode(random_bytes(32))]);
});

it('round trips text and binary data without changing the original chain', function (string $plain): void {
    $source = sString($plain);
    $encrypted = $source->aesEncrypt('profile');

    expect($encrypted->value())->toMatch('/^[A-Za-z0-9_-]+$/D')
        ->and($encrypted->value())->not->toBe($source->aesEncrypt('profile')->value())
        ->and($encrypted->aesDecrypt('profile')->value())->toBe($plain)
        ->and($encrypted->getOriginal())->toBe($plain)
        ->and($source->value())->toBe($plain)
        ->and($encrypted->__debugInfo())->toBe($source->__debugInfo());
})->with(['', 'Příliš 東京', "\0\xff\x01", 'a:0:{}']);

it('accepts raw and Laravel-encoded keys and rejects different keys or contexts', function (): void {
    $key = random_bytes(32);
    config(['app.key' => $key]);

    $encrypted = sString('private text')->aesEncrypt();
    config(['app.key' => 'base64:' . base64_encode($key)]);

    expect($encrypted->aesDecrypt()->value())->toBe('private text')
        ->and(fn (): SiriusString => $encrypted->aesDecrypt('different'))->toThrow(EncryptionException::class);

    config(['app.key' => random_bytes(32)]);
    expect(fn (): SiriusString => $encrypted->aesDecrypt())->toThrow(EncryptionException::class);
});

it('rejects unusable key material without disclosing the key or message', function (mixed $key): void {
    config(['app.key' => $key]);
    expect(fn (): SiriusString => sString('secret')->aesEncrypt())->toThrow(EncryptionException::class, 'A valid 32-byte application key is required.');
})->with([null, '', 'secret', 'base64:bad!', 'base64:' . base64_encode('short'), false]);

it('uses independent random salts and IVs', function (): void {
    $a = sString('hello')->aesEncrypt()->urlUnsafe()->value();
    $b = sString('hello')->aesEncrypt()->urlUnsafe()->value();

    expect(substr($a, 1, 32))->not->toBe(substr($b, 1, 32))
        ->and(json_decode(substr($a, 33), true)['iv'])->not->toBe(json_decode(substr($b, 33), true)['iv']);
});

it('rejects tampering and invalid envelopes with one generic error', function (): void {
    $bytes = sString('classified')->aesEncrypt('context')->urlUnsafe()->value();
    $payload = json_decode(substr($bytes, 33), true);
    $prefix = substr($bytes, 0, 33);

    $corrupt = [
        '',
        '!',
        $prefix,
        substr($bytes, 0, -1),
        $bytes . ' ',
        "\x02" . substr($bytes, 1),
        $bytes[0] . ($bytes[1] ^ "\x01") . substr($bytes, 2),
    ];

    foreach (['iv', 'value', 'mac', 'tag'] as $field) {
        $changed = $payload;
        $changed[$field] = ($payload[$field][0] ?? '') === 'A'
            ? 'B' . substr($payload[$field], 1)
            : 'A' . substr($payload[$field], 1);
        $corrupt[] = $prefix . json_encode($changed, JSON_UNESCAPED_SLASHES);
    }

    foreach ($corrupt as $value) {
        expect(fn (): SiriusString => sString($value)->urlSafe()->aesDecrypt('context'))
            ->toThrow(EncryptionException::class, 'Unable to decrypt the supplied value.');
    }

    expect(fn (): SiriusString => sString('*bad*')->aesDecrypt())->toThrow(EncryptionException::class);
});
