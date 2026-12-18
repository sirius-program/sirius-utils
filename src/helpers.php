<?php

declare(strict_types=1);

use Sirius\Utils\Input;
use Sirius\Utils\Sirius;
use Sirius\Utils\Support\SiriusArray;
use Sirius\Utils\Support\SiriusDateTime;
use Sirius\Utils\Support\SiriusNumber;
use Sirius\Utils\Support\SiriusString;

if (!function_exists('sirius')) {
    function sirius(mixed $data = null): Input
    {
        return func_num_args() === 0 ? new Input : new Input($data);
    }
}

if (!function_exists('sString')) {
    function sString(mixed $data = ''): SiriusString
    {
        return Sirius::string($data);
    }
}

if (!function_exists('sNumber')) {
    function sNumber(mixed $data = 0): SiriusNumber
    {
        return Sirius::number($data);
    }
}

if (!function_exists('sDateTime')) {
    function sDateTime(mixed $data = null): SiriusDateTime
    {
        return func_num_args() === 0 ? Sirius::dateTime() : Sirius::dateTime($data);
    }
}

if (!function_exists('sArray')) {
    function sArray(mixed $data = []): SiriusArray
    {
        return Sirius::array($data);
    }
}
