<?php

declare(strict_types=1);

use Symfony\Component\Process\Process;
use Symfony\Component\VarDumper\VarDumper;

it('dumps only metadata and keeps the same chain', function (): void {
    $value = sString('original-secret')->map(fn (): string => 'current-secret');
    $captured = null;
    $handler = VarDumper::setHandler(function ($data) use (&$captured): void {
        $captured = $data;
    });

    try {
        expect($value->dump())->toBe($value);
    } finally {
        VarDumper::setHandler($handler);
    }

    expect($captured)->toBe($value->__debugInfo())
        ->and($captured['type'])->toBe('string')
        ->and(json_encode($captured))->not->toContain('secret');
});

it('hides payloads in raw dumps and terminates dd in a child process', function (): void {
    $process = new Process([PHP_BINARY, '-r', <<<'PHP'
        require 'vendor/autoload.php';
        $value = sString('original-secret')->map(fn () => 'current-secret');
        dump($value);
        var_dump($value);
        sArray(['api_key' => 'credential-secret'])->dd();
        echo 'unreachable';
        PHP], dirname(__DIR__, 2));
    $process->run();

    expect($process->getExitCode())->toBe(1)
        ->and($process->getOutput())->toContain('SiriusArray', 'SiriusString')
        ->and($process->getOutput() . $process->getErrorOutput())->not->toContain('secret', 'unreachable');
});
