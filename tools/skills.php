<?php

declare(strict_types=1);

use Illuminate\Config\Repository;
use Illuminate\Foundation\Application;
use Illuminate\Support\Collection;
use Illuminate\Support\Stringable;
use Sirius\Utils\Input;
use Sirius\Utils\Sirius;
use Sirius\Utils\SiriusServiceProvider;
use Sirius\Utils\Support\SiriusArray;
use Sirius\Utils\Support\SiriusDateTime;
use Sirius\Utils\Support\SiriusNumber;
use Sirius\Utils\Support\SiriusString;
use Sirius\Utils\Support\Value;
use Symfony\Component\Yaml\Yaml;

require dirname(__DIR__) . '/vendor/autoload.php';

function signature(ReflectionFunctionAbstract $method, string $prefix = ''): string
{
    $parameters = [];
    foreach ($method->getParameters() as $parameter) {
        $text = $parameter->getType() . ' $' . $parameter->name;
        if ($parameter->isDefaultValueAvailable()) {
            $value = $parameter->getDefaultValue();
            $text .= ' = ' . match (true) {
                $parameter->isDefaultValueConstant() => $parameter->getDefaultValueConstantName(),
                $value === null                      => 'null',
                $value === []                        => '[]',
                default                              => var_export($value, true),
            };
        }
        $parameters[] = $text;
    }

    $type = (string) $method->getReturnType();
    if ($method instanceof ReflectionMethod && $type === $method->getDeclaringClass()->name) {
        $type = 'self';
    }

    $name = $method instanceof ReflectionFunction && $method->isClosure() ? '' : $method->name;

    return $prefix . $name . '(' . implode(', ', $parameters) . '): ' . $type;
}

function inventory(): array
{
    // Only the documented wrapper classes, bound inputs and facade target are consumer APIs.
    // Constructors, provider hooks, exception internals and @internal services are excluded.
    $classes = [
        'getting-started' => [Value::class, Input::class, Sirius::class],
        'string'          => [SiriusString::class],
        'array'           => [SiriusArray::class],
        'number'          => [SiriusNumber::class],
        'date-time'       => [SiriusDateTime::class],
    ];

    $api = [];
    foreach (get_defined_functions()['user'] as $function) {
        $reflection = new ReflectionFunction($function);
        if ($reflection->getFileName() === realpath(dirname(__DIR__) . '/src/helpers.php')) {
            $api['getting-started'][] = signature($reflection);
        }
    }

    foreach ($classes as $section => $types) {
        foreach ($types as $type) {
            foreach ((new ReflectionClass($type))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->isConstructor() || $method->getDeclaringClass()->name !== $type) {
                    continue;
                }

                $target = $type === Sirius::class && !in_array($method->name, ['array', 'number', 'string', 'dateTime'], true)
                    ? 'utilities' : $section;
                $api[$target][] = signature($method, class_basename($type) . ($method->isStatic() ? '::' : '->'));
            }
        }
    }

    $app = new Application(dirname(__DIR__));
    $app->instance('config', new Repository(['sirius-utils' => ['macros' => true]]));
    (new SiriusServiceProvider($app))->boot();
    foreach ([Collection::class, Stringable::class] as $type) {
        foreach ((new ReflectionProperty($type, 'macros'))->getValue() as $name => $macro) {
            if ($macro instanceof Closure && (new ReflectionFunction($macro))->getFileName() === (new ReflectionClass(SiriusServiceProvider::class))->getFileName()) {
                $api['configuration'][] = signature(new ReflectionFunction($macro), $type . '->' . $name);
            }
        }
    }

    return $api;
}

function validateBundle(string $root): void
{
    $main = file_get_contents($root . '/SKILL.md');
    if (!preg_match('/\A---\R(.+?)\R---\R/s', $main, $parts) || substr_count($main, "\n") >= 300) {
        throw new RuntimeException('Check SKILL.md frontmatter and length.');
    }

    $metadata = Yaml::parse($parts[1]);
    $interface = Yaml::parseFile($root . '/agents/openai.yaml')['interface'] ?? [];
    if (($metadata['name'] ?? null) !== 'sirius-utils-development' || !is_string($metadata['description'] ?? null)
        || trim($metadata['description']) === '' || ($interface['display_name'] ?? null) !== 'Sirius Utils Development'
        || empty($interface['short_description']) || !str_contains($interface['default_prompt'] ?? '', '$' . $metadata['name'])) {
        throw new RuntimeException('Invalid skill metadata. Check SKILL.md and agents/openai.yaml.');
    }

    foreach (['getting-started', 'string', 'number', 'date-time', 'array', 'utilities', 'configuration', 'exceptions', 'testing', 'best-practices', 'migration'] as $name) {
        $relative = "references/$name.md";
        if (!str_contains($main, "($relative)") || !is_file("$root/$relative") || !trim(file_get_contents("$root/$relative"))) {
            throw new RuntimeException("Missing or unlinked reference $relative.");
        }
    }

    foreach ([$root . '/SKILL.md', ...glob($root . '/references/*.md')] as $file) {
        preg_match_all('/\]\(([^)]+)\)/', file_get_contents($file), $links);
        foreach ($links[1] as $link) {
            if (str_starts_with($link, 'https://')) {
                continue;
            }

            $target = realpath(dirname($file) . '/' . $link);
            if (!$target || !is_file($target) || !str_starts_with($target, realpath($root) . DIRECTORY_SEPARATOR)) {
                throw new RuntimeException("Broken reference in $file to $link.");
            }
        }
    }

    $cases = json_decode(file_get_contents(dirname(__DIR__) . '/tests/Fixtures/skill-prompts.json'), true, flags: JSON_THROW_ON_ERROR);
    $kinds = ['positive', 'negative', 'ambiguous'];
    foreach ($cases as $case) {
        if (!in_array($case['kind'] ?? null, $kinds, true) || empty($case['prompt']) || empty($case['expected'])) {
            throw new RuntimeException('Each prompt needs a kind, prompt and expected behavior.');
        }
    }

    if (array_diff($kinds, array_column($cases, 'kind'))) {
        throw new RuntimeException('Missing positive, negative or ambiguous skill prompts.');
    }
}

try {
    $mode = $argv[1] ?? 'check';
    $root = $argv[2] ?? dirname(__DIR__) . '/resources/boost/skills/sirius-utils-development';
    validateBundle($root);

    $changes = [];
    foreach (inventory() as $name => $methods) {
        $path = "$root/references/$name.md";
        $text = file_get_contents($path);
        $start = '<!-- api:start -->';
        $end = '<!-- api:end -->';

        if (substr_count($text, $start) !== 1 || substr_count($text, $end) !== 1 || strpos($text, $start) >= strpos($text, $end)) {
            throw new RuntimeException("Expected one ordered API marker pair in $path.");
        }

        sort($methods, SORT_STRING);
        $eol = str_contains($text, "\r\n") ? "\r\n" : "\n";
        $code = implode($eol, ['', '', '~~~text', ...$methods, '~~~', '', '']);
        $offset = strpos($text, $start) + strlen($start);
        $updated = substr_replace($text, $code, $offset, strpos($text, $end) - $offset);

        if ($updated !== $text) {
            $changes[$path] = $updated;
        }
    }

    if ($changes && $mode !== 'generate') {
        throw new RuntimeException("Run composer skills:generate to refresh\n" . implode("\n", array_keys($changes)));
    }

    foreach ($changes as $path => $updated) {
        if (file_put_contents($path, $updated) !== strlen($updated)) {
            throw new RuntimeException("Could not update $path.");
        }
    }

    echo "Skill checks passed.\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
