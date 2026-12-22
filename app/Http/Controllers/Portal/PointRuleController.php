<?php

namespace App\Http\Controllers\Portal;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PointRuleController extends BasePortalController
{
    public function getMemberLevels()
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);
        $custId = (int) ($user->CustID ?: 29);

        $memberTypes = DB::table('cld_membertype')
            ->select(['ID', 'Name', 'TierLevel', 'EarnMultiplier'])
            ->orderBy('ID')
            ->get();

        $settings = DB::table('cld_pointsetting as ps')
            ->leftJoin('cld_membertype as mt', 'mt.ID', '=', 'ps.MemberTypeID')
            ->where('ps.CustID', $custId)
            ->select([
                'ps.CustID', 'ps.MemberTypeID', 'mt.Name as TierName', 'mt.EarnMultiplier',
                'ps.PointValue', 'ps.RPointValue', 'ps.MinRedeemPoint', 'ps.RedeemStep',
                'ps.MaxRedeemPercent', 'ps.DefaultExpiryMonths', 'ps.IsActive',
            ])
            ->orderBy('ps.MemberTypeID')
            ->get();

        $rules = DB::table('cld_pointrule as pr')
            ->leftJoin('cld_membertype as mt', 'mt.ID', '=', 'pr.MemberTypeID')
            ->where('pr.CustID', $custId)
            ->select([
                'pr.RuleID', 'pr.CustID', 'pr.MemberTypeID', 'mt.Name as TierName',
                'pr.RuleName', 'pr.TriggerEvent', 'pr.CalcType', 'pr.BaseAmount',
                'pr.EarnPercent', 'pr.SpendStep', 'pr.PointPerStep', 'pr.FixedPoint',
                'pr.Multiplier', 'pr.MinTrans', 'pr.Priority', 'pr.StackMode', 'pr.IsActive',
            ])
            ->orderBy('pr.Priority')
            ->orderBy('pr.RuleID')
            ->get();

        return response()->json([
            'can_edit'       => $user->isManagementAll(),
            'member_types'   => $memberTypes,
            'point_settings' => $settings,
            'point_rules'    => $rules,
        ]);
    }

    public function quickSetupPointRule(Request $request)
    {
        $user = $this->currentUser();
        $this->ensureManagementAll($user);

        $validated = $request->validate([
            'member_type_id'        => 'required|integer|min:1',
            'preset_type'           => 'required|in:nominal,percentage',
            'spend_step'            => 'required_if:preset_type,nominal|nullable|numeric|min:1',
            'point_per_step'        => 'required_if:preset_type,nominal|nullable|numeric|min:0.01',
            'earn_percent'          => 'required_if:preset_type,percentage|nullable|numeric|min:0.01|max:100',
            'base_amount'           => 'nullable|in:SUBTOTAL,AFTER_DISCOUNT,TOTAL_INCL_TAX',
            'min_trans'             => 'nullable|numeric|min:0',
            'deactivate_other_tier' => 'nullable|boolean',
        ]);

        $custId = (int) ($user->CustID ?: 29);
        $mtId   = (int) $validated['member_type_id'];
        $tierNm = DB::table('cld_membertype')->where('ID', $mtId)->value('Name') ?: "Tier #{$mtId}";

        if ($validated['preset_type'] === 'nominal') {
            $step = (float) $validated['spend_step'];
            $pts  = (float) $validated['point_per_step'];
            $ruleName = substr("{$tierNm} - Rp " . number_format($step, 0, ',', '.') . " = {$pts} Pt", 0, 60);
            $payload = [
                'CustID' => $custId, 'MemberTypeID' => $mtId, 'RuleName' => $ruleName,
                'TriggerEvent' => 'PURCHASE', 'CalcType' => 'PER_STEP',
                'BaseAmount' => $validated['base_amount'] ?? 'AFTER_DISCOUNT',
                'EarnPercent' => 0, 'SpendStep' => $step, 'PointPerStep' => $pts,
                'FixedPoint' => 0, 'Multiplier' => 1, 'MinTrans' => (float) ($validated['min_trans'] ?? $step),
                'RoundingMode' => 'FLOOR', 'ScopeType' => 'ALL', 'Priority' => 10,
                'StackMode' => 'STACK', 'ApplyTierMultiplier' => 1, 'IsActive' => 1,
            ];
        } else {
            $pct  = (float) $validated['earn_percent'];
            $base = $validated['base_amount'] ?? 'SUBTOTAL';
            $ruleName = substr("{$tierNm} - {$pct}% of {$base}", 0, 60);
            $payload = [
                'CustID' => $custId, 'MemberTypeID' => $mtId, 'RuleName' => $ruleName,
                'TriggerEvent' => 'PURCHASE', 'CalcType' => 'PERCENT',
                'BaseAmount' => $base, 'EarnPercent' => $pct, 'SpendStep' => 0,
                'PointPerStep' => 0, 'FixedPoint' => 0, 'Multiplier' => 1,
                'MinTrans' => (float) ($validated['min_trans'] ?? 0),
                'RoundingMode' => 'FLOOR', 'ScopeType' => 'ALL', 'Priority' => 10,
                'StackMode' => 'STACK', 'ApplyTierMultiplier' => 1, 'IsActive' => 1,
            ];
        }

        $ruleId = DB::transaction(function () use ($custId, $mtId, $validated, $payload) {
            if ($validated['deactivate_other_tier'] ?? true) {
                DB::table('cld_pointrule')
                    ->where('CustID', $custId)
                    ->where('MemberTypeID', $mtId)
                    ->where('TriggerEvent', 'PURCHASE')
                    ->update(['IsActive' => 0]);
            }
            return DB::table('cld_pointrule')->insertGetId($payload);
        });

        $this->recordAudit($user, 'QUICK_SETUP_RULE', 'cld_pointrule', (string) $ruleId, "Created quick rule '{$payload['RuleName']}'", $payload);
        return response()->json(['message' => "Quick rule #{$ruleId} ({$payload['RuleName']}) activated."], 201);
    }

    public function savePointSetting(Request $request)
    {
        $user = $this->currentUser();
        $this->ensureManagementAll($user);

        $validated = $request->validate([
            'member_type_id'        => 'required|integer|min:1',
            'point_value'           => 'required|numeric|min:0.01',
            'r_point_value'         => 'nullable|numeric|min:0',
            'min_redeem_point'      => 'required|numeric|min:0',
            'redeem_step'           => 'nullable|numeric|min:1',
            'max_redeem_percent'    => 'required|numeric|min:0|max:100',
            'default_expiry_months' => 'nullable|integer|min:1|max:120',
            'earn_multiplier'       => 'nullable|numeric|min:0.1|max:50',
        ]);

        $custId = (int) ($user->CustID ?: 29);
        $mtId   = (int) $validated['member_type_id'];

        DB::transaction(function () use ($custId, $mtId, $validated) {
            DB::table('cld_pointsetting')->updateOrInsert(
                ['CustID' => $custId, 'MemberTypeID' => $mtId],
                [
                    'PointValue'          => (float) $validated['point_value'],
                    'RPointValue'         => $validated['r_point_value'] ?? null,
                    'MinRedeemPoint'      => (float) $validated['min_redeem_point'],
                    'RedeemStep'          => (float) ($validated['redeem_step'] ?? 1),
                    'MaxRedeemPercent'    => (float) $validated['max_redeem_percent'],
                    'DefaultExpiryMonths' => $validated['default_expiry_months'] ?? 12,
                    'IsActive'            => 1,
                ]
            );

            if (isset($validated['earn_multiplier'])) {
                DB::table('cld_membertype')->where('ID', $mtId)->update(['EarnMultiplier' => (float) $validated['earn_multiplier']]);
            }
        });

        $this->recordAudit($user, 'SAVE_POINT_SETTING', 'cld_pointsetting', (string) $mtId, "Saved point/redeem settings for tier #{$mtId}", $validated);
        return response()->json(['message' => 'Point settings saved successfully.']);
    }

    public function togglePointRule(int $ruleId)
    {
        $user = $this->currentUser();
        $this->ensureManagementAll($user);

        $rule = DB::table('cld_pointrule')->where('RuleID', $ruleId)->first();
        if (!$rule) {
            return response()->json(['error' => 'Rule not found.'], 404);
        }
        $next = ((int) $rule->IsActive === 1) ? 0 : 1;
        DB::table('cld_pointrule')->where('RuleID', $ruleId)->update(['IsActive' => $next]);
        $this->recordAudit($user, 'TOGGLE_POINT_RULE', 'cld_pointrule', (string) $ruleId, "Toggled rule #{$ruleId} ({$rule->RuleName}) to " . ($next ? 'Active' : 'Inactive'));

        return response()->json(['message' => 'Rule status updated.', 'is_active' => $next]);
    }

    public function updatePointRule(Request $request, int $ruleId)
    {
        $user = $this->currentUser();
        $this->ensureManagementAll($user);

        $rule = DB::table('cld_pointrule')->where('RuleID', $ruleId)->first();
        if (!$rule) {
            return response()->json(['error' => 'Rule not found.'], 404);
        }

        $validated = $request->validate([
            'rule_name'      => 'required|string|max:60',
            'member_type_id' => 'required|integer|min:1',
            'calc_type'      => 'required|in:PER_STEP,PERCENT',
            'base_amount'    => 'required|in:SUBTOTAL,AFTER_DISCOUNT,TOTAL_INCL_TAX',
            'spend_step'     => 'nullable|numeric|min:0',
            'point_per_step' => 'nullable|numeric|min:0',
            'earn_percent'   => 'nullable|numeric|min:0|max:100',
            'min_trans'      => 'nullable|numeric|min:0',
            'is_active'      => 'required|boolean',
        ]);

        DB::table('cld_pointrule')->where('RuleID', $ruleId)->update([
            'MemberTypeID' => (int) $validated['member_type_id'],
            'RuleName'     => $validated['rule_name'],
            'CalcType'     => $validated['calc_type'],
            'BaseAmount'   => $validated['base_amount'],
            'SpendStep'    => $validated['calc_type'] === 'PER_STEP' ? (float) ($validated['spend_step'] ?? 0) : 0,
            'PointPerStep' => $validated['calc_type'] === 'PER_STEP' ? (float) ($validated['point_per_step'] ?? 0) : 0,
            'EarnPercent'  => $validated['calc_type'] === 'PERCENT' ? (float) ($validated['earn_percent'] ?? 0) : 0,
            'MinTrans'     => (float) ($validated['min_trans'] ?? 0),
            'IsActive'     => $validated['is_active'] ? 1 : 0,
        ]);

        $this->recordAudit($user, 'UPDATE_POINT_RULE', 'cld_pointrule', (string) $ruleId, "Updated rule #{$ruleId} ({$validated['rule_name']})", $validated);
        return response()->json(['message' => "Point rule #{$ruleId} updated successfully."]);
    }
}
