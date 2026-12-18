<?php

declare(strict_types=1);

namespace Sirius\Utils\Facades;

use Illuminate\Support\Facades\Facade;
use Sirius\Utils\Sirius as Factory;

/** @mixin Factory */
final class Sirius extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return Factory::class;
    }
}
