<?php

namespace App\Console\Commands;

use App\Services\PointExpiryReminderService;
use Illuminate\Console\Command;

class SendPointExpiryReminders extends Command
{
    protected $signature = 'portal:send-expiry-reminders
                            {--days=14 : Lookahead window in days for expiring points}
                            {--dry-run : List eligible members without sending emails}';

    protected $description = 'Send automated email reminders to members whose points are expiring soon';

    public function handle(PointExpiryReminderService $service): int
    {
        $days   = max(1, (int) $this->option('days'));
        $dryRun = (bool) $this->option('dry-run');

        $res = $service->sendReminders($days, $dryRun);
        if ($dryRun) {
            $this->info("Dry-run ({$days}d window): {$res['eligible']} eligible member(s).");
            if (!empty($res['preview'])) {
                $this->table(
                    ['Member No', 'Name', 'Email', 'Expiring Pts', 'Nearest Expiry'],
                    array_map(fn ($r) => [$r['member_no'], $r['name'], $r['email'], $r['expiring_points'], $r['nearest_expiry']], array_slice($res['preview'], 0, 20))
                );
            }
            return self::SUCCESS;
        }

        $this->info("Point expiry reminders completed: eligible={$res['eligible']}, sent={$res['sent']}, failed={$res['failed']}.");
        return self::SUCCESS;
    }
}
