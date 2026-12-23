@push('scripts')
<script>
const APP_BASE = @json(rtrim(url('/'), '/'));
const IS_MEMBER_ROLE = @json($user->isMemberRole());
const IS_MGMT_ALL = @json($user->isManagementAll());
const IS_MANAGEMENT = @json($user->isManagementAll() || $user->isManagementLimited());
const OWN_MEMBER_NO = @json($user->member_no);

let memberPage = 1;
let cachedReportRows = [];
let cachedRules = [];
let cachedTiers = [];
let cachedUsers = [];
let cachedAllOutlets = [];

$.ajaxSetup({
    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
});

$.ajaxPrefilter(function (options) {
    if (typeof options.url === 'string' && options.url.startsWith('/portal-api') && APP_BASE) {
        options.url = APP_BASE + options.url;
    }
});

function initDatePickers() {
    if (typeof flatpickr === 'undefined') return;
    document.querySelectorAll('.js-date-picker').forEach(el => {
        if (el._flatpickr) return;
        const isSm = el.classList.contains('form-control-sm');
        flatpickr(el, {
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd M Y',
            altInputClass: isSm ? 'form-control form-control-sm bg-white' : 'form-control bg-white',
            allowInput: true
        });
    });
}

function setPickerDate(selector, ymd) {
    const el = document.querySelector(selector);
    if (!el) return;
    if (el._flatpickr) {
        if (ymd) el._flatpickr.setDate(ymd, false, 'Y-m-d');
        else el._flatpickr.clear(false);
    } else {
        $(el).val(ymd || '');
    }
}

$(initDatePickers);

function showAlert(msg, type = 'success') {
    const el = $('#portal-alert');
    el.removeClass('d-none alert-success alert-danger alert-warning alert-info').addClass('alert-' + type).text(msg);
    setTimeout(() => el.addClass('d-none'), 4500);
}

function fmtNum(n) {
    return new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 }).format(Number(n || 0));
}

function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
}

const TAB_TITLES = {
    'exec-dashboard': 'Membership Executive Dashboard',
    'levels': 'Member Level & Point Rules',
    'tiers': 'Member Tier Management',
    'members': 'Members',
    'outlets': 'Outlets & Brands',
    'rewards': 'Rewards & Outlet Availability',
    'reports': 'Member Transaction Report',
    'loyalty-impact': 'Loyalty Impact & RFM Report',
    'anomaly-cohort': 'Point Anomaly & Retention Cohort',
    'users': 'Branch Users & Access Control',
    'audit': 'Portal Activity Audit Log',
    'errors': 'System Error Logs',
    'member-home': 'My Membership Profile',
    'manual': 'User Guide & Manual'
};

$(document).ajaxStart(() => $('#global-loader').removeClass('d-none').addClass('d-inline-flex'));
$(document).ajaxStop(() => $('#global-loader').addClass('d-none').removeClass('d-inline-flex'));

let execSalesChart = null;
let execPointsChart = null;

$('#toggleReportsMenuBtn').on('click', function () {
    $('#desktopReportsMenu').slideToggle(150);
    $('#reportsChevron').toggleClass('fa-chevron-down fa-chevron-right');
});

$('.nav-tab-btn').on('click', function () {
    const tab = $(this).data('tab');
    const reportKey = $(this).data('report');
    $('.nav-tab-btn').removeClass('active bg-primary text-white').addClass('text-slate-300');
    if (reportKey) {
        $(`.nav-tab-btn[data-report="${reportKey}"]`).addClass('active bg-primary text-white').removeClass('text-slate-300');
        $('#rep-type').val(reportKey);
    } else {
        $(`.nav-tab-btn[data-tab="${tab}"]`).addClass('active bg-primary text-white').removeClass('text-slate-300');
    }
    $('.tab-panel').addClass('d-none');
    $('#tab-' + tab).removeClass('d-none');
    $('#page-title').text(reportKey ? $('#rep-type option:selected').text() : (TAB_TITLES[tab] || 'Dashboard'));

    if (tab === 'exec-dashboard') loadExecutiveDashboard();
    if (tab === 'levels') loadMemberLevels();
    if (tab === 'tiers') loadMemberTiers();
    if (tab === 'members') loadMembers(memberPage);
    if (tab === 'outlets') loadOutlets();
    if (tab === 'rewards') loadRewards();
    if (tab === 'reports') loadReport();
    if (tab === 'loyalty-impact') loadLoyaltyImpact();
    if (tab === 'anomaly-cohort') loadAnomalyCohort();
    if (tab === 'users') loadUsers();
    if (tab === 'audit') loadAuditLogs();
    if (tab === 'errors') loadErrorLogs();
    if (tab === 'member-home') loadMemberHome();

    const newHash = reportKey ? `#reports/${reportKey}` : `#${tab}`;
    if (window.location.hash !== newHash) {
        history.replaceState(null, '', newHash);
    }
});

// ==================== 1. MEMBER LEVEL & POINTS ====================
function updateSimulator() {
    const bill = Number($('#sim-amount').val() || 0);
    const minTrans = Number($('#qs-min-trans').val() || 0);
    const preset = $('#qs-preset').val();
    let pts = 0;
    if (bill >= minTrans) {
        if (preset === 'nominal') {
            const step = Math.max(1, Number($('#qs-spend-step').val() || 1));
            const pps = Number($('#qs-point-step').val() || 0);
            pts = Math.floor(bill / step) * pps;
        } else {
            const pct = Number($('#qs-earn-percent').val() || 0);
            pts = Math.floor((bill * pct) / 100);
        }
    }
    $('#sim-result').html(`Estimated Earned: <strong>${fmtNum(pts)} pts</strong>`);
}

$('#qs-preset').on('change', function () {
    const isNom = $(this).val() === 'nominal';
    $('.qs-nominal-field').toggleClass('d-none', !isNom);
    $('.qs-percent-field').toggleClass('d-none', isNom);
    updateSimulator();
});
$('#sim-amount, #qs-spend-step, #qs-point-step, #qs-earn-percent, #qs-min-trans').on('input', updateSimulator);

function loadMemberLevels() {
    $.get('/portal-api/member-levels').done(res => {
        const tierOpts = (res.member_types || []).map(t => `<option value="${t.ID}">${esc(t.Name)} (${t.EarnMultiplier}x)</option>`).join('');
        $('#qs-tier, #ps-tier, #m-tier, #rm-tier').html(tierOpts);
        cachedRules = res.point_rules || [];

        const settingsMap = {};
        (res.point_settings || []).forEach(s => { settingsMap[s.MemberTypeID] = s; });
        const fillSettings = () => {
            const s = settingsMap[$('#ps-tier').val()];
            if (s) {
                $('#ps-mult').val(s.EarnMultiplier ?? 1);
                $('#ps-val').val(s.PointValue ?? 1);
                $('#ps-rval').val(s.RPointValue ?? 1);
                $('#ps-min').val(s.MinRedeemPoint ?? 10);
                $('#ps-step').val(s.RedeemStep ?? 1);
                $('#ps-max').val(s.MaxRedeemPercent ?? 100);
                $('#ps-exp').val(s.DefaultExpiryMonths ?? 12);
            }
            updateRedeemSimulator();
        };
        $('#ps-tier').off('change').on('change', fillSettings);
        fillSettings();

        const activeByTier = {};
        cachedRules.forEach(r => {
            if (Number(r.IsActive) === 1) {
                const key = String(r.MemberTypeID);
                if (!activeByTier[key]) activeByTier[key] = { name: r.TierName || ('Tier #' + key), ids: [] };
                activeByTier[key].ids.push('#' + r.RuleID);
            }
        });
        const stackedList = Object.entries(activeByTier).filter(([, info]) => info.ids.length > 1);
        const stackedTierKeys = new Set(stackedList.map(([k]) => k));

        if (stackedList.length > 0) {
            const detailTxt = stackedList.map(([, info]) => `<strong>${esc(info.name)}</strong> (${info.ids.length} active: ${info.ids.join(', ')})`).join(' &bull; ');
            $('#rules-stack-warning').html(
                `<i class="fa-solid fa-triangle-exclamation me-2"></i><strong>Warning: Stacked / Duplicate Active Rules Detected!</strong> Multiple active rules on the same tier will stack and multiply earned points: ${detailTxt}. Please use <strong>Toggle</strong> to deactivate unused rules.`
            ).removeClass('d-none');
        } else {
            $('#rules-stack-warning').addClass('d-none').empty();
        }

        const rows = cachedRules.map(r => {
            const isStacked = Number(r.IsActive) === 1 && stackedTierKeys.has(String(r.MemberTypeID));
            const formula = r.CalcType === 'PERCENT'
                ? `${r.EarnPercent}% of ${r.BaseAmount}`
                : `Rp ${fmtNum(r.SpendStep)} = ${r.PointPerStep} pt (${r.BaseAmount})`;
            const badge = Number(r.IsActive) === 1
                ? `<span class="badge bg-success-subtle text-success">Active</span>${isStacked ? '<span class="badge bg-danger ms-1">Stacked</span>' : ''}`
                : '<span class="badge bg-secondary-subtle text-secondary">Inactive</span>';
            const btn = res.can_edit
                ? `<td onclick="event.stopPropagation()"><button class="btn btn-xs btn-outline-primary btn-sm" onclick="toggleRule(${r.RuleID})">Toggle</button></td>`
                : '';
            return `<tr class="${isStacked ? 'table-warning' : ''}" style="cursor:pointer;" onclick="openRuleModal(${r.RuleID})" title="Click row to view / edit rule">
                <td>#${r.RuleID}</td>
                <td>${esc(r.TierName || r.MemberTypeID)}</td>
                <td class="fw-semibold">${esc(r.RuleName)}</td>
                <td><span class="badge bg-light text-dark border">${esc(r.CalcType)}</span></td>
                <td>${esc(formula)}</td>
                <td>Rp ${fmtNum(r.MinTrans)}</td>
                <td>${badge}</td>
                ${btn}
            </tr>`;
        }).join('');
        $('#rules-tbody').html(rows || '<tr><td colspan="8" class="text-center text-muted py-4">No point rules found.</td></tr>');
    }).fail(xhr => showAlert(xhr.responseJSON?.message || 'Failed to load point rules.', 'danger'));
}

$('#quick-setup-form').on('submit', function (e) {
    e.preventDefault();
    $.post('/portal-api/point-quick-setup', $(this).serialize())
        .done(res => { showAlert(res.message); loadMemberLevels(); })
        .fail(xhr => showAlert(xhr.responseJSON?.message || xhr.responseJSON?.error || 'Failed to apply quick rule.', 'danger'));
});

$('#point-setting-form').on('submit', function (e) {
    e.preventDefault();
    $.post('/portal-api/point-settings', $(this).serialize())
        .done(res => { showAlert(res.message); loadMemberLevels(); })
        .fail(xhr => showAlert(xhr.responseJSON?.message || 'Failed to save settings.', 'danger'));
});

function applyQuickEarnPreset(type, val1, val2, base, minTrans) {
    $('#qs-preset').val(type).trigger('change');
    if (type === 'nominal') {
        $('#qs-spend-step').val(val1);
        $('#qs-point-step').val(val2);
    } else {
        $('#qs-earn-percent').val(val1);
    }
    $('#qs-base').val(base);
    $('#qs-min-trans').val(minTrans);
    updateSimulator();
}

function updateRedeemSimulator() {
    const rVal = Math.max(0, Number($('#ps-rval').val() || 0));
    const minPt = Math.max(0, Number($('#ps-min').val() || 0));
    const step = Math.max(1, Number($('#ps-step').val() || 1));
    const maxPct = Math.min(100, Math.max(0, Number($('#ps-max').val() || 0)));
    const expMo = Math.max(1, Number($('#ps-exp').val() || 12));
    if (rVal <= 0) {
        $('#redeem-sim-result').html('<span class="text-warning fw-semibold">Redeem disabled (Redeem Value = 0).</span>');
        return;
    }
    const maxRp = 200000 * (maxPct / 100);
    const maxPtsByBill = Math.floor(maxRp / rVal);
    const rawUsable = Math.min(100, maxPtsByBill);
    const usable = rawUsable >= minPt ? Math.floor(rawUsable / step) * step : 0;
    const discountRp = usable * rVal;
    $('#redeem-sim-result').html(
        `1 pt = <strong>Rp ${fmtNum(rVal)}</strong> &bull; Max usable: <strong>${fmtNum(usable)} pts</strong> (Rp ${fmtNum(discountRp)}) &bull; Expiry: <strong>${expMo} mo</strong>`
    );
}
$('#ps-rval, #ps-val, #ps-min, #ps-step, #ps-max, #ps-exp').on('input', updateRedeemSimulator);

function toggleRule(ruleId) {
    $.ajax({ url: `/portal-api/point-rules/${ruleId}/toggle`, method: 'PATCH' })
        .done(res => { showAlert(res.message); loadMemberLevels(); })
        .fail(xhr => showAlert(xhr.responseJSON?.message || 'Failed to toggle rule.', 'danger'));
}

function syncRuleModalCalcFields() {
    const isPct = $('#rm-calc').val() === 'PERCENT';
    $('.rm-step-field').toggleClass('d-none', isPct);
    $('.rm-pct-field').toggleClass('d-none', !isPct);
}
$('#rm-calc').on('change', syncRuleModalCalcFields);

function openRuleModal(ruleId) {
    const r = cachedRules.find(x => Number(x.RuleID) === Number(ruleId));
    if (!r) return;
    $('#ruleModalTitle').text(`Point Rule #${r.RuleID}`);
    $('#rm-id').val(r.RuleID);
    $('#rm-name').val(r.RuleName || '');
    $('#rm-tier').val(r.MemberTypeID);
    $('#rm-calc').val(r.CalcType || 'PER_STEP');
    $('#rm-step').val(r.SpendStep ?? 0);
    $('#rm-pps').val(r.PointPerStep ?? 0);
    $('#rm-pct').val(r.EarnPercent ?? 0);
    $('#rm-base').val(r.BaseAmount || 'AFTER_DISCOUNT');
    $('#rm-min').val(r.MinTrans ?? 0);
    $('#rm-active').prop('checked', Number(r.IsActive) === 1);
    syncRuleModalCalcFields();
    $('#rule-form input, #rule-form select').prop('disabled', !IS_MGMT_ALL);
    new bootstrap.Modal(document.getElementById('ruleModal')).show();
}

$('#rule-form').on('submit', function (e) {
    e.preventDefault();
    const ruleId = $('#rm-id').val();
    $.ajax({
        url: `/portal-api/point-rules/${ruleId}`,
        method: 'PUT',
        data: {
            rule_name: $('#rm-name').val(),
            member_type_id: $('#rm-tier').val(),
            calc_type: $('#rm-calc').val(),
            base_amount: $('#rm-base').val(),
            spend_step: $('#rm-step').val(),
            point_per_step: $('#rm-pps').val(),
            earn_percent: $('#rm-pct').val(),
            min_trans: $('#rm-min').val(),
            is_active: $('#rm-active').is(':checked') ? 1 : 0
        }
    }).done(res => {
        bootstrap.Modal.getInstance(document.getElementById('ruleModal')).hide();
        showAlert(res.message);
        loadMemberLevels();
    }).fail(xhr => showAlert(xhr.responseJSON?.message || 'Failed to update rule.', 'danger'));
});

// ==================== 2. MEMBERS ====================
$('#clear-member-search').on('click', function () {
    $('#member-search-q').val('');
    loadMembers(1);
});
$('#member-search-q').on('keypress', function (e) {
    if (e.which === 13) loadMembers(1);
});

function exportMembersCsv() {
    const q = encodeURIComponent($('#member-search-q').val() || '');
    const outletId = encodeURIComponent($('#member-filter-outlet').val() || 0);
    window.location.href = `${APP_BASE}/portal-api/members/export?q=${q}&outlet_id=${outletId}`;
}

function exportMembersXlsx() {
    const q = encodeURIComponent($('#member-search-q').val() || '');
    const outletId = encodeURIComponent($('#member-filter-outlet').val() || 0);
    window.location.href = `${APP_BASE}/portal-api/members/export-xlsx?q=${q}&outlet_id=${outletId}`;
}

function loadMembers(page = 1) {
    memberPage = page;
    $.get('/portal-api/members', {
        q: $('#member-search-q').val(),
        outlet_id: $('#member-filter-outlet').val(),
        page: page,
        per_page: 20
    }).done(res => {
        if ($('#m-tier').children().length === 0 && res.tiers) {
            $('#m-tier').html(res.tiers.map(t => `<option value="${t.ID}">${esc(t.Name)}</option>`).join(''));
        }
        const rows = (res.members || []).map(m => `<tr style="cursor:pointer;" onclick='openMemberModal(${JSON.stringify(m)})' title="Click row to view / edit member">
            <td class="fw-semibold">${esc(m.Number)}</td>
            <td>${esc(m.Name)}</td>
            <td><div>${esc(m.MobileNo)}</div><div class="text-muted text-xs">${esc(m.Email)}</div></td>
            <td>${esc(m.OutletName || '-')}</td>
            <td><span class="badge bg-info-subtle text-dark">${esc(m.TierName || '-')}</span></td>
            <td class="text-end fw-bold text-primary">${fmtNum(m.Points)}</td>
            <td class="text-end text-nowrap" onclick="event.stopPropagation()">
                <button class="btn btn-sm btn-outline-secondary" onclick="viewHistory('${esc(m.Number)}')" title="History"><i class="fa-solid fa-clock-rotate-left"></i></button>
                <button class="btn btn-sm btn-outline-primary" onclick='openMemberModal(${JSON.stringify(m)})' title="Edit"><i class="fa-solid fa-pen"></i></button>
                <button class="btn btn-sm btn-outline-danger" onclick="deleteMember('${esc(m.Number)}')" title="Remove"><i class="fa-solid fa-trash"></i></button>
            </td>
        </tr>`).join('');
        $('#members-tbody').html(rows || '<tr><td colspan="7" class="text-center text-muted py-4">No members found.</td></tr>');
        const mobileCards = (res.members || []).map(m => `
            <div class="border rounded-3 p-3 bg-white shadow-xs" onclick='openMemberModal(${JSON.stringify(m)})'>
                <div class="d-flex justify-content-between align-items-start">
                    <div><div class="fw-bold">${esc(m.Name)}</div><div class="text-xs text-muted">${esc(m.Number)} &bull; ${esc(m.MobileNo)}</div></div>
                    <span class="badge bg-primary-subtle text-primary">${fmtNum(m.Points)} pts</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top small">
                    <span class="text-muted">${esc(m.OutletName || '-')} (${esc(m.TierName || '-')})</span>
                    <div onclick="event.stopPropagation()">
                        <button class="btn btn-sm btn-outline-secondary" onclick="viewHistory('${esc(m.Number)}')"><i class="fa-solid fa-clock-rotate-left"></i></button>
                    </div>
                </div>
            </div>`).join('');
        $('#members-mobile-cards').html(mobileCards || '<div class="text-center text-muted py-4 small">No members found.</div>');
        $('#members-meta').html(`Page ${res.page} &bull; Total ${res.total} members`);
        $('#members-prev').prop('disabled', res.page <= 1).off('click').on('click', () => loadMembers(res.page - 1));
        $('#members-next').prop('disabled', res.page * res.per_page >= res.total).off('click').on('click', () => loadMembers(res.page + 1));
    });
}

function openInviteModal() {
    $('#inv-email').val('');
    const filterOutlet = Number($('#member-filter-outlet').val() || 0);
    if (filterOutlet > 0) $('#inv-outlet').val(filterOutlet);
    new bootstrap.Modal(document.getElementById('inviteMemberModal')).show();
    setTimeout(() => $('#inv-email').trigger('focus'), 250);
}

$('#invite-member-form').on('submit', function (e) {
    e.preventDefault();
    const btn = $('#inv-submit-btn');
    btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i> Sending...');
    $.post('/portal-api/members/send-invite', $(this).serialize())
        .done(res => {
            bootstrap.Modal.getInstance(document.getElementById('inviteMemberModal')).hide();
            showAlert(res.message);
        })
        .fail(xhr => showAlert(xhr.responseJSON?.message || 'Failed to send registration link.', 'danger'))
        .always(() => btn.prop('disabled', false).html('<i class="fa-solid fa-paper-plane me-1"></i> Send Registration Link'));
});

function openQrJoinModal() {
    renderJoinQr();
    new bootstrap.Modal(document.getElementById('qrJoinModal')).show();
}

function renderJoinQr() {
    const code = $('#qr-join-outlet').val();
    const baseJoin = @json(route('join.show'));
    const targetUrl = code ? `${baseJoin}?outlet=${encodeURIComponent(code)}` : baseJoin;
    $('#qr-join-url').val(targetUrl);

    const box = document.getElementById('qr-join-canvas');
    box.innerHTML = '';
    if (typeof QRCode !== 'undefined') {
        new QRCode(box, { text: targetUrl, width: 220, height: 220 });
    }
}

function copyJoinQrUrl() {
    navigator.clipboard.writeText($('#qr-join-url').val());
    showAlert('Registration URL copied to clipboard.');
}

function downloadJoinQr() {
    const box = document.getElementById('qr-join-canvas');
    const canvas = box.querySelector('canvas');
    const img = box.querySelector('img');
    const dataUrl = canvas ? canvas.toDataURL('image/png') : (img ? img.src : '');
    if (!dataUrl) return;
    const a = document.createElement('a');
    const code = $('#qr-join-outlet').val() || 'general';
    a.href = dataUrl;
    a.download = `qr-join-membership-${code}.png`;
    a.click();
}

function openMemberModal(m = null) {
    $('#memberModalTitle').text(m ? `Edit Member (${m.Number})` : 'Register New Member');
    $('#m-no').val(m ? m.Number : '');
    $('#m-name').val(m ? m.Name : '');
    $('#m-mobile').val(m ? m.MobileNo : '');
    $('#m-email').val(m ? m.Email : '');
    $('#m-sex').val(m?.Sex === 'F' ? 'F' : 'M');
    const dobStr = m?.DOB ? String(m.DOB).slice(0, 10) : '';
    setPickerDate('#m-dob', dobStr && dobStr !== '1900-01-01' ? dobStr : '');
    if (m?.OutletID) $('#m-outlet').val(m.OutletID);
    if (m?.MemberTypeID) $('#m-tier').val(m.MemberTypeID);
    $('#m-address').val(m ? m.Address : '');
    new bootstrap.Modal(document.getElementById('memberModal')).show();
}

$('#member-search-q').on('keydown', function (e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        loadMembers(1);
    }
});

$('#member-form').on('submit', function (e) {
    e.preventDefault();
    $.post('/portal-api/members', $(this).serialize())
        .done(res => {
            bootstrap.Modal.getInstance(document.getElementById('memberModal')).hide();
            showAlert(res.message);
            loadMembers(memberPage);
        })
        .fail(xhr => showAlert(xhr.responseJSON?.message || xhr.responseJSON?.error || 'Failed to save member.', 'danger'));
});

function deleteMember(memberNo) {
    if (!confirm(`Deactivate / remove member ${memberNo}?`)) return;
    $.ajax({ url: `/portal-api/members/${encodeURIComponent(memberNo)}`, method: 'DELETE' })
        .done(res => { showAlert(res.message); loadMembers(memberPage); })
        .fail(xhr => showAlert(xhr.responseJSON?.error || 'Failed to remove member.', 'danger'));
}

function viewHistory(memberNo) {
    $('#hist-member-no').text(memberNo);
    $('#hist-sales-tbody, #hist-points-tbody').html('<tr><td colspan="6" class="text-center">Loading...</td></tr>');
    new bootstrap.Modal(document.getElementById('historyModal')).show();
    $.get(`/portal-api/members/${encodeURIComponent(memberNo)}/history`).done(res => {
        $('#hist-sales-tbody').html((res.sales || []).map(s => `<tr>
            <td>${esc(s.Number)}</td><td>${esc(s.TransDate)}</td><td>${esc(s.olName)}</td>
            <td class="text-end">${fmtNum(s.Total)}</td><td class="text-end">${fmtNum(s.getPoint)}</td><td>${esc(s.PayNm)}</td>
        </tr>`).join('') || '<tr><td colspan="6" class="text-center text-muted">No sales found.</td></tr>');

        $('#hist-points-tbody').html((res.points || []).map(p => `<tr>
            <td>${esc(p.TransDate)}</td><td>${esc(p.SalesNo)}</td><td>${esc(p.TrxType)}</td><td>${esc(p.OlName)}</td>
            <td class="text-end fw-bold">${fmtNum(p.PointGet)}</td><td>${esc(p.Notes)}</td>
        </tr>`).join('') || '<tr><td colspan="6" class="text-center text-muted">No point records found.</td></tr>');
    });
}

// ==================== 3. OUTLETS & BRANDS ====================
let cachedBrands = [];
let cachedOutlets = [];
let selectedOutletBrandId = 0;

function loadOutlets() {
    $.get('/portal-api/outlets').done(res => {
        cachedBrands = res.brands || [];
        cachedOutlets = res.outlets || [];
        renderBrandsList();
        renderOutletsTable();
    });
}

function renderBrandsList() {
    $('#brands-list').html(cachedBrands.map(b => {
        const active = Number(selectedOutletBrandId) === Number(b.ID);
        return `<li class="list-group-item list-group-item-action d-flex justify-content-between align-items-center ${active ? 'active' : ''}"
                    style="cursor:pointer;" onclick="selectOutletBrand(${b.ID})" title="Click to filter outlets by brand">
            <span>${esc(b.Name)}</span>
            <span class="${active ? 'text-white' : 'text-muted'}">#${b.ID}</span>
        </li>`;
    }).join('') || '<li class="list-group-item text-muted">No brands</li>');
    $('#brand-reset-btn').toggleClass('d-none', selectedOutletBrandId === 0);
}

function selectOutletBrand(brandId) {
    selectedOutletBrandId = (Number(selectedOutletBrandId) === Number(brandId)) ? 0 : Number(brandId);
    renderBrandsList();
    renderOutletsTable();
}

function getFilteredOutlets() {
    if (!selectedOutletBrandId) return cachedOutlets;
    return cachedOutlets.filter(o => Number(o.brandID) === Number(selectedOutletBrandId));
}

function renderOutletsTable() {
    const list = getFilteredOutlets();
    const bObj = cachedBrands.find(b => Number(b.ID) === Number(selectedOutletBrandId));
    if (selectedOutletBrandId && bObj) {
        $('#outlet-brand-badge').text(bObj.Name).removeClass('d-none');
    } else {
        $('#outlet-brand-badge').addClass('d-none');
    }
    $('#outlets-tbody').html(list.map(o => `<tr style="cursor:pointer;" onclick="openOutletDetailModal(${o.ID})" title="Click row to view outlet detail">
        <td>#${o.ID}</td><td>${esc(o.Kode)}</td><td class="fw-semibold">${esc(o.Nama)}</td><td>${esc(o.BrandName || '-')}</td><td>${esc(o.Telp || '-')}</td>
    </tr>`).join('') || '<tr><td colspan="5" class="text-center text-muted py-4">No outlets found for selected brand.</td></tr>');
}

function openOutletDetailModal(outletId) {
    const o = cachedOutlets.find(x => Number(x.ID) === Number(outletId));
    if (!o) return;
    $('#od-id').text('#' + o.ID);
    $('#od-code').text(o.Kode || '-');
    $('#od-brand').text(o.BrandName || '-');
    $('#od-name').text(o.Nama || '-');
    $('#od-phone').text(o.Telp || '-');
    $('#od-address').text(o.Alamat || '-');
    new bootstrap.Modal(document.getElementById('outletDetailModal')).show();
}

function exportOutletsCsv() {
    const list = getFilteredOutlets();
    if (!list.length) return showAlert('No outlets to export.', 'warning');
    const headers = ['Outlet ID', 'Code', 'Outlet Name', 'Brand', 'Phone', 'Address'];
    const lines = [headers.join(',')].concat(list.map(o => [o.ID, o.Kode, o.Nama, o.BrandName || '', o.Telp || '', o.Alamat || ''].map(v => `"${String(v ?? '').replace(/"/g, '""')}"`).join(',')));
    const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'outlets-export.csv';
    a.click();
    URL.revokeObjectURL(url);
}

function exportOutletsXlsx() {
    window.location.href = `${APP_BASE}/portal-api/outlets/export-xlsx?brand_id=${selectedOutletBrandId || 0}`;
}

// ==================== 4. REWARDS ====================
function loadRewards() {
    $.get('/portal-api/rewards-matrix').done(res => {
        const canEdit = !!res.can_edit;
        const rows = (res.rewards || []).map(r => {
            const outlets = (r.outlets || []).map(o => `<span class="badge bg-light text-dark border me-1 mb-1">${esc(o.outlet_name)} (${o.qty})</span>`).join('');
            const hppBtn = canEdit
                ? ` <button type="button" class="btn btn-xs btn-link p-0 ms-1" onclick="editRewardRealCost(${r.gift_id}, ${Number(r.real_cost || 0)}, '${esc(r.gift_name)}')" title="Edit HPP"><i class="fa-solid fa-pen"></i></button>`
                : '';
            return `<tr>
                <td>${esc(r.gift_code)}</td>
                <td class="fw-semibold">${esc(r.gift_name)}</td>
                <td>${esc(r.type)}</td>
                <td class="text-end fw-bold text-primary">${fmtNum(r.point_cost)}</td>
                <td class="text-end">Rp ${fmtNum(r.real_cost || 0)}${hppBtn}</td>
                <td>${r.is_active ? '<span class="badge bg-success-subtle text-success">Active</span>' : '<span class="badge bg-secondary-subtle text-secondary">Inactive</span>'}</td>
                <td>${outlets || '<span class="text-muted">No stock in accessible outlets</span>'}</td>
            </tr>`;
        }).join('');
        $('#rewards-tbody').html(rows || '<tr><td colspan="7" class="text-center text-muted py-4">No rewards found.</td></tr>');
    });
}

function editRewardRealCost(giftId, currentCost, name) {
    const val = prompt(`Enter HPP / Real Cost (Rp) for "${name}":`, currentCost);
    if (val === null) return;
    const num = Number(val);
    if (Number.isNaN(num) || num < 0) return showAlert('Invalid HPP amount.', 'danger');
    $.post(`/portal-api/rewards/${giftId}/real-cost`, { real_cost: num })
        .done(res => { showAlert(res.message); loadRewards(); })
        .fail(xhr => showAlert(xhr.responseJSON?.error || 'Failed to update HPP.', 'danger'));
}

// ==================== 5. MEMBER REPORTS (DreamPos-WebReport) ====================
function loadReport() {
    const type = $('#rep-type').val();
    $('#page-title').text($('#rep-type option:selected').text() || 'Membership Report');
    $.get('/portal-api/reports/member-transactions', {
        report_type: type,
        date_from: $('#rep-from').val(),
        date_to: $('#rep-to').val(),
        brand_id: $('#rep-brand').val(),
        outlet_id: $('#rep-outlet').val(),
        member_no: $('#rep-member').val()
    }).done(res => {
        cachedReportRows = res.rows || [];
        const canRev = res.can_view_revenue !== false;
        const revTxt = v => canRev ? fmtNum(v) : '<span class="text-muted">Restricted</span>';
        const s = res.summary || {};

        let cards = [];
        if (type === 'member_sales_summary') {
            cards = [['Members', fmtNum(s.total_members)], ['Transactions', fmtNum(s.total_trx)], ['Grand Total (Rp)', canRev ? fmtNum(s.grand_total) : 'Restricted'], ['Total Discount (Rp)', canRev ? fmtNum(s.total_disc) : 'Restricted']];
            $('#rep-thead').html('<tr><th>Member No</th><th>Name</th><th class="text-end">Trx</th><th class="text-end">Subtotal</th><th class="text-end">Tax</th><th class="text-end">Service</th><th class="text-end">Disc</th><th class="text-end">Total</th></tr>');
            $('#rep-tbody').html(cachedReportRows.map(r => `<tr>
                <td class="fw-semibold">${esc(r.Number)}</td><td>${esc(r.Name)}</td><td class="text-end">${fmtNum(r.TrxCount)}</td>
                <td class="text-end">${revTxt(r.Subtotal)}</td><td class="text-end">${revTxt(r.Tax)}</td><td class="text-end">${revTxt(r.Service)}</td>
                <td class="text-end">${revTxt(r.Disc)}</td><td class="text-end fw-bold">${revTxt(r.Total)}</td>
            </tr>`).join('') || '<tr><td colspan="8" class="text-center text-muted py-4">No data in range.</td></tr>');
        } else if (type === 'member_sales_detail') {
            cards = [['Line Items', fmtNum(s.total_rows)], ['Total Qty', fmtNum(s.total_qty)], ['Item Total (Rp)', canRev ? fmtNum(s.grand_total) : 'Restricted'], ['Unique Members', fmtNum(s.unique_members)]];
            $('#rep-thead').html('<tr><th>Member No</th><th>Name</th><th>Sales No</th><th>Date</th><th>Outlet</th><th>Item</th><th class="text-end">Qty</th><th class="text-end">Item Total</th></tr>');
            $('#rep-tbody').html(cachedReportRows.map(r => `<tr>
                <td class="fw-semibold">${esc(r.Number)}</td><td>${esc(r.Name)}</td><td>${esc(r.SalesNo)}</td>
                <td>${esc(r.TransDate)}</td><td>${esc(r.OutletName)}</td><td>${esc(r.ItemName)}</td>
                <td class="text-end">${fmtNum(r.Qty)}</td><td class="text-end fw-bold">${revTxt(r.ItemTotal)}</td>
            </tr>`).join('') || '<tr><td colspan="8" class="text-center text-muted py-4">No data in range.</td></tr>');
        } else if (type === 'top_member_spending' || type === 'top_member_visit') {
            cards = [['Top Members', fmtNum(s.top_count)], ['Total Visits', fmtNum(s.total_visit)], ['Total Spent (Rp)', canRev ? fmtNum(s.grand_total) : 'Restricted']];
            $('#rep-thead').html('<tr><th>#</th><th>Member No</th><th>Name</th><th class="text-end">Visits</th><th class="text-end">Total Spent</th></tr>');
            $('#rep-tbody').html(cachedReportRows.map((r, i) => `<tr>
                <td><span class="badge bg-primary-subtle text-primary">#${i + 1}</span></td>
                <td class="fw-semibold">${esc(r.Number)}</td><td>${esc(r.Name)}</td>
                <td class="text-end">${fmtNum(r.VisitQty)}</td><td class="text-end fw-bold">${revTxt(r.TotalSpent)}</td>
            </tr>`).join('') || '<tr><td colspan="5" class="text-center text-muted py-4">No data in range.</td></tr>');
        } else if (['member_trans_point', 'member_pos_transaksi', 'member_reward_point'].includes(type)) {
            cards = [['Entries', fmtNum(s.total_rows)], ['Earned Pts', fmtNum(s.total_earn)], ['Redeemed Pts', fmtNum(s.total_redeem)], ['Unique Members', fmtNum(s.unique_members)]];
            $('#rep-thead').html('<tr><th>Member No</th><th>Name</th><th>Outlet</th><th>Sales No</th><th>Date</th><th class="text-end">Total</th><th class="text-end">Point Get</th><th class="text-end">Before</th><th class="text-end">Current</th><th>Type</th></tr>');
            $('#rep-tbody').html(cachedReportRows.map(r => `<tr>
                <td class="fw-semibold">${esc(r.Number)}</td><td>${esc(r.Name)}</td><td>${esc(r.OlName || r.OlNumber)}</td>
                <td>${esc(r.SalesNo)}</td><td>${esc(r.TransDate)}</td><td class="text-end">${revTxt(r.Total)}</td>
                <td class="text-end fw-bold">${fmtNum(r.PointGet)}</td><td class="text-end">${fmtNum(r.PointBefore)}</td>
                <td class="text-end">${fmtNum(r.CurrentPoints)}</td><td><span class="badge bg-light text-dark border">${esc(r.FlagLabel)}</span></td>
            </tr>`).join('') || '<tr><td colspan="10" class="text-center text-muted py-4">No data in range.</td></tr>');
        } else if (type === 'member_tambahan_point') {
            cards = [['Bonus Entries', fmtNum(s.total_rows)], ['Total Bonus Pts', fmtNum(s.total_earn)], ['Unique Members', fmtNum(s.unique_members)]];
            $('#rep-thead').html('<tr><th>Member No</th><th>Name</th><th>Date</th><th class="text-end">Bonus Points</th><th class="text-end">Before</th><th class="text-end">Current</th><th>User</th></tr>');
            $('#rep-tbody').html(cachedReportRows.map(r => `<tr>
                <td class="fw-semibold">${esc(r.Number)}</td><td>${esc(r.Name)}</td><td>${esc(r.TransDate)}</td>
                <td class="text-end fw-bold text-success">${fmtNum(r.PointGet)}</td><td class="text-end">${fmtNum(r.PointBefore)}</td>
                <td class="text-end">${fmtNum(r.CurrentPoints)}</td><td>${esc(r.Usr || '-')}</td>
            </tr>`).join('') || '<tr><td colspan="7" class="text-center text-muted py-4">No data in range.</td></tr>');
        } else if (type === 'member_point_edit') {
            cards = [['Adjustments', fmtNum(s.total_rows)], ['Net Adjusted Pts', fmtNum(s.total_adjusted)], ['Unique Members', fmtNum(s.unique_members)]];
            $('#rep-thead').html('<tr><th>Admin User</th><th>BusiDate</th><th>Member No</th><th>Name</th><th class="text-end">Point Adjusted</th><th class="text-end">Point Before</th><th>Notes</th></tr>');
            $('#rep-tbody').html(cachedReportRows.map(r => `<tr>
                <td>${esc(r.Usr)}</td><td>${esc(r.Busidate)}</td><td class="fw-semibold">${esc(r.Number)}</td>
                <td>${esc(r.Name)}</td><td class="text-end fw-bold">${fmtNum(r.PointGet)}</td>
                <td class="text-end">${fmtNum(r.PointBefore)}</td><td>${esc(r.Notes || '-')}</td>
            </tr>`).join('') || '<tr><td colspan="7" class="text-center text-muted py-4">No data in range.</td></tr>');
        }

        $('#rep-summary-cards').html(cards.map(([lbl, val]) => `
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm"><div class="card-body py-3">
                    <div class="text-xs text-muted text-uppercase fw-semibold">${lbl}</div>
                    <div class="h5 fw-bold mb-0 mt-1">${val}</div>
                </div></div>
            </div>`).join(''));
        renderMobileReportCards();
    }).fail(xhr => showAlert(xhr.responseJSON?.message || 'Failed to load report.', 'danger'));
}

function toggleReportCard(headerEl) {
    const card = $(headerEl).closest('.rep-mobile-card');
    const body = card.find('.rep-mobile-body');
    const icon = card.find('.rep-chevron');
    const isOpen = !body.hasClass('d-none');
    body.toggleClass('d-none', isOpen);
    icon.css('transform', isOpen ? 'rotate(0deg)' : 'rotate(180deg)');
    $(headerEl).attr('aria-expanded', String(!isOpen));
}

function renderMobileReportCards() {
    const headers = $('#rep-thead th').map((_, th) => $(th).text().trim()).get();
    const rows = $('#rep-tbody tr');
    if (!rows.length || rows.first().find('td[colspan]').length) {
        $('#rep-mobile-cards').html('<div class="text-center text-muted py-4 small">No data in range.</div>');
        return;
    }

    const html = rows.map((_, tr) => {
        const cells = $(tr).find('td').map((__, td) => $(td).html().trim()).get();
        if (!cells.length) return '';

        const primaryTitle = cells[1] ? `${cells[1]}` : cells[0];
        const subTitle = cells[1] ? `${headers[0]}: ${cells[0]}` : '';
        const highlightIdx = cells.length >= 3 ? cells.length - 1 : -1;
        const highlightHtml = highlightIdx >= 0 ? `<span class="badge bg-primary-subtle text-primary">${cells[highlightIdx]}</span>` : '';

        const details = cells.map((val, idx) => {
            return `<div class="d-flex justify-content-between align-items-start gap-2 py-1 border-bottom border-light-subtle">
                <span class="text-muted text-xs fw-semibold">${esc(headers[idx] || '')}</span>
                <span class="text-end small fw-medium">${val}</span>
            </div>`;
        }).join('');

        return `<div class="rep-mobile-card border rounded-3 bg-white shadow-xs overflow-hidden">
            <button type="button" class="w-100 text-start btn btn-link text-decoration-none text-reset p-3 d-flex justify-content-between align-items-center gap-2" onclick="toggleReportCard(this)" aria-expanded="false">
                <div class="min-w-0">
                    <div class="fw-bold text-truncate">${primaryTitle}</div>
                    ${subTitle ? `<div class="text-xs text-muted text-truncate">${subTitle}</div>` : ''}
                </div>
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    ${highlightHtml}
                    <span class="btn btn-sm btn-light border rounded-circle d-inline-flex align-items-center justify-content-center" style="width:28px;height:28px;">
                        <i class="fa-solid fa-chevron-down rep-chevron" style="transition:transform .2s ease;font-size:11px;"></i>
                    </span>
                </div>
            </button>
            <div class="rep-mobile-body d-none px-3 pb-3 pt-1 bg-slate-50 border-top">
                ${details}
            </div>
        </div>`;
    }).get().join('');

    $('#rep-mobile-cards').html(html);
}

function exportReportCsv() {
    if (!cachedReportRows.length) return showAlert('Run a report first before exporting.', 'warning');
    const keys = Object.keys(cachedReportRows[0]);
    const lines = [keys.join(',')].concat(cachedReportRows.map(row => keys.map(k => `"${String(row[k] ?? '').replace(/"/g, '""')}"`).join(',')));
    const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `branch-report-${$('#rep-type').val()}.csv`;
    a.click();
    URL.revokeObjectURL(url);
}

function exportReportXlsx() {
    const params = $.param({
        report_type: $('#rep-type').val(),
        date_from: $('#rep-from').val(),
        date_to: $('#rep-to').val(),
        brand_id: $('#rep-brand').val(),
        outlet_id: $('#rep-outlet').val(),
        member_no: $('#rep-member').val()
    });
    window.location.href = `${APP_BASE}/portal-api/reports/export-xlsx?${params}`;
}

// ==================== 6. BRANCH USERS (management_all) ====================
function syncUserRoleFields() {
    const role = $('#u-role').val();
    $('#u-single-outlet-wrap').toggleClass('d-none', role !== 'outlet_manager');
    $('#u-multi-outlet-wrap').toggleClass('d-none', role !== 'management_limited');
    $('#u-memberno-wrap').toggleClass('d-none', role !== 'member');
}
$('#u-role').on('change', syncUserRoleFields);

function loadUsers() {
    if (!IS_MGMT_ALL) return;
    $.get('/portal-api/users').done(res => {
        cachedUsers = res.users || [];
        cachedAllOutlets = res.outlets || [];

        const outletMap = {};
        cachedAllOutlets.forEach(o => { outletMap[o.ID] = o.Nama; });

        $('#u-default-outlet').html(cachedAllOutlets.map(o => `<option value="${o.ID}">${esc(o.Nama)} (${esc(o.Kode)})</option>`).join(''));
        $('#u-outlets-checkboxes').html(cachedAllOutlets.map(o => `
            <div class="form-check">
                <input class="form-check-input u-outlet-cb" type="checkbox" value="${o.ID}" id="uo-${o.ID}">
                <label class="form-check-label small" for="uo-${o.ID}">${esc(o.Nama)} (${esc(o.Kode)})</label>
            </div>`).join(''));

        $('#users-tbody').html(cachedUsers.map(u => {
            const outletsTxt = u.role_type === 'management_all'
                ? '<span class="text-primary fw-semibold">All Outlets</span>'
                : (u.outlet_ids || []).map(id => `<span class="badge bg-light text-dark border me-1">${esc(outletMap[id] || '#' + id)}</span>`).join('') || '-';
            const statusBadge = u.is_active
                ? '<span class="badge bg-success-subtle text-success">Active</span>'
                : `<span class="badge bg-danger-subtle text-danger">Inactive (Soft Deleted)</span>`;
            const actionBtn = u.is_active
                ? `<button class="btn btn-sm btn-outline-danger" onclick="softDeleteUser(${u.id}, '${esc(u.username)}')" title="Deactivate (Soft Delete)"><i class="fa-solid fa-user-slash"></i></button>`
                : `<button class="btn btn-sm btn-outline-success" onclick="restoreUser(${u.id}, '${esc(u.username)}')" title="Restore User"><i class="fa-solid fa-rotate-left"></i></button>`;
            const rptBadge = Number(u.rptf) > 0
                ? `<span class="badge bg-primary-subtle text-primary ms-1">rptf:${u.rptf}</span>`
                : `<span class="badge bg-warning-subtle text-dark ms-1">No Report</span>`;
            return `<tr class="${u.is_active ? '' : 'table-secondary opacity-75'}" style="cursor:pointer;" onclick="openUserModal(${u.id})" title="Click row to view / edit user">
                <td class="fw-semibold">${esc(u.username)}</td>
                <td>${esc(u.full_name)}</td>
                <td>${esc(u.email)}</td>
                <td><span class="badge bg-info-subtle text-dark">${esc(u.role_label)}</span>${rptBadge}</td>
                <td>${outletsTxt}</td>
                <td>${statusBadge}</td>
                <td class="text-end text-nowrap" onclick="event.stopPropagation()">
                    <button class="btn btn-sm btn-outline-primary" onclick="openUserModal(${u.id})" title="Edit"><i class="fa-solid fa-pen"></i></button>
                    ${actionBtn}
                </td>
            </tr>`;
        }).join(''));
    });
}

function openUserModal(userId = null) {
    const u = userId ? cachedUsers.find(x => x.id === userId) : null;
    $('#userModalTitle').text(u ? `Edit User: ${u.username}` : 'Add Branch User');
    $('#u-id').val(u ? u.id : '');
    $('#u-username').val(u ? u.username : '').prop('readonly', !!u);
    $('#u-fullname').val(u ? u.full_name : '');
    $('#u-email').val(u ? u.email : '');
    $('#u-password').val('').prop('required', !u);
    $('#u-pass-hint').text(u ? '(leave blank to keep current)' : '*');
    $('#u-role').val(u ? u.role_type : 'outlet_manager');
    $('#u-rptf').val(u ? String(u.rptf ?? 1) : '1');
    $('#u-rptpriv').val(u ? String(u.rpt_priv ?? 1) : '1');
    $('#u-memberno').val(u ? (u.member_no || '') : '');
    $('.u-outlet-cb').prop('checked', false);
    if (u && u.outlet_ids) {
        u.outlet_ids.forEach(id => $(`#uo-${id}`).prop('checked', true));
        if (u.default_outlet_id) $('#u-default-outlet').val(u.default_outlet_id);
        else if (u.outlet_ids[0]) $('#u-default-outlet').val(u.outlet_ids[0]);
    }
    syncUserRoleFields();
    new bootstrap.Modal(document.getElementById('userModal')).show();
}

$('#user-form').on('submit', function (e) {
    e.preventDefault();
    const id = $('#u-id').val();
    const role = $('#u-role').val();
    const outletIds = role === 'outlet_manager'
        ? [Number($('#u-default-outlet').val())]
        : $('.u-outlet-cb:checked').map((_, el) => Number(el.value)).get();

    const payload = {
        username: $('#u-username').val(),
        full_name: $('#u-fullname').val(),
        email: $('#u-email').val(),
        password: $('#u-password').val() || undefined,
        role_type: role,
        outlet_ids: outletIds,
        default_outlet_id: role === 'outlet_manager' ? Number($('#u-default-outlet').val()) : null,
        member_no: $('#u-memberno').val() || null,
        rptf: Number($('#u-rptf').val()),
        rpt_priv: Number($('#u-rptpriv').val()),
        is_active: 1
    };

    $.ajax({
        url: id ? `/portal-api/users/${id}` : '/portal-api/users',
        method: id ? 'PUT' : 'POST',
        data: payload
    }).done(res => {
        bootstrap.Modal.getInstance(document.getElementById('userModal')).hide();
        showAlert(res.message);
        loadUsers();
    }).fail(xhr => showAlert(xhr.responseJSON?.message || xhr.responseJSON?.error || 'Failed to save user.', 'danger'));
});

function softDeleteUser(id, username) {
    if (!confirm(`Deactivate user "${username}"? (Soft delete: user will be marked inactive and can be restored later.)`)) return;
    $.ajax({ url: `/portal-api/users/${id}`, method: 'DELETE' })
        .done(res => { showAlert(res.message); loadUsers(); })
        .fail(xhr => showAlert(xhr.responseJSON?.error || 'Failed to deactivate user.', 'danger'));
}

function restoreUser(id, username) {
    $.post(`/portal-api/users/${id}/restore`)
        .done(res => { showAlert(res.message); loadUsers(); })
        .fail(xhr => showAlert(xhr.responseJSON?.error || 'Failed to restore user.', 'danger'));
}

$('#branding-form').on('submit', function (e) {
    e.preventDefault();
    const fd = new FormData(this);
    $.ajax({
        url: '/portal-api/branding',
        method: 'POST',
        data: fd,
        processData: false,
        contentType: false
    }).done(res => {
        bootstrap.Modal.getInstance(document.getElementById('brandingModal')).hide();
        showAlert(res.message);
        $('#sidebar-brand-title').text(res.branding.brand_title);
        if (res.branding.logo_url) {
            $('#sidebar-logo-box').html(`<img src="${res.branding.logo_url}" alt="Logo" class="w-100 h-100 object-fit-cover bg-white">`);
        }
    }).fail(xhr => showAlert(xhr.responseJSON?.message || 'Failed to update branding.', 'danger'));
});

function resetBranding() {
    if (!confirm('Reset branch logo & title to default?')) return;
    $.ajax({ url: '/portal-api/branding', method: 'DELETE' })
        .done(res => {
            bootstrap.Modal.getInstance(document.getElementById('brandingModal')).hide();
            showAlert(res.message);
            $('#sidebar-brand-title').text(res.branding.brand_title);
            $('#sidebar-logo-box').html('<i class="fa-solid fa-store text-white"></i>');
        });
}

// ==================== MEMBER PORTAL HOME ====================
function loadMemberHome() {
    $.get('/portal-api/members').done(res => {
        const m = (res.members || [])[0];
        if (!m) {
            $('#member-profile-cards').html('<div class="col-12"><div class="alert alert-warning">No linked member record found for this account.</div></div>');
            return;
        }
        $('#member-profile-cards').html(`
            <div class="col-12 col-lg-5">
                <div class="card border-0 shadow-sm text-white rounded-4" style="background: linear-gradient(135deg, #1e3a8a 0%, #312e81 100%);">
                    <div class="card-body d-flex align-items-center justify-content-between gap-3">
                        <div>
                            <div class="text-xs text-uppercase text-indigo-200 fw-semibold">Digital Member Card</div>
                            <div class="h5 fw-bold mt-1 mb-0">${esc(m.Name)}</div>
                            <div class="small text-indigo-200">${esc(m.Number)} &bull; ${esc(m.TierName || 'Member')}</div>
                            <div class="h4 fw-bold text-amber-300 mt-2 mb-0">${fmtNum(m.Points)} pts</div>
                        </div>
                        <div class="bg-white p-2 rounded-3 flex-shrink-0" id="member-qr-box" title="Scan at POS"></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-xs text-muted text-uppercase">Available Points</div>
                <div class="h3 fw-bold text-primary mt-1">${fmtNum(m.Points)} pts</div>
            </div></div></div>
            <div class="col-6 col-lg-4"><div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-xs text-muted text-uppercase">Home Outlet</div>
                <div class="h5 fw-bold mt-1">${esc(m.OutletName || '-')}</div>
            </div></div></div>`);

        if (typeof QRCode !== 'undefined' && document.getElementById('member-qr-box')) {
            $('#member-qr-box').empty();
            new QRCode(document.getElementById('member-qr-box'), { text: String(m.Number), width: 84, height: 84 });
        }

        $.get(`/portal-api/members/${encodeURIComponent(m.Number)}/history`).done(h => {
            $('#member-own-sales').html((h.sales || []).map(s => `<tr>
                <td>${esc(s.Number)}</td><td>${esc(s.TransDate)}</td><td>${esc(s.olName)}</td>
                <td class="text-end">${fmtNum(s.Total)}</td><td class="text-end">${fmtNum(s.getPoint)}</td>
            </tr>`).join('') || '<tr><td colspan="5" class="text-center text-muted">No transactions yet.</td></tr>');

            $('#member-own-points').html((h.points || []).map(p => `<tr>
                <td>${esc(p.TransDate)}</td><td>${esc(p.TrxType)}</td><td>${esc(p.OlName)}</td><td class="text-end fw-bold">${fmtNum(p.PointGet)}</td>
            </tr>`).join('') || '<tr><td colspan="4" class="text-center text-muted">No point records yet.</td></tr>');
        });
    });
}

// ==================== 8. MEMBER TIERS (Management CRUD, Outlet Manager View-Only) ====================
function loadMemberTiers() {
    $.get('/portal-api/member-tiers').done(res => {
        cachedTiers = res.tiers || [];
        const rows = cachedTiers.map(t => {
            const badge = Number(t.IsActive) === 1
                ? '<span class="badge bg-success-subtle text-success">Active</span>'
                : '<span class="badge bg-secondary-subtle text-secondary">Inactive</span>';
            const actions = res.can_edit
                ? `<td class="text-end text-nowrap" onclick="event.stopPropagation()">
                    <button class="btn btn-sm btn-outline-primary" onclick="openTierModal(${t.ID})" title="Edit"><i class="fa-solid fa-pen"></i></button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteTier(${t.ID}, '${esc(t.Name)}')" title="Delete"><i class="fa-solid fa-trash"></i></button>
                   </td>`
                : '';
            return `<tr style="cursor:pointer;" onclick="openTierModal(${t.ID})" title="Click row to view / edit tier">
                <td>#${t.ID}</td>
                <td class="fw-semibold">${esc(t.Name)}</td>
                <td>Level ${t.TierLevel}</td>
                <td><span class="badge bg-info-subtle text-dark">${t.EarnMultiplier}x</span></td>
                <td class="text-end">Rp ${fmtNum(t.PointValue)}</td>
                <td class="text-end">Rp ${fmtNum(t.RPointValue)}</td>
                <td class="text-end">Rp ${fmtNum(t.MinTrans)}</td>
                <td>${badge}</td>
                ${actions}
            </tr>`;
        }).join('');
        $('#tiers-tbody').html(rows || '<tr><td colspan="9" class="text-center text-muted py-4">No member tiers found.</td></tr>');
    }).fail(xhr => showAlert(xhr.responseJSON?.message || 'Failed to load member tiers.', 'danger'));
}

function openTierModal(id = null) {
    const t = id ? cachedTiers.find(x => Number(x.ID) === Number(id)) : null;
    $('#tierModalTitle').text(t ? `Member Tier #${t.ID}: ${t.Name}` : 'Add Member Tier');
    $('#tm-id').val(t ? t.ID : '');
    $('#tm-name').val(t ? t.Name : '');
    $('#tm-level').val(t ? t.TierLevel : 1);
    $('#tm-mult').val(t ? t.EarnMultiplier : '1.00');
    $('#tm-pval').val(t ? t.PointValue : '10000');
    $('#tm-rval').val(t ? (t.RPointValue ?? '') : '1');
    $('#tm-mintrans').val(t ? (t.MinTrans ?? 0) : 0);
    $('#tm-upspend').val(t ? (t.UpgradeMinSpend ?? '') : '');
    $('#tm-uppoint').val(t ? (t.UpgradeMinPoint ?? '') : '');
    $('#tm-fee').val(t ? (t.MembershipFee ?? 0) : 0);
    $('#tm-valid').val(t ? (t.ValidMonths ?? '') : '');
    $('#tm-active').prop('checked', t ? Number(t.IsActive) === 1 : true);
    $('#tier-form input').prop('disabled', !IS_MANAGEMENT);
    new bootstrap.Modal(document.getElementById('tierModal')).show();
}

$('#tier-form').on('submit', function (e) {
    e.preventDefault();
    const id = $('#tm-id').val();
    const payload = {
        name: $('#tm-name').val(),
        tier_level: $('#tm-level').val(),
        earn_multiplier: $('#tm-mult').val(),
        point_value: $('#tm-pval').val(),
        r_point_value: $('#tm-rval').val() || null,
        min_trans: $('#tm-mintrans').val() || 0,
        upgrade_min_spend: $('#tm-upspend').val() || null,
        upgrade_min_point: $('#tm-uppoint').val() || null,
        membership_fee: $('#tm-fee').val() || 0,
        valid_months: $('#tm-valid').val() || null,
        is_active: $('#tm-active').is(':checked') ? 1 : 0
    };
    $.ajax({
        url: id ? `/portal-api/member-tiers/${id}` : '/portal-api/member-tiers',
        method: id ? 'PUT' : 'POST',
        data: payload
    }).done(res => {
        bootstrap.Modal.getInstance(document.getElementById('tierModal')).hide();
        showAlert(res.message);
        loadMemberTiers();
    }).fail(xhr => showAlert(xhr.responseJSON?.message || xhr.responseJSON?.error || 'Failed to save tier.', 'danger'));
});

function deleteTier(id, name) {
    if (!confirm(`Delete Member Tier "${name}"?`)) return;
    $.ajax({ url: `/portal-api/member-tiers/${id}`, method: 'DELETE' })
        .done(res => { showAlert(res.message); loadMemberTiers(); })
        .fail(xhr => showAlert(xhr.responseJSON?.error || 'Failed to delete tier.', 'danger'));
}

// ==================== 0. MEMBERSHIP EXECUTIVE DASHBOARD ====================
let cachedExecBirthdays = [];
let cachedExecActive = [];
let cachedExecCanRev = true;

function getInitials(name) {
    const parts = String(name || '?').trim().split(/\s+/).filter(Boolean);
    if (parts.length >= 2) return (parts[0][0] + parts[1][0]).toUpperCase();
    return String(parts[0] || '?').substring(0, 2).toUpperCase();
}

function renderBirthdayBadge(off) {
    if (off === -1) return '<span class="badge bg-secondary-subtle text-secondary">Yesterday</span>';
    if (off === 0) return '<span class="badge bg-danger-subtle text-danger"><i class="fa-solid fa-cake-candles me-1"></i>Today</span>';
    if (off === 1) return '<span class="badge bg-warning-subtle text-dark">Tomorrow (D+1)</span>';
    return `<span class="badge bg-primary-subtle text-primary">D+${off}</span>`;
}

function renderPromoTierBadge(tier) {
    if (tier === 'VIP') return '<span class="badge bg-success-subtle text-success"><i class="fa-solid fa-crown me-1"></i>VIP</span>';
    if (tier === 'Potential') return '<span class="badge bg-primary-subtle text-primary">Potential</span>';
    return '<span class="badge bg-secondary-subtle text-secondary">Regular</span>';
}

function renderRankPill(rank) {
    const cls = rank <= 3 ? `rank-${rank}` : 'rank-other';
    return `<span class="rank-pill ${cls}">${rank}</span>`;
}

function focusDashSection(panelId) {
    const el = document.getElementById(panelId);
    if (!el) return;
    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    el.classList.add('section-highlight');
    setTimeout(() => el.classList.remove('section-highlight'), 1400);
}

function setExecQuickRange(days) {
    const to = new Date();
    const from = new Date();
    from.setDate(to.getDate() - (days - 1));
    setPickerDate('#exec-from', from.toISOString().slice(0, 10));
    setPickerDate('#exec-to', to.toISOString().slice(0, 10));
    loadExecutiveDashboard();
}

function loadExecutiveDashboard() {
    $.get('/portal-api/executive-dashboard', {
        outlet_id: $('#exec-outlet').val(),
        date_from: $('#exec-from').val(),
        date_to: $('#exec-to').val(),
        top_limit: $('#exec-limit').val()
    }).done(res => {
        cachedExecCanRev = res.can_view_revenue !== false;
        cachedExecBirthdays = res.birthdays || [];
        cachedExecActive = res.active_members || [];
        const k = res.kpi || {};

        $('#exec-today-lbl').text(res.today_label || '');
        $('#kpi-bday-count').text(fmtNum(k.bday_window_count));
        $('#kpi-bday-sub').text(`${fmtNum(k.bday_today_count)} birthdays today`);
        $('#kpi-top-spend-val').text(cachedExecCanRev ? ('Rp ' + fmtNum(k.top_spend_val)) : 'Restricted');
        $('#kpi-top-spend-name').text(k.top_spend_name || '-');
        $('#kpi-top-qty-val').text(`${fmtNum(k.top_qty_val)}x`);
        $('#kpi-top-qty-name').text(k.top_qty_name || '-');
        $('#kpi-active-count').text(fmtNum(k.active_count));
        $('#kpi-active-rev').text(cachedExecCanRev ? ('Revenue: Rp ' + fmtNum(k.active_revenue)) : 'Revenue: Restricted');

        renderBirthdaysTable();
        renderActiveMembersTable();

        const renderRankRows = (list, primaryKey) => (list || []).map((r, i) => `
            <tr style="cursor:pointer;" onclick="openExecHistory('${esc(r.Number)}')">
                <td>${renderRankPill(i + 1)}</td>
                <td><div class="fw-semibold">${esc(r.Name)}</div><div class="text-xs text-muted">${esc(r.Number)}</div></td>
                <td class="text-end fw-semibold">${fmtNum(r.TransCount)}x</td>
                <td class="text-end fw-bold text-success">${cachedExecCanRev ? ('Rp ' + fmtNum(r.TotalSpend)) : 'Restricted'}</td>
                <td class="text-end" onclick="event.stopPropagation()">
                    <button class="btn btn-sm btn-outline-secondary" onclick="openExecHistory('${esc(r.Number)}')"><i class="fa-solid fa-clock-rotate-left"></i> History</button>
                </td>
            </tr>`).join('') || '<tr><td colspan="5" class="text-center text-muted py-3">No transactions in selected period.</td></tr>';

        $('#exec-top-spend-tbody').html(renderRankRows(res.top_spend));
        $('#exec-top-qty-tbody').html(renderRankRows(res.top_qty));
        renderExecCharts(res.charts || {}, cachedExecCanRev);

        const liab = res.point_liability || {};
        $('#liab-total-pts').text(fmtNum(liab.total_points) + ' pts');
        loadExpiringPreview();
        loadBudgetGuardrails();
        $('#liab-est-rp').text(cachedExecCanRev ? ('Rp ' + fmtNum(liab.estimated_rp)) : 'Restricted');
        $('#liab-rval-note').text(cachedExecCanRev ? (`Based on Rp ${fmtNum(liab.redeem_value)} / pt`) : 'Revenue restricted (rptPriv=0)');

        $('#exec-vip-watchlist-tbody').html((res.vip_watchlist || []).map(v => `
            <tr style="cursor:pointer;" onclick="openExecHistory('${esc(v.Number)}')">
                <td><div class="fw-semibold">${esc(v.Name)}</div><div class="text-xs text-muted">${esc(v.Number)}</div></td>
                <td class="text-end">${fmtNum(v.TransCount)}x</td>
                <td class="text-end fw-bold">${cachedExecCanRev ? ('Rp ' + fmtNum(v.TotalSpend)) : 'Restricted'}</td>
                <td>${esc(v.LastTransDate)}</td>
                <td class="text-end"><span class="badge bg-danger-subtle text-danger">${v.DaysSinceVisit} days</span></td>
                <td class="text-end" onclick="event.stopPropagation()">
                    <button class="btn btn-sm btn-outline-primary" onclick="openPromoEmailModal('${esc(v.Email || '')}', '${esc(v.Name)}')" title="Send Win-Back Promo"><i class="fa-solid fa-envelope"></i></button>
                </td>
            </tr>`).join('') || '<tr><td colspan="6" class="text-center text-muted py-3">All VIP members visited within the last 30 days.</td></tr>');
    }).fail(xhr => showAlert(xhr.responseJSON?.message || 'Failed to load Executive Dashboard.', 'danger'));
}

function renderExecCharts(charts, canRev) {
    if (typeof Chart === 'undefined') return;
    const sales = charts.daily_sales || [];
    const points = charts.daily_points || [];

    if (execSalesChart) execSalesChart.destroy();
    const salesCtx = document.getElementById('chart-daily-sales');
    if (salesCtx) {
        const datasets = [
            { label: 'Visits', data: sales.map(x => x.visits), type: 'line', borderColor: '#f59e0b', backgroundColor: '#f59e0b', tension: 0.3, yAxisID: canRev ? 'y1' : 'y' }
        ];
        if (canRev) {
            datasets.unshift({ label: 'Revenue (Rp)', data: sales.map(x => x.revenue || 0), backgroundColor: 'rgba(37,99,235,0.75)', borderRadius: 6, yAxisID: 'y' });
        }
        execSalesChart = new Chart(salesCtx, {
            type: 'bar',
            data: { labels: sales.map(x => x.date), datasets },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
                scales: canRev
                    ? { y: { beginAtZero: true, position: 'left' }, y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false } } }
                    : { y: { beginAtZero: true } }
            }
        });
    }

    if (execPointsChart) execPointsChart.destroy();
    const ptsCtx = document.getElementById('chart-daily-points');
    if (ptsCtx) {
        execPointsChart = new Chart(ptsCtx, {
            type: 'bar',
            data: {
                labels: points.map(x => x.date),
                datasets: [
                    { label: 'Points Earned', data: points.map(x => x.earned), backgroundColor: 'rgba(16,185,129,0.8)', borderRadius: 6 },
                    { label: 'Points Redeemed', data: points.map(x => x.redeemed), backgroundColor: 'rgba(244,63,94,0.8)', borderRadius: 6 }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } }
        });
    }
}

function renderBirthdaysTable() {
    const q = ($('#bday-search').val() || '').toLowerCase().trim();
    const lim = Number($('#bday-show-limit').val() || 10);
    const filtered = cachedExecBirthdays.filter(r => !q || String(r.name).toLowerCase().includes(q) || String(r.number).toLowerCase().includes(q) || String(r.mobile_no).toLowerCase().includes(q));
    const slice = filtered.slice(0, lim);

    $('#exec-bday-tbody').html(slice.map(r => `
        <tr style="cursor:pointer;" onclick="openExecHistory('${esc(r.number)}')">
            <td>
                <div class="d-flex align-items-center gap-2">
                    <span class="avatar-init">${esc(getInitials(r.name))}</span>
                    <div><div class="fw-semibold">${esc(r.name)}</div><div class="text-xs text-muted">${esc(r.number)}</div></div>
                </div>
            </td>
            <td>${esc(r.mobile_no || '-')}</td>
            <td>${esc(r.dob_text)}</td>
            <td>${renderBirthdayBadge(r.day_offset)}</td>
            <td class="text-end fw-semibold">${fmtNum(r.trans_count)}x</td>
            <td class="text-end fw-bold text-success">${cachedExecCanRev ? ('Rp ' + fmtNum(r.total_spend)) : 'Restricted'}</td>
            <td>${renderPromoTierBadge(r.promo_tier)}</td>
            <td class="text-end" onclick="event.stopPropagation()">
                <button class="btn btn-sm btn-outline-secondary" onclick="openExecHistory('${esc(r.number)}')"><i class="fa-solid fa-clock-rotate-left me-1"></i>History</button>
            </td>
        </tr>`).join('') || '<tr><td colspan="8" class="text-center text-muted py-4">No birthday members found.</td></tr>');
}

function renderActiveMembersTable() {
    const q = ($('#active-search').val() || '').toLowerCase().trim();
    const lim = Number($('#active-show-limit').val() || 10);
    const filtered = cachedExecActive.filter(r => !q || String(r.Name).toLowerCase().includes(q) || String(r.Number).toLowerCase().includes(q) || String(r.MobileNo).toLowerCase().includes(q));
    const slice = filtered.slice(0, lim);

    $('#exec-active-tbody').html(slice.map(r => `
        <tr style="cursor:pointer;" onclick="openExecHistory('${esc(r.Number)}')">
            <td><div class="fw-semibold">${esc(r.Name)}</div><div class="text-xs text-muted">${esc(r.Number)}</div></td>
            <td><div>${esc(r.MobileNo || '-')}</div><div class="text-xs text-muted">${esc(r.Email || '')}</div></td>
            <td class="text-end fw-semibold">${fmtNum(r.TransCount)}x</td>
            <td class="text-end fw-bold text-success">${cachedExecCanRev ? ('Rp ' + fmtNum(r.TotalSpend)) : 'Restricted'}</td>
            <td>${esc(r.LastTransDate || '-')}</td>
            <td class="text-end text-nowrap" onclick="event.stopPropagation()">
                <button class="btn btn-sm btn-outline-secondary" onclick="openExecHistory('${esc(r.Number)}')"><i class="fa-solid fa-clock-rotate-left"></i> History</button>
                <button class="btn btn-sm btn-outline-primary" onclick="openPromoEmailModal('${esc(r.Email || '')}', '${esc(r.Name)}')" title="Send Promo Email"><i class="fa-solid fa-envelope"></i></button>
            </td>
        </tr>`).join('') || '<tr><td colspan="6" class="text-center text-muted py-4">No active members in selected period.</td></tr>');
}

function openExecHistory(memberNo) {
    $('#eh-title').text(memberNo);
    $('#eh-summary-cards').html('');
    $('#eh-fav-list').html('<li class="list-group-item text-muted small">Loading...</li>');
    $('#eh-tx-tbody').html('<tr><td colspan="5" class="text-center small">Loading...</td></tr>');
    new bootstrap.Modal(document.getElementById('execHistoryModal')).show();

    $.get(`/portal-api/executive-dashboard/member-history/${encodeURIComponent(memberNo)}`).done(res => {
        $('#eh-title').text(`${res.member_name} (${res.member_no})`);
        const canRev = res.can_view_revenue !== false;
        $('#eh-summary-cards').html([
            ['Points Balance', fmtNum(res.points) + ' pts'],
            ['Total Visits', fmtNum(res.total_trans) + 'x'],
            ['Lifetime Spend', canRev ? ('Rp ' + fmtNum(res.total_spend)) : 'Restricted'],
            ['Avg Spend', canRev ? ('Rp ' + fmtNum(res.avg_spend)) : 'Restricted'],
        ].map(([l, v]) => `<div class="col-6 col-md-3"><div class="border rounded-3 p-2 bg-light"><div class="text-xs text-muted">${l}</div><div class="fw-bold text-slate-900">${v}</div></div></div>`).join(''));

        $('#eh-fav-list').html((res.favorite_items || []).map(f => `<li class="list-group-item d-flex justify-content-between small"><span>${esc(f.ItemName)}</span><span class="badge bg-primary-subtle text-primary">${fmtNum(f.TotalQty)}x</span></li>`).join('') || '<li class="list-group-item text-muted small">No favorite items yet.</li>');

        $('#eh-tx-tbody').html((res.transactions || []).map(t => `<tr>
            <td>${esc(t.SalesNo)}</td><td>${esc(t.TransDate)}</td><td>${esc(t.OutletName)}</td><td>${esc(t.PayNm)}</td>
            <td class="text-end fw-semibold">${canRev ? ('Rp ' + fmtNum(t.Total)) : 'Restricted'}</td>
        </tr>`).join('') || '<tr><td colspan="5" class="text-center text-muted">No transactions found.</td></tr>');
    }).fail(xhr => showAlert(xhr.responseJSON?.error || 'Failed to load member history.', 'danger'));
}

function openPromoEmailModal(email, name) {
    $('#pe-to').val(email);
    $('#pe-subject').val(`Special Member Promo for ${name}`);
    $('#pe-body').val(`Dear ${name},\n\nThank you for being our valued member! Enjoy special privileges on your next visit.`);
    $('#pe-file').val('');
    new bootstrap.Modal(document.getElementById('promoEmailModal')).show();
}

$('#promo-email-form').on('submit', function (e) {
    e.preventDefault();
    const fd = new FormData(this);
    $.ajax({ url: '/portal-api/executive-dashboard/send-promo-email', method: 'POST', data: fd, processData: false, contentType: false })
        .done(res => { bootstrap.Modal.getInstance(document.getElementById('promoEmailModal')).hide(); showAlert(res.message); })
        .fail(xhr => showAlert(xhr.responseJSON?.error || xhr.responseJSON?.message || 'Failed to send email.', 'danger'));
});

let loyCompChart = null;
let loyRfmChart = null;
let activeLoySegment = 'ALL';

function setLoyaltyQuickRange(days) {
    const to = new Date();
    const from = new Date();
    from.setDate(to.getDate() - (days - 1));
    setPickerDate('#loy-from', from.toISOString().slice(0, 10));
    setPickerDate('#loy-to', to.toISOString().slice(0, 10));
    loadLoyaltyImpact();
}

function loadLoyaltyImpact(segment = null) {
    if (segment !== null) activeLoySegment = segment;
    loadBudgetGuardrails();
    $.get('/portal-api/reports/loyalty-impact', {
        date_from: $('#loy-from').val(),
        date_to: $('#loy-to').val(),
        brand_id: $('#loy-brand').val(),
        outlet_id: $('#loy-outlet').val(),
        segment: activeLoySegment
    }).done(res => {
        const canRev = res.can_view_revenue !== false;
        const c = res.comparison || {};
        const ret = res.retention || {};
        const roi = res.roi_liability || {};
        const rp = v => canRev ? ('Rp ' + fmtNum(v)) : 'Restricted';

        $('#loy-kpi-share').text((c.member_share_pct ?? 0) + '%');
        $('#loy-kpi-share-sub').text(`${fmtNum(c.member_trx)} Member vs ${fmtNum(c.non_member_trx)} Non-Member trx`);

        const lift = Number(c.aov_lift_pct ?? 0);
        $('#loy-kpi-lift').text(canRev ? ((lift >= 0 ? '+' : '') + lift + '%') : 'Restricted');
        $('#loy-kpi-lift-sub').text(canRev ? `${rp(c.member_aov)} vs ${rp(c.non_member_aov)}` : 'Revenue hidden');

        $('#loy-kpi-repeat').text((ret.repeat_visit_rate_pct ?? 0) + '%');
        $('#loy-kpi-repeat-sub').text(`${fmtNum(ret.repeat_members)} repeat / ${fmtNum(ret.active_members)} active (${ret.avg_visits_per_member ?? 0}x avg)`);

        $('#loy-kpi-roi').text(canRev ? ((roi.promo_cost_pct_member_rev ?? 0) + '% of Rev') : 'Restricted');
        $('#loy-kpi-roi-sub').text(`Liability: ${canRev ? rp(roi.estimated_liability_rp) : fmtNum(roi.total_points_outstanding) + ' pts'}`);

        $('#loy-comp-tbody').html(`
            <tr>
                <td class="fw-semibold text-primary">Member</td>
                <td class="text-end">${fmtNum(c.member_trx)}</td>
                <td class="text-end fw-bold">${rp(c.member_revenue)}</td>
                <td class="text-end">${rp(c.member_aov)}</td>
            </tr>
            <tr>
                <td class="fw-semibold text-secondary">Non-Member</td>
                <td class="text-end">${fmtNum(c.non_member_trx)}</td>
                <td class="text-end fw-bold">${rp(c.non_member_revenue)}</td>
                <td class="text-end">${rp(c.non_member_aov)}</td>
            </tr>
        `);

        $('#loy-redeemed-pts').text(`${fmtNum(roi.redeemed_points)} pts (${fmtNum(roi.redeemer_count)} members)`);
        $('#loy-redeemed-rp').text(rp(roi.redeemed_value_rp));
        $('#loy-redeemer-rev').text(rp(roi.revenue_from_redeemers));
        $('#loy-liab-rp').text(`${rp(roi.estimated_liability_rp)} (${fmtNum(roi.total_points_outstanding)} pts)`);

        const segs = res.rfm_summary || [];
        const pills = [`<button type="button" class="btn btn-sm ${activeLoySegment === 'ALL' ? 'btn-primary' : 'btn-outline-secondary'}" onclick="loadLoyaltyImpact('ALL')">All</button>`]
            .concat(segs.map(s => `<button type="button" class="btn btn-sm ${activeLoySegment === s.label ? 'btn-' + s.color : 'btn-outline-' + s.color}" onclick="loadLoyaltyImpact('${esc(s.label)}')" title="${esc(s.desc)}">${esc(s.label)} <span class="badge bg-white text-dark ms-1">${s.count}</span></button>`));
        $('#loy-rfm-pills').html(pills.join(''));

        const colorMap = { Champions: 'success', Loyal: 'primary', Potential: 'info', New: 'secondary', 'At Risk': 'warning', Dormant: 'danger' };
        const members = res.rfm_members || [];
        $('#loy-rfm-tbody').html(members.map(m => {
            const col = colorMap[m.segment] || 'secondary';
            const mailBtn = m.email
                ? `<button type="button" class="btn btn-sm btn-outline-primary" onclick="openPromoEmailModal('${esc(m.email)}','${esc(m.name)}')" title="Send Promo Email"><i class="fa-solid fa-envelope"></i></button>`
                : '<span class="text-muted text-xs">No email</span>';
            return `<tr>
                <td><div class="fw-semibold">${esc(m.name)}</div><div class="text-xs text-muted">${esc(m.member_no)} &bull; ${esc(m.mobile_no || '-')}</div></td>
                <td><div>${esc(m.outlet_name || '-')}</div><div class="text-xs text-muted">${esc(m.tier_name || '-')}</div></td>
                <td><span class="badge bg-${col}-subtle text-${col === 'warning' ? 'dark' : col}">${esc(m.segment)}</span></td>
                <td class="text-end">${m.recency_days}d ago</td>
                <td class="text-end fw-semibold">${fmtNum(m.visits)}x</td>
                <td class="text-end fw-bold">${rp(m.total_spend)}</td>
                <td class="text-end text-primary fw-bold">${fmtNum(m.points)}</td>
                <td class="text-end">${mailBtn}</td>
            </tr>`;
        }).join('') || '<tr><td colspan="8" class="text-center text-muted py-4">No members in this segment.</td></tr>');

        $('#loy-rfm-mobile').html(members.map(m => {
            const col = colorMap[m.segment] || 'secondary';
            const mailBtn = m.email
                ? `<button type="button" class="btn btn-sm btn-outline-primary" onclick="openPromoEmailModal('${esc(m.email)}','${esc(m.name)}')"><i class="fa-solid fa-envelope me-1"></i>Email</button>`
                : '';
            return `<div class="border rounded-3 p-3 bg-white shadow-xs">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div><div class="fw-bold">${esc(m.name)}</div><div class="text-xs text-muted">${esc(m.member_no)} &bull; ${esc(m.outlet_name || '-')}</div></div>
                    <span class="badge bg-${col}-subtle text-${col === 'warning' ? 'dark' : col}">${esc(m.segment)}</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top small">
                    <span>${fmtNum(m.visits)}x visits &bull; ${m.recency_days}d ago &bull; <strong>${fmtNum(m.points)} pts</strong></span>
                    ${mailBtn}
                </div>
            </div>`;
        }).join('') || '<div class="text-center text-muted py-4 small">No members in this segment.</div>');

        if (typeof Chart !== 'undefined') {
            if (loyCompChart) loyCompChart.destroy();
            loyCompChart = new Chart(document.getElementById('loyCompChart'), {
                type: 'bar',
                data: {
                    labels: ['Member', 'Non-Member'],
                    datasets: [{
                        label: canRev ? 'Revenue (Rp)' : 'Transactions',
                        data: canRev ? [c.member_revenue || 0, c.non_member_revenue || 0] : [c.member_trx || 0, c.non_member_trx || 0],
                        backgroundColor: ['#2563eb', '#94a3b8'],
                        borderRadius: 6
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
            });

            if (loyRfmChart) loyRfmChart.destroy();
            loyRfmChart = new Chart(document.getElementById('loyRfmChart'), {
                type: 'bar',
                data: {
                    labels: segs.map(s => s.label),
                    datasets: [{
                        label: 'Members',
                        data: segs.map(s => s.count),
                        backgroundColor: ['#16a34a', '#2563eb', '#0ea5e9', '#64748b', '#f59e0b', '#ef4444'],
                        borderRadius: 5
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
            });
        }
    }).fail(xhr => showAlert(xhr.responseJSON?.message || 'Failed to load Loyalty Impact report.', 'danger'));
}

function triggerExpiryReminders() {
    if (!confirm('Send point expiry reminder emails to eligible members expiring within 14 days?')) return;
    const btn = $('#btn-send-expiry-reminders').prop('disabled', true);
    $.post('/portal-api/executive-dashboard/send-expiry-reminders', { days: 14 })
        .done(res => {
            showAlert(res.message);
            loadExpiringPreview();
        })
        .fail(xhr => showAlert(xhr.responseJSON?.message || xhr.responseJSON?.error || 'Failed to send expiry reminders.', 'danger'))
        .always(() => btn.prop('disabled', false));
}

function loadExpiringPreview() {
    $.get('/portal-api/executive-dashboard/expiring-points', { days: 14 })
        .done(res => {
            $('#liab-expiring-count').text(`${fmtNum(res.count || 0)} eligible members`);
        });
}

function loadBudgetGuardrails() {
    $.get('/portal-api/budget-guardrails').done(res => {
        const canRev = res.can_view_revenue !== false;
        $('#bg-month-lbl').text(res.month_label || 'MTD');
        $('#bg-budget-pct').val(res.monthly_budget_pct ?? 3);
        $('#bg-max-daily').val(res.max_daily_redeem_per_member ?? 2);
        $('#bg-anomaly-thresh').val(res.anomaly_point_threshold ?? 50);
        $('#budget-guardrail-form input').prop('disabled', !res.can_edit);

        const pct = Math.min(100, Number(res.budget_used_pct || 0));
        const lvl = res.alert_level || 'ok';
        const barCls = lvl === 'danger' ? 'bg-danger' : (lvl === 'warning' ? 'bg-warning' : 'bg-success');
        $('#bg-progress-bar').removeClass('bg-success bg-warning bg-danger').addClass(barCls).css('width', pct + '%');
        $('#bg-status-badge').removeClass('bg-success-subtle bg-warning-subtle bg-danger-subtle text-success text-dark text-danger')
            .addClass(lvl === 'danger' ? 'bg-danger-subtle text-danger' : (lvl === 'warning' ? 'bg-warning-subtle text-dark' : 'bg-success-subtle text-success'))
            .text(lvl === 'danger' ? 'LIMIT EXCEEDED (>=100%)' : (lvl === 'warning' ? 'WARNING (>=80%)' : 'HEALTHY (<80%)'));

        $('#bg-cost-summary').text(canRev ? `MTD Promo Cost: Rp ${fmtNum(res.mtd_promo_cost)} / Limit Rp ${fmtNum(res.budget_limit_rp)}` : 'Revenue hidden');
        $('#bg-pct-summary').text(`${res.budget_used_pct ?? 0}% of budget used`);

        const banner = $('#exec-budget-banner');
        if (lvl === 'warning' || lvl === 'danger') {
            banner.removeClass('d-none alert-warning alert-danger')
                .addClass(lvl === 'danger' ? 'alert-danger' : 'alert-warning')
                .html(`<span><i class="fa-solid fa-triangle-exclamation me-2"></i><strong>Promo Budget Guardrail ${lvl === 'danger' ? 'Reached 100%' : 'Warning (>=80%)'}:</strong> MTD promo cost has reached <strong>${res.budget_used_pct}%</strong> of monthly budget (${res.monthly_budget_pct}% of revenue).</span>`);
        } else {
            banner.addClass('d-none');
        }
    });
}

$('#budget-guardrail-form').on('submit', function (e) {
    e.preventDefault();
    $.post('/portal-api/budget-guardrails', $(this).serialize())
        .done(res => { showAlert(res.message); loadBudgetGuardrails(); })
        .fail(xhr => showAlert(xhr.responseJSON?.error || xhr.responseJSON?.message || 'Failed to save guardrails.', 'danger'));
});

function loadAnomalyCohort() {
    $.get('/portal-api/reports/anomaly-cohort', {
        date_from: $('#ac-from').val(),
        date_to: $('#ac-to').val(),
        outlet_id: $('#ac-outlet').val()
    }).done(res => {
        $('#ac-thresh-badge').text(`Threshold: >= ${fmtNum(res.threshold || 50)} pts or Missing Notes`);
        const cellBadge = v => {
            const cls = v >= 40 ? 'bg-success-subtle text-success' : (v >= 20 ? 'bg-info-subtle text-dark' : 'bg-light text-muted');
            return `<span class="badge ${cls}">${v}%</span>`;
        };
        $('#ac-cohort-tbody').html((res.cohorts || []).map(c => `<tr>
            <td class="text-start fw-semibold">${esc(c.cohort)}</td>
            <td class="fw-bold">${fmtNum(c.size)}</td>
            <td>${cellBadge(c.m0_pct)}</td>
            <td>${cellBadge(c.m1_pct)}</td>
            <td>${cellBadge(c.m2_pct)}</td>
            <td>${cellBadge(c.m3_pct)}</td>
        </tr>`).join('') || '<tr><td colspan="6" class="text-center text-muted py-3">No cohort data.</td></tr>');

        $('#ac-staff-tbody').html((res.staff_stats || []).map(s => `<tr>
            <td class="fw-semibold">${esc(s.usr)}</td>
            <td class="text-end">${fmtNum(s.count)}</td>
            <td class="text-end fw-bold">${fmtNum(s.net_pts)}</td>
            <td class="text-end">${s.flagged > 0 ? `<span class="badge bg-danger-subtle text-danger">${s.flagged}</span>` : '0'}</td>
        </tr>`).join('') || '<tr><td colspan="4" class="text-center text-muted py-3">No adjustments in period.</td></tr>');

        $('#ac-anomaly-tbody').html((res.anomalies || []).map(a => `<tr class="${a.is_flagged ? 'table-warning' : ''}">
            <td class="text-nowrap">${esc(a.trans_date)}</td>
            <td><div class="fw-semibold">${esc(a.member_name)}</div><div class="text-xs text-muted">${esc(a.member_no)}</div></td>
            <td>${esc(a.usr)}</td>
            <td class="text-end fw-bold ${a.points >= 0 ? 'text-success' : 'text-danger'}">${fmtNum(a.points)}</td>
            <td>${esc(a.notes)}</td>
            <td>${a.is_flagged ? `<span class="badge bg-danger">${esc(a.flag_reason)}</span>` : '<span class="badge bg-success-subtle text-success">Normal</span>'}</td>
        </tr>`).join('') || '<tr><td colspan="6" class="text-center text-muted py-4">No point adjustments in selected period.</td></tr>');
    }).fail(xhr => showAlert(xhr.responseJSON?.message || 'Failed to load anomaly & cohort report.', 'danger'));
}

function loadAuditLogs() {
    if (!IS_MGMT_ALL) return;
    $.get('/portal-api/audit-logs').done(res => {
        $('#audit-tbody').html((res.logs || []).map(l => `<tr>
            <td class="text-nowrap">${esc(l.created_at)}</td>
            <td><span class="fw-semibold">${esc(l.actor_usr)}</span> <span class="text-xs text-muted">(${esc(l.actor_role || '-')})</span></td>
            <td><span class="badge bg-primary-subtle text-primary">${esc(l.action)}</span></td>
            <td class="text-xs">${esc(l.target_type)} #${esc(l.target_id || '-')}</td>
            <td>${esc(l.summary)}</td>
            <td class="text-xs text-muted">${esc(l.ip_address || '-')}</td>
        </tr>`).join('') || '<tr><td colspan="6" class="text-center text-muted py-4">No audit logs recorded yet.</td></tr>');
    });
}

function loadErrorLogs() {
    if (!IS_MGMT_ALL) return;
    $.get('/portal-api/error-logs').done(res => {
        $('#errors-tbody').html((res.logs || []).map(l => `<tr>
            <td class="text-nowrap">${esc(l.created_at)}</td>
            <td><span class="badge bg-danger-subtle text-danger">${esc(l.error_code)}</span></td>
            <td><div class="fw-semibold">${esc(l.context)}</div><div class="text-xs text-muted">${esc(l.actor_usr || '-')} (${esc(l.http_method || '-')})</div></td>
            <td><div class="fw-semibold text-danger">${esc(l.message)}</div><div class="text-xs text-muted">${esc(l.exception_class)}</div></td>
            <td class="text-xs text-muted">${esc(l.file_line || '-')}</td>
        </tr>`).join('') || '<tr><td colspan="5" class="text-center text-muted py-4">No system errors logged.</td></tr>');
    });
}

function applyPortalTheme(isComfort) {
    document.documentElement.setAttribute('data-bs-theme', isComfort ? 'dark' : 'light');
    $('body').toggleClass('theme-comfort', isComfort);
    $('#theme-toggle-btn').html(isComfort ? '<i class="fa-solid fa-sun text-warning"></i>' : '<i class="fa-solid fa-moon"></i>');
}

$('#theme-toggle-btn').on('click', function () {
    const next = !$('body').hasClass('theme-comfort');
    localStorage.setItem('portal_theme', next ? 'comfort' : 'light');
    applyPortalTheme(next);
});

$(function () {
    applyPortalTheme(localStorage.getItem('portal_theme') === 'comfort');
    const rawHash = (window.location.hash || '').replace(/^#/, '');
    if (rawHash) {
        if (rawHash.startsWith('reports/')) {
            const rpt = rawHash.split('/')[1];
            const btn = $(`.nav-tab-btn[data-report="${rpt}"]`).first();
            if (btn.length) { btn.trigger('click'); return; }
        } else {
            const btn = $(`.nav-tab-btn[data-tab="${rawHash}"]`).first();
            if (btn.length) { btn.trigger('click'); return; }
        }
    }
    if (IS_MEMBER_ROLE) {
        loadMemberHome();
    } else {
        loadExecutiveDashboard();
    }
});
</script>
@endpush
