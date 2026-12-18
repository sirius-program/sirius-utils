<?php

declare(strict_types=1);

namespace Sirius\Utils\Support;

/** @internal Distinguishes an omitted data argument from an explicit null when using named flags. */
enum InputSource
{
    case Bound;
}
