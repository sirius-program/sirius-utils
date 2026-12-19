<?php

declare(strict_types=1);

use Sirius\Utils\Tests\TestCase;

// Enable Testbench's per-worker service manifest when Pest starts ParaTest directly.
if (isset($_SERVER['TEST_TOKEN'])) {
    $_SERVER['LARAVEL_PARALLEL_TESTING'] = '1';
}

pest()->extend(TestCase::class)->in('Feature');
