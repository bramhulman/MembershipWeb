<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PortalSchemaManager
{
    public static function ensureReadyOnce(): void
    {
        Cache::remember('portal_schema_ready_v5', 3600, function () {
            self::syncSchema();
            return true;
        });

        // Fallback auto-prune once every 24h even if cron/scheduler is not configured
        Cache::remember('portal_auto_prune_v1', 86400, function () {
            self::pruneHistory();
            return true;
        });
    }

    public static function pruneHistory(
        int $errorDays = 30,
        int $auditDays = 90,
        int $logDays = 14,
        int $maxErrorRows = 5000,
        int $maxAuditRows = 20000
    ): array {
        $errorDeleted = 0;
        $auditDeleted = 0;
        $filesDeleted = 0;

        try {
            if (Schema::hasTable('cld_portal_error_log')) {
                $errorDeleted += DB::table('cld_portal_error_log')
                    ->where('created_at', '<', now()->subDays($errorDays))
                    ->delete();

                $errCount = DB::table('cld_portal_error_log')->count();
                if ($errCount > $maxErrorRows) {
                    $cutoffId = DB::table('cld_portal_error_log')->orderByDesc('id')->offset($maxErrorRows)->value('id');
                    if ($cutoffId) {
                        $errorDeleted += DB::table('cld_portal_error_log')->where('id', '<=', $cutoffId)->delete();
                    }
                }
            }

            if (Schema::hasTable('cld_portal_audit')) {
                $auditDeleted += DB::table('cld_portal_audit')
                    ->where('created_at', '<', now()->subDays($auditDays))
                    ->delete();

                $auditCount = DB::table('cld_portal_audit')->count();
                if ($auditCount > $maxAuditRows) {
                    $cutoffId = DB::table('cld_portal_audit')->orderByDesc('id')->offset($maxAuditRows)->value('id');
                    if ($cutoffId) {
                        $auditDeleted += DB::table('cld_portal_audit')->where('id', '<=', $cutoffId)->delete();
                    }
                }
            }
        } catch (\Throwable) {
            // Keep pruning non-blocking
        }

        // Clean rotated/oversized Laravel log files (> logDays or > 20MB)
        $logCutoff = time() - ($logDays * 86400);
        foreach (glob(storage_path('logs/*.log')) ?: [] as $file) {
            $mtime = @filemtime($file) ?: time();
            $size  = @filesize($file) ?: 0;
            if (basename($file) !== 'laravel.log' && $mtime < $logCutoff) {
                if (@unlink($file)) $filesDeleted++;
            } elseif (basename($file) === 'laravel.log' && $size > 20 * 1024 * 1024) {
                // Keep last 512KB of oversized single laravel.log
                $tail = @file_get_contents($file, false, null, max(0, $size - 524288));
                if ($tail !== false) {
                    @file_put_contents($file, $tail);
                    $filesDeleted++;
                }
            }
        }

        // Clean stale session files (> 7 days)
        $sessCutoff = time() - (7 * 86400);
        foreach (glob(storage_path('framework/sessions/*')) ?: [] as $sessFile) {
            if (basename($sessFile) === '.gitignore') continue;
            if ((@filemtime($sessFile) ?: time()) < $sessCutoff) {
                if (@unlink($sessFile)) $filesDeleted++;
            }
        }

        return [
            'error_deleted' => $errorDeleted,
            'audit_deleted' => $auditDeleted,
            'files_deleted' => $filesDeleted,
        ];
    }

    public static function syncSchema(): array
    {
        $changes = [];
        $dbName = DB::getDatabaseName();

        // 1. cld_user schema & indexes
        if (Schema::hasTable('cld_user')) {
            $columns = collect(DB::select(
                "SELECT COLUMN_NAME, CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'cld_user'",
                [$dbName]
            ))->keyBy('COLUMN_NAME');

            $indexes = collect(DB::select(
                "SELECT DISTINCT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'cld_user'",
                [$dbName]
            ))->pluck('INDEX_NAME')->flip();

            $alters = [];
            if (!$columns->has('id')) $alters[] = "ADD COLUMN `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT FIRST";
            if (!$columns->has('full_name')) $alters[] = "ADD COLUMN `full_name` VARCHAR(100) NULL AFTER `Usr`";
            if (!$columns->has('password_hash')) $alters[] = "ADD COLUMN `password_hash` VARCHAR(255) NULL AFTER `psw`";
            if ($columns->has('Email') && (int) ($columns['Email']->CHARACTER_MAXIMUM_LENGTH ?? 0) < 120) {
                $alters[] = "MODIFY COLUMN `Email` VARCHAR(120) NULL";
            }
            if (!$columns->has('role_type')) $alters[] = "ADD COLUMN `role_type` ENUM('management_all','management_limited','outlet_manager','member') NOT NULL DEFAULT 'management_limited' AFTER `Email`";
            if (!$columns->has('default_outlet_id')) $alters[] = "ADD COLUMN `default_outlet_id` INT(11) NULL AFTER `role_type`";
            if (!$columns->has('member_no')) $alters[] = "ADD COLUMN `member_no` VARCHAR(50) NULL AFTER `default_outlet_id`";
            if (!$columns->has('is_active')) $alters[] = "ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `member_no`";
            if (!$columns->has('otp_code_hash')) $alters[] = "ADD COLUMN `otp_code_hash` VARCHAR(255) NULL AFTER `is_active`";
            if (!$columns->has('otp_expires_at')) $alters[] = "ADD COLUMN `otp_expires_at` DATETIME NULL AFTER `otp_code_hash`";
            if (!$columns->has('otp_attempts')) $alters[] = "ADD COLUMN `otp_attempts` TINYINT(3) UNSIGNED NOT NULL DEFAULT 0 AFTER `otp_expires_at`";
            if (!$columns->has('last_login_at')) $alters[] = "ADD COLUMN `last_login_at` DATETIME NULL AFTER `otp_attempts`";
            if (!$columns->has('remember_token')) $alters[] = "ADD COLUMN `remember_token` VARCHAR(100) NULL AFTER `last_login_at`";
            if (!$columns->has('deleted_at')) $alters[] = "ADD COLUMN `deleted_at` DATETIME NULL AFTER `remember_token`";
            if (!$columns->has('created_at')) $alters[] = "ADD COLUMN `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP AFTER `deleted_at`";
            if (!$columns->has('updated_at')) $alters[] = "ADD COLUMN `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`";
            if (!$columns->has('rptPriv')) $alters[] = "ADD COLUMN `rptPriv` INT(11) NULL DEFAULT 1 COMMENT '1 = view revenue, 0 = hide revenue'";
            if (!$columns->has('rptf')) $alters[] = "ADD COLUMN `rptf` INT(11) NULL DEFAULT 0 COMMENT '0 = restricted, >0 = report access'";

            if (!$indexes->has('uq_cld_user_id')) $alters[] = "ADD UNIQUE KEY `uq_cld_user_id` (`id`)";
            if (!$indexes->has('idx_cld_user_role')) $alters[] = "ADD KEY `idx_cld_user_role` (`role_type`, `is_active`, `deleted_at`)";
            if (!$indexes->has('idx_cld_user_email')) $alters[] = "ADD KEY `idx_cld_user_email` (`Email`)";
            if (!$indexes->has('idx_cld_user_member')) $alters[] = "ADD KEY `idx_cld_user_member` (`member_no`)";
            if (!$indexes->has('idx_cld_user_default_outlet')) $alters[] = "ADD KEY `idx_cld_user_default_outlet` (`default_outlet_id`)";
            if (!$indexes->has('idx_cld_user_rptf')) $alters[] = "ADD KEY `idx_cld_user_rptf` (`rptf`, `is_active`)";

            if (!empty($alters)) {
                DB::statement("ALTER TABLE `cld_user` " . implode(', ', $alters));
                $changes[] = 'Updated cld_user (' . count($alters) . ' alterations).';
            }

            // Normalize existing rows safely
            DB::table('cld_user')->whereNull('full_name')->update(['full_name' => DB::raw('`Usr`')]);
            DB::table('cld_user')->whereRaw("LOWER(`Usr`) = 'admin'")->update([
                'role_type' => 'management_all',
                'is_active' => 1,
                'rptPriv'   => 1,
            ]);
        }

        // 2. cld_userxstore index
        if (Schema::hasTable('cld_userxstore')) {
            $storeIndexes = collect(DB::select(
                "SELECT DISTINCT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'cld_userxstore'",
                [$dbName]
            ))->pluck('INDEX_NAME')->flip();

            if (!$storeIndexes->has('idx_cld_userxstore_store')) {
                DB::statement("ALTER TABLE `cld_userxstore` ADD KEY `idx_cld_userxstore_store` (`Store`)");
                $changes[] = 'Added idx_cld_userxstore_store on cld_userxstore.';
            }

            $storeCounts = DB::table('cld_userxstore')
                ->selectRaw('`User`, COUNT(*) as cnt, MIN(`Store`) as first_store')
                ->groupBy('User')
                ->get();

            foreach ($storeCounts as $row) {
                $user = DB::table('cld_user')->where('Usr', $row->User)->first();
                if (!$user || $user->role_type === 'management_all' || $user->role_type === 'member') {
                    continue;
                }
                if ((int) $row->cnt === 1 && empty($user->default_outlet_id)) {
                    DB::table('cld_user')->where('Usr', $row->User)->update([
                        'role_type'         => 'outlet_manager',
                        'default_outlet_id' => (int) $row->first_store,
                    ]);
                } elseif ((int) $row->cnt > 1 && $user->role_type !== 'management_limited') {
                    DB::table('cld_user')->where('Usr', $row->User)->update([
                        'role_type'         => 'management_limited',
                        'default_outlet_id' => null,
                    ]);
                }
            }
        }

        // 3. cld_portal_audit table (P0-3 Audit Log)
        if (!Schema::hasTable('cld_portal_audit')) {
            DB::statement("
                CREATE TABLE `cld_portal_audit` (
                    `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `actor_usr` VARCHAR(20) NOT NULL,
                    `actor_role` VARCHAR(30) NULL,
                    `action` VARCHAR(60) NOT NULL,
                    `target_type` VARCHAR(40) NOT NULL,
                    `target_id` VARCHAR(60) NULL,
                    `summary` VARCHAR(255) NOT NULL,
                    `payload_json` TEXT NULL,
                    `ip_address` VARCHAR(45) NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_audit_created` (`created_at`),
                    KEY `idx_audit_actor` (`actor_usr`),
                    KEY `idx_audit_target` (`target_type`, `target_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8
            ");
            $changes[] = 'Created cld_portal_audit table.';
        }

        // 4. cld_portal_error_log table (Detailed Error Log & Crash Prevention)
        if (!Schema::hasTable('cld_portal_error_log')) {
            DB::statement("
                CREATE TABLE `cld_portal_error_log` (
                    `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `error_code` VARCHAR(32) NOT NULL,
                    `context` VARCHAR(100) NOT NULL,
                    `actor_usr` VARCHAR(30) NULL,
                    `http_method` VARCHAR(10) NULL,
                    `url` VARCHAR(255) NULL,
                    `exception_class` VARCHAR(120) NOT NULL,
                    `message` VARCHAR(500) NOT NULL,
                    `file_line` VARCHAR(255) NULL,
                    `stack_trace` TEXT NULL,
                    `request_payload` TEXT NULL,
                    `ip_address` VARCHAR(45) NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_err_created` (`created_at`),
                    KEY `idx_err_code` (`error_code`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8
            ");
            $changes[] = 'Created cld_portal_error_log table.';
        }

        // 5. cld_member promo consent columns (UU PDP compliance)
        try {
            if (Schema::hasTable('cld_member') && !Schema::hasColumn('cld_member', 'promo_opt_in')) {
                DB::statement("ALTER TABLE `cld_member` ADD COLUMN `promo_opt_in` TINYINT(1) NOT NULL DEFAULT 1, ADD COLUMN `promo_opt_in_at` DATETIME NULL");
                $changes[] = 'Added promo_opt_in columns to cld_member.';
            }
        } catch (\Throwable) {
            // Non-blocking if DB user lacks ALTER privilege
        }

        // 6. cld_gift RealCost (HPP) column for accurate Promo ROI & Budget Guardrails
        try {
            if (Schema::hasTable('cld_gift') && !Schema::hasColumn('cld_gift', 'RealCost')) {
                DB::statement("ALTER TABLE `cld_gift` ADD COLUMN `RealCost` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `Point`");
                $changes[] = 'Added RealCost (HPP) column to cld_gift.';
            }
        } catch (\Throwable) {
        }

        // 7. cld_portal_settings table (Budget Guardrails & Anomaly Thresholds)
        try {
            if (!Schema::hasTable('cld_portal_settings')) {
                DB::statement("
                    CREATE TABLE `cld_portal_settings` (
                        `setting_key` VARCHAR(60) NOT NULL,
                        `setting_value` VARCHAR(255) NOT NULL,
                        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                        PRIMARY KEY (`setting_key`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8
                ");
                $changes[] = 'Created cld_portal_settings table.';
            }
            foreach ([
                'monthly_budget_pct'          => '3.0',
                'max_daily_redeem_per_member' => '2',
                'anomaly_point_threshold'     => '50',
            ] as $k => $v) {
                DB::table('cld_portal_settings')->insertOrIgnore([
                    'setting_key'   => $k,
                    'setting_value' => $v,
                    'updated_at'    => now()->format('Y-m-d H:i:s'),
                ]);
            }
        } catch (\Throwable) {
        }

        return $changes;
    }
}
