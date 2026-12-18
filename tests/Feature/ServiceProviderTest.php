<?php

declare(strict_types=1);

use Illuminate\Support\ServiceProvider;
use Sirius\Utils\SiriusServiceProvider;

it('boots with no external credentials or phone dependency required', function (): void {
    expect(app()->getProvider(SiriusServiceProvider::class))->toBeInstanceOf(SiriusServiceProvider::class)
        ->and(config('sirius-utils.country_code'))->toBe('ID')
        ->and(config('sirius-utils.currency_locale'))->toBeNull()
        ->and(config('sirius-utils.currency'))->toBeNull()
        ->and(config('sirius-utils.macros'))->toBeFalse()
        ->and(config('sirius-utils.countries.enabled'))->toBeTrue()
        ->and(config('sirius-utils.countries.ttl'))->toBeNull();
});

it('preserves nested application overrides and fills missing settings', function (): void {
    config(['sirius-utils' => ['country_code' => 'SG', 'countries' => ['ttl' => 120]]]);
    (new SiriusServiceProvider(app()))->register();

    expect(config('sirius-utils.country_code'))->toBe('SG')
        ->and(config('sirius-utils.countries.ttl'))->toBe(120)
        ->and(config('sirius-utils.countries.enabled'))->toBeTrue();
});

it('registers publishable configuration and translations', function (): void {
    $root = dirname(__DIR__, 2);
    expect(ServiceProvider::pathsToPublish(SiriusServiceProvider::class, 'sirius-utils-config'))
        ->toBe([$root . '/config/sirius-utils.php' => config_path('sirius-utils.php')])
        ->and(ServiceProvider::pathsToPublish(SiriusServiceProvider::class, 'sirius-utils-lang'))
        ->toBe([$root . '/lang' => lang_path('vendor/sirius-utils')])
        ->and(trans('sirius-utils::messages.invalid_input', [], 'en'))->toBe('Invalid input.')
        ->and(trans('sirius-utils::messages.invalid_input', [], 'id'))->toBe('Input tidak valid.');
});
