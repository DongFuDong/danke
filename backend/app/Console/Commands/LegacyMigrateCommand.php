<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\LegacyMigration\Application\Services\LegacyMigrationService;
use Illuminate\Console\Command;

class LegacyMigrateCommand extends Command
{
    protected $signature = 'legacy:migrate
        {action : bootstrap|domain|all}
        {domain? : Required when action=domain}
        {--batch-no= : Reuse or force one migration batch number}
        {--batch-size=500 : Chunk size for large legacy tables}
        {--resume-from-domain= : When action=all, skip until this domain}
        {--source-schema=legacy_super_eggshell : Source schema label for audit summary only}
        {--target-schema=supereggshell_new : Target schema label for audit summary only}
        {--strict-fk-check : Reserved strict foreign-key mode flag}
        {--json : Output JSON}';

    protected $description = 'Bootstrap, run one domain, or run all legacy super_eggshell migration domains.';

    public function handle(LegacyMigrationService $service): int
    {
        $action = (string) $this->argument('action');
        $domain = $this->argument('domain');
        $options = [
            'batch_no' => $this->option('batch-no'),
            'batch_size' => (int) $this->option('batch-size'),
            'resume_from_domain' => $this->option('resume-from-domain'),
            'source_schema' => $this->option('source-schema'),
            'target_schema' => $this->option('target-schema'),
            'strict_fk_check' => (bool) $this->option('strict-fk-check'),
        ];

        $result = match ($action) {
            'bootstrap' => $service->bootstrap($options),
            'domain' => $service->migrateDomain((string) $domain, $options),
            'all' => $service->migrateAll($options),
            default => throw new \InvalidArgumentException('Unsupported legacy:migrate action.'),
        };

        if ((bool) $this->option('json')) {
            $this->line(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $this->info('Legacy migration command finished.');
        $this->line(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return self::SUCCESS;
    }
}
