@extends('layouts.app')

@section('title', 'Join Membership — ' . ($branding['brand_title'] ?? 'Membership'))

@section('content')
<div class="min-vh-100 d-flex align-items-center justify-content-center p-3" style="background: linear-gradient(135deg, #1e3a8a 0%, #312e81 55%, #0f172a 100%);">
    <div class="card border-0 shadow-lg w-100" style="max-width: 440px; border-radius: 16px; overflow: hidden;">
        <div class="p-4 text-white text-center" style="background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);">
            <div class="mx-auto mb-2 rounded-3 bg-white d-flex align-items-center justify-content-center overflow-hidden shadow-sm" style="width: 56px; height: 56px;">
                @if(!empty($branding['logo_url']))
                    <img src="{{ $branding['logo_url'] }}" alt="Logo" class="w-100 h-100 object-fit-cover">
                @else
                    <i class="fa-solid fa-store text-primary fs-4"></i>
                @endif
            </div>
            <h1 class="h5 fw-bold mb-1">{{ $branding['brand_title'] ?? 'Membership' }}</h1>
            <p class="small mb-0 opacity-75">Quick Membership Registration</p>
        </div>

        <div class="card-body p-4">
            <div id="join-alert" class="alert d-none small py-2" role="alert"></div>

            <form id="join-form">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Full Name *</label>
                    <input type="text" name="name" class="form-control" placeholder="Your full name" required maxlength="60">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Mobile Number (WhatsApp / Phone) *</label>
                    <input type="tel" name="mobile_no" class="form-control" placeholder="e.g. 08123456789" required maxlength="30">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email * <span class="text-muted fw-normal">(for OTP &amp; Digital Card)</span></label>
                    <input type="email" name="email" class="form-control" value="{{ $prefillEmail ?? '' }}" placeholder="you@email.com" required maxlength="120">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Gender</label>
                        <select name="sex" class="form-select">
                            <option value="M">Male</option>
                            <option value="F">Female</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Birth Date <span class="text-muted fw-normal">(Optional)</span></label>
                        <input type="text" name="dob" id="join-dob" class="form-control js-date-picker" placeholder="dd MMM yyyy">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Outlet *</label>
                    <select name="outlet_id" class="form-select" required>
                        @foreach($outlets as $o)
                            <option value="{{ $o->ID }}" {{ ($selectedOutlet && (int) $selectedOutlet->ID === (int) $o->ID) ? 'selected' : '' }}>
                                {{ $o->Nama }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="promo_consent" value="1" id="join-consent" checked>
                    <label class="form-check-label small text-muted" for="join-consent">
                        I agree to receive membership point updates &amp; promo offers via Email.
                    </label>
                </div>

                <button type="submit" id="join-submit-btn" class="btn btn-primary w-100 py-2 fw-semibold">
                    <i class="fa-solid fa-user-plus me-1"></i> Join Membership
                </button>
                <div class="text-center mt-3">
                    <a href="{{ route('login', ['mode' => 'member']) }}" class="small text-decoration-none fw-semibold">
                        Already a member? Sign in with Email OTP
                    </a>
                </div>
            </form>

            <div id="join-success" class="d-none text-center">
                <div class="badge bg-success-subtle text-success px-3 py-2 rounded-pill mb-3">
                    <i class="fa-solid fa-circle-check me-1"></i> Membership Active!
                </div>
                <h2 class="h5 fw-bold mb-1" id="card-name">-</h2>
                <div class="small text-muted mb-3"><span id="card-tier">-</span> &bull; <span id="card-outlet">-</span></div>

                <div class="d-inline-block p-3 bg-white border rounded-4 shadow-sm mb-3">
                    <div id="member-qr-box"></div>
                </div>

                <div class="bg-slate-50 border rounded-3 p-3 mb-3">
                    <div class="text-xs text-muted text-uppercase fw-semibold">Member Number</div>
                    <div class="h5 fw-bold text-primary mb-1" id="card-number">-</div>
                    <div class="small text-success fw-semibold" id="card-points">0 Points</div>
                </div>

                <p class="small text-muted mb-3">Show this QR code to the cashier on every visit to earn &amp; redeem points.</p>
                <a href="{{ route('login', ['mode' => 'member']) }}" class="btn btn-primary btn-sm w-100 mb-2">
                    <i class="fa-solid fa-right-to-bracket me-1"></i> Open Member Portal (Email OTP)
                </a>
                <button type="button" id="btn-reset-join" class="btn btn-link btn-sm text-muted text-decoration-none w-100">
                    Register another member
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const JOIN_CARD_KEY = 'membership_digital_card_v1';

function showDigitalCard(res) {
    $('#join-form').addClass('d-none');
    $('#card-name').text(res.name || '-');
    $('#card-tier').text(res.tier_name || 'Member');
    $('#card-outlet').text(res.outlet_name || '-');
    $('#card-number').text(res.member_no || '-');
    $('#card-points').text((res.points || 0) + ' Points' + (res.welcome_bonus > 0 ? ' (Welcome Bonus!)' : ''));

    const qrEl = document.getElementById('member-qr-box');
    qrEl.innerHTML = '';
    if (typeof QRCode !== 'undefined' && res.member_no) {
        new QRCode(qrEl, { text: res.member_no, width: 168, height: 168 });
    }
    $('#join-success').removeClass('d-none');
}

document.addEventListener('DOMContentLoaded', function () {
    if (typeof flatpickr !== 'undefined') {
        flatpickr('#join-dob', {
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd M Y',
            altInputClass: 'form-control bg-white',
            allowInput: true
        });
    }
    try {
        const saved = localStorage.getItem(JOIN_CARD_KEY);
        if (saved && !window.location.search.includes('new=1')) {
            const parsed = JSON.parse(saved);
            if (parsed && parsed.member_no) showDigitalCard(parsed);
        }
    } catch (_) {}
});

$('#btn-reset-join').on('click', function () {
    try { localStorage.removeItem(JOIN_CARD_KEY); } catch (_) {}
    $('#join-success').addClass('d-none');
    $('#join-form')[0].reset();
    $('#join-form').removeClass('d-none');
});

$('#join-form').on('submit', function (e) {
    e.preventDefault();
    const btn = $('#join-submit-btn');
    btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-1"></i> Registering...');
    $('#join-alert').addClass('d-none');

    $.post(@json(route('join.submit')), $(this).serialize())
        .done(res => {
            try { localStorage.setItem(JOIN_CARD_KEY, JSON.stringify(res)); } catch (_) {}
            showDigitalCard(res);
        })
        .fail(xhr => {
            const msg = xhr.responseJSON?.message || 'Registration failed. Please check your details.';
            $('#join-alert').removeClass('d-none alert-success').addClass('alert-danger').text(msg);
        })
        .always(() => {
            btn.prop('disabled', false).html('<i class="fa-solid fa-user-plus me-1"></i> Join Membership');
        });
});
</script>
@endpush
