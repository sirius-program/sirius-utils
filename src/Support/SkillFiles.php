<?php

declare(strict_types=1);

namespace Sirius\Utils\Support;

use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Throwable;

/** @internal */
final readonly class SkillFiles
{
    private string $root;

    public function __construct(private Filesystem $files, string $project)
    {
        $root = realpath($project);
        if (!$root || !is_dir($root)) {
            throw new RuntimeException('Expected an existing project directory.');
        }
        $this->root = str_replace('\\', '/', $root);
    }

    public function path(string $relative): string
    {
        clearstatcache(true);
        $cursor = $this->root;
        foreach (explode('/', $relative) as $part) {
            if (!preg_match('/^[a-z0-9_.-]+$/iD', $part) || str_ends_with($part, '.') || preg_match('/^(con|nul|prn|aux|com\d|lpt\d)(\.|$)/i', $part)) {
                throw new RuntimeException('Unsafe skill path.');
            }
            $cursor .= '/' . $part;
            $real = realpath($cursor);
            if (is_link($cursor) || ($real !== false && str_replace('\\', '/', $real) !== $cursor)) {
                throw new RuntimeException("Unsafe link or junction at $relative.");
            }
        }

        return $cursor;
    }

    public function read(string $relative): ?string
    {
        $path = $this->path($relative);
        if (!file_exists($path)) {
            return null;
        }
        if (!is_file($path)) {
            throw new RuntimeException("Expected a regular file at $relative.");
        }

        return $this->files->get($path);
    }

    /**
     * @param  array<string, array{before: ?string, after: ?string}>  $writes
     */
    public function commit(array $writes): void
    {
        $undo = [];
        $created = [];
        try {
            foreach ($writes as $relative => $change) {
                if ($this->read($relative) !== $change['before']) {
                    throw new RuntimeException("File changed during planning: $relative");
                }
                $path = $this->path($relative);
                $parent = dirname($path);
                while (!is_dir($parent)) {
                    if (file_exists($parent)) {
                        throw new RuntimeException("File obstructs directory: $parent");
                    }
                    $created[$parent] = true;
                    $parent = dirname($parent);
                }
                $this->files->ensureDirectoryExists(dirname($path));
                $undo[$relative] = $change['before'];
                $this->write($relative, $change['after']);
            }
        } catch (Throwable $error) {
            $failures = [];
            foreach (array_reverse($undo, true) as $relative => $original) {
                try {
                    if ($this->read($relative) !== $original) {
                        $this->write($relative, $original);
                    }
                } catch (Throwable) {
                    $failures[] = $relative;
                }
            }
            krsort($created);
            foreach (array_keys($created) as $directory) {
                if (is_dir($directory) && scandir($directory) === ['.', '..']) {
                    rmdir($directory);
                }
            }
            if ($failures !== []) {
                throw new RuntimeException('Rollback incomplete. Review ' . implode(', ', $failures), previous: $error);
            }

            throw $error;
        }
    }

    private function write(string $relative, ?string $content): void
    {
        $path = $this->path($relative);
        if ($content === null) {
            if (!$this->files->delete($path)) {
                throw new RuntimeException("Cannot remove $relative.");
            }

            return;
        }

        $this->files->replace($path, $content, 0644);
        if ($this->read($relative) !== $content) {
            throw new RuntimeException("Cannot write $relative.");
        }
    }
}
