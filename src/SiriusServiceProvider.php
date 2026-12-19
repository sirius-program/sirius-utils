<?php

declare(strict_types=1);

namespace Sirius\Utils;

use Illuminate\Support\Collection;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Stringable;
use Sirius\Utils\Commands\SkillCommand;
use Sirius\Utils\Support\SiriusArray;
use Sirius\Utils\Support\SiriusString;

final class SiriusServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Sirius::class);
        $this->replaceConfigRecursivelyFrom(__DIR__ . '/../config/sirius-utils.php', 'sirius-utils');
    }

    public function boot(): void
    {
        $root = dirname(__DIR__);
        $this->loadTranslationsFrom($root . '/lang', 'sirius-utils');

        if (config('sirius-utils.macros') === true) {
            if (!Stringable::hasMacro('sirius')) {
                Stringable::macro('sirius', function (): SiriusString {
                    return Sirius::string($this->toString());
                });
            }

            if (!Stringable::hasMacro('toInitials')) {
                Stringable::macro('toInitials', function (int $length = 2): Stringable {
                    return Sirius::string($this->toString())->toInitials($length)->toStr();
                });
            }

            if (!Collection::hasMacro('sirius')) {
                Collection::macro('sirius', function (): SiriusArray {
                    return Sirius::array($this->all());
                });
            }
        }

        if ($this->app->runningInConsole()) {
            foreach (['install', 'update', 'status', 'uninstall'] as $operation) {
                $key = 'sirius-utils:skills:' . $operation;
                $this->app->bind($key, static fn (): SkillCommand => new SkillCommand($operation));
                $this->commands([$key]);
            }

            $this->publishes([
                $root . '/config/sirius-utils.php' => config_path('sirius-utils.php'),
            ], 'sirius-utils-config');

            $this->publishes([
                $root . '/lang' => lang_path('vendor/sirius-utils'),
            ], 'sirius-utils-lang');
        }
    }
}
