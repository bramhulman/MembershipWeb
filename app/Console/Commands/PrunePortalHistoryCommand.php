<?php

namespace App\Console\Commands;

use App\Support\PortalSchemaManager;
use Illuminate\Console\Command;

class PrunePortalHistoryCommand extends Command
{
    protected $signature = 'portal:prune-history
        {--error-days=30 : Delete error logs older than N days}
        {--audit-days=90 : Delete audit logs older than N days}
        {--log-days=14 : Delete rotated Laravel log files older than N days}
        {--max-error-rows=5000 : Maximum error log rows to retain}
        {--max-audit-rows=20000 : Maximum audit log rows to retain}';

    protected $description = 'Automatically prune old error logs, audit logs, Laravel log files, and expired session files';

    public function handle(): int
    {
        $stats = PortalSchemaManager::pruneHistory(
            (int) $this->option('error-days'),
            (int) $this->option('audit-days'),
            (int) $this->option('log-days'),
            (int) $this->option('max-error-rows'),
            (int) $this->option('max-audit-rows'),
        );

        $this->info("Prune completed: error_logs_deleted={$stats['error_deleted']}, audit_logs_deleted={$stats['audit_deleted']}, files_cleaned={$stats['files_deleted']}");
        return self::SUCCESS;
    }
}
