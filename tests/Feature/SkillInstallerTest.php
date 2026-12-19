<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Sirius\Utils\Support\SkillInstaller;

beforeEach(function (): void {
    $this->root = sys_get_temp_dir() . '/sirius-install-' . bin2hex(random_bytes(8));
    $this->files = new Filesystem;
    $this->files->ensureDirectoryExists($this->root);
    $this->codex = $this->root . '/.agents/skills/sirius-utils-development';
    $this->claude = $this->root . '/.claude/skills/sirius-utils-development';
    $this->manifest = $this->codex . '/.sirius-utils.json';

    app()->instance(SkillInstaller::class, new SkillInstaller($this->files, $this->root));
});

afterEach(function (): void {
    $this->files->deleteDirectory($this->root);
});

it('previews both agents without writes and installs an idempotent bundle', function (): void {
    $this->artisan('sirius-utils:skills:install --all --dry-run')->expectsOutputToContain('create')->assertSuccessful();
    expect(scandir($this->root))->toBe(['.', '..']);
    $this->artisan('sirius-utils:skills:install --agent=codex --agent=claude-code')->assertSuccessful();

    foreach ([$this->codex, $this->claude] as $dir) {
        expect(file_get_contents($dir . '/SKILL.md'))->toBe(file_get_contents(dirname(__DIR__, 2) . '/resources/boost/skills/sirius-utils-development/SKILL.md'))
            ->and($dir . '/agents/openai.yaml')->toBeFile()
            ->and(glob($dir . '/references/*.md'))->toHaveCount(11);
    }

    touch($this->manifest, 1000);
    $this->artisan('sirius-utils:skills:install --all')->expectsOutputToContain('unchanged')->assertSuccessful();
    expect(filemtime($this->manifest))->toBe(1000);
});

it('rejects ambiguous or unsupported selections', function (string $flags): void {
    $this->artisan('sirius-utils:skills:install ' . $flags)->assertFailed();
    expect(scandir($this->root))->toBe(['.', '..']);
})->with(['--agent=unknown', '--agent=codex --all', '--no-interaction']);

it('honors interactive selection and cancellation', function (): void {
    $this->artisan('sirius-utils:skills:install')->expectsQuestion('Select agents', [])->assertFailed();
    expect(scandir($this->root))->toBe(['.', '..']);

    $this->artisan('sirius-utils:skills:install')->expectsQuestion('Select agents', ['codex'])->assertSuccessful();
    expect($this->manifest)->toBeFile()->and(is_dir($this->claude))->toBeFalse();
});

it('leaves Boost and unmanaged destinations intact even with force', function (): void {
    file_put_contents($this->root . '/boost.json', json_encode(['agents' => ['codex'], 'skills' => ['sirius-utils-development']]));
    $this->artisan('sirius-utils:skills:install --all --force')->expectsOutputToContain('Boost')->assertFailed();
    expect(is_dir($this->codex))->toBeFalse()->and(is_dir($this->claude))->toBeFalse();

    $this->files->ensureDirectoryExists($this->claude);
    file_put_contents($this->claude . '/SKILL.md', 'user-owned');
    $this->artisan('sirius-utils:skills:install --agent=claude-code --force')->assertFailed();
    expect(file_get_contents($this->claude . '/SKILL.md'))->toBe('user-owned');
});

it('prevents unsafe paths and damaged manifests', function (string $contents): void {
    $this->files->ensureDirectoryExists($this->codex);
    file_put_contents($this->manifest, $contents);
    $this->artisan('sirius-utils:skills:install --agent=codex --force')->assertFailed();
    expect(file_get_contents($this->manifest))->toBe($contents);
})->with(['{', '{}', json_encode(['owner' => 'sirius/utils', 'files' => ['../escape.md' => str_repeat('a', 64)]])]);

it('rejects a linked agent directory', function (): void {
    $target = $this->root . '/other';
    $link = $this->root . '/.agents';
    mkdir($target);
    $this->files->link($target, $link);

    try {
        $this->artisan('sirius-utils:skills:install --agent=codex')->assertFailed();
        expect(scandir($target))->toBe(['.', '..']);
    } finally {
        if (PHP_OS_FAMILY === 'Windows') {
            rmdir($link);
        } else {
            unlink($link);
        }
    }
});

it('inspects manual copies without claiming them and supports independent Boost layouts', function (): void {
    $this->artisan('sirius-utils:skills:status')->expectsOutputToContain('codex absent')->assertSuccessful();
    expect(scandir($this->root))->toBe(['.', '..']);

    $this->files->copyDirectory(dirname(__DIR__, 2) . '/resources/boost/skills/sirius-utils-development', $this->codex);
    $this->artisan('sirius-utils:skills:status')->expectsOutputToContain('codex unmanaged')->assertSuccessful();
    $this->artisan('sirius-utils:skills:install --agent=codex --force')->assertFailed();

    file_put_contents($this->root . '/boost.json', '{"agents":["codex"],"skills":["sirius-utils-development"]}');
    $this->artisan('sirius-utils:skills:install --agent=claude-code --no-interaction')->assertSuccessful();
    $this->artisan('sirius-utils:skills:status')->expectsOutputToContain('codex Boost-managed')->expectsOutputToContain('current .claude')->assertSuccessful();
    $this->artisan('sirius-utils:skills:uninstall --agent=codex --force')->assertFailed();

    expect($this->codex . '/SKILL.md')->toBeFile()->and(file_exists($this->manifest))->toBeFalse()
        ->and(app(SkillInstaller::class)->detected())->toBe(['codex', 'claude-code']);
});

it('repairs missing files and refreshes an older bundle without retaining retired files', function (): void {
    $this->artisan('sirius-utils:skills:update --agent=codex')->assertFailed();
    $this->artisan('sirius-utils:skills:install --agent=codex')->assertSuccessful();

    $data = json_decode(file_get_contents($this->manifest), true);
    $original = file_get_contents($this->codex . '/SKILL.md');
    foreach (['SKILL.md', 'references/obsolete.md'] as $name) {
        file_put_contents($this->codex . '/' . $name, 'old');
        $data['files'][$name] = hash('sha256', 'old');
    }

    unlink($this->codex . '/agents/openai.yaml');
    unset($data['files']['agents/openai.yaml']);

    $missing = array_keys($data['files'])[1];
    unlink($this->codex . '/' . $missing);

    $data['checksum'] = hash('sha256', json_encode($data['files'], JSON_THROW_ON_ERROR));
    file_put_contents($this->manifest, json_encode($data));

    $this->artisan('sirius-utils:skills:status --agent=codex')->expectsOutputToContain('outdated')->expectsOutputToContain('missing')->assertSuccessful();
    $this->artisan('sirius-utils:skills:update --agent=codex --dry-run')->expectsOutputToContain('remove')->assertSuccessful();

    expect(file_get_contents($this->codex . '/SKILL.md'))->toBe('old');

    $this->artisan('sirius-utils:skills:update --agent=codex')->assertSuccessful();

    expect(file_get_contents($this->codex . '/SKILL.md'))->toBe($original)
        ->and($this->codex . '/agents/openai.yaml')->toBeFile()->and($this->codex . '/' . $missing)->toBeFile()
        ->and(file_exists($this->codex . '/references/obsolete.md'))->toBeFalse();
});

it('protects edits and unrelated files across update and uninstall', function (): void {
    $this->artisan('sirius-utils:skills:install --all')->assertSuccessful();
    $path = $this->codex . '/SKILL.md';

    file_put_contents($this->codex . '/notes.md', 'mine');

    foreach (['update', 'uninstall'] as $operation) {
        file_put_contents($path, $operation);
        $command = "sirius-utils:skills:$operation --agent=codex";

        $this->artisan('sirius-utils:skills:status')->expectsOutputToContain('modified')->assertSuccessful();
        $this->artisan($command)->expectsOutputToContain('conflict')->assertFailed();

        $copies = $this->root . '/.sirius-utils-backups/*/codex/SKILL.md';
        $before = glob($copies);

        $this->artisan($command . ' --dry-run --force')->expectsOutputToContain('backup')->assertSuccessful();
        expect(file_get_contents($path))->toBe($operation)->and(glob($copies))->toBe($before);

        $this->artisan($command . ' --force')->assertSuccessful();
        expect(array_map(file_get_contents(...), glob($copies)))->toContain($operation);
    }

    $this->artisan('sirius-utils:skills:uninstall --agent=codex')->assertSuccessful();
    expect(file_exists($path))->toBeFalse()->and(file_exists($this->manifest))->toBeFalse()
        ->and($this->codex . '/notes.md')->toBeFile()->and($this->claude . '/SKILL.md')->toBeFile();

    $this->artisan('sirius-utils:skills:uninstall --all')->assertSuccessful();
    expect(is_dir($this->claude))->toBeFalse()->and(glob($copies))->toHaveCount(2);
});

it('rejects altered manifest checksums and paths even when forced', function (string $field): void {
    $this->artisan('sirius-utils:skills:install --agent=codex')->assertSuccessful();
    $data = json_decode(file_get_contents($this->manifest), true);
    $data['files'][$field] = str_repeat('0', 64);

    file_put_contents($this->manifest, json_encode($data));
    $this->artisan('sirius-utils:skills:uninstall --agent=codex --force')->assertFailed();
    expect($this->codex . '/SKILL.md')->toBeFile();
})->with(['SKILL.md', '../outside.md']);

it('restores the previous manifest and files on a second-agent write failure', function (): void {
    $this->artisan('sirius-utils:skills:install --agent=codex')->assertSuccessful();

    $old = file_get_contents($this->manifest) . "\n";
    file_put_contents($this->manifest, $old);
    file_put_contents($this->codex . '/SKILL.md', 'edited');

    $fault = new class extends Filesystem
    {
        public function replace($path, $content, $mode = null): void
        {
            if (str_contains($path, '.claude/skills/') && str_ends_with($path, 'openai.yaml')) {
                throw new RuntimeException('Simulated interruption');
            }
            parent::replace($path, $content, $mode);
        }
    };

    app()->instance(SkillInstaller::class, new SkillInstaller($fault, $this->root));
    $this->artisan('sirius-utils:skills:install --all --force')->expectsOutputToContain('Simulated interruption')->assertFailed();

    expect(file_get_contents($this->manifest))->toBe($old)
        ->and(file_get_contents($this->codex . '/SKILL.md'))->toBe('edited')
        ->and(scandir($this->root))->toBe(['.', '..', '.agents']);
});
