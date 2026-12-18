<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Illuminate\Support\Stringable;
use Sirius\Utils\SiriusServiceProvider;
use Sirius\Utils\Support\SiriusArray;
use Sirius\Utils\Support\SiriusString;

it('does not install macros by default', function (): void {
    expect(Stringable::hasMacro('sirius'))->toBeFalse()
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
            ->and(collect(['a' => 1])->sirius()->value())->toBe(['a' => 1]);

        Stringable::macro('sirius', fn (): string => 'custom string');
        Collection::macro('sirius', fn (): string => 'custom collection');
        $provider->boot();
        expect(str('Ada')->sirius())->toBe('custom string')
            ->and(collect()->sirius())->toBe('custom collection');
    } finally {
        Stringable::flushMacros();
        Collection::flushMacros();
    }
});
