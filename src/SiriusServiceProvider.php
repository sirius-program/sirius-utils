<?php

declare(strict_types=1);

namespace Sirius\Utils;

use Illuminate\Support\ServiceProvider;

final class SiriusServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->replaceConfigRecursivelyFrom(__DIR__ . '/../config/sirius-utils.php', 'sirius-utils');
    }

    public function boot(): void
    {
        $root = dirname(__DIR__);
        $this->loadTranslationsFrom($root . '/lang', 'sirius-utils');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                $root . '/config/sirius-utils.php' => config_path('sirius-utils.php'),
            ], 'sirius-utils-config');

            $this->publishes([
                $root . '/lang' => lang_path('vendor/sirius-utils'),
            ], 'sirius-utils-lang');
        }
    }
}
