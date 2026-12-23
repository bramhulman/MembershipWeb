<?php

namespace App\Http\Controllers;

use App\Services\MemberCommunicationService;
use App\Support\BranchBranding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PublicJoinController extends Controller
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

    public function show(Request $request)
    {
        $branding = BranchBranding::get();
        $outlets  = DB::table('cld_outlet')
            ->select(['ID', 'Kode', 'Nama', 'CustID'])
            ->orderBy('Nama')
            ->get();

        $outletParam     = trim((string) $request->query('outlet', ''));
        $emailParam      = strtolower(trim((string) $request->query('email', '')));
        $selectedOutlet  = null;
        if ($outletParam !== '') {
            $selectedOutlet = $outlets->first(fn ($o) => (string) $o->Kode === $outletParam || (string) $o->ID === $outletParam);
        }

        return view('join', [
            'branding'       => $branding,
            'outlets'        => $outlets,
            'selectedOutlet' => $selectedOutlet,
            'prefillEmail'   => filter_var($emailParam, FILTER_VALIDATE_EMAIL) ? $emailParam : '',
        ]);
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:60',
            'mobile_no'     => 'required|string|max:30',
            'email'         => 'required|email|max:120',
            'outlet_id'     => 'required|integer|min:1',
            'sex'           => 'nullable|in:M,F',
            'dob'           => 'nullable|date',
            'promo_consent' => 'nullable|boolean',
        ]);

        $outlet = DB::table('cld_outlet')->where('ID', (int) $validated['outlet_id'])->first(['ID', 'Kode', 'Nama', 'CustID']);
        if (!$outlet) {
            return response()->json(['message' => 'Selected outlet was not found.'], 422);
        }

        $custId    = (int) ($outlet->CustID ?: (DB::table('cld_cust')->value('ID') ?: 29));
        $email     = strtolower(trim((string) $validated['email']));
        $phoneInfo = $this->normalizeMobileVariants((string) $validated['mobile_no']);
        $mobile    = $phoneInfo['primary'];

        $dup = DB::table('cld_member')
            ->where('IsDeleted', 0)
            ->where(function ($q) use ($phoneInfo, $email) {
                if (!empty($phoneInfo['variants'])) {
                    $q->whereIn('MobileNo', $phoneInfo['variants']);
                }
                $q->orWhereRaw('LOWER(Email) = ?', [$email]);
            })
            ->first(['Number', 'Name']);

        if ($dup) {
            return response()->json([
                'message' => "This mobile number or email is already registered under {$dup->Name} ({$dup->Number}).",
            ], 422);
        }

        $defaultTier = DB::table('cld_membertype')
            ->where('IsActive', 1)
            ->orderBy('TierLevel')
            ->orderBy('ID')
            ->first(['ID', 'Name']);
        $tierId   = (int) ($defaultTier->ID ?? 1);
        $tierName = (string) ($defaultTier->Name ?? 'Member');

        $result = DB::transaction(function () use ($custId, $outlet, $tierId, $email, $mobile, $validated) {
            $newId    = ((int) DB::table('cld_member')->lockForUpdate()->max('ID')) + 1;
            $prefix   = str_pad((string) $custId, 3, '0', STR_PAD_LEFT);
            $memberNo = $prefix . str_pad((string) (1000000 + $newId), 7, '0', STR_PAD_LEFT);
            $now      = now();
            $dob      = !empty($validated['dob']) ? ($validated['dob'] . ' 00:00:00') : '1990-01-01 00:00:00';
            $consent  = !empty($validated['promo_consent']) ? 'OPT-IN PROMO EMAIL' : 'NO PROMO EMAIL';

            // Check active REGISTER welcome bonus rule if table exists
            $welcomePts = 0.0;
            $ruleId     = null;
            $ruleDetail = null;
            try {
                $regRule = DB::table('cld_pointrule')
                    ->where('CustID', $custId)
                    ->where('TriggerEvent', 'REGISTER')
                    ->where('IsActive', 1)
                    ->where(function ($q) use ($tierId) {
                        $q->whereNull('MemberTypeID')->orWhere('MemberTypeID', $tierId);
                    })
                    ->orderBy('Priority')
                    ->first();
                if ($regRule && (float) $regRule->FixedPoint > 0) {
                    $welcomePts = (float) $regRule->FixedPoint;
                    $ruleId     = $regRule->RuleID;
                    $ruleDetail = $regRule->RuleName;
                }
            } catch (\Throwable $e) {
                // Ignore if cld_pointrule is absent
            }

            $insertRow = [
                'ID' => $newId, 'Number' => $memberNo, 'Name' => substr(trim($validated['name']), 0, 30),
                'MemberTypeID' => $tierId,
                'JoinDate' => $now->format('Y-m-d H:i:s'),
                'ExpireDate' => $now->copy()->addYear()->format('Y-m-d H:i:s'),
                'ParentID' => $newId, 'Sex' => $validated['sex'] ?? 'M', 'Religion' => '-',
                'Address' => '', 'MobileNo' => $mobile,
                'Email' => $email, 'Status' => 'Active', 'DOB' => $dob,
                'Dmarrige' => '1900-01-01 00:00:00', 'Saldo' => 0, 'Points' => $welcomePts,
                'Notes' => "SELF REGISTERED VIA QR ({$consent})", 'CustID' => $custId,
                'OutletID' => $outlet->ID, 'LastTrans' => $now->format('Y-m-d H:i:s'),
                'psw' => 'otpOnly', 'updated' => 0, 'is_active' => 1, 'IsDeleted' => 0,
            ];
            if (Schema::hasColumn('cld_member', 'promo_opt_in')) {
                $insertRow['promo_opt_in']    = !empty($validated['promo_consent']) ? 1 : 0;
                $insertRow['promo_opt_in_at'] = $now->format('Y-m-d H:i:s');
            }
            DB::table('cld_member')->insert($insertRow);

            if ($welcomePts > 0) {
                DB::table('cld_memberpoint')->insert([
                    'memberNo'       => $memberNo,
                    'SalesNo'        => 'REG' . substr($memberNo, -5),
                    'TransDate'      => $now->format('Y-m-d H:i:s'),
                    'Busidate'       => $now->format('Y-m-d 00:00:00'),
                    'Total'          => 0,
                    'PointGet'       => $welcomePts,
                    'PointBefore'    => 0,
                    'OlNumber'       => $outlet->Kode,
                    'OlName'         => $outlet->Nama,
                    'CustID'         => $custId,
                    'flag'           => 5,
                    'Type'           => 5,
                    'Usr'            => 'QR_JOIN',
                    'Notes'          => 'Welcome Bonus (QR Self Registration)',
                    'TrxType'        => 'REGISTER',
                    'RuleID'         => $ruleId,
                    'RuleDetail'     => $ruleDetail,
                    'BasePoint'      => $welcomePts,
                    'Multiplier'     => 1,
                    'RemainingPoint' => $welcomePts,
                ]);
            }

            // Auto-provision cld_user (role_type = member) so member can log in via Email OTP later
            $usrKey = substr($memberNo, 0, 20);
            $hasUser = DB::table('cld_user')->where('Usr', $usrKey)->where('CustID', $custId)->exists();
            if (!$hasUser) {
                DB::table('cld_user')->insert([
                    'Usr'               => $usrKey,
                    'full_name'         => substr(trim($validated['name']), 0, 100),
                    'password_hash'     => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
                    'CustID'            => $custId,
                    'Email'             => $email,
                    'role_type'         => 'member',
                    'default_outlet_id' => $outlet->ID,
                    'member_no'         => $memberNo,
                    'is_active'         => 1,
                    'rptPriv'           => 0,
                    'rptf'              => 0,
                ]);
            }

            return [
                'member_no'     => $memberNo,
                'welcome_bonus' => $welcomePts,
            ];
        });

        MemberCommunicationService::sendWelcomeEmail(
            $result['member_no'],
            trim($validated['name']),
            $email,
            $outlet->Nama,
            (float) $result['welcome_bonus']
        );

        return response()->json([
            'message'       => 'Welcome! Your membership is now active.',
            'member_no'     => $result['member_no'],
            'name'          => trim($validated['name']),
            'tier_name'     => $tierName,
            'outlet_name'   => $outlet->Nama,
            'points'        => $result['welcome_bonus'],
            'welcome_bonus' => $result['welcome_bonus'],
        ], 201);
    }

    public function unsubscribePromo(Request $request, string $member)
    {
        if (!$request->hasValidSignature()) {
            abort(403, 'Invalid or expired unsubscribe link.');
        }

        $row = DB::table('cld_member')->where('Number', $member)->where('IsDeleted', 0)->first();
        if (!$row) {
            abort(404, 'Member not found.');
        }

        $upd = ['Notes' => trim(($row->Notes ? $row->Notes . ' | ' : '') . 'UNSUBSCRIBED PROMO EMAIL')];
        if (Schema::hasColumn('cld_member', 'promo_opt_in')) {
            $upd['promo_opt_in'] = 0;
        }
        DB::table('cld_member')->where('ID', $row->ID)->update($upd);

        try {
            DB::table('cld_portal_audit')->insert([
                'actor_usr'   => substr($member, 0, 20),
                'actor_role'  => 'member',
                'action'      => 'PROMO_UNSUBSCRIBE',
                'target_type' => 'cld_member',
                'target_id'   => $member,
                'summary'     => "Member {$member} unsubscribed from promotional emails",
                'ip_address'  => $request->ip(),
                'created_at'  => now()->format('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
        }

        return view('promo_unsubscribed', [
            'member'   => $row,
            'branding' => BranchBranding::get(),
        ]);
    }
}
