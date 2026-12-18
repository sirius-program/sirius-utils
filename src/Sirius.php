<?php

declare(strict_types=1);

namespace Sirius\Utils;

use Sirius\Utils\Support\SiriusArray;
use Sirius\Utils\Support\SiriusDateTime;
use Sirius\Utils\Support\SiriusNumber;
use Sirius\Utils\Support\SiriusString;

final class Sirius
{
    public static function string(mixed $data = ''): SiriusString
    {
        return SiriusString::make($data);
    }

    public static function number(mixed $data = 0): SiriusNumber
    {
        return SiriusNumber::make($data);
    }

    public static function dateTime(mixed $data = null): SiriusDateTime
    {
        return func_num_args() === 0 ? SiriusDateTime::now() : SiriusDateTime::make($data);
    }

    public static function array(mixed $data = []): SiriusArray
    {
        return SiriusArray::make($data);
    }
}
