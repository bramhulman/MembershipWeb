<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PublicJoinController;
use App\Http\Controllers\Portal\AdminPortalController;
use App\Http\Controllers\Portal\ExecutiveDashboardController;
use App\Http\Controllers\Portal\LoyaltyImpactController;
use App\Http\Controllers\Portal\MemberController;
use App\Http\Controllers\Portal\MemberTierController;
use App\Http\Controllers\Portal\PointRuleController;
use App\Http\Controllers\Portal\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));
Route::get('/join', [PublicJoinController::class, 'show'])->name('join.show');
Route::post('/join', [PublicJoinController::class, 'register'])->name('join.submit');
Route::get('/promo/unsubscribe/{member}', [PublicJoinController::class, 'unsubscribePromo'])->name('promo.unsubscribe');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');

Route::post('/forgot-password/otp', [AuthController::class, 'requestForgotOtp'])->name('forgot.otp.request');
Route::post('/forgot-password/reset', [AuthController::class, 'resetPasswordWithOtp'])->name('forgot.otp.reset');
Route::post('/member-login/otp', [AuthController::class, 'requestMemberOtp'])->name('member.otp.request');
Route::post('/member-login/verify', [AuthController::class, 'verifyMemberOtp'])->name('member.otp.verify');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [ExecutiveDashboardController::class, 'index'])->name('dashboard');

    Route::prefix('portal-api')->group(function () {
        // Member Level & Point Rules
        Route::get('/member-levels', [PointRuleController::class, 'getMemberLevels']);
        Route::post('/point-quick-setup', [PointRuleController::class, 'quickSetupPointRule']);
        Route::post('/point-settings', [PointRuleController::class, 'savePointSetting']);
        Route::put('/point-rules/{ruleId}', [PointRuleController::class, 'updatePointRule']);
        Route::patch('/point-rules/{ruleId}/toggle', [PointRuleController::class, 'togglePointRule']);

        // Member Tiers (Management CRUD, Outlet Manager View-Only)
        Route::get('/member-tiers', [MemberTierController::class, 'listMemberTiers']);
        Route::post('/member-tiers', [MemberTierController::class, 'storeMemberTier']);
        Route::put('/member-tiers/{id}', [MemberTierController::class, 'updateMemberTier']);
        Route::delete('/member-tiers/{id}', [MemberTierController::class, 'deleteMemberTier']);

        // Members
        Route::get('/members', [MemberController::class, 'listMembers']);
        Route::get('/members/export', [MemberController::class, 'exportMembers']);
        Route::get('/members/export-xlsx', [MemberController::class, 'exportMembersXlsx']);
        Route::post('/members', [MemberController::class, 'upsertMember']);
        Route::post('/members/send-invite', [MemberController::class, 'sendJoinInvite']);
        Route::delete('/members/{memberNo}', [MemberController::class, 'deleteMember']);
        Route::get('/members/{memberNo}/history', [MemberController::class, 'memberHistory']);

        // Outlets, Rewards & Reports
        Route::get('/outlets', [ReportController::class, 'listOutlets']);
        Route::get('/outlets/export-xlsx', [ReportController::class, 'exportOutletsXlsx']);
        Route::get('/rewards-matrix', [ReportController::class, 'rewardsMatrix']);
        Route::post('/rewards/{giftId}/real-cost', [ReportController::class, 'updateRewardRealCost']);
        Route::get('/budget-guardrails', [LoyaltyImpactController::class, 'budgetGuardrails']);
        Route::post('/budget-guardrails', [LoyaltyImpactController::class, 'saveBudgetGuardrails']);
        Route::get('/reports/member-transactions', [ReportController::class, 'memberReport']);
        Route::get('/reports/export-xlsx', [ReportController::class, 'exportReportXlsx']);
        Route::get('/reports/loyalty-impact', [LoyaltyImpactController::class, 'index']);
        Route::get('/reports/anomaly-cohort', [LoyaltyImpactController::class, 'anomalyAndCohort']);

        // Branch Users, Branding, Audit & Error Logs (Management All Only)
        Route::get('/users', [AdminPortalController::class, 'listBranchUsers']);
        Route::post('/users', [AdminPortalController::class, 'storeBranchUser']);
        Route::put('/users/{id}', [AdminPortalController::class, 'updateBranchUser']);
        Route::delete('/users/{id}', [AdminPortalController::class, 'softDeleteBranchUser']);
        Route::post('/users/{id}/restore', [AdminPortalController::class, 'restoreBranchUser']);
        Route::post('/branding', [AdminPortalController::class, 'updateBranding']);
        Route::delete('/branding', [AdminPortalController::class, 'resetBranding']);
        Route::get('/audit-logs', [AdminPortalController::class, 'listAuditLogs']);
        Route::get('/error-logs', [AdminPortalController::class, 'listErrorLogs']);

        // Membership Executive Dashboard
        Route::get('/executive-dashboard', [ExecutiveDashboardController::class, 'executiveDashboard']);
        Route::get('/executive-dashboard/member-history/{memberNo}', [ExecutiveDashboardController::class, 'executiveMemberHistory']);
        Route::post('/executive-dashboard/send-promo-email', [ExecutiveDashboardController::class, 'sendPromoEmail']);
        Route::get('/executive-dashboard/expiring-points', [ExecutiveDashboardController::class, 'expiringPointsPreview']);
        Route::post('/executive-dashboard/send-expiry-reminders', [ExecutiveDashboardController::class, 'sendExpiryReminders']);
    });
});
