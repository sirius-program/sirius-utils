<?php

declare(strict_types=1);

namespace Sirius\Utils\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Sirius\Utils\SiriusServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [SiriusServiceProvider::class];
    }
}
