<?php

namespace App\Http\Controllers\Portal;

use App\Support\BranchBranding;
use App\Services\MemberCommunicationService;
use App\Services\PointExpiryReminderService;
use App\Support\PortalErrorLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class ExecutiveDashboardController extends BasePortalController
{
    public function index()
    {
        $user = $this->currentUser();
        $branchInfo = DB::table('cld_cust')->where('ID', $user->CustID)->first()
            ?: DB::table('cld_cust')->first();

        $brands = DB::table('cld_brand')
            ->when($user->allowedBrandIds() !== null, fn ($q) => $q->whereIn('ID', empty($user->allowedBrandIds()) ? [-1] : $user->allowedBrandIds()))
            ->orderBy('ID')
            ->get(['ID', 'Name']);

        return view('dashboard', [
            'user'       => $user,
            'branchInfo' => $branchInfo,
            'outlets'    => $this->getAccessibleOutlets($user),
            'brands'     => $brands,
            'branding'   => BranchBranding::get($branchInfo),
        ]);
    }

    private function computeBirthdayOffsetFromYesterday(string $dobRaw): int
    {
        $dob       = Carbon::parse($dobRaw)->startOfDay();
        $today     = Carbon::today();
        $yesterday = $today->copy()->subDay();

        $makeDate = function (int $year) use ($dob): Carbon {
            $daysInMonth = Carbon::create($year, $dob->month, 1)->daysInMonth;
            return Carbon::create($year, $dob->month, min($dob->day, $daysInMonth))->startOfDay();
        };

        $candidate = $makeDate($yesterday->year);
        if ($candidate->lt($yesterday)) {
            $candidate = $makeDate($yesterday->year + 1);
        }

        return (int) $today->diffInDays($candidate, false);
    }

    public function executiveDashboard(Request $request)
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);

        $custId         = (int) ($user->CustID ?: 29);
        $allowedIds     = $user->allowedOutletIds();
        $canViewRevenue = $user->canViewRevenue();
        $outletId       = (int) $request->query('outlet_id', 0);
        $topLimit       = min(max((int) $request->query('top_limit', 10), 1), 100);

        if ($outletId > 0) {
            $this->assertOutletAllowed($user, $outletId);
        }

        $dFrom = Carbon::parse($request->query('date_from', Carbon::today()->subDays(29)->format('Y-m-d')))->startOfDay();
        $dTo   = Carbon::parse($request->query('date_to', Carbon::today()->format('Y-m-d')))->startOfDay();
        if ($dTo->lt($dFrom)) {
            [$dFrom, $dTo] = [$dTo, $dFrom];
        }
        $fromDate = $dFrom->format('Y-m-d');
        $toDate   = $dTo->format('Y-m-d');

        $mmddKeys = [];
        for ($off = -1; $off <= 7; $off++) {
            $mmddKeys[] = Carbon::today()->addDays($off)->format('m-d');
        }
        $mmddKeys = array_values(array_unique($mmddKeys));

        $bdayRows = DB::table('cld_member as m')
            ->where('m.IsDeleted', 0)
            ->whereNotNull('m.DOB')
            ->where('m.DOB', '>', '1900-01-01')
            ->where(fn ($w) => $w->where('m.CustID', $custId)->orWhereRaw('? = 0', [$custId]))
            ->whereRaw("DATE_FORMAT(m.DOB, '%m-%d') IN (" . implode(',', array_fill(0, count($mmddKeys), '?')) . ")", $mmddKeys)
            ->get(['m.Number', 'm.Name', DB::raw("IFNULL(m.MobileNo, '') as MobileNo"), 'm.DOB']);

        $windowCount = $bdayRows->count();
        if ($bdayRows->count() < 5) {
            $bdayRows = DB::table('cld_member as m')
                ->where('m.IsDeleted', 0)
                ->whereNotNull('m.DOB')
                ->where('m.DOB', '>', '1900-01-01')
                ->where(fn ($w) => $w->where('m.CustID', $custId)->orWhereRaw('? = 0', [$custId]))
                ->get(['m.Number', 'm.Name', DB::raw("IFNULL(m.MobileNo, '') as MobileNo"), 'm.DOB']);
        }

        $todayCount = 0;
        $bdayWithOffset = $bdayRows->map(function ($r) use (&$todayCount) {
            $off = $this->computeBirthdayOffsetFromYesterday((string) $r->DOB);
            if ($off === 0) $todayCount++;
            $r->DayOffset = $off;
            return $r;
        })->sort(fn ($a, $b) => $a->DayOffset <=> $b->DayOffset ?: strcmp((string) $a->Name, (string) $b->Name))
          ->take(100)->values();

        $statsMap = [];
        $bdayNumbers = $bdayWithOffset->pluck('Number')->filter()->unique()->values()->all();
        if (!empty($bdayNumbers)) {
            $statsQuery = DB::table('cld_salesmaster as sm')
                ->where('sm.flag', 1)
                ->where(fn ($w) => $w->where('sm.CustID', $custId)->orWhereRaw('? = 0', [$custId]))
                ->whereIn('sm.MemberNo', $bdayNumbers);
            if ($allowedIds !== null) $statsQuery->whereIn('sm.olId', empty($allowedIds) ? [-1] : $allowedIds);
            if ($outletId > 0) $statsQuery->where('sm.olId', $outletId);
            foreach ($statsQuery->groupBy('sm.MemberNo')->selectRaw('sm.MemberNo, COUNT(*) as TransCount, IFNULL(SUM(sm.Total), 0) as TotalSpend')->get() as $s) {
                $statsMap[strtolower(trim((string) $s->MemberNo))] = $s;
            }
        }

        $birthdays = $bdayWithOffset->map(function ($r) use ($statsMap, $canViewRevenue) {
            $key   = strtolower(trim((string) $r->Number));
            $tx    = isset($statsMap[$key]) ? (int) $statsMap[$key]->TransCount : 0;
            $spend = isset($statsMap[$key]) ? (float) $statsMap[$key]->TotalSpend : 0.0;
            $tier  = ($spend >= 5000000 || $tx >= 10) ? 'VIP' : (($spend >= 1500000 || $tx >= 4) ? 'Potential' : 'Regular');
            return [
                'number' => $r->Number, 'name' => $r->Name, 'mobile_no' => $r->MobileNo,
                'dob_text' => Carbon::parse($r->DOB)->format('d M Y'), 'day_offset' => $r->DayOffset,
                'trans_count' => $tx, 'total_spend' => $canViewRevenue ? $spend : null, 'promo_tier' => $tier,
            ];
        })->sort(fn ($a, $b) => $a['day_offset'] <=> $b['day_offset'] ?: (($b['total_spend'] ?? 0) <=> ($a['total_spend'] ?? 0)) ?: ($b['trans_count'] <=> $a['trans_count']))->values();

        $rankBase = DB::table('cld_salesmaster as sm')
            ->join('cld_member as m', fn ($j) => $j->on('m.Number', '=', 'sm.MemberNo')->on('m.CustID', '=', 'sm.CustID')->where('m.IsDeleted', '=', 0))
            ->where('sm.flag', 1)->where('sm.MemberNo', '<>', '')
            ->where('sm.BusiDate', '>=', $fromDate)
            ->whereRaw('sm.BusiDate < DATE_ADD(?, INTERVAL 1 DAY)', [$toDate])
            ->where(fn ($w) => $w->where('sm.CustID', $custId)->orWhereRaw('? = 0', [$custId]));
        if ($allowedIds !== null) $rankBase->whereIn('sm.olId', empty($allowedIds) ? [-1] : $allowedIds);
        if ($outletId > 0) $rankBase->where('sm.olId', $outletId);

        $topSpend = (clone $rankBase)->groupBy('m.Number', 'm.Name')->selectRaw('m.Number, m.Name, COUNT(*) as TransCount, IFNULL(SUM(sm.Total), 0) as TotalSpend')->orderByDesc('TotalSpend')->orderByDesc('TransCount')->limit($topLimit)->get();
        $topQty   = (clone $rankBase)->groupBy('m.Number', 'm.Name')->selectRaw('m.Number, m.Name, COUNT(*) as TransCount, IFNULL(SUM(sm.Total), 0) as TotalSpend')->orderByDesc('TransCount')->orderByDesc('TotalSpend')->limit($topLimit)->get();
        $activeRows = (clone $rankBase)->groupBy('m.Number', 'm.Name', 'm.MobileNo', 'm.Email')->selectRaw("m.Number, m.Name, IFNULL(m.MobileNo, '') as MobileNo, IFNULL(m.Email, '') as Email, COUNT(*) as TransCount, IFNULL(SUM(sm.Total), 0) as TotalSpend, MAX(sm.TransDate) as LastTransDate")->orderByDesc('LastTransDate')->get();
        $activeRevenue = (float) $activeRows->sum('TotalSpend');

        if (!$canViewRevenue) {
            $topSpend   = $topSpend->map(fn ($r) => (object) ['Number' => $r->Number, 'Name' => $r->Name, 'TransCount' => $r->TransCount, 'TotalSpend' => null]);
            $topQty     = $topQty->map(fn ($r) => (object) ['Number' => $r->Number, 'Name' => $r->Name, 'TransCount' => $r->TransCount, 'TotalSpend' => null]);
            $activeRows = $activeRows->map(fn ($r) => (object) ['Number' => $r->Number, 'Name' => $r->Name, 'MobileNo' => $r->MobileNo, 'Email' => $r->Email, 'TransCount' => $r->TransCount, 'TotalSpend' => null, 'LastTransDate' => $r->LastTransDate]);
        }

        $dailySales = (clone $rankBase)->groupByRaw('DATE(sm.BusiDate)')->selectRaw('DATE(sm.BusiDate) as dt, COUNT(*) as visits, IFNULL(SUM(sm.Total), 0) as revenue')->orderBy('dt')->get()
            ->map(fn ($r) => ['date' => Carbon::parse($r->dt)->format('d M'), 'visits' => (int) $r->visits, 'revenue' => $canViewRevenue ? (float) $r->revenue : null])->values();

        $allowedOutletCodes = $allowedIds !== null ? DB::table('cld_outlet')->whereIn('ID', empty($allowedIds) ? [-1] : $allowedIds)->pluck('Kode')->all() : null;
        $selectedOutletCode = $outletId > 0 ? DB::table('cld_outlet')->where('ID', $outletId)->value('Kode') : null;

        $ptsQ = DB::table('cld_memberpoint as p')->where('p.Busidate', '>=', $fromDate)->whereRaw('p.Busidate < DATE_ADD(?, INTERVAL 1 DAY)', [$toDate])
            ->where(fn ($w) => $w->where('p.CustID', $custId)->orWhereRaw('? = 0', [$custId]));
        if ($allowedOutletCodes !== null) $ptsQ->whereIn('p.OlNumber', empty($allowedOutletCodes) ? ['__NONE__'] : $allowedOutletCodes);
        if ($selectedOutletCode) $ptsQ->where('p.OlNumber', $selectedOutletCode);

        $dailyPoints = $ptsQ->groupByRaw('DATE(p.Busidate)')->selectRaw('DATE(p.Busidate) as dt, SUM(CASE WHEN p.PointGet > 0 THEN p.PointGet ELSE 0 END) as earned, SUM(CASE WHEN p.PointGet < 0 THEN ABS(p.PointGet) ELSE 0 END) as redeemed')->orderBy('dt')->get()
            ->map(fn ($r) => ['date' => Carbon::parse($r->dt)->format('d M'), 'earned' => round((float) $r->earned, 2), 'redeemed' => round((float) $r->redeemed, 2)])->values();

        $liabQ = DB::table('cld_member as m')->where('m.IsDeleted', 0)->where(fn ($w) => $w->where('m.CustID', $custId)->orWhereRaw('? = 0', [$custId]));
        if ($allowedIds !== null) $liabQ->whereIn('m.OutletID', empty($allowedIds) ? [-1] : $allowedIds);
        if ($outletId > 0) $liabQ->where('m.OutletID', $outletId);
        $totalOutstandingPoints = round((float) $liabQ->sum('m.Points'), 2);
        $defaultRVal = (float) (DB::table('cld_pointsetting')->where('CustID', $custId)->where('IsActive', 1)->value('RPointValue') ?? DB::table('cld_membertype')->where('CustID', $custId)->value('RPointValue') ?? 1);

        $vipQ = DB::table('cld_salesmaster as sm')
            ->join('cld_member as m', fn ($j) => $j->on('m.Number', '=', 'sm.MemberNo')->on('m.CustID', '=', 'sm.CustID')->where('m.IsDeleted', '=', 0))
            ->where('sm.flag', 1)->where('sm.MemberNo', '<>', '')
            ->where(fn ($w) => $w->where('sm.CustID', $custId)->orWhereRaw('? = 0', [$custId]));
        if ($allowedIds !== null) $vipQ->whereIn('sm.olId', empty($allowedIds) ? [-1] : $allowedIds);
        if ($outletId > 0) $vipQ->where('sm.olId', $outletId);

        $vipWatchlist = $vipQ->groupBy('m.Number', 'm.Name', 'm.MobileNo', 'm.Email')
            ->selectRaw("m.Number, m.Name, IFNULL(m.MobileNo, '') as MobileNo, IFNULL(m.Email, '') as Email, COUNT(*) as TransCount, IFNULL(SUM(sm.Total), 0) as TotalSpend, MAX(sm.TransDate) as LastTransDate, DATEDIFF(CURDATE(), DATE(MAX(sm.TransDate))) as DaysSinceVisit")
            ->havingRaw('(SUM(sm.Total) >= 5000000 OR COUNT(*) >= 10) AND MAX(sm.TransDate) < DATE_SUB(NOW(), INTERVAL 30 DAY)')
            ->orderByDesc('TotalSpend')->limit(20)->get()
            ->map(fn ($r) => [
                'Number' => $r->Number, 'Name' => $r->Name, 'MobileNo' => $r->MobileNo, 'Email' => $r->Email,
                'TransCount' => (int) $r->TransCount, 'TotalSpend' => $canViewRevenue ? (float) $r->TotalSpend : null,
                'LastTransDate' => $r->LastTransDate ? Carbon::parse($r->LastTransDate)->format('d M Y') : '-', 'DaysSinceVisit' => (int) $r->DaysSinceVisit,
            ])->values();

        return response()->json([
            'today_label' => Carbon::today()->format('d M Y'), 'date_from' => $fromDate, 'date_to' => $toDate, 'can_view_revenue' => $canViewRevenue,
            'kpi' => [
                'bday_window_count' => $windowCount, 'bday_today_count' => $todayCount,
                'top_spend_val' => $canViewRevenue ? (float) ($topSpend->first()->TotalSpend ?? 0) : null, 'top_spend_name' => $topSpend->first()->Name ?? '-',
                'top_qty_val' => (int) ($topQty->first()->TransCount ?? 0), 'top_qty_name' => $topQty->first()->Name ?? '-',
                'active_count' => $activeRows->count(), 'active_revenue' => $canViewRevenue ? $activeRevenue : null,
            ],
            'point_liability' => ['total_points' => $totalOutstandingPoints, 'redeem_value' => $canViewRevenue ? $defaultRVal : null, 'estimated_rp' => $canViewRevenue ? round($totalOutstandingPoints * $defaultRVal, 2) : null],
            'vip_watchlist' => $vipWatchlist,
            'charts' => ['daily_sales' => $dailySales, 'daily_points' => $dailyPoints],
            'birthdays' => $birthdays, 'top_spend' => $topSpend, 'top_qty' => $topQty, 'active_members' => $activeRows,
        ]);
    }

    public function executiveMemberHistory(string $memberNo)
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);
        $custId = (int) ($user->CustID ?: 29);
        $allowedIds = $user->allowedOutletIds();
        $canViewRevenue = $user->canViewRevenue();
        $memberNo = trim($memberNo);

        $member = DB::table('cld_member as m')->where('m.IsDeleted', 0)->where('m.Number', $memberNo)
            ->where(fn ($w) => $w->where('m.CustID', $custId)->orWhereRaw('? = 0', [$custId]))
            ->first(['m.Number', 'm.Name', 'm.MobileNo', 'm.Email', 'm.DOB', 'm.Points', 'm.OutletID']);
        if (!$member) return response()->json(['error' => 'Member record not found.'], 404);

        $statsQ = DB::table('cld_salesmaster as sm')->where('sm.flag', 1)->where('sm.MemberNo', $memberNo)->where(fn ($w) => $w->where('sm.CustID', $custId)->orWhereRaw('? = 0', [$custId]));
        if ($allowedIds !== null) $statsQ->whereIn('sm.olId', empty($allowedIds) ? [-1] : $allowedIds);

        $stats = (clone $statsQ)->selectRaw('COUNT(*) as TransCount, IFNULL(SUM(sm.Total), 0) as TotalSpend')->first();
        $totalTrans = (int) ($stats->TransCount ?? 0);
        $totalSpend = (float) ($stats->TotalSpend ?? 0);
        $avgSpend   = $totalTrans > 0 ? ($totalSpend / $totalTrans) : 0.0;

        $favQ = DB::table('cld_salesdetail as sd')
            ->join('cld_salesmaster as sm', fn ($j) => $j->on('sm.Number', '=', 'sd.smNo')->on('sm.olId', '=', 'sd.Outletid')->on('sm.CustID', '=', 'sd.CustID'))
            ->where('sm.flag', 1)->where('sd.flag', 1)->where('sd.Price', '>=', 0)->where('sd.Subtotal', '>=', 0)
            ->where('sm.MemberNo', $memberNo)->where(fn ($w) => $w->where('sm.CustID', $custId)->orWhereRaw('? = 0', [$custId]));
        if ($allowedIds !== null) $favQ->whereIn('sd.Outletid', empty($allowedIds) ? [-1] : $allowedIds);
        $favoriteItems = $favQ->groupBy('sd.ItemName')->selectRaw('sd.ItemName, IFNULL(SUM(sd.Qty), 0) as TotalQty')->orderByDesc('TotalQty')->limit(5)->get();

        $txQ = (clone $statsQ)->select(['sm.Number as SalesNo', 'sm.TransDate', DB::raw("IFNULL(sm.olName, '') as OutletName"), DB::raw("IFNULL(sm.PayNm, '') as PayNm"), DB::raw("IFNULL(sm.Total, 0) as Total")])
            ->orderByDesc('sm.TransDate')->limit(50)->get()
            ->map(fn ($t) => ['SalesNo' => $t->SalesNo, 'TransDate' => $t->TransDate ? Carbon::parse($t->TransDate)->format('d M Y H:i') : '-', 'OutletName' => $t->OutletName, 'PayNm' => $t->PayNm, 'Total' => $canViewRevenue ? (float) $t->Total : null]);

        $dobText = (!empty($member->DOB) && Carbon::parse($member->DOB)->year > 1900) ? Carbon::parse($member->DOB)->format('d M Y') : '-';

        return response()->json([
            'can_view_revenue' => $canViewRevenue, 'member_no' => $member->Number, 'member_name' => $member->Name,
            'mobile_no' => $member->MobileNo ?: '-', 'email' => $member->Email ?: '-', 'dob_text' => $dobText,
            'points' => (float) $member->Points, 'total_trans' => $totalTrans,
            'total_spend' => $canViewRevenue ? $totalSpend : null, 'avg_spend' => $canViewRevenue ? $avgSpend : null,
            'favorite_items' => $favoriteItems, 'transactions' => $txQ,
        ]);
    }

    public function sendPromoEmail(Request $request)
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);

        $v = $request->validate([
            'to_email'   => 'required|string|max:500',
            'subject'    => 'required|string|max:200',
            'body'       => 'required|string|max:10000',
            'attachment' => 'nullable|file|max:5120',
        ]);

        $emails = array_values(array_filter(array_map('trim', preg_split('/[,;]+/', $v['to_email']) ?: []), fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
        if (empty($emails)) return response()->json(['error' => 'No valid recipient email address provided.'], 422);

        $firstEmail = strtolower($emails[0]);
        $memberRow = DB::table('cld_member')->where('IsDeleted', 0)->whereRaw('LOWER(Email) = ?', [$firstEmail])->first();
        if ($memberRow && Schema::hasColumn('cld_member', 'promo_opt_in') && (int) $memberRow->promo_opt_in === 0) {
            return response()->json(['error' => "Member {$memberRow->Name} ({$memberRow->Number}) has unsubscribed from promotional emails."], 422);
        }

        $htmlBody = nl2br(e($v['body']));
        if ($memberRow) {
            $unsubUrl = MemberCommunicationService::unsubscribeUrl($memberRow->Number);
            $htmlBody .= "<hr style=\"border:none;border-top:1px solid #e2e8f0;margin:20px 0;\">"
                . "<p style=\"font-size:11px;color:#64748b;\">Tidak ingin menerima email promo? "
                . "<a href=\"{$unsubUrl}\" style=\"color:#475569;\">Berhenti berlangganan (Unsubscribe)</a>.</p>";
        }
        $file     = $request->file('attachment');

        try {
            Mail::html($htmlBody, function ($message) use ($emails, $v, $file) {
                $message->to($emails)->subject($v['subject']);
                if ($file) {
                    $message->attach($file->getRealPath(), ['as' => $file->getClientOriginalName(), 'mime' => $file->getMimeType()]);
                }
            });
            $this->recordAudit($user, 'SEND_PROMO_EMAIL', 'promo_email', implode(',', $emails), "Sent promo email '{$v['subject']}'");
            return response()->json(['message' => 'Promo email sent successfully!']);
        } catch (\Throwable $e) {
            $code = PortalErrorLogger::capture($e, 'ExecutiveDashboardController::sendPromoEmail', $request);
            return response()->json(['error' => "Failed to send promo email ({$code}): " . $e->getMessage(), 'error_code' => $code], 500);
        }
    }

    public function expiringPointsPreview(Request $request, PointExpiryReminderService $service)
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);
        $days = max(1, min((int) $request->query('days', 14), 90));
        $list = $service->findExpiringMembers($days, $user->allowedOutletIds());
        return response()->json([
            'days'  => $days,
            'count' => count($list),
            'items' => array_slice($list, 0, 20),
        ]);
    }

    public function sendExpiryReminders(Request $request, PointExpiryReminderService $service)
    {
        $user = $this->currentUser();
        if (!$user->isManagementAll() && !$user->isManagementLimited()) {
            abort(403, 'Only Management users can send batch expiry reminders.');
        }
        $days = max(1, min((int) $request->input('days', 14), 90));
        $res  = $service->sendReminders($days, false, $user->allowedOutletIds(), $user->Usr, $user->role_type);
        return response()->json([
            'message'  => "Expiry reminders sent: {$res['sent']} emailed, {$res['failed']} failed (out of {$res['eligible']} eligible).",
            'eligible' => $res['eligible'],
            'sent'     => $res['sent'],
            'failed'   => $res['failed'],
        ]);
    }
}
