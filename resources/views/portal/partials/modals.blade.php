{{-- Outlet Detail Modal --}}
<div class="modal fade" id="outletDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-shop text-primary me-2"></i>Outlet Detail</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3 small">
                <div class="col-4"><div class="text-muted">Outlet ID</div><div class="fw-bold" id="od-id"></div></div>
                <div class="col-4"><div class="text-muted">Outlet Code</div><div class="fw-bold" id="od-code"></div></div>
                <div class="col-4"><div class="text-muted">Brand</div><div class="fw-bold" id="od-brand"></div></div>
                <div class="col-12"><div class="text-muted">Outlet Name</div><div class="fw-semibold fs-6" id="od-name"></div></div>
                <div class="col-12"><div class="text-muted">Phone</div><div class="fw-semibold" id="od-phone"></div></div>
                <div class="col-12"><div class="text-muted">Address</div><div class="border rounded-3 p-2 bg-light" id="od-address"></div></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- Cashier Email Invite Modal --}}
<div class="modal fade" id="inviteMemberModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-paper-plane text-info me-2"></i>Send Member Registration Link</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="invite-member-form">
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <div class="alert alert-info small py-2 mb-0">
                            Cashier only enters the customer's email. A registration link tagged with the origin outlet will be sent so the customer can complete registration on their phone.
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Customer Email *</label>
                        <input type="email" name="email" id="inv-email" class="form-control" placeholder="customer@email.com" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Origin Outlet *</label>
                        <select name="outlet_id" id="inv-outlet" class="form-select" required>
                            @foreach($outlets as $o)
                                <option value="{{ $o->ID }}">{{ $o->Nama }} ({{ $o->Kode }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="inv-submit-btn" class="btn btn-primary">
                        <i class="fa-solid fa-paper-plane me-1"></i> Send Registration Link
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- QR Self-Registration Generator Modal --}}
<div class="modal fade" id="qrJoinModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-qrcode text-primary me-2"></i>QR Registration Poster</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <div class="mb-3 text-start">
                    <label class="form-label small fw-semibold">Target Outlet (Optional)</label>
                    <select id="qr-join-outlet" class="form-select form-select-sm" onchange="renderJoinQr()">
                        <option value="">General (All Outlets)</option>
                        @foreach($outlets as $o)
                            <option value="{{ $o->Kode ?: $o->ID }}">{{ $o->Nama }} ({{ $o->Kode }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="d-inline-block p-3 bg-white border rounded-4 shadow-sm mb-3">
                    <div id="qr-join-canvas"></div>
                </div>
                <div class="input-group input-group-sm mb-2">
                    <input type="text" id="qr-join-url" class="form-control bg-light" readonly>
                    <button type="button" class="btn btn-outline-secondary" onclick="copyJoinQrUrl()"><i class="fa-regular fa-copy"></i> Copy</button>
                </div>
                <div class="small text-muted">Print &amp; place this QR at tables or cashier counters for 10-second self-registration.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="downloadJoinQr()"><i class="fa-solid fa-download me-1"></i> Download PNG</button>
            </div>
        </div>
    </div>
</div>

{{-- Member Upsert Modal --}}
<div class="modal fade" id="memberModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="memberModalTitle">Add Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="member-form">
                <div class="modal-body row g-3">
                    <input type="hidden" name="member_no" id="m-no">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Full Name *</label>
                        <input type="text" name="name" id="m-name" class="form-control" placeholder="e.g. Budi Santoso" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Mobile Number *</label>
                        <input type="text" name="mobile_no" id="m-mobile" class="form-control" placeholder="0812... or 62812..." required>
                        <div class="form-text text-xs">Auto-normalized (628 &rarr; 08) &amp; checked for duplicates.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email <span class="text-muted fw-normal">(OTP &amp; Promo)</span></label>
                        <input type="email" name="email" id="m-email" class="form-control" placeholder="member@email.com">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Gender</label>
                        <select name="sex" id="m-sex" class="form-select">
                            <option value="M">Male</option>
                            <option value="F">Female</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Birth Date</label>
                        <input type="text" name="dob" id="m-dob" class="form-control js-date-picker" placeholder="dd MMM yyyy">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Home Outlet *</label>
                        <select name="outlet_id" id="m-outlet" class="form-select" required>
                            @foreach($outlets as $o)
                                <option value="{{ $o->ID }}">{{ $o->Nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Member Tier *</label>
                        <select name="member_type_id" id="m-tier" class="form-select" required></select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Address</label>
                        <input type="text" name="address" id="m-address" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Member</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Point Rule Detail & Edit Modal --}}
<div class="modal fade" id="ruleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="ruleModalTitle">Point Rule Detail</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="rule-form">
                <div class="modal-body row g-3">
                    <input type="hidden" id="rm-id">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Rule Name *</label>
                        <input type="text" id="rm-name" class="form-control" maxlength="60" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Member Tier *</label>
                        <select id="rm-tier" class="form-select" required></select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Calculation Type *</label>
                        <select id="rm-calc" class="form-select" required>
                            <option value="PER_STEP">PER_STEP (Nominal Kelipatan)</option>
                            <option value="PERCENT">PERCENT (Persentase)</option>
                        </select>
                    </div>
                    <div class="col-md-6 rm-step-field">
                        <label class="form-label small fw-semibold">Spend Step (Rp)</label>
                        <input type="number" step="1" id="rm-step" class="form-control" min="0">
                    </div>
                    <div class="col-md-6 rm-step-field">
                        <label class="form-label small fw-semibold">Points per Step</label>
                        <input type="number" step="0.01" id="rm-pps" class="form-control" min="0">
                    </div>
                    <div class="col-md-12 rm-pct-field d-none">
                        <label class="form-label small fw-semibold">Earn Percentage (%)</label>
                        <input type="number" step="0.01" id="rm-pct" class="form-control" min="0" max="100">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Base Amount</label>
                        <select id="rm-base" class="form-select">
                            <option value="AFTER_DISCOUNT">AFTER_DISCOUNT</option>
                            <option value="SUBTOTAL">SUBTOTAL</option>
                            <option value="TOTAL_INCL_TAX">TOTAL_INCL_TAX</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Minimum Transaction (Rp)</label>
                        <input type="number" step="1" id="rm-min" class="form-control" min="0">
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="rm-active">
                            <label class="form-check-label small fw-semibold" for="rm-active">Rule is Active</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    @if($user->isManagementAll())
                        <button type="submit" class="btn btn-primary">Update Rule</button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Member History Modal --}}
<div class="modal fade" id="historyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Member History: <span id="hist-member-no"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <h6 class="fw-bold small text-uppercase text-muted">Sales Transactions</h6>
                <div class="table-responsive mb-3">
                    <table class="table table-sm table-bordered small mb-0">
                        <thead class="table-light"><tr><th>Receipt</th><th>Date</th><th>Outlet</th><th class="text-end">Total</th><th class="text-end">Pts</th><th>Payment</th></tr></thead>
                        <tbody id="hist-sales-tbody"></tbody>
                    </table>
                </div>
                <h6 class="fw-bold small text-uppercase text-muted">Point Movements</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered small mb-0">
                        <thead class="table-light"><tr><th>Date</th><th>Ref</th><th>Type</th><th>Outlet</th><th class="text-end">Points</th><th>Notes</th></tr></thead>
                        <tbody id="hist-points-tbody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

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
{{-- Executive Member History Modal (Top 5 Favorite Items + Last 50 Transactions) --}}
<div class="modal fade" id="execHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow text-dark">
            <div class="modal-header bg-slate-900 text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-clock-rotate-left me-2"></i>Member Insights: <span id="eh-title"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3" id="eh-summary-cards"></div>
                <div class="row g-3">
                    <div class="col-12 col-md-5">
                        <h6 class="fw-bold small text-uppercase text-muted"><i class="fa-solid fa-star text-warning me-1"></i>Top 5 Favorite Menu Items</h6>
                        <ul class="list-group list-group-flush border rounded-3" id="eh-fav-list"></ul>
                    </div>
                    <div class="col-12 col-md-7">
                        <h6 class="fw-bold small text-uppercase text-muted"><i class="fa-solid fa-receipt text-primary me-1"></i>Last 50 Transactions</h6>
                        <div class="table-responsive border rounded-3" style="max-height: 300px;">
                            <table class="table table-sm table-hover small mb-0">
                                <thead class="table-light"><tr><th>Receipt</th><th>Date</th><th>Outlet</th><th>Pay</th><th class="text-end">Total</th></tr></thead>
                                <tbody id="eh-tx-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Send Promo Email Modal --}}
<div class="modal fade" id="promoEmailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow text-dark">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-envelope text-primary me-2"></i>Send Promo Email</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="promo-email-form" enctype="multipart/form-data">
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Recipient Email(s) *</label>
                        <input type="text" name="to_email" id="pe-to" class="form-control" placeholder="customer@example.com" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Subject *</label>
                        <input type="text" name="subject" id="pe-subject" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Message *</label>
                        <textarea name="body" id="pe-body" class="form-control" rows="4" required></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Attachment (Optional, max 5MB)</label>
                        <input type="file" name="attachment" id="pe-file" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane me-1"></i> Send Email</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Branch User Modal --}}
<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="userModalTitle">Add Branch User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="user-form">
                <div class="modal-body row g-3">
                    <input type="hidden" id="u-id">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Username *</label>
                        <input type="text" id="u-username" class="form-control" required maxlength="20">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Full Name *</label>
                        <input type="text" id="u-fullname" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email (for OTP) *</label>
                        <input type="email" id="u-email" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Password <span id="u-pass-hint" class="text-muted"></span></label>
                        <input type="password" id="u-password" class="form-control" minlength="6">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Role Type *</label>
                        <select id="u-role" class="form-select" required>
                            <option value="management_all">Management (All Access)</option>
                            <option value="management_limited">Management (Multi-Outlet)</option>
                            <option value="outlet_manager">Outlet Manager (1 Outlet)</option>
                            <option value="member">Member</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Report Access (rptf)</label>
                        <select id="u-rptf" class="form-select">
                            <option value="0">0 - Restricted (No Report)</option>
                            <option value="1">1 - Standard Report</option>
                            <option value="5">5 - Full Report</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">View Revenue (rptPriv)</label>
                        <select id="u-rptpriv" class="form-select">
                            <option value="1">1 - Allowed</option>
                            <option value="0">0 - Hide Revenue</option>
                        </select>
                    </div>
                    <div class="col-md-6 d-none" id="u-memberno-wrap">
                        <label class="form-label small fw-semibold">Linked Member No</label>
                        <input type="text" id="u-memberno" class="form-control" placeholder="e.g. 0291000052">
                    </div>
                    <div class="col-12 d-none" id="u-single-outlet-wrap">
                        <label class="form-label small fw-semibold">Assigned Single Outlet</label>
                        <select id="u-default-outlet" class="form-select"></select>
                    </div>
                    <div class="col-12 d-none" id="u-multi-outlet-wrap">
                        <label class="form-label small fw-semibold">Assigned Outlets (Multi-Select)</label>
                        <div id="u-outlets-checkboxes" class="border rounded-3 p-2 bg-light" style="max-height: 160px; overflow-y: auto;"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save User</button>
                </div>
            </form>
        </div>
    </div>
</div>
{{-- Branch Branding Modal --}}
<div class="modal fade" id="brandingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-image me-2 text-primary"></i>Branch Logo &amp; Branding</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="branding-form" enctype="multipart/form-data">
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Display Title</label>
                        <input type="text" name="brand_title" id="b-title" class="form-control" value="{{ $branding['brand_title'] }}" maxlength="80" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Upload Branch Logo (PNG, JPG, SVG, WEBP &bull; max 2MB)</label>
                        <input type="file" name="logo" id="b-logo" class="form-control" accept=".png,.jpg,.jpeg,.svg,.webp">
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="resetBranding()">Reset Default</button>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Branding</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
