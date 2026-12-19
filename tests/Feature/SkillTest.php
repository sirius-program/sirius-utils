<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Blade;
use Symfony\Component\Process\Process;
use Symfony\Component\Yaml\Yaml;

it('ships matching metadata for a discoverable project skill', function (): void {
    $root = dirname(__DIR__, 2) . '/resources/boost/skills/sirius-utils-development';
    $markdown = file_get_contents($root . '/SKILL.md');
    $metadata = Yaml::parse(explode('---', $markdown, 3)[1]);
    $interface = Yaml::parseFile($root . '/agents/openai.yaml')['interface'];

    expect($metadata['name'])->toBe(basename($root))
        ->and($metadata['description'])->not->toBeEmpty()
        ->and($interface['display_name'])->toBe('Sirius Utils Development')
        ->and($interface['default_prompt'])->toContain('$' . $metadata['name'])
        ->and(substr_count($markdown, "\n"))->toBeLessThan(300)
        ->and(file_get_contents(dirname($root, 2) . '/guidelines/core.blade.php'))->toContain($metadata['name']);
});

it('checks drift without changing prose and regenerates only marked sections', function (): void {
    $root = sys_get_temp_dir() . '/utils-reference-' . bin2hex(random_bytes(8));
    $files = new Filesystem;
    $files->copyDirectory(dirname(__DIR__, 2) . '/resources/boost/skills/sirius-utils-development', $root);
    $path = $root . '/references/number.md';
    $command = static fn (string $mode): Process => new Process([PHP_BINARY, 'tools/skills.php', $mode, $root], dirname(__DIR__, 2));

    try {
        $expected = 'My notes' . "\n" . $files->get($path);
        $stale = str_replace('toCent()', 'missingCent()', $expected);
        $stale = substr($expected, 0, strpos($expected, '<!-- api:start -->')) . substr($stale, strpos($stale, '<!-- api:start -->'));
        $files->put($path, $stale);

        expect($command('check')->run())->toBe(1)
            ->and($files->get($path))->toBe($stale);

        $command('generate')->mustRun();
        $command('generate')->mustRun();

        expect($files->get($path))->toBe($expected);

        $command('check')->mustRun();

        foreach (['<!-- api:start -->' . $expected, str_replace('<!-- api:end -->', '', $expected)] as $broken) {
            $files->put($path, $broken);
            expect($command('generate')->run())->toBe(1)
                ->and($files->get($path))->toBe($broken);
        }

        $files->put($path, $expected);
        $files->delete($root . '/references/testing.md');

        expect($command('check')->run())->toBe(1);
    } finally {
        $files->deleteDirectory($root);
    }
});

it('executes the reference examples against known results', function (): void {
    app()->setLocale('en');
    $initials = sString('Ada Lovelace')->toInitials()->toString();

    expect($initials)->toBe('AL')
        ->and(Blade::render('{{ sString($name)->toInitials()->toString() }}', ['name' => 'Ada Lovelace']))->toBe($initials)
        ->and(sirius('12.50')->string()->asNumber()->toCent()->value())->toBe(1250)
        ->and(sNumber('1.005')->toCent()->value())->toBe(101)
        ->and(sNumber('2.50')->toCurrency('en_US', 'USD')->spell()->toString())->toBe('two dollars and fifty cents')
        ->and(sArray(['id' => 7, 4 => null, 'private' => true])->sortKeysBy([4, 'id'])->toString())->toBe('{"4":null,"id":7}')
        ->and(sDateTime('2024-02-29T23:45:12+07:00')->toCarbon()->utc()->format('H:i'))->toBe('16:45')
        ->and(sirius(['0', ' '])->setNullIfBlank(keepZero: true))->toBe(['0', null]);
});
