<?php

namespace App\Http\Controllers\Portal;

use App\Services\ExcelExportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReportController extends BasePortalController
{
    public function listOutlets()
    {
        $user    = $this->currentUser();
        $outlets = $this->getAccessibleOutlets($user);
        $brands  = DB::table('cld_brand')
            ->when($user->allowedBrandIds() !== null, fn ($q) => $q->whereIn('ID', empty($user->allowedBrandIds()) ? [-1] : $user->allowedBrandIds()))
            ->orderBy('ID')
            ->get(['ID', 'Name']);

        return response()->json(['brands' => $brands, 'outlets' => $outlets]);
    }

    public function exportOutletsXlsx(Request $request)
    {
        $user    = $this->currentUser();
        $brandId = (int) $request->query('brand_id', 0);
        $outlets = $this->getAccessibleOutlets($user)
            ->when($brandId > 0, fn ($c) => $c->where('brandID', $brandId))
            ->values();

        $rows = $outlets->map(fn ($o) => [
            (int) $o->ID, $o->Kode, $o->Nama, $o->BrandName ?: '-', $o->Telp ?: '-', $o->Alamat ?: '-',
        ])->all();

        $headers = ['Outlet ID', 'Code', 'Outlet Name', 'Brand', 'Phone', 'Address'];
        return ExcelExportService::download('outlets-export-' . now()->format('Ymd-His') . '.xlsx', $headers, $rows);
    }

    public function rewardsMatrix()
    {
        $user       = $this->currentUser();
        $allowedIds = $user->allowedOutletIds();
        $custId     = (int) ($user->CustID ?: 29);

        $hasRealCost = Schema::hasColumn('cld_gift', 'RealCost');
        $gifts = DB::table('cld_gift')
            ->where('CustomerID', $custId)
            ->selectRaw('ID, Kode, Nama, Type, Point, ' . ($hasRealCost ? 'RealCost' : '0 AS RealCost') . ', ExpireDate, CAST(Active AS UNSIGNED) as ActiveFlag, Notes')
            ->orderBy('ID')
            ->get();

        $stocks = DB::table('cld_giftstock as gs')
            ->leftJoin('cld_outlet as o', 'o.ID', '=', 'gs.OutletID')
            ->where('gs.CustomerID', $custId)
            ->when($allowedIds !== null, fn ($q) => $q->whereIn('gs.OutletID', empty($allowedIds) ? [-1] : $allowedIds))
            ->select(['gs.GiftID', 'gs.OutletID', 'gs.Qty', 'o.Kode as OutletCode', 'o.Nama as OutletName'])
            ->orderBy('o.Nama')
            ->get()
            ->groupBy('GiftID');

        $typeLabels = [1 => 'Gift', 2 => 'Voucher', 3 => 'Item'];
        $rewards = $gifts->map(function ($g) use ($stocks, $typeLabels) {
            $outletList = ($stocks[$g->ID] ?? collect())->map(fn ($s) => [
                'outlet_id'   => (int) $s->OutletID,
                'outlet_code' => $s->OutletCode ?: (string) $s->OutletID,
                'outlet_name' => $s->OutletName ?: ("Outlet #{$s->OutletID}"),
                'qty'         => (int) $s->Qty,
            ])->values()->all();

            return [
                'gift_id'     => (int) $g->ID,
                'gift_code'   => $g->Kode,
                'gift_name'   => $g->Nama,
                'type'        => $typeLabels[(int) $g->Type] ?? (string) $g->Type,
                'point_cost'  => (float) $g->Point,
                'real_cost'   => (float) ($g->RealCost ?? 0),
                'expire_date' => $g->ExpireDate,
                'is_active'   => (int) $g->ActiveFlag === 1,
                'outlets'     => $outletList,
            ];
        })->values();

        return response()->json([
            'rewards'  => $rewards,
            'can_edit' => $user->isManagementAll(),
        ]);
    }

    public function updateRewardRealCost(Request $request, int $giftId)
    {
        $user = $this->currentUser();
        $this->ensureManagementAll($user);

        $v = $request->validate([
            'real_cost' => 'required|numeric|min:0',
        ]);

        if (!Schema::hasColumn('cld_gift', 'RealCost')) {
            return response()->json(['error' => 'RealCost column is not available in cld_gift.'], 422);
        }

        $gift = DB::table('cld_gift')->where('ID', $giftId)->first(['ID', 'Nama']);
        if (!$gift) {
            return response()->json(['error' => 'Reward not found.'], 404);
        }

        DB::table('cld_gift')->where('ID', $giftId)->update(['RealCost' => (float) $v['real_cost']]);
        $this->recordAudit($user, 'UPDATE_REWARD_HPP', 'cld_gift', (string) $giftId, "Updated HPP (RealCost) for {$gift->Nama} to Rp " . number_format((float) $v['real_cost'], 0));

        return response()->json(['message' => "HPP for {$gift->Nama} updated successfully."]);
    }

    public function memberReport(Request $request)
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);
        if (!$user->canViewReports()) {
            abort(403, 'You do not have permission to view reports (rptf restriction).');
        }
        $canViewRevenue = $user->canViewRevenue();
        $allowedIds     = $user->allowedOutletIds();

        $dateFrom   = $request->query('date_from', Carbon::now()->subDays(30)->format('Y-m-d'));
        $dateTo     = $request->query('date_to', Carbon::now()->format('Y-m-d'));
        $outletId   = (int) $request->query('outlet_id', 0);
        $brandId    = (int) $request->query('brand_id', 0);
        $memberNo   = trim((string) $request->query('member_no', ''));
        $reportType = (string) $request->query('report_type', 'member_sales_summary');
        $custId     = (int) ($user->CustID ?: 29);

        if ($outletId > 0) {
            $this->assertOutletAllowed($user, $outletId);
        }

        $fromDate = Carbon::parse($dateFrom)->format('Y-m-d');
        $toDate   = Carbon::parse($dateTo)->format('Y-m-d');
        $fromTs   = Carbon::parse($dateFrom)->startOfDay()->format('Y-m-d H:i:s');
        $toTs     = Carbon::parse($dateTo)->endOfDay()->format('Y-m-d H:i:s');

        $allowedOutletCodes = $allowedIds !== null
            ? DB::table('cld_outlet')->whereIn('ID', empty($allowedIds) ? [-1] : $allowedIds)->pluck('Kode')->all()
            : null;

        $brandOutletIds = null;
        $brandOutletCodes = null;
        if ($brandId > 0) {
            $brandOutlets     = DB::table('cld_outlet')->where('brandID', $brandId)->get(['ID', 'Kode']);
            $brandOutletIds   = $brandOutlets->pluck('ID')->all();
            $brandOutletCodes = $brandOutlets->pluck('Kode')->all();
        }
        $selectedOutletCode = $outletId > 0 ? DB::table('cld_outlet')->where('ID', $outletId)->value('Kode') : null;

        if ($reportType === 'member_sales_summary') {
            $q = DB::table('cld_salesmaster as sm')
                ->join('cld_member as m', fn ($j) => $j->on('m.Number', '=', 'sm.MemberNo')->on('m.CustID', '=', 'sm.CustID')->where('m.IsDeleted', '=', 0))
                ->where('sm.flag', 1)
                ->whereBetween('sm.busiDate', [$fromDate, $toDate])
                ->where('sm.MemberNo', '<>', '')
                ->where(fn ($w) => $w->where('sm.CustID', $custId)->orWhereRaw('? = 0', [$custId]));

            if ($allowedIds !== null) $q->whereIn('sm.olId', empty($allowedIds) ? [-1] : $allowedIds);
            if ($brandOutletIds !== null) $q->whereIn('sm.olId', empty($brandOutletIds) ? [-1] : $brandOutletIds);
            if ($outletId > 0) $q->where('sm.olId', $outletId);
            if ($memberNo !== '') $q->where('m.Number', $memberNo);

            $rows = $q->groupBy('m.Number', 'm.Name')
                ->selectRaw('m.Number, m.Name, COUNT(sm.Number) as TrxCount, SUM(sm.Subtotal - sm.Discount) as Subtotal, SUM(sm.Tax) as Tax, SUM(sm.Service) as Service, SUM(sm.Discount) as Disc, SUM(sm.Total) as Total')
                ->orderByDesc('Total')->limit(500)->get();

            $summary = [
                'total_members' => $rows->count(),
                'total_trx'     => (int) $rows->sum('TrxCount'),
                'grand_total'   => $canViewRevenue ? round((float) $rows->sum('Total'), 2) : null,
                'total_disc'    => $canViewRevenue ? round((float) $rows->sum('Disc'), 2) : null,
            ];
            if (!$canViewRevenue) {
                $rows = $rows->map(fn ($r) => (object) ['Number' => $r->Number, 'Name' => $r->Name, 'TrxCount' => $r->TrxCount, 'Subtotal' => null, 'Tax' => null, 'Service' => null, 'Disc' => null, 'Total' => null]);
            }
            return response()->json(['report_type' => $reportType, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'can_view_revenue' => $canViewRevenue, 'summary' => $summary, 'rows' => $rows]);
        }

        if ($reportType === 'member_sales_detail') {
            $q = DB::table('cld_salesmaster as sm')
                ->join('cld_salesdetail as sd', fn ($j) => $j->on('sd.smNo', '=', 'sm.Number')->on('sd.OutletID', '=', 'sm.olId')->on('sd.CustID', '=', 'sm.CustID'))
                ->join('cld_member as m', fn ($j) => $j->on('m.Number', '=', 'sm.MemberNo')->on('m.CustID', '=', 'sm.CustID')->where('m.IsDeleted', '=', 0))
                ->join('cld_outlet as o', fn ($j) => $j->on('o.ID', '=', 'sm.olId')->on('o.CustID', '=', 'sm.CustID'))
                ->where('sm.flag', 1)->where('sd.flag', 1)
                ->whereBetween('sm.busiDate', [$fromDate, $toDate])
                ->where(fn ($w) => $w->where('sm.CustID', $custId)->orWhereRaw('? = 0', [$custId]));

            if ($allowedIds !== null) $q->whereIn('o.ID', empty($allowedIds) ? [-1] : $allowedIds);
            if ($brandId > 0) $q->where('o.brandID', $brandId);
            if ($outletId > 0) $q->where('o.ID', $outletId);
            if ($memberNo !== '') $q->where('m.Number', $memberNo);

            $rows = $q->selectRaw('m.Number, m.Name, sm.Number as SalesNo, sm.TransDate, o.Nama as OutletName, sd.ItemName, sd.Qty, sd.Subtotal as ItemTotal')
                ->orderByDesc('sm.TransDate')->limit(500)->get();

            $summary = [
                'total_rows'     => $rows->count(),
                'total_qty'      => round((float) $rows->sum('Qty'), 2),
                'grand_total'    => $canViewRevenue ? round((float) $rows->sum('ItemTotal'), 2) : null,
                'unique_members' => $rows->pluck('Number')->unique()->count(),
            ];
            if (!$canViewRevenue) {
                $rows = $rows->map(fn ($r) => (object) ['Number' => $r->Number, 'Name' => $r->Name, 'SalesNo' => $r->SalesNo, 'TransDate' => $r->TransDate, 'OutletName' => $r->OutletName, 'ItemName' => $r->ItemName, 'Qty' => $r->Qty, 'ItemTotal' => null]);
            }
            return response()->json(['report_type' => $reportType, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'can_view_revenue' => $canViewRevenue, 'summary' => $summary, 'rows' => $rows]);
        }

        if (in_array($reportType, ['top_member_spending', 'top_member_visit'], true)) {
            $q = DB::table('cld_salesmaster as sm')
                ->join('cld_member as m', fn ($j) => $j->on('m.Number', '=', 'sm.MemberNo')->on('m.CustID', '=', 'sm.CustID')->where('m.IsDeleted', '=', 0))
                ->join('cld_outlet as o', fn ($j) => $j->on('o.ID', '=', 'sm.olId')->on('o.CustID', '=', 'sm.CustID'))
                ->where('sm.flag', 1)->whereBetween('sm.busiDate', [$fromDate, $toDate])
                ->where('sm.MemberNo', '<>', '')
                ->where(fn ($w) => $w->where('sm.CustID', $custId)->orWhereRaw('? = 0', [$custId]));

            if ($allowedIds !== null) $q->whereIn('sm.olId', empty($allowedIds) ? [-1] : $allowedIds);
            if ($brandId > 0) $q->where('o.brandID', $brandId);
            if ($outletId > 0) $q->where('sm.olId', $outletId);
            if ($memberNo !== '') $q->where('m.Number', $memberNo);

            $orderCol = $reportType === 'top_member_visit' ? 'VisitQty' : 'TotalSpent';
            $rows = $q->groupBy('m.Number', 'm.Name')
                ->selectRaw('m.Number, m.Name, COUNT(sm.flag) as VisitQty, SUM(sm.Total) as TotalSpent')
                ->orderByDesc($orderCol)->limit(10)->get();

            $summary = ['top_count' => $rows->count(), 'total_visit' => (int) $rows->sum('VisitQty'), 'grand_total' => $canViewRevenue ? round((float) $rows->sum('TotalSpent'), 2) : null];
            if (!$canViewRevenue) {
                $rows = $rows->map(fn ($r) => (object) ['Number' => $r->Number, 'Name' => $r->Name, 'VisitQty' => $r->VisitQty, 'TotalSpent' => null]);
            }
            return response()->json(['report_type' => $reportType, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'can_view_revenue' => $canViewRevenue, 'summary' => $summary, 'rows' => $rows]);
        }

        if (in_array($reportType, ['member_trans_point', 'member_tambahan_point', 'member_pos_transaksi', 'member_reward_point'], true)) {
            $q = DB::table('cld_memberpoint as p')
                ->join('cld_member as m', fn ($j) => $j->on('p.memberNo', '=', 'm.Number')->on('p.CustID', '=', 'm.CustID')->where('m.IsDeleted', '=', 0))
                ->where('p.Busidate', '>=', $fromDate)
                ->whereRaw('p.Busidate < DATE_ADD(?, INTERVAL 1 DAY)', [$toDate])
                ->where(fn ($w) => $w->where('p.CustID', $custId)->orWhereRaw('? = 0', [$custId]));

            if ($allowedOutletCodes !== null) $q->whereIn('p.OlNumber', empty($allowedOutletCodes) ? ['__NONE__'] : $allowedOutletCodes);
            if ($brandOutletCodes !== null) $q->whereIn('p.OlNumber', empty($brandOutletCodes) ? ['__NONE__'] : $brandOutletCodes);
            if ($selectedOutletCode) $q->where('p.OlNumber', $selectedOutletCode);
            if ($memberNo !== '') $q->where('p.memberNo', $memberNo);

            if ($reportType === 'member_tambahan_point') $q->where('p.flag', 5);
            if ($reportType === 'member_pos_transaksi') $q->whereIn('p.flag', [1, 4]);
            if ($reportType === 'member_reward_point') $q->where('p.flag', 4);

            $rows = $q->selectRaw("m.Number, m.Name, p.OlNumber, p.OlName, p.SalesNo, p.TransDate, p.Total, p.PointGet, p.PointBefore, m.Points as CurrentPoints, p.Usr, p.Notes, CASE p.flag WHEN 1 THEN 'POS Transaction' WHEN 2 THEN 'Redeem Point' WHEN 4 THEN 'Reward Point' WHEN 5 THEN 'Bonus Point' ELSE COALESCE(p.TrxType, CAST(p.flag AS CHAR)) END as FlagLabel")
                ->orderBy('m.Name')->orderBy('p.TransDate')->limit(500)->get();

            $summary = [
                'total_rows' => $rows->count(), 'total_earn' => round((float) $rows->where('PointGet', '>', 0)->sum('PointGet'), 2),
                'total_redeem' => round((float) abs($rows->where('PointGet', '<', 0)->sum('PointGet')), 2), 'unique_members' => $rows->pluck('Number')->unique()->count(),
            ];
            if (!$canViewRevenue) $rows = $rows->map(function ($r) { $r->Total = null; return $r; });
            return response()->json(['report_type' => $reportType, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'can_view_revenue' => $canViewRevenue, 'summary' => $summary, 'rows' => $rows]);
        }

        if ($reportType === 'member_point_edit') {
            $q = DB::table('cld_memberpoint as mp')
                ->leftJoin('cld_member as m', fn ($j) => $j->on('mp.memberNo', '=', 'm.Number')->on('mp.CustID', '=', 'm.CustID'))
                ->where('m.IsDeleted', 0)->whereBetween('mp.Busidate', [$fromDate, $toDate])
                ->where('mp.flag', 0)->where('mp.Type', 2)
                ->where(fn ($w) => $w->where('mp.CustID', $custId)->orWhereRaw('? = 0', [$custId]));

            if ($allowedIds !== null) $q->whereIn('m.OutletID', empty($allowedIds) ? [-1] : $allowedIds);
            if ($brandOutletIds !== null) $q->whereIn('m.OutletID', empty($brandOutletIds) ? [-1] : $brandOutletIds);
            if ($outletId > 0) $q->where('m.OutletID', $outletId);
            if ($memberNo !== '') $q->where('mp.memberNo', $memberNo);

            $rows = $q->select(['mp.Usr', 'mp.Busidate', 'm.Name', 'mp.memberNo as Number', 'mp.PointGet', 'mp.PointBefore', 'mp.Notes'])
                ->orderByDesc('mp.Busidate')->limit(500)->get();

            return response()->json([
                'report_type' => $reportType, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'can_view_revenue' => $canViewRevenue,
                'summary' => ['total_rows' => $rows->count(), 'total_adjusted' => round((float) $rows->sum('PointGet'), 2), 'unique_members' => $rows->pluck('Number')->unique()->count()],
                'rows' => $rows,
            ]);
        }

        if ($reportType === 'point_ledger') {
            $q = DB::table('cld_memberpoint as mp')
                ->leftJoin('cld_member as m', 'm.Number', '=', 'mp.memberNo')
                ->whereBetween('mp.TransDate', [$fromTs, $toTs]);
            if ($allowedIds !== null) $q->whereIn('m.OutletID', empty($allowedIds) ? [-1] : $allowedIds);
            if ($outletId > 0) $q->where('m.OutletID', $outletId);
            if ($memberNo !== '') $q->where('mp.memberNo', $memberNo);

            $rows = $q->select(['mp.TransDate', 'mp.SalesNo', 'mp.memberNo as MemberNo', 'm.Name as MemberName', 'mp.OlName as OutletName', 'mp.TrxType', 'mp.PointBefore', 'mp.PointGet', 'mp.RuleDetail', 'mp.Notes'])
                ->orderByDesc('mp.TransDate')->limit(500)->get();

            return response()->json([
                'report_type' => $reportType, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'can_view_revenue' => $canViewRevenue,
                'summary' => ['total_rows' => $rows->count(), 'total_earn' => round($rows->where('PointGet', '>', 0)->sum('PointGet'), 2), 'total_redeem' => round(abs($rows->where('PointGet', '<', 0)->sum('PointGet')), 2), 'unique_members' => $rows->pluck('MemberNo')->unique()->count()],
                'rows' => $rows,
            ]);
        }

        $baseQuery = DB::table('cld_salesmaster as sm')
            ->leftJoin('cld_member as m', 'm.Number', '=', 'sm.MemberNo')
            ->where('sm.MemberNo', '>', '')->whereBetween('sm.TransDate', [$fromTs, $toTs]);
        if ($allowedIds !== null) $baseQuery->whereIn('sm.olId', empty($allowedIds) ? [-1] : $allowedIds);
        if ($outletId > 0) $baseQuery->where('sm.olId', $outletId);
        if ($memberNo !== '') $baseQuery->where('sm.MemberNo', $memberNo);

        if ($reportType === 'summary_member') {
            $rows = (clone $baseQuery)->where('sm.flag', '<>', 9)
                ->groupBy('sm.MemberNo', 'm.Name', 'm.MobileNo', 'm.Points')
                ->selectRaw('sm.MemberNo, COALESCE(m.Name, "-") as MemberName, COALESCE(m.MobileNo, "-") as MobileNo, COUNT(*) as TrxCount, SUM(sm.Subtotal) as TotalSubtotal, SUM(sm.Total) as GrandTotal, SUM(sm.getPoint) as TotalPointEarned, COALESCE(m.Points, 0) as CurrentPoints, MAX(sm.TransDate) as LastTransDate')
                ->orderByDesc('GrandTotal')->limit(300)->get();
            if (!$canViewRevenue) $rows = $rows->map(function ($r) { $r->TotalSubtotal = null; $r->GrandTotal = null; return $r; });
            return response()->json(['report_type' => $reportType, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'can_view_revenue' => $canViewRevenue, 'summary' => ['total_trx' => (int) $rows->sum('TrxCount'), 'grand_total' => $canViewRevenue ? round((float) $rows->sum('GrandTotal'), 2) : null, 'total_points' => round((float) $rows->sum('TotalPointEarned'), 2), 'unique_members' => $rows->count()], 'rows' => $rows]);
        }

        $rows = $baseQuery->select(['sm.Number as SalesNo', 'sm.TransDate', 'sm.olName as OutletName', 'sm.MemberNo', 'm.Name as MemberName', 'sm.Subtotal', 'sm.Discount', 'sm.Total', 'sm.getPoint as PointEarned', 'sm.PayNm as PaymentName', 'sm.flag', 'sm.VoidRmk'])
            ->orderByDesc('sm.TransDate')->limit(500)->get();
        $valid = $rows->filter(fn ($r) => (int) $r->flag !== 9 && empty($r->VoidRmk));
        $grandTotalVal = $canViewRevenue ? round((float) $valid->sum('Total'), 2) : null;
        if (!$canViewRevenue) $rows = $rows->map(function ($r) { $r->Subtotal = null; $r->Discount = null; $r->Total = null; return $r; });

        return response()->json(['report_type' => 'detail', 'date_from' => $dateFrom, 'date_to' => $dateTo, 'can_view_revenue' => $canViewRevenue, 'summary' => ['total_trx' => $valid->count(), 'grand_total' => $grandTotalVal, 'total_points' => round((float) $valid->sum('PointEarned'), 2), 'unique_members' => $valid->pluck('MemberNo')->unique()->count()], 'rows' => $rows]);
    }

    public function exportReportXlsx(Request $request)
    {
        $jsonResp = $this->memberReport($request);
        $data     = $jsonResp->getData(true);
        $rows     = $data['rows'] ?? [];
        $rptType  = $data['report_type'] ?? 'report';

        if (empty($rows)) {
            return ExcelExportService::download("branch-report-{$rptType}.xlsx", ['Notice'], [['No data found in selected range.']]);
        }

        $headers  = array_keys($rows[0]);
        $dataRows = array_map(fn ($r) => array_map(fn ($v) => is_numeric($v) ? (float) $v : ($v ?? ''), array_values($r)), $rows);

        return ExcelExportService::download("branch-report-{$rptType}-" . now()->format('Ymd-His') . '.xlsx', $headers, $dataRows);
    }
}
