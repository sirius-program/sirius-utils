<?php

declare(strict_types=1);

use Illuminate\Support\Stringable;
use Sirius\Utils\Exceptions\InvalidInputException;
use Sirius\Utils\Support\SiriusString;

it('round trips arbitrary bytes as canonical unpadded Base64URL', function (string $text): void {
    $original = sString($text);
    $safe = $original->urlSafe();

    expect($safe->value())->toMatch('/^[A-Za-z0-9_-]*$/D')
        ->and($safe->urlUnsafe()->value())->toBe($text)
        ->and($safe->getOriginal())->toBe($text)
        ->and($original->value())->toBe($text);
})->with(['', 'Été 東京', 'a+b/=.', "\0\xff\xfb", 'x', 'xy', 'xyz']);

it('uses the URL alphabet and rejects invalid and noncanonical encodings', function (): void {
    expect(sString("\xfb\xff")->urlSafe()->value())->toBe('-_8');
    foreach (['A', 'Zg==', '+/8', "_w\n", 'Zg ', 'Z!', 'Zh', 'Zm9'] as $invalid) {
        expect(fn (): SiriusString => sString($invalid)->urlUnsafe())->toThrow(InvalidInputException::class);
    }
});

it('uses uppercase graphemes at word boundaries', function (string $text, int $length, string $expected): void {
    expect(sString($text)->toInitials($length)->value())->toBe($expected);
})->with([
    ['John Michael Doe', 2, 'JM'],
    ['John Michael Doe', 0, 'JMD'],
    ['Émilie Dupont', 2, 'ÉD'],
    ['laravel', 2, 'L'],
    ['', 0, ''],
    ["  ada\t\n  lovelace\u{00a0}byron ", 0, 'ALB'],
    ['   ', 2, ''],
    ["e\u{0301}mile Zola", 2, "E\u{0301}Z"],
    ['李 明', 2, '李明'],
]);

it('chains safely and validates length and UTF-8', function (): void {
    expect(sString('john michael doe')->toInitials()->urlSafe()->urlUnsafe()->toStr())->toBeInstanceOf(Stringable::class)
        ->and(sString('john michael doe')->toInitials()->value())->toBe('JM')
        ->and(fn (): SiriusString => sString('A')->toInitials(-1))->toThrow(InvalidArgumentException::class)
        ->and(fn (): SiriusString => sString("\xff")->toInitials())->toThrow(InvalidInputException::class);
});
