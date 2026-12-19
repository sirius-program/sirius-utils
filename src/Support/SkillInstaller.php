<?php

declare(strict_types=1);

namespace Sirius\Utils\Support;

use Illuminate\Filesystem\Filesystem;
use RuntimeException;

/** @internal */
final readonly class SkillInstaller
{
    public const string NAME = 'sirius-utils-development';

    public const array AGENTS = ['codex' => '.agents', 'claude-code' => '.claude'];

    private const string MANIFEST = '.sirius-utils.json';

    private SkillFiles $storage;

    public function __construct(private Filesystem $files, ?string $project = null)
    {
        $this->storage = new SkillFiles($files, $project ?? base_path());
    }

    /** @return list<string> */
    public function detected(): array
    {
        return array_keys(array_filter(self::AGENTS, fn (string $dir): bool => is_dir($this->storage->path($dir))));
    }

    /** @return array<string, string> */
    private function bundle(): array
    {
        $source = dirname(__DIR__, 2) . '/resources/boost/skills/' . self::NAME;
        $files = [];
        foreach ($this->files->allFiles($source) as $file) {
            $name = str_replace('\\', '/', $file->getRelativePathname());
            $this->validateName($name);
            if ($file->isLink()) {
                throw new RuntimeException('Unexpected link in the skill bundle.');
            }
            $files[$name] = $file->getContents();
        }
        if (!isset($files['SKILL.md'], $files['agents/openai.yaml'])) {
            throw new RuntimeException('Incomplete skill bundle. Reinstall sirius/utils.');
        }
        ksort($files);

        return $files;
    }

    private function validateName(string $name): void
    {
        if (!preg_match('~^(SKILL\.md|agents/openai\.yaml|references/[a-z0-9-]+\.md)$~D', $name)) {
            throw new RuntimeException('Unsafe skill manifest path.');
        }
    }

    /** @return array<string, string> */
    private function managed(?string $json, string $agent): array
    {
        if ($json === null) {
            return [];
        }
        $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($data) || ($data['owner'] ?? null) !== 'sirius/utils' || ($data['agent'] ?? null) !== $agent
            || !is_array($data['files'] ?? null) || !isset($data['files']['SKILL.md'])) {
            throw new RuntimeException('Invalid ownership manifest. Restore the original before continuing.');
        }

        $hashes = [];
        foreach ($data['files'] as $name => $hash) {
            if (!is_string($name) || !is_string($hash) || !preg_match('/^[a-f0-9]{64}$/D', $hash)) {
                throw new RuntimeException('Invalid skill checksum or path.');
            }
            $this->validateName($name);
            $hashes[$name] = $hash;
        }
        if (($data['checksum'] ?? null) !== $this->checksum($hashes)) {
            throw new RuntimeException('Ownership manifest checksum mismatch.');
        }

        return $hashes;
    }

    /** @param array<string,string> $hashes */
    private function checksum(array $hashes): string
    {
        return hash('sha256', json_encode($hashes, JSON_THROW_ON_ERROR));
    }

    private function boostOwns(string $agent): bool
    {
        $data = json_decode($this->storage->read('boost.json') ?? '{}', true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($data) || !is_array($data['agents'] ?? []) || !is_array($data['skills'] ?? [])) {
            throw new RuntimeException('Invalid boost.json. Check agent and skill selections.');
        }

        return in_array(self::NAME, $data['skills'] ?? [], true)
            && (in_array(str_replace('-', '_', $agent), $data['agents'] ?? [], true) || in_array($agent, $data['agents'] ?? [], true));
    }

    /**
     * @param  list<string>  $agents
     * @param  callable(string):void  $report
     */
    public function run(string $operation, array $agents, bool $preview, bool $force, callable $report): void
    {
        if (!in_array($operation, ['install', 'update', 'uninstall', 'status'], true)) {
            throw new RuntimeException('Unsupported skill operation.');
        }
        $bundle = $this->bundle();
        $hashes = array_map(static fn (string $text): string => hash('sha256', $text), $bundle);
        $backup = '.sirius-utils-backups/' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(5));
        $writes = [];
        $blocked = false;
        $cleanup = [];
        $status = $operation === 'status';
        $remove = $operation === 'uninstall';

        foreach (array_unique($agents) as $agent) {
            $base = (self::AGENTS[$agent] ?? throw new RuntimeException('Unsupported agent.')) . '/skills/' . self::NAME;
            if ($this->boostOwns($agent)) {
                $report("$agent Boost-managed. Use php artisan boost:update.");
                $blocked = true;

                continue;
            }
            $manifest = $base . '/' . self::MANIFEST;
            $previous = $this->storage->read($manifest);
            $managed = $this->managed($previous, $agent);
            if ($previous === null && ($remove || $operation === 'update')) {
                $report("$agent No standalone installation. Nothing changed.");
                $blocked = $blocked || !$remove;

                continue;
            }

            $report("$agent " . ($previous !== null ? 'installer-owned' : (is_dir($this->storage->path($base)) ? 'unmanaged' : 'absent')));
            $names = $remove ? array_keys($managed) : array_unique([...array_keys($bundle), ...array_keys($managed)]);
            foreach ($names as $name) {
                $path = "$base/$name";
                $before = $this->storage->read($path);
                $after = $remove ? null : ($bundle[$name] ?? null);
                $hash = $before === null ? null : hash('sha256', $before);
                $unowned = $before !== null && !isset($managed[$name]);
                $modified = $before !== null && !$unowned && $hash !== $managed[$name];
                $state = match (true) {
                    $unowned                           => 'unmanaged',
                    $modified                          => 'modified',
                    $before === null                   => isset($managed[$name]) ? 'missing' : 'absent',
                    $hash !== ($hashes[$name] ?? null) => 'outdated',
                    default                            => 'current',
                };
                if ($status) {
                    $report("$state $path");

                    continue;
                }
                if ($unowned || ($modified && !$force)) {
                    $report("conflict ($state) $path");
                    $blocked = true;

                    continue;
                }
                if ($modified) {
                    $copy = "$backup/$agent/$name";
                    $report("backup $copy");
                    $writes[$copy] = ['before' => null, 'after' => $before];
                }
                if ($before === $after) {
                    $report("unchanged $path");

                    continue;
                }
                $action = $after === null ? 'remove' : ($before === null ? 'create' : 'update');
                $report("$action $path");
                $writes[$path] = ['before' => $before, 'after' => $after];
            }

            $next = $remove ? null : json_encode([
                'owner' => 'sirius/utils', 'agent' => $agent, 'files' => $hashes, 'checksum' => $this->checksum($hashes),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
            if ($previous !== $next) {
                $report(($remove ? 'remove' : ($previous === null ? 'create' : 'update')) . " $manifest");
                $writes[$manifest] = ['before' => $previous, 'after' => $next];
            }
            if ($remove) {
                $cleanup[] = $base;
            }
        }

        if ($status) {
            return;
        }
        if ($blocked) {
            throw new RuntimeException('No changes applied. Review conflicts or select an independent destination.');
        }
        if ($preview) {
            return;
        }

        $this->storage->commit($writes);
        foreach ($cleanup as $dir) {
            foreach (['/agents', '/references', ''] as $suffix) {
                $path = $this->storage->path($dir . $suffix);
                if (is_dir($path) && scandir($path) === ['.', '..']) {
                    rmdir($path);
                }
            }
        }
    }
}
