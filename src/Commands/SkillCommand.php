<?php

declare(strict_types=1);

namespace Sirius\Utils\Commands;

use Illuminate\Console\Command;
use Sirius\Utils\Support\SkillInstaller;
use Throwable;

use function Laravel\Prompts\multiselect;

/** @internal */
final class SkillCommand extends Command
{
    public function __construct(private readonly string $operation)
    {
        $this->signature = "sirius-utils:skills:$operation
            {--agent=* : Target codex or claude-code. Repeat to select both}
            {--all : Select every supported agent}
            {--dry-run : Preview changes without writing}
            {--force : Back up and replace locally modified managed files}";
        $verb = $operation === 'status' ? 'Inspect' : ucfirst($operation);
        $this->description = $verb . ' the project-local Sirius Utils agent skill';
        parent::__construct();
    }

    public function handle(SkillInstaller $installer): int
    {
        try {
            $agents = $this->option('agent');
            if (!is_array($agents) || ($agents !== [] && $this->option('all'))) {
                $this->error('Choose --agent or --all, not both.');

                return self::FAILURE;
            }

            $options = ['codex' => 'Codex', 'claude-code' => 'Claude Code'];
            if ($this->option('all') || ($agents === [] && $this->operation === 'status')) {
                $agents = array_keys($options);
            } elseif ($agents === [] && $this->input->isInteractive()) {
                $agents = multiselect('Select agents', $options, default: $installer->detected());
            }

            if ($agents === []) {
                $this->error('No selection. Use --agent=codex, --agent=claude-code or --all.');

                return self::FAILURE;
            }
            $targets = [];
            foreach ($agents as $agent) {
                if (!is_string($agent) || !isset($options[$agent])) {
                    $this->error('Unknown agent. Choose codex or claude-code.');

                    return self::FAILURE;
                }
                $targets[] = $agent;
            }

            if (is_file(base_path('boost.json')) || class_exists('Laravel\\Boost\\BoostServiceProvider')) {
                $this->line('Laravel Boost detected. Prefer php artisan boost:install or boost:update.');
            }

            $installer->run($this->operation, $targets, (bool) $this->option('dry-run'), (bool) $this->option('force'), $this->line(...));

            return self::SUCCESS;
        } catch (Throwable $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
    }
}
