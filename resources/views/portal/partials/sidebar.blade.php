    {{-- Desktop Sidebar --}}
    <aside class="d-none d-lg-flex flex-column flex-shrink-0 text-white shadow-lg" style="width: 268px; min-height: 100vh; background: linear-gradient(180deg, #1e3a8a 0%, #312e81 48%, #0f172a 100%);">
        <div class="p-4 border-bottom border-white border-opacity-10">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 overflow-hidden">
                    <div id="sidebar-logo-box" class="rounded-3 bg-primary d-flex align-items-center justify-content-center flex-shrink-0 overflow-hidden" style="width: 38px; height: 38px;">
                        @if(!empty($branding['logo_url']))
                            <img src="{{ $branding['logo_url'] }}" alt="Logo" class="w-100 h-100 object-fit-cover bg-white">
                        @else
                            <i class="fa-solid fa-store text-white"></i>
                        @endif
                    </div>
                    <div class="overflow-hidden">
                        <div class="fw-bold text-truncate" id="sidebar-brand-title">{{ $branding['brand_title'] }}</div>
                        <div class="text-xs text-indigo-200">Membership</div>
                    </div>
                </div>
                @if($user->isManagementAll())
                    <button type="button" class="btn btn-sm btn-outline-secondary border-0 text-slate-400" data-bs-toggle="modal" data-bs-target="#brandingModal" title="Customize Logo &amp; Title">
                        <i class="fa-solid fa-image"></i>
                    </button>
                @endif
            </div>
        </div>

        <nav class="flex-grow-1 p-3 d-flex flex-column gap-1" id="desktop-nav">
            @if(!$user->isMemberRole())
                <div class="text-uppercase text-indigo-200 fw-semibold px-2 pt-2 pb-1" style="font-size: 11px; letter-spacing: .06em;">Membership</div>
                <button type="button" class="nav-tab-btn btn text-start text-white d-flex align-items-center gap-2 px-3 py-2 rounded-3 active bg-primary shadow-sm" data-tab="exec-dashboard">
                    <i class="fa-solid fa-gauge-high fa-fw text-sky-300"></i> <span>Executive Dashboard</span>
                </button>
                <button type="button" class="nav-tab-btn btn text-start text-slate-200 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="levels">
                    <i class="fa-solid fa-sliders fa-fw text-amber-300"></i> <span>Member Level &amp; Points</span>
                </button>
                <button type="button" class="nav-tab-btn btn text-start text-slate-200 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="tiers">
                    <i class="fa-solid fa-layer-group fa-fw text-violet-300"></i> <span>Member Tier</span>
                </button>
                <button type="button" class="nav-tab-btn btn text-start text-slate-200 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="members">
                    <i class="fa-solid fa-users fa-fw text-cyan-300"></i> <span>Members</span>
                </button>
                <button type="button" class="nav-tab-btn btn text-start text-slate-200 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="outlets">
                    <i class="fa-solid fa-shop fa-fw text-emerald-300"></i> <span>Outlets &amp; Brands</span>
                </button>
                <button type="button" class="nav-tab-btn btn text-start text-slate-200 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="rewards">
                    <i class="fa-solid fa-gift fa-fw text-rose-300"></i> <span>Rewards</span>
                </button>
                @if($user->canViewReports())
                    <div class="text-uppercase text-slate-400 fw-semibold px-2 pt-3 pb-1" style="font-size: 11px; letter-spacing: .06em;">Reports</div>
                    <button type="button" id="toggleReportsMenuBtn" class="btn text-start text-slate-300 d-flex align-items-center justify-content-between px-3 py-2 rounded-3">
                        <span><i class="fa-solid fa-chart-line fa-fw me-2"></i>Member Reports</span>
                        <i class="fa-solid fa-chevron-right small" id="reportsChevron"></i>
                    </button>
                    <div class="ps-2" id="desktopReportsMenu" style="display: none;">
                        <div class="d-flex flex-column gap-1 border-start border-secondary border-opacity-50 ps-2">
                            <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-2 py-1 rounded-2" data-tab="reports" data-report="member_sales_summary">Member Sales Summary</button>
                            <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-2 py-1 rounded-2" data-tab="reports" data-report="member_sales_detail">Member Sales Detail</button>
                            <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-2 py-1 rounded-2" data-tab="reports" data-report="top_member_spending">Top Member Spending</button>
                            <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-2 py-1 rounded-2" data-tab="reports" data-report="top_member_visit">Top Member Visit</button>
                            <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-2 py-1 rounded-2" data-tab="reports" data-report="member_trans_point">Member Trans Point</button>
                            <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-2 py-1 rounded-2" data-tab="reports" data-report="member_tambahan_point">Member Bonus Point</button>
                            <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-2 py-1 rounded-2" data-tab="reports" data-report="member_pos_transaksi">Member POS Transactions</button>
                            <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-2 py-1 rounded-2" data-tab="reports" data-report="member_reward_point">Member Reward Point</button>
                            <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-2 py-1 rounded-2" data-tab="reports" data-report="member_point_edit">Point Adjustment History</button>
                        </div>
                    </div>
                @endif
                {{-- Member Tier Modal --}}
<div class="modal fade" id="tierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="tierModalTitle">Add Member Tier</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="tier-form">
                <div class="modal-body row g-3">
                    <input type="hidden" id="tm-id">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Tier Name *</label>
                        <input type="text" id="tm-name" class="form-control" maxlength="30" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tier Level *</label>
                        <input type="number" id="tm-level" class="form-control" value="1" min="1" max="99" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Earn Multiplier (x) *</label>
                        <input type="number" step="0.01" id="tm-mult" class="form-control" value="1.00" min="0.1" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Point Value (Rp) *</label>
                        <input type="number" step="0.01" id="tm-pval" class="form-control" value="10000" min="0" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Redeem Value (Rp)</label>
                        <input type="number" step="0.01" id="tm-rval" class="form-control" value="1" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Min Transaction (Rp)</label>
                        <input type="number" step="0.01" id="tm-mintrans" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Upgrade Min Spend (Rp)</label>
                        <input type="number" step="0.01" id="tm-upspend" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Upgrade Min Point</label>
                        <input type="number" step="0.01" id="tm-uppoint" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Fee (Rp)</label>
                        <input type="number" step="0.01" id="tm-fee" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Valid (Mo)</label>
                        <input type="number" id="tm-valid" class="form-control" placeholder="Lifetime">
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="tm-active" checked>
                            <label class="form-check-label small fw-semibold" for="tm-active">Tier is Active</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    @if($user->isManagementAll() || $user->isManagementLimited())
                        <button type="submit" class="btn btn-primary">Save Tier</button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>

@if($user->isManagementAll())
                    <div class="text-uppercase text-slate-400 fw-semibold px-2 pt-3 pb-1" style="font-size: 11px; letter-spacing: .06em;">Administration</div>
                    <button type="button" class="nav-tab-btn btn text-start text-slate-300 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="users">
                        <i class="fa-solid fa-user-shield fa-fw text-sky-300"></i> <span>Branch Users</span>
                    </button>
                    <button type="button" class="nav-tab-btn btn text-start text-slate-300 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="audit">
                        <i class="fa-solid fa-clipboard-list fa-fw text-amber-300"></i> <span>Audit Log</span>
                    </button>
                    <button type="button" class="nav-tab-btn btn text-start text-slate-300 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="errors">
                        <i class="fa-solid fa-bug fa-fw text-rose-300"></i> <span>Error Logs</span>
                    </button>
                @endif
            @else
                <div class="text-uppercase text-slate-400 fw-semibold px-2 pt-2 pb-1" style="font-size: 11px; letter-spacing: .06em;">My Membership</div>
                <button type="button" class="nav-tab-btn btn text-start text-white d-flex align-items-center gap-2 px-3 py-2 rounded-3 active bg-primary" data-tab="member-home">
                    <i class="fa-solid fa-id-card fa-fw"></i> <span>Profile &amp; History</span>
                </button>
                <button type="button" class="nav-tab-btn btn text-start text-slate-300 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="rewards">
                    <i class="fa-solid fa-gift fa-fw"></i> <span>Available Rewards</span>
                </button>
            @endif
        </nav>

        <div class="p-3 border-top border-white border-opacity-10">
            <div class="rounded-3 p-3 mb-2" style="background: rgba(255,255,255,0.08);">
                <div class="fw-semibold text-sm text-truncate">{{ $user->full_name ?: $user->Usr }}</div>
                <div class="text-xs text-indigo-200 text-truncate">{{ $user->Email }}</div>
                <span class="badge bg-info text-dark mt-2">{{ $user->roleLabel() }}</span>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-light btn-sm w-100">
                    <i class="fa-solid fa-right-from-bracket me-1"></i> Sign Out
                </button>
            </form>
            <div class="text-center text-indigo-200 mt-2" style="font-size: 11px;">
                v{{ config('app.version') }} &bull; Updated {{ config('app.version_updated_at') }}
            </div>
        </div>
    </aside>

    {{-- Mobile Offcanvas Sidebar --}}
    <div class="offcanvas offcanvas-start text-white" tabindex="-1" id="mobileSidebar" style="width: 270px; background: linear-gradient(180deg, #1e3a8a 0%, #312e81 48%, #0f172a 100%);">
        <div class="offcanvas-header border-bottom border-white border-opacity-10">
            <h5 class="offcanvas-title fw-bold d-flex align-items-center gap-2">
                @if(!empty($branding['logo_url']))
                    <img src="{{ $branding['logo_url'] }}" alt="Logo" class="rounded-2 bg-white object-fit-cover" style="width:28px;height:28px;">
                @else
                    <i class="fa-solid fa-store text-primary"></i>
                @endif
                <span>{{ $branding['brand_title'] }}</span>
            </h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column justify-content-between p-3">
            <nav class="d-flex flex-column gap-1" id="mobile-nav">
                @if(!$user->isMemberRole())
                    <button type="button" class="nav-tab-btn btn text-start text-white d-flex align-items-center gap-2 px-3 py-2 rounded-3 active bg-primary" data-tab="exec-dashboard" data-bs-dismiss="offcanvas">
                        <i class="fa-solid fa-gauge-high fa-fw text-sky-300"></i> <span>Executive Dashboard</span>
                    </button>
                    <button type="button" class="nav-tab-btn btn text-start text-slate-200 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="levels" data-bs-dismiss="offcanvas">
                        <i class="fa-solid fa-sliders fa-fw text-amber-300"></i> <span>Member Level &amp; Points</span>
                    </button>
                    <button type="button" class="nav-tab-btn btn text-start text-slate-200 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="tiers" data-bs-dismiss="offcanvas">
                        <i class="fa-solid fa-layer-group fa-fw text-violet-300"></i> <span>Member Tier</span>
                    </button>
                    <button type="button" class="nav-tab-btn btn text-start text-slate-200 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="members" data-bs-dismiss="offcanvas">
                        <i class="fa-solid fa-users fa-fw text-cyan-300"></i> <span>Members</span>
                    </button>
                    <button type="button" class="nav-tab-btn btn text-start text-slate-300 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="outlets" data-bs-dismiss="offcanvas">
                        <i class="fa-solid fa-shop fa-fw"></i> <span>Outlets &amp; Brands</span>
                    </button>
                    <button type="button" class="nav-tab-btn btn text-start text-slate-300 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="rewards" data-bs-dismiss="offcanvas">
                        <i class="fa-solid fa-gift fa-fw"></i> <span>Rewards</span>
                    </button>
                    @if($user->canViewReports())
                        <div class="text-uppercase text-slate-400 fw-semibold px-2 pt-2 pb-1" style="font-size: 11px; letter-spacing: .06em;">Member Reports</div>
                        <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-3 py-1 rounded-2" data-tab="reports" data-report="member_sales_summary" data-bs-dismiss="offcanvas">Member Sales Summary</button>
                        <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-3 py-1 rounded-2" data-tab="reports" data-report="member_sales_detail" data-bs-dismiss="offcanvas">Member Sales Detail</button>
                        <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-3 py-1 rounded-2" data-tab="reports" data-report="top_member_spending" data-bs-dismiss="offcanvas">Top Member Spending</button>
                        <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-3 py-1 rounded-2" data-tab="reports" data-report="top_member_visit" data-bs-dismiss="offcanvas">Top Member Visit</button>
                        <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-3 py-1 rounded-2" data-tab="reports" data-report="member_trans_point" data-bs-dismiss="offcanvas">Member Trans Point</button>
                        <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-3 py-1 rounded-2" data-tab="reports" data-report="member_tambahan_point" data-bs-dismiss="offcanvas">Member Bonus Point</button>
                        <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-3 py-1 rounded-2" data-tab="reports" data-report="member_pos_transaksi" data-bs-dismiss="offcanvas">Member POS Transactions</button>
                        <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-3 py-1 rounded-2" data-tab="reports" data-report="member_reward_point" data-bs-dismiss="offcanvas">Member Reward Point</button>
                        <button type="button" class="nav-tab-btn btn btn-sm text-start text-slate-300 px-3 py-1 rounded-2" data-tab="reports" data-report="member_point_edit" data-bs-dismiss="offcanvas">Point Adjustment History</button>
                    @endif
                    {{-- Member Tier Modal --}}
<div class="modal fade" id="tierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="tierModalTitle">Add Member Tier</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="tier-form">
                <div class="modal-body row g-3">
                    <input type="hidden" id="tm-id">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Tier Name *</label>
                        <input type="text" id="tm-name" class="form-control" maxlength="30" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tier Level *</label>
                        <input type="number" id="tm-level" class="form-control" value="1" min="1" max="99" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Earn Multiplier (x) *</label>
                        <input type="number" step="0.01" id="tm-mult" class="form-control" value="1.00" min="0.1" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Point Value (Rp) *</label>
                        <input type="number" step="0.01" id="tm-pval" class="form-control" value="10000" min="0" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Redeem Value (Rp)</label>
                        <input type="number" step="0.01" id="tm-rval" class="form-control" value="1" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Min Transaction (Rp)</label>
                        <input type="number" step="0.01" id="tm-mintrans" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Upgrade Min Spend (Rp)</label>
                        <input type="number" step="0.01" id="tm-upspend" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Upgrade Min Point</label>
                        <input type="number" step="0.01" id="tm-uppoint" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Fee (Rp)</label>
                        <input type="number" step="0.01" id="tm-fee" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Valid (Mo)</label>
                        <input type="number" id="tm-valid" class="form-control" placeholder="Lifetime">
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="tm-active" checked>
                            <label class="form-check-label small fw-semibold" for="tm-active">Tier is Active</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    @if($user->isManagementAll() || $user->isManagementLimited())
                        <button type="submit" class="btn btn-primary">Save Tier</button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>

@if($user->isManagementAll())
                        <button type="button" class="nav-tab-btn btn text-start text-slate-300 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="users" data-bs-dismiss="offcanvas">
                            <i class="fa-solid fa-user-shield fa-fw text-sky-300"></i> <span>Branch Users</span>
                        </button>
                        <button type="button" class="nav-tab-btn btn text-start text-slate-300 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="audit" data-bs-dismiss="offcanvas">
                            <i class="fa-solid fa-clipboard-list fa-fw text-amber-300"></i> <span>Audit Log</span>
                        </button>
                        <button type="button" class="nav-tab-btn btn text-start text-slate-300 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="errors" data-bs-dismiss="offcanvas">
                            <i class="fa-solid fa-bug fa-fw text-rose-300"></i> <span>Error Logs</span>
                        </button>
                    @endif
                @else
                    <button type="button" class="nav-tab-btn btn text-start text-white d-flex align-items-center gap-2 px-3 py-2 rounded-3 active bg-primary" data-tab="member-home" data-bs-dismiss="offcanvas">
                        <i class="fa-solid fa-id-card fa-fw"></i> <span>Profile &amp; History</span>
                    </button>
                    <button type="button" class="nav-tab-btn btn text-start text-slate-300 d-flex align-items-center gap-2 px-3 py-2 rounded-3" data-tab="rewards" data-bs-dismiss="offcanvas">
                        <i class="fa-solid fa-gift fa-fw"></i> <span>Available Rewards</span>
                    </button>
                @endif
            </nav>
            <div class="pt-3 border-top border-secondary border-opacity-25">
                <div class="small fw-semibold">{{ $user->full_name ?: $user->Usr }}</div>
                <div class="text-xs text-slate-400 mb-2">{{ $user->roleLabel() }}</div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm w-100">
                        <i class="fa-solid fa-right-from-bracket me-1"></i> Sign Out
                    </button>
                </form>
                <div class="text-center text-slate-400 mt-2" style="font-size: 11px;">
                    v{{ config('app.version') }} &bull; Updated {{ config('app.version_updated_at') }}
                </div>
            </div>
        </div>
    </div>

    {{-- Main Workspace --}}
    <div class="flex-grow-1 d-flex flex-column min-w-0">
