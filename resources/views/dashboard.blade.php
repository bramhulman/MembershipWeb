@extends('layouts.app')

@section('title', ($branding['brand_title'] ?? 'Din Taifung Membership') . ' - DreamPos Membership')

@section('content')
<div class="min-vh-100 d-flex flex-column flex-lg-row bg-slate-100">
    @include('portal.partials.sidebar')

        {{-- Top Header --}}
        <header class="bg-white border-bottom px-3 px-lg-4 py-3 d-flex align-items-center justify-content-between sticky-top">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-label="Menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div>
                    <h1 class="h5 fw-bold mb-0 text-slate-800" id="page-title">
                        {{ $user->isMemberRole() ? 'My Membership Profile' : 'Membership Executive Dashboard' }}
                    </h1>
                    <div class="text-xs text-muted">
                        <strong>{{ $branchInfo->Nama ?? 'Din Taifung' }}</strong> &bull;
                        Accessible Outlets: <strong>{{ $outlets->count() }}</strong> &bull;
                        <span>v{{ config('app.version') }} ({{ config('app.version_updated_at') }})</span>
                    </div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span id="global-loader" class="badge bg-light text-primary border d-none align-items-center gap-1 px-2 py-1">
                    <span class="spinner-border spinner-border-sm" role="status"></span> Loading...
                </span>
                <button type="button" id="theme-toggle-btn" class="btn btn-sm btn-outline-secondary" title="Toggle Eye-Comfort Mode">
                    <i class="fa-solid fa-moon"></i>
                </button>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle d-none d-sm-inline-flex align-items-center gap-1 px-2 py-1">
                    <i class="fa-solid fa-user-check"></i> {{ $user->Usr }} ({{ $user->roleLabel() }})
                </span>
            </div>
        </header>

        <main class="p-3 p-lg-4 flex-grow-1">
            {{-- Global Toast Alert --}}
            <div id="portal-alert" class="alert d-none shadow-sm mb-3" role="alert"></div>

            @if(!$user->isMemberRole())
                {{-- ==================== TAB 0: MEMBERSHIP EXECUTIVE DASHBOARD ==================== --}}
                <style>
                    .mb-header-banner { background: linear-gradient(135deg, #0f172a 0%, #1e293b 55%, #334155 100%); border-radius: 16px; padding: 20px 24px; color: #f8fafc; margin-bottom: 18px; box-shadow: 0 10px 25px rgba(15,23,42,0.14); }
                    .kpi-card { border: 1px solid #e2e8f0; border-radius: 14px; transition: transform .2s, box-shadow .2s; height: 100%; cursor: pointer; user-select: none; }
                    .kpi-card:hover { transform: translateY(-3px); box-shadow: 0 12px 24px rgba(15,23,42,0.12); }
                    .kpi-bday { background: linear-gradient(135deg, #fff1f2 0%, #ffe4e6 100%); border-left: 5px solid #f43f5e !important; }
                    .kpi-spend { background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%); border-left: 5px solid #10b981 !important; }
                    .kpi-qty { background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); border-left: 5px solid #3b82f6 !important; }
                    .kpi-active { background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border-left: 5px solid #f59e0b !important; }
                    .kpi-icon { width: 46px; height: 46px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0; }
                    .kpi-icon-bday { background: rgba(244,63,94,.14); color: #e11d48; }
                    .kpi-icon-spend { background: rgba(16,185,129,.14); color: #059669; }
                    .kpi-icon-qty { background: rgba(59,130,246,.14); color: #2563eb; }
                    .kpi-icon-active { background: rgba(245,158,11,.14); color: #d97706; }
                    .dash-panel { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; box-shadow: 0 2px 10px rgba(15,23,42,.03); overflow: hidden; margin-bottom: 20px; }
                    .dash-panel.section-highlight { box-shadow: 0 0 0 3px rgba(59,130,246,.35), 0 10px 25px rgba(15,23,42,.08); }
                    .rank-pill { width: 26px; height: 26px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: .78rem; }
                    .rank-1 { background: #fef3c7; color: #b45309; }
                    .rank-2 { background: #e2e8f0; color: #334155; }
                    .rank-3 { background: #ffedd5; color: #c2410c; }
                    .rank-other { background: #f1f5f9; color: #64748b; }
                    .avatar-init { width: 34px; height: 34px; border-radius: 10px; background: #e0e7ff; color: #3730a3; font-weight: 700; font-size: .78rem; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
                </style>
                <section id="tab-exec-dashboard" class="tab-panel">
                    <div class="mb-header-banner d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h2 class="h4 fw-bold mb-1">Membership Executive Dashboard</h2>
                            <p class="small text-slate-300 mb-0">Birthdays, top spending, visit frequency &amp; active member insights.</p>
                        </div>
                        <span class="badge bg-white text-dark px-3 py-2 rounded-3 shadow-sm">
                            <i class="fa-regular fa-calendar me-1 text-primary"></i> Today: <span id="exec-today-lbl">{{ now()->format('d M Y') }}</span>
                        </span>
                    </div>

                    <div class="card border-0 shadow-sm mb-3 rounded-4">
                        <div class="card-body">
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-md-3">
                                    <label class="form-label small fw-semibold">Outlet / Branch</label>
                                    <select id="exec-outlet" class="form-select form-select-sm">
                                        <option value="0">All Outlets</option>
                                        @foreach($outlets as $o)
                                            <option value="{{ $o->ID }}">{{ $o->Nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label small fw-semibold">Date From (Top Ranking)</label>
                                    <input type="text" id="exec-from" class="form-control form-control-sm js-date-picker" value="{{ now()->subDays(29)->format('Y-m-d') }}">
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label small fw-semibold">Date To</label>
                                    <input type="text" id="exec-to" class="form-control form-control-sm js-date-picker" value="{{ now()->format('Y-m-d') }}">
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label small fw-semibold">Top List Limit</label>
                                    <select id="exec-limit" class="form-select form-select-sm">
                                        <option value="5">Top 5</option>
                                        <option value="10" selected>Top 10</option>
                                        <option value="20">Top 20</option>
                                        <option value="50">Top 50</option>
                                    </select>
                                </div>
                                <div class="col-6 col-md-3 d-flex gap-1">
                                    <button type="button" class="btn btn-primary btn-sm flex-grow-1" onclick="loadExecutiveDashboard()">
                                        <i class="fa-solid fa-rotate me-1"></i> Apply
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setExecQuickRange(30)">30 Days</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setExecQuickRange(90)">90 Days</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="exec-budget-banner" class="alert d-none mb-3 small d-flex justify-content-between align-items-center flex-wrap gap-2" role="alert"></div>

                    {{-- 4 KPI Cards --}}
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="card kpi-card kpi-bday" onclick="focusDashSection('panel-birthdays')">
                                <div class="card-body d-flex align-items-center gap-3">
                                    <div class="kpi-icon kpi-icon-bday"><i class="fa-solid fa-cake-candles"></i></div>
                                    <div>
                                        <div class="small fw-bold text-uppercase text-muted" style="font-size:11px;">Birthdays (D-1 to D+7)</div>
                                        <div class="h4 fw-bold mb-0" id="kpi-bday-count">0</div>
                                        <div class="small text-muted" id="kpi-bday-sub">0 birthdays today</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="card kpi-card kpi-spend" onclick="focusDashSection('panel-top-spend')">
                                <div class="card-body d-flex align-items-center gap-3">
                                    <div class="kpi-icon kpi-icon-spend"><i class="fa-solid fa-gem"></i></div>
                                    <div class="overflow-hidden">
                                        <div class="small fw-bold text-uppercase text-muted" style="font-size:11px;">Top Spend Member</div>
                                        <div class="h4 fw-bold mb-0 text-truncate" id="kpi-top-spend-val">Rp 0</div>
                                        <div class="small text-muted text-truncate" id="kpi-top-spend-name">-</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="card kpi-card kpi-qty" onclick="focusDashSection('panel-top-qty')">
                                <div class="card-body d-flex align-items-center gap-3">
                                    <div class="kpi-icon kpi-icon-qty"><i class="fa-solid fa-bag-shopping"></i></div>
                                    <div class="overflow-hidden">
                                        <div class="small fw-bold text-uppercase text-muted" style="font-size:11px;">Most Frequent Member</div>
                                        <div class="h4 fw-bold mb-0" id="kpi-top-qty-val">0x</div>
                                        <div class="small text-muted text-truncate" id="kpi-top-qty-name">-</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="card kpi-card kpi-active" onclick="focusDashSection('panel-active-members')">
                                <div class="card-body d-flex align-items-center gap-3">
                                    <div class="kpi-icon kpi-icon-active"><i class="fa-solid fa-users"></i></div>
                                    <div class="overflow-hidden">
                                        <div class="small fw-bold text-uppercase text-muted" style="font-size:11px;">Active Members (Period)</div>
                                        <div class="h4 fw-bold mb-0" id="kpi-active-count">0</div>
                                        <div class="small text-muted text-truncate" id="kpi-active-rev">Revenue: Rp 0</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- P1-1: Trend Charts --}}
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-lg-6">
                            <div class="dash-panel p-3 h-100 mb-0">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h3 class="h6 fw-bold mb-0"><i class="fa-solid fa-chart-area text-primary me-2"></i>Daily Member Revenue &amp; Visits</h3>
                                    <span class="text-xs text-muted">Selected Period</span>
                                </div>
                                <div style="height: 220px;"><canvas id="chart-daily-sales"></canvas></div>
                            </div>
                        </div>
                        <div class="col-12 col-lg-6">
                            <div class="dash-panel p-3 h-100 mb-0">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h3 class="h6 fw-bold mb-0"><i class="fa-solid fa-coins text-success me-2"></i>Points Earned vs Redeemed</h3>
                                    <span class="text-xs text-muted">Selected Period</span>
                                </div>
                                <div style="height: 220px;"><canvas id="chart-daily-points"></canvas></div>
                            </div>
                        </div>
                    </div>

                    {{-- Upcoming & Recent Birthdays --}}
                    <div class="dash-panel p-3" id="panel-birthdays">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                            <div>
                                <h3 class="h6 fw-bold mb-0"><i class="fa-solid fa-gift text-danger me-2"></i>Upcoming &amp; Recent Birthdays</h3>
                                <div class="small text-muted">Shows lifetime transaction value &amp; visit frequency to help determine promo or gift tiers.</div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <select id="bday-show-limit" class="form-select form-select-sm" style="width: 80px;" onchange="renderBirthdaysTable()">
                                    <option value="10" selected>10</option>
                                    <option value="25">25</option>
                                    <option value="50">50</option>
                                    <option value="100">100</option>
                                </select>
                                <input type="text" id="bday-search" class="form-control form-control-sm" style="width: 190px;" placeholder="Search birthday member..." oninput="renderBirthdaysTable()">
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th>Member</th>
                                        <th>Phone / Contact</th>
                                        <th>Birth Date</th>
                                        <th>Birthday Status</th>
                                        <th class="text-end">Trans Qty</th>
                                        <th class="text-end">Lifetime Spend</th>
                                        <th>Promo Tier</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="exec-bday-tbody"></tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Top Spend & Most Frequent --}}
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-lg-6">
                            <div class="dash-panel p-3 h-100 mb-0" id="panel-top-spend">
                                <h3 class="h6 fw-bold mb-3"><i class="fa-solid fa-trophy text-success me-2"></i>Top Spend Members</h3>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0 small">
                                        <thead class="table-light"><tr><th>#</th><th>Member</th><th class="text-end">Qty</th><th class="text-end">Total Spend</th><th class="text-end">Action</th></tr></thead>
                                        <tbody id="exec-top-spend-tbody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-lg-6">
                            <div class="dash-panel p-3 h-100 mb-0" id="panel-top-qty">
                                <h3 class="h6 fw-bold mb-3"><i class="fa-solid fa-fire text-primary me-2"></i>Most Frequent Members</h3>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0 small">
                                        <thead class="table-light"><tr><th>#</th><th>Member</th><th class="text-end">Trans Qty</th><th class="text-end">Total Spend</th><th class="text-end">Action</th></tr></thead>
                                        <tbody id="exec-top-qty-tbody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Active Members --}}
                    <div class="dash-panel p-3" id="panel-active-members">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <div>
                                <h3 class="h6 fw-bold mb-0"><i class="fa-solid fa-user-check text-warning me-2"></i>Active Members (Selected Period)</h3>
                                <div class="small text-muted">Members who transacted during the selected date range.</div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <select id="active-show-limit" class="form-select form-select-sm" style="width: 80px;" onchange="renderActiveMembersTable()">
                                    <option value="10" selected>10</option>
                                    <option value="25">25</option>
                                    <option value="50">50</option>
                                    <option value="200">200</option>
                                </select>
                                <input type="text" id="active-search" class="form-control form-control-sm" style="width: 190px;" placeholder="Search active member..." oninput="renderActiveMembersTable()">
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr><th>Member</th><th>Phone / Email</th><th class="text-end">Trans Qty</th><th class="text-end">Total Spend</th><th>Last Visit</th><th class="text-end">Actions</th></tr>
                                </thead>
                                <tbody id="exec-active-tbody"></tbody>
                            </table>
                        </div>
                    </div>

                    {{-- P1-2: Point Liability & VIP Retention Watchlist --}}
                    <div class="row g-3">
                        <div class="col-12 col-lg-4">
                            <div class="dash-panel p-3 h-100 mb-0">
                                <h3 class="h6 fw-bold mb-2"><i class="fa-solid fa-scale-balanced text-indigo-600 me-2"></i>Point Liability</h3>
                                <div class="small text-muted mb-3">Total unredeemed points across accessible members.</div>
                                <div class="border rounded-3 p-3 bg-light mb-2">
                                    <div class="text-xs text-muted text-uppercase fw-semibold">Outstanding Points</div>
                                    <div class="h4 fw-bold text-primary mb-0 mt-1" id="liab-total-pts">0 pts</div>
                                </div>
                                <div class="border rounded-3 p-3 bg-light mb-2">
                                    <div class="text-xs text-muted text-uppercase fw-semibold">Estimated Redeem Value</div>
                                    <div class="h5 fw-bold text-danger mb-0 mt-1" id="liab-est-rp">Rp 0</div>
                                    <div class="text-xs text-muted mt-1" id="liab-rval-note"></div>
                                </div>
                                <div class="border rounded-3 p-3 bg-warning-subtle d-flex justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="text-xs text-muted text-uppercase fw-semibold">Expiring in 14 Days</div>
                                        <div class="fw-bold text-dark small" id="liab-expiring-count">0 eligible members</div>
                                    </div>
                                    @if($user->isManagementAll() || $user->isManagementLimited())
                                        <button type="button" id="btn-send-expiry-reminders" class="btn btn-sm btn-warning fw-semibold text-nowrap" onclick="triggerExpiryReminders()">
                                            <i class="fa-solid fa-bell me-1"></i> Remind
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-lg-8">
                            <div class="dash-panel p-3 h-100 mb-0">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div>
                                        <h3 class="h6 fw-bold mb-0"><i class="fa-solid fa-user-clock text-danger me-2"></i>VIP Retention Watchlist (&gt; 30 Days Inactive)</h3>
                                        <div class="small text-muted">High-value VIP members who have not visited in over 30 days.</div>
                                    </div>
                                </div>
                                <div class="table-responsive" style="max-height: 260px;">
                                    <table class="table table-hover align-middle mb-0 small">
                                        <thead class="table-light">
                                            <tr><th>Member</th><th class="text-end">Visits</th><th class="text-end">Lifetime Spend</th><th>Last Visit</th><th class="text-end">Inactive</th><th class="text-end">Action</th></tr>
                                        </thead>
                                        <tbody id="exec-vip-watchlist-tbody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- ==================== TAB 1: MEMBER LEVEL & POINTS ==================== --}}
                <section id="tab-levels" class="tab-panel d-none">
                    @if(!$user->isManagementAll())
                        <div class="alert alert-warning d-flex align-items-center gap-2 mb-3">
                            <i class="fa-solid fa-lock"></i>
                            <span>Read-only mode: Only <strong>Management (All Access)</strong> users can modify point rules and tier settings.</span>
                        </div>
                    @endif

                    <div class="row g-3 mb-4">
                        <div class="col-12 col-xl-6">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-bolt text-warning me-2"></i>Quick Point Rule Setup</h2>
                                    <div class="d-flex flex-wrap gap-1">
                                        <button type="button" class="btn btn-xs btn-outline-secondary btn-sm py-0 px-2" onclick="applyQuickEarnPreset('nominal', 10000, 1, 'AFTER_DISCOUNT', 0)">10rb = 1 Pt</button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary btn-sm py-0 px-2" onclick="applyQuickEarnPreset('percentage', 5, 0, 'SUBTOTAL', 50000)">Cashback 5%</button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary btn-sm py-0 px-2" onclick="applyQuickEarnPreset('nominal', 100000, 1, 'AFTER_DISCOUNT', 100000)">100rb = 1 Pt</button>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <form id="quick-setup-form">
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Member Tier</label>
                                                <select name="member_type_id" id="qs-tier" class="form-select"></select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Calculation Type</label>
                                                <select name="preset_type" id="qs-preset" class="form-select">
                                                    <option value="nominal">Type 1: Nominal Spend Step</option>
                                                    <option value="percentage">Type 2: Percentage of Subtotal</option>
                                                </select>
                                            </div>

                                            <div class="col-md-6 qs-nominal-field">
                                                <label class="form-label small fw-semibold">Spend Step (Rp)</label>
                                                <input type="number" name="spend_step" id="qs-spend-step" class="form-control" value="10000" min="1">
                                            </div>
                                            <div class="col-md-6 qs-nominal-field">
                                                <label class="form-label small fw-semibold">Points Earned per Step</label>
                                                <input type="number" step="0.01" name="point_per_step" id="qs-point-step" class="form-control" value="1" min="0.01">
                                            </div>

                                            <div class="col-md-6 qs-percent-field d-none">
                                                <label class="form-label small fw-semibold">Earn Percentage (%)</label>
                                                <input type="number" step="0.01" name="earn_percent" id="qs-earn-percent" class="form-control" value="10" min="0.01" max="100">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Base Amount</label>
                                                <select name="base_amount" id="qs-base" class="form-select">
                                                    <option value="AFTER_DISCOUNT">After Discount</option>
                                                    <option value="SUBTOTAL">Subtotal</option>
                                                    <option value="TOTAL_INCL_TAX">Total Incl. Tax</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Minimum Transaction (Rp)</label>
                                                <input type="number" name="min_trans" id="qs-min-trans" class="form-control" value="0" min="0">
                                            </div>
                                            <div class="col-12">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" id="qs-deactivate" name="deactivate_other_tier" value="1" checked>
                                                    <label class="form-check-label small" for="qs-deactivate">
                                                        Deactivate existing active PURCHASE rules for this tier
                                                    </label>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="bg-slate-50 border rounded-3 p-3 mt-3">
                                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                                <div class="small fw-semibold text-slate-700"><i class="fa-solid fa-calculator me-1 text-primary"></i> Live Simulator</div>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="small text-muted">Sample Bill (Rp):</span>
                                                    <input type="number" id="sim-amount" class="form-control form-control-sm" style="width: 130px;" value="125000">
                                                </div>
                                            </div>
                                            <div class="mt-2 small text-slate-600" id="sim-result">Estimated Earned: <strong>12 pts</strong></div>
                                        </div>

                                        @if($user->isManagementAll())
                                            <button type="submit" class="btn btn-primary mt-3 w-100">
                                                <i class="fa-solid fa-check-circle me-1"></i> Apply Quick Point Rule
                                            </button>
                                        @endif
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-xl-6">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-bottom py-3">
                                    <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-coins text-primary me-2"></i>Redeem &amp; Tier Multiplier Settings</h2>
                                </div>
                                <div class="card-body">
                                    <form id="point-setting-form">
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Member Tier</label>
                                                <select name="member_type_id" id="ps-tier" class="form-select"></select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Earn Multiplier (x)</label>
                                                <input type="number" step="0.1" name="earn_multiplier" id="ps-mult" class="form-control" value="1">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Point Value (Rp / Pt)</label>
                                                <input type="number" step="0.01" name="point_value" id="ps-val" class="form-control" value="1">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Redeem Value (Rp / Pt)</label>
                                                <input type="number" step="0.01" name="r_point_value" id="ps-rval" class="form-control" value="1">
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <label class="form-label small fw-semibold">Min Redeem Pt</label>
                                                <input type="number" name="min_redeem_point" id="ps-min" class="form-control" value="10" min="0">
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <label class="form-label small fw-semibold">Redeem Step (Pt)</label>
                                                <input type="number" name="redeem_step" id="ps-step" class="form-control" value="1" min="1">
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <label class="form-label small fw-semibold">Max Redeem (%)</label>
                                                <input type="number" name="max_redeem_percent" id="ps-max" class="form-control" value="100" min="0" max="100">
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <label class="form-label small fw-semibold">Expiry (Months)</label>
                                                <input type="number" name="default_expiry_months" id="ps-exp" class="form-control" value="12" min="1">
                                            </div>
                                        </div>
                                        <div class="bg-slate-50 border rounded-3 p-3 mt-3">
                                            <div class="small fw-semibold text-slate-700 mb-1"><i class="fa-solid fa-shield-halved me-1 text-primary"></i> Live Redeem Preview (Bill Rp 200,000 &bull; Balance 100 pts)</div>
                                            <div class="small text-slate-600" id="redeem-sim-result">1 pt = Rp 1 &bull; Max usable: 100 pts</div>
                                        </div>
                                        @if($user->isManagementAll())
                                            <button type="submit" class="btn btn-outline-primary mt-3 w-100">
                                                <i class="fa-solid fa-floppy-disk me-1"></i> Save Point Settings
                                            </button>
                                        @endif
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h2 class="h6 fw-bold mb-0">Active &amp; Historical Point Rules</h2>
                            <button type="button" class="btn btn-sm btn-light border" onclick="loadMemberLevels()"><i class="fa-solid fa-rotate"></i> Refresh</button>
                        </div>
                        <div id="rules-stack-warning" class="alert alert-danger d-none mx-3 mt-3 mb-0 small" role="alert"></div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Tier</th>
                                        <th>Rule Name</th>
                                        <th>Calc Type</th>
                                        <th>Formula</th>
                                        <th>Min Trans</th>
                                        <th>Status</th>
                                        @if($user->isManagementAll())<th>Action</th>@endif
                                    </tr>
                                </thead>
                                <tbody id="rules-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </section>

                {{-- ==================== TAB 2: MEMBERS ==================== --}}
                <section id="tab-members" class="tab-panel d-none">
                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-body">
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-md-4">
                                    <label class="form-label small fw-semibold">Search Member</label>
                                    <div class="input-group">
                                        <input type="text" id="member-search-q" class="form-control" placeholder="Search by Member No, Name, Phone, or Email...">
                                        <button type="button" class="btn btn-outline-secondary" id="clear-member-search" title="Clear Search">
                                            <i class="fa-solid fa-xmark"></i> Clear
                                        </button>
                                    </div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label small fw-semibold">Filter Outlet</label>
                                    <select id="member-filter-outlet" class="form-select">
                                        <option value="0">All Accessible Outlets</option>
                                        @foreach($outlets as $o)
                                            <option value="{{ $o->ID }}">{{ $o->Nama }} ({{ $o->Kode }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-4 d-flex gap-2">
                                    <button type="button" class="btn btn-primary flex-grow-1" onclick="loadMembers(1)">
                                        <i class="fa-solid fa-magnifying-glass me-1"></i> Search
                                    </button>
                                    <button type="button" class="btn btn-outline-success" onclick="exportMembersCsv()" title="Export CSV">
                                        <i class="fa-solid fa-file-csv"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-primary" onclick="exportMembersXlsx()" title="Export Excel (.xlsx)">
                                        <i class="fa-solid fa-file-excel"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-info" onclick="openInviteModal()" title="Send Registration Link via Email">
                                        <i class="fa-solid fa-paper-plane"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" onclick="openQrJoinModal()" title="QR Code Self-Registration">
                                        <i class="fa-solid fa-qrcode"></i>
                                    </button>
                                    <button type="button" class="btn btn-success" onclick="openMemberModal()">
                                        <i class="fa-solid fa-plus"></i> Add
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive d-none d-md-block">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th>Member No</th>
                                        <th>Name</th>
                                        <th>Mobile / Email</th>
                                        <th>Outlet</th>
                                        <th>Tier</th>
                                        <th class="text-end">Points</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="members-tbody"></tbody>
                            </table>
                        </div>
                        <div class="d-md-none p-2 d-flex flex-column gap-2" id="members-mobile-cards"></div>
                        <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2 py-2">
                            <div class="small text-muted" id="members-meta">Showing 0 members</div>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-secondary" id="members-prev">Prev</button>
                                <button type="button" class="btn btn-outline-secondary" id="members-next">Next</button>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- ==================== TAB 3: OUTLETS & BRANDS ==================== --}}
                <section id="tab-outlets" class="tab-panel d-none">
                    <div class="row g-3">
                        <div class="col-12 col-lg-4">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                                    <span class="fw-bold">Brands</span>
                                    <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="brand-reset-btn" onclick="selectOutletBrand(0)">
                                        Show All
                                    </button>
                                </div>
                                <ul class="list-group list-group-flush" id="brands-list"></ul>
                            </div>
                        </div>
                        <div class="col-12 col-lg-8">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div>
                                        <span class="fw-bold">Accessible Outlets</span>
                                        <span class="badge bg-primary-subtle text-primary ms-1 d-none" id="outlet-brand-badge"></span>
                                    </div>
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-outline-success btn-sm" onclick="exportOutletsCsv()" title="Export CSV">
                                            <i class="fa-solid fa-file-csv me-1"></i> CSV
                                        </button>
                                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="exportOutletsXlsx()" title="Export Excel (.xlsx)">
                                            <i class="fa-solid fa-file-excel me-1"></i> Excel
                                        </button>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0 small">
                                        <thead class="table-light">
                                            <tr><th>ID</th><th>Code</th><th>Outlet Name</th><th>Brand</th><th>Phone</th></tr>
                                        </thead>
                                        <tbody id="outlets-tbody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- ==================== TAB 5: MEMBER REPORTS (DreamPos-WebReport) ==================== --}}
                <section id="tab-reports" class="tab-panel d-none">
                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-body">
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-md-4 col-xl-2">
                                    <label class="form-label small fw-semibold">Membership Report</label>
                                    <select id="rep-type" class="form-select form-select-sm" onchange="loadReport()">
                                        <option value="member_sales_summary">Member Sales Summary</option>
                                        <option value="member_sales_detail">Member Sales Detail</option>
                                        <option value="top_member_spending">Top Member Spending</option>
                                        <option value="top_member_visit">Top Member Visit</option>
                                        <option value="member_trans_point">Member Trans Point</option>
                                        <option value="member_tambahan_point">Member Bonus Point</option>
                                        <option value="member_pos_transaksi">Member POS Transactions</option>
                                        <option value="member_reward_point">Member Reward Point</option>
                                        <option value="member_point_edit">Point Adjustment History</option>
                                    </select>
                                </div>
                                <div class="col-6 col-md-4 col-xl-2">
                                    <label class="form-label small fw-semibold">From Date</label>
                                    <input type="text" id="rep-from" class="form-control form-control-sm js-date-picker" value="{{ now()->subDays(30)->format('Y-m-d') }}">
                                </div>
                                <div class="col-6 col-md-4 col-xl-2">
                                    <label class="form-label small fw-semibold">To Date</label>
                                    <input type="text" id="rep-to" class="form-control form-control-sm js-date-picker" value="{{ now()->format('Y-m-d') }}">
                                </div>
                                <div class="col-6 col-md-3 col-xl-1">
                                    <label class="form-label small fw-semibold">Brand</label>
                                    <select id="rep-brand" class="form-select form-select-sm">
                                        <option value="0">All</option>
                                        @foreach($brands as $b)
                                            <option value="{{ $b->ID }}">{{ $b->Name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6 col-md-4 col-xl-2">
                                    <label class="form-label small fw-semibold">Outlet</label>
                                    <select id="rep-outlet" class="form-select form-select-sm">
                                        <option value="0">All Accessible</option>
                                        @foreach($outlets as $o)
                                            <option value="{{ $o->ID }}">{{ $o->Nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6 col-md-2 col-xl-1">
                                    <label class="form-label small fw-semibold">Member</label>
                                    <input type="text" id="rep-member" class="form-control form-control-sm" placeholder="No">
                                </div>
                                <div class="col-6 col-md-3 col-xl-2 d-flex flex-wrap gap-1 justify-content-md-end">
                                    <button type="button" class="btn btn-primary btn-sm flex-grow-1" onclick="loadReport()" title="Run Report">
                                        <i class="fa-solid fa-play"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-success btn-sm" onclick="exportReportCsv()" title="Export CSV">
                                        <i class="fa-solid fa-file-csv"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="exportReportXlsx()" title="Export Excel (.xlsx)">
                                        <i class="fa-solid fa-file-excel"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()" title="Print">
                                        <i class="fa-solid fa-print"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3" id="rep-summary-cards"></div>

                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive d-none d-md-block">
                            <table class="table table-hover align-middle mb-0 small" id="rep-table">
                                <thead class="table-light" id="rep-thead"></thead>
                                <tbody id="rep-tbody"></tbody>
                            </table>
                        </div>
                        <div class="d-md-none p-2 d-flex flex-column gap-2" id="rep-mobile-cards"></div>
                    </div>
                </section>

                {{-- ==================== TAB 6B: LOYALTY IMPACT & RFM REPORT ==================== --}}
                <section id="tab-loyalty-impact" class="tab-panel d-none">
                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-body">
                            <div class="row g-2 align-items-end">
                                <div class="col-6 col-md-2">
                                    <label class="form-label small fw-semibold">From Date</label>
                                    <input type="text" id="loy-from" class="form-control form-control-sm js-date-picker" value="{{ now()->subDays(29)->format('Y-m-d') }}">
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label small fw-semibold">To Date</label>
                                    <input type="text" id="loy-to" class="form-control form-control-sm js-date-picker" value="{{ now()->format('Y-m-d') }}">
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label small fw-semibold">Brand</label>
                                    <select id="loy-brand" class="form-select form-select-sm">
                                        <option value="0">All Brands</option>
                                        @foreach($brands as $b)
                                            <option value="{{ $b->ID }}">{{ $b->Name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small fw-semibold">Outlet</label>
                                    <select id="loy-outlet" class="form-select form-select-sm">
                                        <option value="0">All Accessible Outlets</option>
                                        @foreach($outlets as $o)
                                            <option value="{{ $o->ID }}">{{ $o->Nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-3 d-flex flex-wrap gap-1 justify-content-md-end">
                                    <button type="button" class="btn btn-primary btn-sm flex-grow-1" onclick="loadLoyaltyImpact()">
                                        <i class="fa-solid fa-arrows-rotate me-1"></i> Apply
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setLoyaltyQuickRange(30)">30D</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setLoyaltyQuickRange(90)">90D</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="card border-0 shadow-sm h-100 border-start border-4 border-primary">
                                <div class="card-body">
                                    <div class="text-xs text-muted text-uppercase fw-semibold">Member Revenue Share</div>
                                    <div class="h4 fw-bold text-primary my-1" id="loy-kpi-share">0%</div>
                                    <div class="small text-muted" id="loy-kpi-share-sub">Member vs Non-Member</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="card border-0 shadow-sm h-100 border-start border-4 border-success">
                                <div class="card-body">
                                    <div class="text-xs text-muted text-uppercase fw-semibold">Member AOV Lift</div>
                                    <div class="h4 fw-bold text-success my-1" id="loy-kpi-lift">0%</div>
                                    <div class="small text-muted" id="loy-kpi-lift-sub">Avg receipt comparison</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="card border-0 shadow-sm h-100 border-start border-4 border-info">
                                <div class="card-body">
                                    <div class="text-xs text-muted text-uppercase fw-semibold">Repeat Visit Rate</div>
                                    <div class="h4 fw-bold text-info my-1" id="loy-kpi-repeat">0%</div>
                                    <div class="small text-muted" id="loy-kpi-repeat-sub">0 repeat / 0 active</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="card border-0 shadow-sm h-100 border-start border-4 border-warning">
                                <div class="card-body">
                                    <div class="text-xs text-muted text-uppercase fw-semibold">Promo Cost &amp; Liability</div>
                                    <div class="h4 fw-bold text-warning my-1" id="loy-kpi-roi">0%</div>
                                    <div class="small text-muted" id="loy-kpi-roi-sub">Liability: Rp 0</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-header bg-white border-bottom py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <span class="small fw-bold"><i class="fa-solid fa-shield-halved text-primary me-1"></i> Promo Budget Guardrails (<span id="bg-month-lbl">MTD</span>)</span>
                            <span class="badge bg-secondary-subtle text-dark" id="bg-status-badge">Loading...</span>
                        </div>
                        <div class="card-body py-3">
                            <div class="progress mb-2" style="height: 10px;">
                                <div id="bg-progress-bar" class="progress-bar bg-success" role="progressbar" style="width: 0%;"></div>
                            </div>
                            <div class="d-flex justify-content-between small text-muted mb-3 flex-wrap gap-2">
                                <span id="bg-cost-summary">MTD Promo Cost: Rp 0 / Limit Rp 0</span>
                                <span id="bg-pct-summary">0% of budget used</span>
                            </div>
                            <form id="budget-guardrail-form" class="row g-2 align-items-end">
                                <div class="col-6 col-md-3">
                                    <label class="form-label text-xs fw-semibold mb-1">Max Budget (% of Revenue)</label>
                                    <input type="number" step="0.1" min="0.1" max="50" id="bg-budget-pct" name="monthly_budget_pct" class="form-control form-control-sm" value="3.0">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label text-xs fw-semibold mb-1">Max Redeem / Member / Day</label>
                                    <input type="number" min="1" max="50" id="bg-max-daily" name="max_daily_redeem_per_member" class="form-control form-control-sm" value="2">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label text-xs fw-semibold mb-1">Anomaly Threshold (Pts)</label>
                                    <input type="number" min="1" max="100000" id="bg-anomaly-thresh" name="anomaly_point_threshold" class="form-control form-control-sm" value="50">
                                </div>
                                @if($user->isManagementAll())
                                    <div class="col-6 col-md-3">
                                        <button type="submit" class="btn btn-sm btn-outline-primary w-100">
                                            <i class="fa-solid fa-floppy-disk me-1"></i> Save Guardrails
                                        </button>
                                    </div>
                                @endif
                            </form>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-lg-6">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-bottom py-3">
                                    <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-scale-balanced text-primary me-2"></i>Member vs Non-Member Performance</h2>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive mb-3">
                                        <table class="table table-sm table-bordered small mb-0">
                                            <thead class="table-light">
                                                <tr><th>Segment</th><th class="text-end">Transactions</th><th class="text-end">Revenue (Rp)</th><th class="text-end">Avg Ticket (AOV)</th></tr>
                                            </thead>
                                            <tbody id="loy-comp-tbody"></tbody>
                                        </table>
                                    </div>
                                    <div style="height: 190px;"><canvas id="loyCompChart"></canvas></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-lg-6">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-bottom py-3">
                                    <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-coins text-warning me-2"></i>Promo ROI &amp; Point Liability</h2>
                                </div>
                                <div class="card-body">
                                    <div class="row g-2 mb-3 small">
                                        <div class="col-6"><div class="p-2 border rounded-3 bg-slate-50"><div class="text-muted text-xs">Redeemed in Period</div><div class="fw-bold" id="loy-redeemed-pts">0 pts</div></div></div>
                                        <div class="col-6"><div class="p-2 border rounded-3 bg-slate-50"><div class="text-muted text-xs">Promo Cost (Redeemed Rp)</div><div class="fw-bold text-danger" id="loy-redeemed-rp">Rp 0</div></div></div>
                                        <div class="col-6"><div class="p-2 border rounded-3 bg-slate-50"><div class="text-muted text-xs">Revenue from Redeemers</div><div class="fw-bold text-success" id="loy-redeemer-rev">Rp 0</div></div></div>
                                        <div class="col-6"><div class="p-2 border rounded-3 bg-slate-50"><div class="text-muted text-xs">Outstanding Point Liability</div><div class="fw-bold text-primary" id="loy-liab-rp">Rp 0</div></div></div>
                                    </div>
                                    <div style="height: 155px;"><canvas id="loyRfmChart"></canvas></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-users-viewfinder text-info me-2"></i>RFM Loyalty Segmentation &amp; Win-Back</h2>
                                <div class="small text-muted">Click a segment pill to filter members, then send targeted Promo Emails.</div>
                            </div>
                            <div class="d-flex flex-wrap gap-1" id="loy-rfm-pills"></div>
                        </div>
                        <div class="table-responsive d-none d-md-block">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th>Member</th>
                                        <th>Outlet / Tier</th>
                                        <th>Segment</th>
                                        <th class="text-end">Last Visit</th>
                                        <th class="text-end">Visits</th>
                                        <th class="text-end">Lifetime Spend</th>
                                        <th class="text-end">Points</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="loy-rfm-tbody"></tbody>
                            </table>
                        </div>
                        <div class="d-md-none p-2 d-flex flex-column gap-2" id="loy-rfm-mobile"></div>
                    </div>
                </section>

                {{-- ==================== TAB 6C: ANOMALY & RETENTION COHORT ==================== --}}
                <section id="tab-anomaly-cohort" class="tab-panel d-none">
                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-body">
                            <div class="row g-2 align-items-end">
                                <div class="col-6 col-md-3">
                                    <label class="form-label small fw-semibold">From Date</label>
                                    <input type="text" id="ac-from" class="form-control form-control-sm js-date-picker" value="{{ now()->subDays(29)->format('Y-m-d') }}">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small fw-semibold">To Date</label>
                                    <input type="text" id="ac-to" class="form-control form-control-sm js-date-picker" value="{{ now()->format('Y-m-d') }}">
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="form-label small fw-semibold">Outlet</label>
                                    <select id="ac-outlet" class="form-select form-select-sm">
                                        <option value="0">All Accessible Outlets</option>
                                        @foreach($outlets as $o)
                                            <option value="{{ $o->ID }}">{{ $o->Nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6 col-md-2">
                                    <button type="button" class="btn btn-primary btn-sm w-100" onclick="loadAnomalyCohort()">
                                        <i class="fa-solid fa-magnifying-glass me-1"></i> Analyze
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-header bg-white border-bottom py-3">
                            <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-layer-group text-primary me-2"></i>6-Month Member Retention Cohort</h2>
                            <div class="small text-muted">Percentage of newly joined members who returned to transact in Month 0, +1, +2, and +3.</div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle mb-0 small text-center">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-start">Join Cohort</th>
                                        <th>Joined Members</th>
                                        <th>Month 0 (%)</th>
                                        <th>Month +1 (%)</th>
                                        <th>Month +2 (%)</th>
                                        <th>Month +3 (%)</th>
                                    </tr>
                                </thead>
                                <tbody id="ac-cohort-tbody"></tbody>
                            </table>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-12 col-lg-4">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-bottom py-3">
                                    <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-user-check text-warning me-2"></i>Staff Adjustment Summary</h2>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover align-middle mb-0 small">
                                        <thead class="table-light">
                                            <tr><th>Staff</th><th class="text-end">Count</th><th class="text-end">Net Pts</th><th class="text-end">Flagged</th></tr>
                                        </thead>
                                        <tbody id="ac-staff-tbody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-lg-8">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                                    <h2 class="h6 fw-bold mb-0"><i class="fa-solid fa-triangle-exclamation text-danger me-2"></i>Point Adjustment Anomalies</h2>
                                    <span class="badge bg-danger-subtle text-danger" id="ac-thresh-badge">Threshold: 50 pts</span>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover align-middle mb-0 small">
                                        <thead class="table-light">
                                            <tr><th>Date</th><th>Member</th><th>Staff</th><th class="text-end">Points</th><th>Notes / Reason</th><th>Flag</th></tr>
                                        </thead>
                                        <tbody id="ac-anomaly-tbody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- ==================== TAB 7: MEMBER TIER (Management CRUD, Outlet Manager View-Only) ==================== --}}
                <section id="tab-tiers" class="tab-panel d-none">
                    @if($user->isOutletManager())
                        <div class="alert alert-info d-flex align-items-center gap-2 mb-3">
                            <i class="fa-solid fa-eye"></i>
                            <span>View-only mode: Outlet Managers can view Member Tiers, while Management users can create or modify them.</span>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <div>
                            <h2 class="h6 fw-bold mb-0">Member Tier Master</h2>
                            <div class="small text-muted">Click any row to view details{{ ($user->isManagementAll() || $user->isManagementLimited()) ? ' or edit tier configuration' : '' }}.</div>
                        </div>
                        @if($user->isManagementAll() || $user->isManagementLimited())
                            <button type="button" class="btn btn-primary btn-sm" onclick="openTierModal()">
                                <i class="fa-solid fa-plus me-1"></i> Add Member Tier
                            </button>
                        @endif
                    </div>
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Tier Name</th>
                                        <th>Level</th>
                                        <th>Multiplier</th>
                                        <th class="text-end">Point Value</th>
                                        <th class="text-end">Redeem Value</th>
                                        <th class="text-end">Min Trans</th>
                                        <th>Status</th>
                                        @if($user->isManagementAll() || $user->isManagementLimited())<th class="text-end">Actions</th>@endif
                                    </tr>
                                </thead>
                                <tbody id="tiers-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </section>

                @if($user->isManagementAll())
                    {{-- ==================== TAB 6: BRANCH USERS (SOFT DELETE) ==================== --}}
                    <section id="tab-users" class="tab-panel d-none">
                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                            <div>
                                <h2 class="h6 fw-bold mb-0">Branch User Access Control</h2>
                                <div class="small text-muted">Deleted users are soft-deleted (marked inactive) and can be restored anytime.</div>
                            </div>
                            <button type="button" class="btn btn-primary btn-sm" onclick="openUserModal()">
                                <i class="fa-solid fa-user-plus me-1"></i> Add Branch User
                            </button>
                        </div>
                        <div class="card border-0 shadow-sm">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0 small">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Username</th>
                                            <th>Full Name</th>
                                            <th>Email</th>
                                            <th>Role</th>
                                            <th>Assigned Outlets</th>
                                            <th>Status</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="users-tbody"></tbody>
                                </table>
                            </div>
                        </div>
                    </section>

                    {{-- ==================== TAB 8: AUDIT LOG (P0-3, management_all ONLY) ==================== --}}
                    <section id="tab-audit" class="tab-panel d-none">
                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                            <div>
                                <h2 class="h6 fw-bold mb-0">Portal Activity Audit Log</h2>
                                <div class="small text-muted">Tracks changes to point rules, tiers, settings, and branch user access.</div>
                            </div>
                            <button type="button" class="btn btn-sm btn-light border" onclick="loadAuditLogs()"><i class="fa-solid fa-rotate me-1"></i>Refresh</button>
                        </div>
                        <div class="card border-0 shadow-sm">
                            <div class="table-responsive" style="max-height: 540px;">
                                <table class="table table-hover align-middle mb-0 small">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Time</th>
                                            <th>Actor</th>
                                            <th>Action</th>
                                            <th>Target</th>
                                            <th>Summary</th>
                                            <th>IP</th>
                                        </tr>
                                    </thead>
                                    <tbody id="audit-tbody"></tbody>
                                </table>
                            </div>
                        </div>
                    </section>

                    {{-- ==================== TAB 9: ERROR LOGS (management_all ONLY) ==================== --}}
                    <section id="tab-errors" class="tab-panel d-none">
                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                            <div>
                                <h2 class="h6 fw-bold mb-0">System Error Logs</h2>
                                <div class="small text-muted">Captured exceptions with reference code, file/line, and stack trace (try/catch crash guard).</div>
                            </div>
                            <button type="button" class="btn btn-sm btn-light border" onclick="loadErrorLogs()"><i class="fa-solid fa-rotate me-1"></i>Refresh</button>
                        </div>
                        <div class="card border-0 shadow-sm">
                            <div class="table-responsive" style="max-height: 540px;">
                                <table class="table table-hover align-middle mb-0 small">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Time</th>
                                            <th>Ref Code</th>
                                            <th>Context / Actor</th>
                                            <th>Error Message</th>
                                            <th>Location</th>
                                        </tr>
                                    </thead>
                                    <tbody id="errors-tbody"></tbody>
                                </table>
                            </div>
                        </div>
                    </section>
                @endif
            @else
                {{-- ==================== MEMBER PORTAL HOME ==================== --}}
                <section id="tab-member-home" class="tab-panel">
                    <div class="row g-3 mb-3" id="member-profile-cards">
                        <div class="col-12">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body">Loading your membership profile...</div>
                            </div>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-lg-6">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white fw-bold">Recent Transactions</div>
                                <div class="table-responsive">
                                    <table class="table table-sm mb-0 small">
                                        <thead class="table-light"><tr><th>Receipt</th><th>Date</th><th>Outlet</th><th class="text-end">Total</th><th class="text-end">Pts</th></tr></thead>
                                        <tbody id="member-own-sales"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-lg-6">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white fw-bold">Point Ledger</div>
                                <div class="table-responsive">
                                    <table class="table table-sm mb-0 small">
                                        <thead class="table-light"><tr><th>Date</th><th>Type</th><th>Outlet</th><th class="text-end">Points</th></tr></thead>
                                        <tbody id="member-own-points"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            @endif

            {{-- ==================== TAB 4: REWARDS (SHARED STAFF & MEMBER) ==================== --}}
            <section id="tab-rewards" class="tab-panel d-none">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h2 class="h6 fw-bold mb-0">Reward Catalog &amp; Outlet Availability</h2>
                        <button type="button" class="btn btn-sm btn-light border" onclick="loadRewards()"><i class="fa-solid fa-rotate"></i> Refresh</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>Code</th>
                                    <th>Reward Name</th>
                                    <th>Type</th>
                                    <th class="text-end">Point Cost</th>
                                    <th class="text-end">HPP (Real Cost)</th>
                                    <th>Status</th>
                                    <th>Available Outlets (Stock)</th>
                                </tr>
                            </thead>
                            <tbody id="rewards-tbody"></tbody>
                        </table>
                    </div>
                </div>
            </section>

            @include('portal.partials.manual')
        </main>
    </div>
</div>

@include('portal.partials.modals')

@include('portal.partials.scripts')
