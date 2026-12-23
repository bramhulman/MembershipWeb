<?php

namespace App\Http\Controllers\Portal;

use App\Services\ExcelExportService;
use App\Services\MemberCommunicationService;
use App\Support\BranchBranding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class MemberController extends BasePortalController
{
    private function normalizeMobileVariants(string $raw): array
    {
        $digits = preg_replace('/[^0-9]/', '', $raw) ?? '';
        if ($digits === '') {
            return ['primary' => trim($raw), 'variants' => []];
        }
        if (str_starts_with($digits, '62')) {
            $local = '0' . substr($digits, 2);
            $intl  = $digits;
        } elseif (str_starts_with($digits, '0')) {
            $local = $digits;
            $intl  = '62' . substr($digits, 1);
        } else {
            $local = $digits;
            $intl  = $digits;
        }

        return [
            'primary'  => $local,
            'variants' => array_values(array_unique(array_filter([$local, $intl, '+' . $intl, trim($raw)]))),
        ];
    }

    private function buildFilteredQuery(Request $request, $user)
    {
        $allowedIds = $user->allowedOutletIds();
        $q          = trim((string) $request->query('q', ''));
        $outletId   = (int) $request->query('outlet_id', 0);

        $query = DB::table('cld_member as m')
            ->leftJoin('cld_outlet as o', 'o.ID', '=', 'm.OutletID')
            ->leftJoin('cld_membertype as mt', 'mt.ID', '=', 'm.MemberTypeID')
            ->where('m.IsDeleted', 0);

        if ($user->isMemberRole()) {
            $query->where('m.Number', $user->member_no ?: '__NONE__');
        } else {
            if ($allowedIds !== null) {
                $query->whereIn('m.OutletID', empty($allowedIds) ? [-1] : $allowedIds);
            }
            if ($outletId > 0) {
                $this->assertOutletAllowed($user, $outletId);
                $query->where('m.OutletID', $outletId);
            }
            if ($q !== '') {
                $like = '%' . $q . '%';
                $phoneNorm = $this->normalizeMobileVariants($q);
                $query->where(function ($sub) use ($like, $phoneNorm) {
                    $sub->where('m.Number', 'LIKE', $like)
                        ->orWhere('m.Name', 'LIKE', $like)
                        ->orWhere('m.MobileNo', 'LIKE', $like)
                        ->orWhere('m.Email', 'LIKE', $like);
                    if (!empty($phoneNorm['variants'])) {
                        $sub->orWhereIn('m.MobileNo', $phoneNorm['variants']);
                    }
                });
            }
        }

        return $query;
    }

    public function listMembers(Request $request)
    {
        $user    = $this->currentUser();
        $perPage = min(max((int) $request->query('per_page', 25), 5), 100);
        $page    = max((int) $request->query('page', 1), 1);

        $query = $this->buildFilteredQuery($request, $user);
        $total = (clone $query)->count();
        $rows  = $query->select([
                'm.ID', 'm.Number', 'm.Name', 'm.MobileNo', 'm.Email', 'm.Sex', 'm.DOB', 'm.Address',
                'm.JoinDate', 'm.Points', 'm.Saldo', 'm.is_active',
                'm.MemberTypeID', 'mt.Name as TierName',
                'm.OutletID', 'o.Kode as OutletCode', 'o.Nama as OutletName',
            ])
            ->orderByDesc('m.ID')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get();

        $tiers = DB::table('cld_membertype')->select(['ID', 'Name'])->orderBy('ID')->get();

        return response()->json([
            'total'    => $total,
            'page'     => $page,
            'per_page' => $perPage,
            'members'  => $rows,
            'outlets'  => $this->getAccessibleOutlets($user),
            'tiers'    => $tiers,
        ]);
    }

    public function exportMembers(Request $request)
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);

        $rows = $this->buildFilteredQuery($request, $user)->select([
            'm.Number', 'm.Name', 'm.MobileNo', 'm.Email', 'm.Sex', 'm.Address',
            'm.JoinDate', 'm.Points', 'mt.Name as TierName', 'o.Kode as OutletCode', 'o.Nama as OutletName',
        ])->orderByDesc('m.ID')->limit(10000)->get();

        $filename = 'members-export-' . now()->format('Ymd-His') . '.csv';
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Member No', 'Name', 'Mobile No', 'Email', 'Gender', 'Address', 'Join Date', 'Points', 'Tier', 'Outlet Code', 'Outlet Name']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->Number, $r->Name, $r->MobileNo, $r->Email, $r->Sex, $r->Address,
                    $r->JoinDate, $r->Points, $r->TierName, $r->OutletCode, $r->OutletName,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportMembersXlsx(Request $request)
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);

        $rows = $this->buildFilteredQuery($request, $user)->select([
            'm.Number', 'm.Name', 'm.MobileNo', 'm.Email', 'm.Sex', 'm.Address',
            'm.JoinDate', 'm.Points', 'mt.Name as TierName', 'o.Kode as OutletCode', 'o.Nama as OutletName',
        ])->orderByDesc('m.ID')->limit(10000)->get()->map(fn ($r) => [
            $r->Number, $r->Name, $r->MobileNo, $r->Email, $r->Sex, $r->Address,
            $r->JoinDate, (float) $r->Points, $r->TierName, $r->OutletCode, $r->OutletName,
        ])->all();

        $headers = ['Member No', 'Name', 'Mobile No', 'Email', 'Gender', 'Address', 'Join Date', 'Points', 'Tier', 'Outlet Code', 'Outlet Name'];
        return ExcelExportService::download('members-export-' . now()->format('Ymd-His') . '.xlsx', $headers, $rows);
    }

    public function upsertMember(Request $request)
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);

        $validated = $request->validate([
            'member_no'      => 'nullable|string|max:50',
            'name'           => 'required|string|max:60',
            'mobile_no'      => 'required|string|max:30',
            'email'          => 'nullable|email|max:120',
            'outlet_id'      => 'required|integer|min:1',
            'member_type_id' => 'required|integer|min:1',
            'sex'            => 'nullable|in:M,F',
            'dob'            => 'nullable|date',
            'address'        => 'nullable|string|max:200',
        ]);

        $outletId = (int) $validated['outlet_id'];
        $this->assertOutletAllowed($user, $outletId);

        $custId    = (int) ($user->CustID ?: 29);
        $memberNo  = trim((string) ($validated['member_no'] ?? ''));
        $email     = strtolower(trim((string) ($validated['email'] ?? '')));
        $phoneInfo = $this->normalizeMobileVariants((string) $validated['mobile_no']);
        $mobile    = $phoneInfo['primary'];

        $existing = $memberNo !== ''
            ? DB::table('cld_member')->where('Number', $memberNo)->where('IsDeleted', 0)->first()
            : null;

        // Prevent duplicate registration by normalized MobileNo or Email
        $dupQuery = DB::table('cld_member')->where('IsDeleted', 0);
        if ($existing) {
            $dupQuery->where('ID', '!=', $existing->ID);
        }
        $dup = (clone $dupQuery)->where(function ($q) use ($phoneInfo, $email) {
            if (!empty($phoneInfo['variants'])) {
                $q->whereIn('MobileNo', $phoneInfo['variants']);
            }
            if ($email !== '') {
                $q->orWhereRaw('LOWER(Email) = ?', [$email]);
            }
        })->first(['Number', 'Name', 'MobileNo', 'Email']);

        if ($dup) {
            return response()->json([
                'message' => "Duplicate member detected: {$dup->Name} ({$dup->Number}) already uses this mobile number or email.",
            ], 422);
        }

        if ($existing) {
            $this->assertOutletAllowed($user, (int) $existing->OutletID);
            $updateData = [
                'Name'         => substr($validated['name'], 0, 30),
                'MobileNo'     => $mobile,
                'Email'        => $email,
                'OutletID'     => $outletId,
                'MemberTypeID' => (int) $validated['member_type_id'],
                'Sex'          => $validated['sex'] ?? ($existing->Sex ?: 'M'),
                'Address'      => $validated['address'] ?? '',
            ];
            if (!empty($validated['dob'])) {
                $updateData['DOB'] = $validated['dob'] . ' 00:00:00';
            }
            DB::table('cld_member')->where('ID', $existing->ID)->update($updateData);
            $this->recordAudit($user, 'UPDATE_MEMBER', 'cld_member', $memberNo, "Updated member {$memberNo}");
            return response()->json(['message' => "Member {$memberNo} updated successfully."]);
        }

        $memberNo = DB::transaction(function () use ($custId, $outletId, $memberNo, $email, $mobile, $validated) {
            $newId = ((int) DB::table('cld_member')->lockForUpdate()->max('ID')) + 1;
            if ($memberNo === '') {
                $prefix   = str_pad((string) $custId, 3, '0', STR_PAD_LEFT);
                $memberNo = $prefix . str_pad((string) (1000000 + $newId), 7, '0', STR_PAD_LEFT);
            }
            $now = now();
            $dob = !empty($validated['dob']) ? ($validated['dob'] . ' 00:00:00') : '1990-01-01 00:00:00';
            DB::table('cld_member')->insert([
                'ID' => $newId, 'Number' => $memberNo, 'Name' => substr($validated['name'], 0, 30),
                'MemberTypeID' => (int) $validated['member_type_id'],
                'JoinDate' => $now->format('Y-m-d H:i:s'),
                'ExpireDate' => $now->copy()->addYear()->format('Y-m-d H:i:s'),
                'ParentID' => $newId, 'Sex' => $validated['sex'] ?? 'M', 'Religion' => '-',
                'Address' => $validated['address'] ?? '', 'MobileNo' => $mobile,
                'Email' => $email, 'Status' => 'Active', 'DOB' => $dob,
                'Dmarrige' => '1900-01-01 00:00:00', 'Saldo' => 0, 'Points' => 0,
                'Notes' => 'REGISTERED VIA BRANCH DASHBOARD', 'CustID' => $custId,
                'OutletID' => $outletId, 'LastTrans' => $now->format('Y-m-d H:i:s'),
                'psw' => 'otpOnly', 'updated' => 0, 'is_active' => 1, 'IsDeleted' => 0,
            ]);
            return $memberNo;
        });

        $this->recordAudit($user, 'CREATE_MEMBER', 'cld_member', $memberNo, "Registered new member {$memberNo}");
        if ($email !== '') {
            $outletName = (string) (DB::table('cld_outlet')->where('ID', $outletId)->value('Nama') ?? 'Outlet');
            MemberCommunicationService::sendWelcomeEmail($memberNo, trim($validated['name']), $email, $outletName, 0);
        }
        return response()->json(['message' => "New member {$memberNo} registered successfully."], 201);
    }

    public function deleteMember(string $memberNo)
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);

        $member = DB::table('cld_member')->where('Number', $memberNo)->where('IsDeleted', 0)->first();
        if (!$member) {
            return response()->json(['error' => 'Member not found.'], 404);
        }
        $this->assertOutletAllowed($user, (int) $member->OutletID);

        DB::table('cld_member')->where('ID', $member->ID)->update(['IsDeleted' => 1, 'is_active' => 0]);
        $this->recordAudit($user, 'DELETE_MEMBER', 'cld_member', $memberNo, "Deactivated member {$memberNo}");
        return response()->json(['message' => "Member {$memberNo} deactivated (soft-deleted)."]);
    }

    public function memberHistory(string $memberNo)
    {
        $user = $this->currentUser();
        if ($user->isMemberRole() && strcasecmp((string) $user->member_no, $memberNo) !== 0) {
            abort(403, 'You can only view your own transaction history.');
        }

        $member = DB::table('cld_member')->where('Number', $memberNo)->where('IsDeleted', 0)->first();
        if (!$member) {
            return response()->json(['error' => 'Member not found.'], 404);
        }
        if (!$user->isMemberRole()) {
            $this->assertOutletAllowed($user, (int) $member->OutletID);
        }

        $sales = DB::table('cld_salesmaster')
            ->where('MemberNo', $memberNo)
            ->orderByDesc('TransDate')
            ->limit(30)
            ->get(['Number', 'TransDate', 'olName', 'Subtotal', 'Discount', 'Total', 'getPoint', 'PayNm', 'flag', 'VoidRmk']);

        $points = DB::table('cld_memberpoint')
            ->where('memberNo', $memberNo)
            ->orderByDesc('TransDate')
            ->limit(30)
            ->get(['SalesNo', 'TransDate', 'Total', 'PointGet', 'PointBefore', 'OlName', 'TrxType', 'RuleDetail', 'Notes']);

        return response()->json(['member_no' => $memberNo, 'sales' => $sales, 'points' => $points]);
    }

    public function sendJoinInvite(Request $request)
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);

        $validated = $request->validate([
            'email'     => 'required|email|max:120',
            'outlet_id' => 'required|integer|min:1',
        ]);

        $outletId = (int) $validated['outlet_id'];
        $this->assertOutletAllowed($user, $outletId);

        $email = strtolower(trim((string) $validated['email']));
        $existing = DB::table('cld_member')
            ->where('IsDeleted', 0)
            ->whereRaw('LOWER(Email) = ?', [$email])
            ->first(['Number', 'Name']);

        if ($existing) {
            return response()->json([
                'message' => "Email {$email} is already registered to {$existing->Name} ({$existing->Number}).",
            ], 422);
        }

        $outlet = DB::table('cld_outlet')->where('ID', $outletId)->first(['ID', 'Kode', 'Nama']);
        if (!$outlet) {
            return response()->json(['message' => 'Selected outlet not found.'], 422);
        }

        $branding = BranchBranding::get();
        $brandTitle = $branding['brand_title'] ?? 'Membership';
        $joinUrl = route('join.show', [
            'outlet' => $outlet->Kode ?: $outlet->ID,
            'email'  => $email,
        ]);

        $body = "Hello,\n\n"
            . "You are invited to join {$brandTitle} ({$outlet->Nama}).\n"
            . "Please complete your quick membership registration using the link below:\n\n"
            . "{$joinUrl}\n\n"
            . "Thank you,\n{$brandTitle}";

        Mail::raw($body, function ($msg) use ($email, $brandTitle) {
            $msg->to($email)->subject("{$brandTitle} — Complete Your Membership Registration");
        });

        $this->recordAudit($user, 'SEND_JOIN_INVITE', 'cld_member', $email, "Sent self-registration link to {$email} for outlet {$outlet->Nama}");

        return response()->json([
            'message'  => "Registration link sent to {$email} ({$outlet->Nama}).",
            'join_url' => $joinUrl,
        ]);
    }
}
