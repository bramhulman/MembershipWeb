<?php

namespace App\Http\Controllers\Portal;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LoyaltyImpactController extends BasePortalController
{
    public function index(Request $request)
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);
        if (!$user->canViewReports()) {
            abort(403, 'You do not have permission to view reports (rptf restriction).');
        }

        $dateFrom = $request->query('date_from', now()->subDays(29)->format('Y-m-d'));
        $dateTo   = $request->query('date_to', now()->format('Y-m-d'));
        $outletId = (int) $request->query('outlet_id', 0);
        $brandId  = (int) $request->query('brand_id', 0);
        $segment  = trim((string) $request->query('segment', 'ALL'));

        $fromDt = $dateFrom . ' 00:00:00';
        $toDt   = $dateTo . ' 23:59:59';

        $allowedIds = $user->allowedOutletIds();
        if ($outletId > 0) {
            $this->assertOutletAllowed($user, $outletId);
        }

        $canRev = $user->canViewRevenue();
        $custId = (int) ($user->CustID ?: 29);

        // 1. Member vs Non-Member Sales Lift
        $salesBase = DB::table('cld_salesmaster as sm')
            ->leftJoin('cld_outlet as o', 'o.ID', '=', 'sm.olId')
            ->where('sm.flag', 1)
            ->whereBetween('sm.TransDate', [$fromDt, $toDt]);

        if ($allowedIds !== null) {
            $salesBase->whereIn('sm.olId', empty($allowedIds) ? [-1] : $allowedIds);
        }
        if ($outletId > 0) {
            $salesBase->where('sm.olId', $outletId);
        }
        if ($brandId > 0) {
            $salesBase->where('o.BrandID', $brandId);
        }

        $splitRows = (clone $salesBase)
            ->selectRaw("
                CASE WHEN COALESCE(NULLIF(TRIM(sm.MemberNo), ''), '') != '' THEN 'MEMBER' ELSE 'NON_MEMBER' END AS grp,
                COUNT(*) AS trx_count,
                COALESCE(SUM(sm.Total), 0) AS revenue
            ")
            ->groupBy('grp')
            ->get()
            ->keyBy('grp');

        $memTrx    = (int) ($splitRows['MEMBER']->trx_count ?? 0);
        $memRev    = (float) ($splitRows['MEMBER']->revenue ?? 0);
        $nonTrx    = (int) ($splitRows['NON_MEMBER']->trx_count ?? 0);
        $nonRev    = (float) ($splitRows['NON_MEMBER']->revenue ?? 0);
        $totalTrx  = $memTrx + $nonTrx;
        $totalRev  = $memRev + $nonRev;
        $memAov    = $memTrx > 0 ? round($memRev / $memTrx, 2) : 0.0;
        $nonAov    = $nonTrx > 0 ? round($nonRev / $nonTrx, 2) : 0.0;
        $aovLift   = $nonAov > 0 ? round((($memAov - $nonAov) / $nonAov) * 100, 1) : 0.0;
        $memShare  = $totalRev > 0 ? round(($memRev / $totalRev) * 100, 1) : 0.0;

        // 2. Repeat Visit Rate & Visit Frequency in Period
        $visitStats = (clone $salesBase)
            ->whereRaw("COALESCE(NULLIF(TRIM(sm.MemberNo), ''), '') != ''")
            ->selectRaw('sm.MemberNo, COUNT(*) AS visits')
            ->groupBy('sm.MemberNo')
            ->get();

        $activeMembers = $visitStats->count();
        $repeatMembers = $visitStats->filter(fn ($r) => (int) $r->visits >= 2)->count();
        $repeatRatePct = $activeMembers > 0 ? round(($repeatMembers / $activeMembers) * 100, 1) : 0.0;
        $avgVisits     = $activeMembers > 0 ? round($memTrx / $activeMembers, 2) : 0.0;

        $newMembersCount = DB::table('cld_member as m')
            ->leftJoin('cld_outlet as o', 'o.ID', '=', 'm.OutletID')
            ->where('m.IsDeleted', 0)
            ->whereBetween('m.JoinDate', [$fromDt, $toDt])
            ->when($allowedIds !== null, fn ($q) => $q->whereIn('m.OutletID', empty($allowedIds) ? [-1] : $allowedIds))
            ->when($outletId > 0, fn ($q) => $q->where('m.OutletID', $outletId))
            ->when($brandId > 0, fn ($q) => $q->where('o.BrandID', $brandId))
            ->count();

        // 3. ROI Promo & Point Liability
        $rPointValue = (float) (DB::table('cld_pointsetting')
            ->where('CustID', $custId)
            ->where('IsActive', 1)
            ->where('RPointValue', '>', 0)
            ->max('RPointValue') ?? 1);
        if ($rPointValue <= 0) {
            $rPointValue = 1.0;
        }

        $totalPointsOutstanding = (float) DB::table('cld_member as m')
            ->leftJoin('cld_outlet as o', 'o.ID', '=', 'm.OutletID')
            ->where('m.IsDeleted', 0)
            ->where('m.Points', '>', 0)
            ->when($allowedIds !== null, fn ($q) => $q->whereIn('m.OutletID', empty($allowedIds) ? [-1] : $allowedIds))
            ->when($outletId > 0, fn ($q) => $q->where('m.OutletID', $outletId))
            ->when($brandId > 0, fn ($q) => $q->where('o.BrandID', $brandId))
            ->sum('m.Points');

        $redeemQuery = DB::table('cld_memberpoint as mp')
            ->leftJoin('cld_outlet as o', 'o.Kode', '=', 'mp.OlNumber')
            ->where(function ($q) {
                $q->where('mp.flag', 4)->orWhere('mp.TrxType', 'REDEEM');
            })
            ->whereBetween('mp.TransDate', [$fromDt, $toDt]);

        if ($allowedIds !== null) {
            $redeemQuery->whereIn('o.ID', empty($allowedIds) ? [-1] : $allowedIds);
        }
        if ($outletId > 0) {
            $redeemQuery->where('o.ID', $outletId);
        }
        if ($brandId > 0) {
            $redeemQuery->where('o.BrandID', $brandId);
        }

        $redeemedPts       = (float) (clone $redeemQuery)->selectRaw('COALESCE(SUM(ABS(mp.PointGet)), 0) AS pts')->value('pts');
        $redeemerMemberNos = (clone $redeemQuery)->distinct()->pluck('mp.memberNo')->filter()->values()->all();
        $redeemerRevenue   = empty($redeemerMemberNos)
            ? 0.0
            : (float) (clone $salesBase)->whereIn('sm.MemberNo', $redeemerMemberNos)->sum('sm.Total');

        $redeemedValueRp   = round($redeemedPts * $rPointValue, 2);
        $liabilityRp       = round($totalPointsOutstanding * $rPointValue, 2);
        $promoCostPct      = $memRev > 0 ? round(($redeemedValueRp / $memRev) * 100, 2) : 0.0;

        // 4. RFM Segmentation
        $rfmRows = DB::table('cld_member as m')
            ->leftJoin('cld_outlet as o', 'o.ID', '=', 'm.OutletID')
            ->leftJoin('cld_membertype as mt', 'mt.ID', '=', 'm.MemberTypeID')
            ->leftJoin('cld_salesmaster as sm', function ($join) {
                $join->on('sm.MemberNo', '=', 'm.Number')->where('sm.flag', '=', 1);
            })
            ->where('m.IsDeleted', 0)
            ->when($allowedIds !== null, fn ($q) => $q->whereIn('m.OutletID', empty($allowedIds) ? [-1] : $allowedIds))
            ->when($outletId > 0, fn ($q) => $q->where('m.OutletID', $outletId))
            ->when($brandId > 0, fn ($q) => $q->where('o.BrandID', $brandId))
            ->groupBy('m.Number', 'm.Name', 'm.Email', 'm.MobileNo', 'm.Points', 'm.JoinDate', 'm.LastTrans', 'o.Nama', 'mt.Name')
            ->selectRaw("
                m.Number, m.Name, m.Email, m.MobileNo, m.Points,
                o.Nama AS OutletName, mt.Name AS TierName,
                DATEDIFF(CURDATE(), COALESCE(MAX(sm.TransDate), m.LastTrans, m.JoinDate)) AS recency_days,
                DATEDIFF(CURDATE(), m.JoinDate) AS join_days,
                COUNT(sm.Number) AS visit_count,
                COALESCE(SUM(sm.Total), 0) AS total_spend
            ")
            ->get();

        $segmentsMeta = [
            'Champions' => ['label' => 'Champions', 'desc' => 'Visited <=14d, 4+ visits', 'count' => 0, 'spend' => 0.0, 'color' => 'success'],
            'Loyal'     => ['label' => 'Loyal',     'desc' => 'Visited <=30d, 2+ visits', 'count' => 0, 'spend' => 0.0, 'color' => 'primary'],
            'Potential' => ['label' => 'Potential', 'desc' => 'Visited <=30d, 1 visit',    'count' => 0, 'spend' => 0.0, 'color' => 'info'],
            'New'       => ['label' => 'New',       'desc' => 'Joined <=30d',             'count' => 0, 'spend' => 0.0, 'color' => 'secondary'],
            'At Risk'   => ['label' => 'At Risk',   'desc' => 'Last visit 31-60d ago',    'count' => 0, 'spend' => 0.0, 'color' => 'warning'],
            'Dormant'   => ['label' => 'Dormant',   'desc' => 'No visit >60d',            'count' => 0, 'spend' => 0.0, 'color' => 'danger'],
        ];

        $classified = [];
        foreach ($rfmRows as $r) {
            $recency = max(0, (int) ($r->recency_days ?? 999));
            $visits  = (int) $r->visit_count;
            $joinDay = max(0, (int) ($r->join_days ?? 999));
            $spend   = (float) $r->total_spend;

            if ($visits >= 4 && $recency <= 14) {
                $seg = 'Champions';
            } elseif ($visits >= 2 && $recency <= 30) {
                $seg = 'Loyal';
            } elseif ($joinDay <= 30 && $visits <= 1) {
                $seg = 'New';
            } elseif ($visits >= 1 && $recency <= 30) {
                $seg = 'Potential';
            } elseif ($visits >= 1 && $recency <= 60) {
                $seg = 'At Risk';
            } else {
                $seg = 'Dormant';
            }

            $segmentsMeta[$seg]['count']++;
            $segmentsMeta[$seg]['spend'] += $spend;

            if ($segment === 'ALL' || strcasecmp($segment, $seg) === 0) {
                $classified[] = [
                    'member_no'    => $r->Number,
                    'name'         => $r->Name,
                    'email'        => $r->Email,
                    'mobile_no'    => $r->MobileNo,
                    'outlet_name'  => $r->OutletName,
                    'tier_name'    => $r->TierName,
                    'points'       => (float) $r->Points,
                    'recency_days' => $recency,
                    'visits'       => $visits,
                    'total_spend'  => $canRev ? $spend : null,
                    'segment'      => $seg,
                ];
            }
        }

        usort($classified, fn ($a, $b) => ($b['visits'] <=> $a['visits']) ?: ($a['recency_days'] <=> $b['recency_days']));
        $classified = array_slice($classified, 0, 100);

        if (!$canRev) {
            foreach ($segmentsMeta as &$m) {
                $m['spend'] = null;
            }
        }

        return response()->json([
            'can_view_revenue' => $canRev,
            'comparison' => [
                'member_trx'         => $memTrx,
                'non_member_trx'     => $nonTrx,
                'total_trx'          => $totalTrx,
                'member_revenue'     => $canRev ? $memRev : null,
                'non_member_revenue' => $canRev ? $nonRev : null,
                'total_revenue'      => $canRev ? $totalRev : null,
                'member_share_pct'   => $memShare,
                'member_aov'         => $canRev ? $memAov : null,
                'non_member_aov'     => $canRev ? $nonAov : null,
                'aov_lift_pct'       => $canRev ? $aovLift : null,
            ],
            'retention' => [
                'active_members'        => $activeMembers,
                'repeat_members'        => $repeatMembers,
                'repeat_visit_rate_pct' => $repeatRatePct,
                'avg_visits_per_member' => $avgVisits,
                'new_members_in_period' => $newMembersCount,
            ],
            'roi_liability' => [
                'r_point_value'             => $rPointValue,
                'total_points_outstanding'  => $totalPointsOutstanding,
                'estimated_liability_rp'    => $canRev ? $liabilityRp : null,
                'redeemed_points'           => $redeemedPts,
                'redeemed_value_rp'         => $canRev ? $redeemedValueRp : null,
                'redeemer_count'            => count($redeemerMemberNos),
                'revenue_from_redeemers'    => $canRev ? $redeemerRevenue : null,
                'promo_cost_pct_member_rev' => $canRev ? $promoCostPct : null,
            ],
            'rfm_summary' => array_values($segmentsMeta),
            'rfm_members' => $classified,
        ]);
    }

    public function budgetGuardrails()
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);
        $allowedIds = $user->allowedOutletIds();
        $custId     = (int) ($user->CustID ?: 29);
        $canRev     = $user->canViewRevenue();

        $settings = Schema::hasTable('cld_portal_settings')
            ? DB::table('cld_portal_settings')->pluck('setting_value', 'setting_key')->all()
            : [];

        $budgetPct      = (float) ($settings['monthly_budget_pct'] ?? 3.0);
        $maxDailyRedeem = (int) ($settings['max_daily_redeem_per_member'] ?? 2);
        $anomalyThresh  = (float) ($settings['anomaly_point_threshold'] ?? 50);

        $monthStart = now()->startOfMonth()->format('Y-m-d 00:00:00');
        $monthEnd   = now()->endOfDay()->format('Y-m-d 23:59:59');

        $mtdRevenue = (float) DB::table('cld_salesmaster')
            ->where('flag', 1)
            ->whereBetween('TransDate', [$monthStart, $monthEnd])
            ->when($allowedIds !== null, fn ($q) => $q->whereIn('olId', empty($allowedIds) ? [-1] : $allowedIds))
            ->sum('Total');

        $rPointValue = (float) (DB::table('cld_pointsetting')
            ->where('CustID', $custId)
            ->where('IsActive', 1)
            ->where('RPointValue', '>', 0)
            ->max('RPointValue') ?? 1);
        if ($rPointValue <= 0) {
            $rPointValue = 1.0;
        }

        // Redeem point value in current month
        $mtdRedeemedPts = (float) DB::table('cld_memberpoint as mp')
            ->leftJoin('cld_outlet as o', 'o.Kode', '=', 'mp.OlNumber')
            ->where(fn ($q) => $q->where('mp.flag', 4)->orWhere('mp.TrxType', 'REDEEM'))
            ->whereBetween('mp.TransDate', [$monthStart, $monthEnd])
            ->when($allowedIds !== null, fn ($q) => $q->whereIn('o.ID', empty($allowedIds) ? [-1] : $allowedIds))
            ->selectRaw('COALESCE(SUM(ABS(mp.PointGet)), 0) AS pts')
            ->value('pts');

        $mtdPromoCost = round($mtdRedeemedPts * $rPointValue, 2);
        // Add RealCost (HPP) from gift redemptions in current month if RealCost column exists
        if (Schema::hasTable('cld_membergift') && Schema::hasColumn('cld_gift', 'RealCost')) {
            $giftHpp = (float) DB::table('cld_membergift as mg')
                ->join('cld_gift as g', 'g.ID', '=', 'mg.GiftID')
                ->whereBetween('mg.TransDate', [$monthStart, $monthEnd])
                ->when($allowedIds !== null, fn ($q) => $q->whereIn('mg.OutletID', empty($allowedIds) ? [-1] : $allowedIds))
                ->selectRaw('COALESCE(SUM(CASE WHEN g.RealCost > 0 THEN g.RealCost ELSE 0 END), 0) AS hpp')
                ->value('hpp');
            $mtdPromoCost += $giftHpp;
        }

        $budgetLimitRp = round($mtdRevenue * ($budgetPct / 100), 2);
        $budgetUsedPct = $budgetLimitRp > 0 ? round(($mtdPromoCost / $budgetLimitRp) * 100, 1) : 0.0;
        $alertLevel    = $budgetUsedPct >= 100 ? 'danger' : ($budgetUsedPct >= 80 ? 'warning' : 'ok');

        return response()->json([
            'can_edit'                    => $user->isManagementAll(),
            'can_view_revenue'            => $canRev,
            'monthly_budget_pct'          => $budgetPct,
            'max_daily_redeem_per_member' => $maxDailyRedeem,
            'anomaly_point_threshold'     => $anomalyThresh,
            'mtd_revenue'                 => $canRev ? $mtdRevenue : null,
            'mtd_promo_cost'              => $canRev ? $mtdPromoCost : null,
            'budget_limit_rp'             => $canRev ? $budgetLimitRp : null,
            'budget_used_pct'             => $budgetUsedPct,
            'alert_level'                 => $alertLevel,
            'month_label'                 => now()->format('M Y'),
        ]);
    }

    public function saveBudgetGuardrails(Request $request)
    {
        $user = $this->currentUser();
        $this->ensureManagementAll($user);

        $v = $request->validate([
            'monthly_budget_pct'          => 'required|numeric|min:0.1|max:50',
            'max_daily_redeem_per_member' => 'required|integer|min:1|max:50',
            'anomaly_point_threshold'     => 'required|numeric|min:1|max:100000',
        ]);

        if (!Schema::hasTable('cld_portal_settings')) {
            return response()->json(['error' => 'cld_portal_settings table is not ready.'], 500);
        }

        foreach ($v as $k => $val) {
            DB::table('cld_portal_settings')->updateOrInsert(
                ['setting_key' => $k],
                ['setting_value' => (string) $val, 'updated_at' => now()->format('Y-m-d H:i:s')]
            );
        }

        $this->recordAudit($user, 'SAVE_BUDGET_GUARDRAILS', 'cld_portal_settings', 'guardrails', 'Updated promo budget guardrails & anomaly threshold', $v);
        return response()->json(['message' => 'Promo budget guardrails saved successfully.']);
    }

    public function anomalyAndCohort(Request $request)
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);
        if (!$user->canViewReports()) {
            abort(403, 'You do not have permission to view reports (rptf restriction).');
        }

        $dateFrom   = $request->query('date_from', now()->subDays(29)->format('Y-m-d'));
        $dateTo     = $request->query('date_to', now()->format('Y-m-d'));
        $outletId   = (int) $request->query('outlet_id', 0);
        $allowedIds = $user->allowedOutletIds();
        if ($outletId > 0) {
            $this->assertOutletAllowed($user, $outletId);
        }

        $thresh = Schema::hasTable('cld_portal_settings')
            ? (float) (DB::table('cld_portal_settings')->where('setting_key', 'anomaly_point_threshold')->value('setting_value') ?? 50)
            : 50.0;

        // 1. Point Adjustment Anomaly Detection
        $adjRows = DB::table('cld_memberpoint as mp')
            ->leftJoin('cld_member as m', 'm.Number', '=', 'mp.memberNo')
            ->leftJoin('cld_outlet as o', 'o.Kode', '=', 'mp.OlNumber')
            ->where(fn ($q) => $q->where('mp.flag', 0)->orWhere('mp.TrxType', 'ADJUST'))
            ->whereBetween('mp.TransDate', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
            ->when($allowedIds !== null, fn ($q) => $q->whereIn('o.ID', empty($allowedIds) ? [-1] : $allowedIds))
            ->when($outletId > 0, fn ($q) => $q->where('o.ID', $outletId))
            ->select([
                'mp.TransDate', 'mp.memberNo', 'm.Name as MemberName', 'mp.PointGet',
                'mp.PointBefore', 'mp.Usr', 'mp.Notes', 'mp.OlName',
            ])
            ->orderByDesc('mp.TransDate')
            ->limit(200)
            ->get();

        $anomalies = [];
        $staffStats = [];
        foreach ($adjRows as $r) {
            $pts     = (float) $r->PointGet;
            $absPts  = abs($pts);
            $notes   = trim((string) $r->Notes);
            $reasons = [];
            if ($absPts >= $thresh) {
                $reasons[] = "Large (>= {$thresh} pts)";
            }
            if ($notes === '' || $notes === '-') {
                $reasons[] = 'Missing Reason/Notes';
            }

            $usr = trim((string) ($r->Usr ?: 'UNKNOWN'));
            if (!isset($staffStats[$usr])) {
                $staffStats[$usr] = ['usr' => $usr, 'count' => 0, 'net_pts' => 0.0, 'max_abs' => 0.0, 'flagged' => 0];
            }
            $staffStats[$usr]['count']++;
            $staffStats[$usr]['net_pts'] += $pts;
            $staffStats[$usr]['max_abs'] = max($staffStats[$usr]['max_abs'], $absPts);
            if (!empty($reasons)) {
                $staffStats[$usr]['flagged']++;
            }

            $anomalies[] = [
                'trans_date'   => $r->TransDate,
                'member_no'    => $r->memberNo,
                'member_name'  => $r->MemberName ?: '-',
                'outlet_name'  => $r->OlName ?: '-',
                'points'       => $pts,
                'point_before' => (float) $r->PointBefore,
                'usr'          => $usr,
                'notes'        => $notes ?: '-',
                'is_flagged'   => !empty($reasons),
                'flag_reason'  => implode(' • ', $reasons),
            ];
        }

        // 2. Retention Cohort (Last 6 Join Months -> M0, M1, M2, M3)
        $cohortStart = now()->subMonths(5)->startOfMonth()->format('Y-m-d 00:00:00');
        $cohortMembers = DB::table('cld_member as m')
            ->where('m.IsDeleted', 0)
            ->where('m.JoinDate', '>=', $cohortStart)
            ->when($allowedIds !== null, fn ($q) => $q->whereIn('m.OutletID', empty($allowedIds) ? [-1] : $allowedIds))
            ->when($outletId > 0, fn ($q) => $q->where('m.OutletID', $outletId))
            ->selectRaw("m.Number, DATE_FORMAT(m.JoinDate, '%Y-%m') AS join_ym")
            ->get();

        $salesMonths = DB::table('cld_salesmaster as sm')
            ->where('sm.flag', 1)
            ->where('sm.TransDate', '>=', $cohortStart)
            ->whereRaw("COALESCE(NULLIF(TRIM(sm.MemberNo), ''), '') != ''")
            ->when($allowedIds !== null, fn ($q) => $q->whereIn('sm.olId', empty($allowedIds) ? [-1] : $allowedIds))
            ->when($outletId > 0, fn ($q) => $q->where('sm.olId', $outletId))
            ->selectRaw("DISTINCT sm.MemberNo, DATE_FORMAT(sm.TransDate, '%Y-%m') AS trx_ym")
            ->get()
            ->groupBy('MemberNo');

        $cohorts = [];
        for ($i = 5; $i >= 0; $i--) {
            $ym = now()->subMonths($i)->format('Y-m');
            $cohorts[$ym] = ['cohort' => $ym, 'size' => 0, 'm0' => 0, 'm1' => 0, 'm2' => 0, 'm3' => 0];
        }

        foreach ($cohortMembers as $cm) {
            $ym = $cm->join_ym;
            if (!isset($cohorts[$ym])) {
                continue;
            }
            $cohorts[$ym]['size']++;
            $mTrx = ($salesMonths[$cm->Number] ?? collect())->pluck('trx_ym')->flip()->all();
            $base = \Carbon\Carbon::createFromFormat('Y-m', $ym)->startOfMonth();
            foreach ([0 => 'm0', 1 => 'm1', 2 => 'm2', 3 => 'm3'] as $offset => $key) {
                $targetYm = $base->copy()->addMonths($offset)->format('Y-m');
                if (isset($mTrx[$targetYm])) {
                    $cohorts[$ym][$key]++;
                }
            }
        }

        $cohortRows = array_map(function ($c) {
            $sz = $c['size'];
            return [
                'cohort' => $c['cohort'],
                'size'   => $sz,
                'm0_pct' => $sz > 0 ? round(($c['m0'] / $sz) * 100, 1) : 0.0,
                'm1_pct' => $sz > 0 ? round(($c['m1'] / $sz) * 100, 1) : 0.0,
                'm2_pct' => $sz > 0 ? round(($c['m2'] / $sz) * 100, 1) : 0.0,
                'm3_pct' => $sz > 0 ? round(($c['m3'] / $sz) * 100, 1) : 0.0,
            ];
        }, array_values($cohorts));

        return response()->json([
            'threshold'   => $thresh,
            'anomalies'   => $anomalies,
            'staff_stats' => array_values($staffStats),
            'cohorts'     => $cohortRows,
        ]);
    }
}
