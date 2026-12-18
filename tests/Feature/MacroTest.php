<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Illuminate\Support\Stringable;
use Sirius\Utils\SiriusServiceProvider;
use Sirius\Utils\Support\SiriusArray;
use Sirius\Utils\Support\SiriusString;

it('does not install macros by default', function (): void {
    expect(Stringable::hasMacro('sirius'))->toBeFalse()
        ->and(Stringable::hasMacro('toInitials'))->toBeFalse()
        ->and(Collection::hasMacro('sirius'))->toBeFalse();
});

it('wraps Laravel values when enabled and preserves existing macros', function (): void {
    $provider = new SiriusServiceProvider(app());
    config(['sirius-utils.macros' => true]);

    try {
        $provider->boot();
        expect(str('Ada')->sirius())->toBeInstanceOf(SiriusString::class)
            ->and(str('Ada')->sirius()->value())->toBe('Ada')
            ->and(collect(['a' => 1])->sirius())->toBeInstanceOf(SiriusArray::class)
            ->and(collect(['a' => 1])->sirius()->value())->toBe(['a' => 1])
            ->and(collect([3 => null, 'a' => 1])->sirius()->sortKeysBy(['a', 3])->collect()->all())->toBe(['a' => 1, 3 => null]);

        expect(str('Ada Byron King')->toInitials())->toBeInstanceOf(Stringable::class)
            ->and(str('Ada Byron King')->toInitials()->toString())->toBe('AB')
            ->and(str('Ada Byron King')->toInitials(0)->toString())->toBe(sString('Ada Byron King')->toInitials(0)->value());

        Stringable::macro('toInitials', fn (): string => 'custom initials');
        Stringable::macro('sirius', fn (): string => 'custom string');
        Collection::macro('sirius', fn (): string => 'custom collection');

        $provider->boot();
        expect(str('Ada')->toInitials())->toBe('custom initials')
            ->and(str('Ada')->sirius())->toBe('custom string')
            ->and(collect()->sirius())->toBe('custom collection');
    } finally {
        Stringable::flushMacros();
        Collection::flushMacros();
    }
});
