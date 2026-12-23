<?php

namespace App\Services;

use App\Support\BranchBranding;
use App\Support\PortalErrorLogger;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class PointExpiryReminderService
{
    public function findExpiringMembers(int $days = 14, ?array $allowedOutletIds = null): array
    {
        $days = max(1, min($days, 90));
        if (!Schema::hasColumn('cld_memberpoint', 'RemainingPoint') || !Schema::hasColumn('cld_memberpoint', 'ExpiryDate')) {
            return [];
        }

        $now = now()->format('Y-m-d H:i:s');
        $end = now()->addDays($days)->endOfDay()->format('Y-m-d H:i:s');

        $recentlyNotified = DB::table('cld_portal_audit')
            ->where('action', 'POINT_EXPIRY_REMINDER')
            ->where('created_at', '>=', now()->subDays(7)->format('Y-m-d H:i:s'))
            ->pluck('target_id')
            ->filter()
            ->flip()
            ->all();

        $hasOptIn = Schema::hasColumn('cld_member', 'promo_opt_in');
        $rows = DB::table('cld_memberpoint as mp')
            ->join('cld_member as m', 'm.Number', '=', 'mp.memberNo')
            ->leftJoin('cld_outlet as o', 'o.ID', '=', 'm.OutletID')
            ->where('m.IsDeleted', 0)
            ->when($hasOptIn, fn ($q) => $q->where('m.promo_opt_in', 1))
            ->where('mp.RemainingPoint', '>', 0)
            ->whereNotNull('mp.ExpiryDate')
            ->whereBetween('mp.ExpiryDate', [$now, $end])
            ->when($allowedOutletIds !== null, fn ($q) => $q->whereIn('m.OutletID', empty($allowedOutletIds) ? [-1] : $allowedOutletIds))
            ->groupBy('m.Number', 'm.Name', 'm.Email', 'm.Points', 'o.Nama')
            ->selectRaw('m.Number, m.Name, m.Email, m.Points, o.Nama as OutletName, SUM(mp.RemainingPoint) as expiring_points, MIN(mp.ExpiryDate) as nearest_expiry')
            ->orderBy('nearest_expiry')
            ->limit(200)
            ->get();

        $result = [];
        foreach ($rows as $r) {
            $email = strtolower(trim((string) $r->Email));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            if (isset($recentlyNotified[$r->Number])) {
                continue;
            }
            $result[] = [
                'member_no'       => $r->Number,
                'name'            => trim((string) $r->Name),
                'email'           => $email,
                'outlet_name'     => $r->OutletName ?: '-',
                'total_points'    => (float) $r->Points,
                'expiring_points' => (float) $r->expiring_points,
                'nearest_expiry'  => Carbon::parse($r->nearest_expiry)->format('d M Y'),
            ];
        }

        return $result;
    }

    public function sendReminders(int $days = 14, bool $dryRun = false, ?array $allowedOutletIds = null, string $actorUsr = 'SYSTEM_CRON', string $actorRole = 'scheduler'): array
    {
        $candidates = $this->findExpiringMembers($days, $allowedOutletIds);
        $sent = 0;
        $failed = 0;

        if ($dryRun) {
            return ['eligible' => count($candidates), 'sent' => 0, 'failed' => 0, 'preview' => $candidates];
        }

        $branding = BranchBranding::get();
        $brandTitle = $branding['brand_title'] ?? 'Membership';
        $loginUrl = route('login', ['mode' => 'member']);

        foreach ($candidates as $m) {
            $ptsStr = number_format($m['expiring_points'], 0, ',', '.');
            $unsubUrl = MemberCommunicationService::unsubscribeUrl($m['member_no']);
            $body = "Hello {$m['name']},\n\n"
                . "Friendly reminder from {$brandTitle}: you have {$ptsStr} points (Member No: {$m['member_no']}) "
                . "that will expire on {$m['nearest_expiry']}.\n\n"
                . "Visit our outlet or sign in to view your Digital Member Card & Rewards before they expire:\n"
                . "{$loginUrl}\n\n"
                . "Thank you,\n{$brandTitle}\n\n"
                . "---\nUnsubscribe from promo reminders: {$unsubUrl}";

            try {
                Mail::raw($body, function ($msg) use ($m, $brandTitle) {
                    $msg->to($m['email'])->subject("{$brandTitle} — Reminder: {$m['expiring_points']} Points Expiring Soon");
                });

                DB::table('cld_portal_audit')->insert([
                    'actor_usr'   => $actorUsr,
                    'actor_role'  => $actorRole,
                    'action'      => 'POINT_EXPIRY_REMINDER',
                    'target_type' => 'cld_member',
                    'target_id'   => $m['member_no'],
                    'summary'     => "Sent expiry reminder ({$m['expiring_points']} pts expiring {$m['nearest_expiry']}) to {$m['email']}",
                    'created_at'  => now()->format('Y-m-d H:i:s'),
                ]);
                $sent++;
            } catch (\Throwable $e) {
                $failed++;
                PortalErrorLogger::capture($e, 'PointExpiryReminderService');
            }
        }

        return ['eligible' => count($candidates), 'sent' => $sent, 'failed' => $failed, 'preview' => $candidates];
    }
}
