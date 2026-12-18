<?php

declare(strict_types=1);

use libphonenumber\PhoneNumberUtil;

return [
    'parameters' => [
        'scanFiles' => class_exists(PhoneNumberUtil::class) ? [] : [__DIR__ . '/libphonenumber.stub'],
    ],
];
