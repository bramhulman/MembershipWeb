{{-- ==================== TAB 10: ROLE-AWARE USER GUIDE & MANUAL ==================== --}}
<section id="tab-manual" class="tab-panel d-none">
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h2 class="h5 fw-bold mb-1">
                    <i class="fa-solid fa-book-open text-primary me-2"></i>User Guide &amp; Operational Manual
                </h2>
                <div class="small text-muted">
                    Tailored to your current account role and permissions.
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2">
                    Role: {{ $user->roleLabel() }}
                </span>
                @if(!$user->isMemberRole())
                    <span class="badge bg-info-subtle text-dark border px-3 py-2">
                        Outlets: {{ $outlets->count() }}
                    </span>
                    <span class="badge bg-light text-dark border px-3 py-2">
                        Reports (rptf): {{ $user->canViewReports() ? 'Allowed' : 'Restricted' }}
                    </span>
                    <span class="badge bg-light text-dark border px-3 py-2">
                        Revenue (rptPriv): {{ $user->canViewRevenue() ? 'Visible' : 'Masked' }}
                    </span>
                @endif
            </div>
        </div>
    </div>

    @if($user->isManagementAll())
        {{-- MANAGEMENT ALL ACCESS GUIDE --}}
        <div class="row g-3">
            <div class="col-12 col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold"><i class="fa-solid fa-gauge-high text-primary me-2"></i>1. Executive Dashboard</div>
                    <div class="card-body small">
                        <ul class="mb-0 ps-3 d-flex flex-column gap-2">
                            <li><strong>KPI &amp; Trend Charts</strong>: Monitor Birthdays (D-1 to D+7), Top Spend, Most Frequent, Active Members, Daily Revenue &amp; Visits, and Points Earned vs Redeemed.</li>
                            <li><strong>Point Liability, Expiry Reminders &amp; VIP Watchlist</strong>: Track total unredeemed points, estimated Rp redeem liability, and members with points expiring within 14 days (click <em>Remind</em> to send email reminders, also scheduled daily at 09:00).</li>
                            <li><strong>Member Insights</strong>: Click any member row or <em>History</em> button to view lifetime spend, Top 5 Favorite Menu Items, and Last 50 Transactions.</li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold"><i class="fa-solid fa-sliders text-warning me-2"></i>2. Earning &amp; Redeem Point Rules</div>
                    <div class="card-body small">
                        <ul class="mb-0 ps-3 d-flex flex-column gap-2">
                            <li><strong>Quick Point Rule Setup</strong>: Use 1-click preset pills (<em>10rb = 1 Pt</em>, <em>Cashback 5%</em>, <em>100rb = 1 Pt</em>) or choose <em>Type 1: Nominal Spend Step</em> / <em>Type 2: Percentage</em>. Verify with the <strong>Live Simulator</strong> before applying.</li>
                            <li><strong>Deactivate Existing Active Rules</strong>: Keep checked to avoid double/stacked points. If multiple rules are active on the same tier, a red <strong>Stacked Rules Warning</strong> will highlight them; use <strong>Toggle</strong> or click any row to edit.</li>
                            <li><strong>Redeem &amp; Tier Multiplier</strong>: Set <em>Redeem Value (Rp/Pt)</em>, <em>Min Redeem Pt</em>, <em>Redeem Step (Pt)</em>, <em>Max Redeem (%)</em>, <em>Expiry (Months)</em>, and <em>Earn Multiplier (x)</em>, then verify using the <strong>Live Redeem Preview</strong>.</li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold"><i class="fa-solid fa-users text-info me-2"></i>3. Tiers, Members, Outlets &amp; Reports</div>
                    <div class="card-body small">
                        <ul class="mb-0 ps-3 d-flex flex-column gap-2">
                            <li><strong>Member Tier &amp; Members</strong>: Full CRUD access with automatic phone normalization (<code>628</code> &rarr; <code>08</code>), duplicate phone/email protection, and optional Birth Date. Use the <strong>Paper Plane icon</strong> at the cashier to send a pre-tagged registration link to a customer's email, or the <strong>QR icon</strong> to generate a self-registration QR poster (<code>/join?outlet=...</code>).</li>
                            <li><strong>Outlets &amp; Brands</strong>: Click a Brand on the left to filter outlets; click any outlet row for full address/phone details, or export to CSV/Excel.</li>
                            <li><strong>Loyalty Impact, Budget Guardrails &amp; Anomaly/Cohort</strong>: Open <em>Member Reports</em> for <strong>Loyalty Impact &amp; RFM</strong> (Member vs Non-Member AOV Lift, Repeat Rate, Promo Budget Guardrails at 80%/100%, and RFM Promo Email) and <strong>Anomaly &amp; Cohort</strong> (flagging large/unexplained point adjustments and 6-month retention cohorts). Set <em>HPP (Real Cost)</em> on each reward in <em>Rewards</em>.</li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold"><i class="fa-solid fa-user-shield text-success me-2"></i>4. Administration, Soft Delete &amp; Logs</div>
                    <div class="card-body small">
                        <ul class="mb-0 ps-3 d-flex flex-column gap-2">
                            <li><strong>Branch Users</strong>: Create/edit users, assign roles (<em>Management All</em>, <em>Multi-Outlet</em>, <em>Outlet Manager</em>, <em>Member</em>), and control <code>rptf</code> (report access) &amp; <code>rptPriv</code> (revenue visibility).</li>
                            <li><strong>Soft Delete &amp; Restore</strong>: Deleting a user marks them inactive (<code>is_active=0</code>) so they can be restored anytime.</li>
                            <li><strong>Branding, Audit &amp; Error Logs</strong>: Double-click the top-left logo to customize branch logo/title (<em>Management All</em> only). Inspect all admin changes in <em>Audit Log</em> and system exceptions in <em>Error Logs</em>.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    @elseif($user->isManagementLimited())
        {{-- MANAGEMENT LIMITED GUIDE --}}
        <div class="row g-3">
            <div class="col-12 col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold"><i class="fa-solid fa-gauge-high text-primary me-2"></i>1. Multi-Outlet Executive Dashboard &amp; Members</div>
                    <div class="card-body small">
                        <ul class="mb-0 ps-3 d-flex flex-column gap-2">
                            <li><strong>Scoped Data</strong>: All KPIs, charts, birthdays, rankings, and active members are automatically filtered to your <strong>{{ $outlets->count() }} assigned outlets</strong>.</li>
                            <li><strong>Members &amp; Member Tier</strong>: You have full CRUD access to register/edit/deactivate members in your outlets and manage <strong>Member Tiers</strong>. Click any row to open the detail/edit popup.</li>
                            <li><strong>Promo Email</strong>: Send birthday or win-back promo emails directly from Active Members or VIP Retention Watchlist.</li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold"><i class="fa-solid fa-chart-line text-success me-2"></i>2. Point Rules (Read-Only) &amp; Reports</div>
                    <div class="card-body small">
                        <ul class="mb-0 ps-3 d-flex flex-column gap-2">
                            <li><strong>Member Level &amp; Points</strong>: Read-only view. Only <em>Management (All Access)</em> can modify earning/redeem rules.</li>
                            <li><strong>Outlets, Brands &amp; Rewards</strong>: Click a Brand to filter your assigned outlets, click any outlet row for details, and inspect reward stock per outlet.</li>
                            <li><strong>Reports</strong>: {{ $user->canViewReports() ? 'You can run all 9 Member Reports for your assigned outlets and export to CSV/Excel.' : 'Report access is currently restricted (rptf = 0) for your account.' }} {{ !$user->canViewRevenue() ? 'Monetary/revenue totals are masked (rptPriv = 0).' : '' }}</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    @elseif($user->isOutletManager())
        {{-- OUTLET MANAGER GUIDE --}}
        <div class="row g-3">
            <div class="col-12 col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold"><i class="fa-solid fa-store text-primary me-2"></i>1. Single-Outlet Operations</div>
                    <div class="card-body small">
                        <ul class="mb-0 ps-3 d-flex flex-column gap-2">
                            <li><strong>Executive Dashboard</strong>: Shows birthdays, top spenders, frequent visitors, and active members specifically for your assigned outlet.</li>
                            <li><strong>Members</strong>: Register new walk-in members, search by phone/email/member number, edit member details (click any row), view point/sales history, or export to CSV/Excel.</li>
                            <li><strong>Member Tier &amp; Point Rules</strong>: View-only reference so you can explain tier multipliers and point/redeem rules to customers.</li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold"><i class="fa-solid fa-gift text-rose-300 me-2"></i>2. Rewards, Reports &amp; Account Security</div>
                    <div class="card-body small">
                        <ul class="mb-0 ps-3 d-flex flex-column gap-2">
                            <li><strong>Rewards</strong>: Check active reward items/vouchers and available stock at your outlet.</li>
                            <li><strong>Reports</strong>: {{ $user->canViewReports() ? 'Access Member Reports scoped to your outlet and export to CSV/Excel/Print.' : 'Report menu is restricted (rptf = 0). Contact Management if you need report access.' }} {{ !$user->canViewRevenue() ? 'Revenue figures are masked (rptPriv = 0).' : '' }}</li>
                            <li><strong>Forgot Password</strong>: If you ever forget your password, use <em>Forgot Password?</em> on the login page to reset via 6-digit Email OTP.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    @else
        {{-- MEMBER PORTAL GUIDE --}}
        <div class="row g-3">
            <div class="col-12 col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold"><i class="fa-solid fa-qrcode text-primary me-2"></i>1. Digital Member Card &amp; Points</div>
                    <div class="card-body small">
                        <ul class="mb-0 ps-3 d-flex flex-column gap-2">
                            <li><strong>Scan at POS</strong>: Open <em>Profile &amp; History</em> to display your <strong>Digital Member Card</strong> and QR Code. Show it to the cashier before payment to earn or redeem points.</li>
                            <li><strong>Points &amp; History</strong>: View your current point balance, home outlet, recent sales receipts, and point earn/redeem movements in real time.</li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold"><i class="fa-solid fa-gift text-danger me-2"></i>2. Available Rewards &amp; Account Access</div>
                    <div class="card-body small">
                        <ul class="mb-0 ps-3 d-flex flex-column gap-2">
                            <li><strong>Available Rewards</strong>: Check the <em>Available Rewards</em> menu to see gifts/vouchers, required points, and stock at our outlets.</li>
                            <li><strong>Password Reset</strong>: Use <em>Forgot Password?</em> on the sign-in screen anytime to receive a 6-digit OTP code to your registered email.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    @endif
</section>
