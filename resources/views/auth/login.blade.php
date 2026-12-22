@extends('layouts.app')

@section('title', 'Sign In — DreamPos Membership')

@section('content')
<div class="min-vh-100 d-flex align-items-center justify-content-center p-3"
     style="background: linear-gradient(135deg, #0f172a 0%, #1d4ed8 100%);">
  <div class="card border-0 shadow-lg rounded-4 overflow-hidden w-100" style="max-width: 440px;">
    <div class="card-body p-4 p-md-5">
      <div class="text-center mb-4">
        @if(!empty($branding['logo_url']))
          <img src="{{ $branding['logo_url'] }}" alt="Branch Logo"
               class="d-inline-block rounded-3 mb-3 object-fit-contain"
               style="max-width: 140px; max-height: 64px;">
        @else
          <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary mb-3"
               style="width:60px;height:60px;">
            <i class="fa-solid fa-store fs-3"></i>
          </div>
        @endif
        <h4 class="fw-bold mb-1">DreamPos <span class="text-primary">Membership</span></h4>
        <p class="text-muted small mb-0">Sign in to manage your branch outlets, members, rewards &amp; reports</p>
      </div>

      @if (session('status'))
        <div class="alert alert-success py-2 px-3 small">
          <i class="fa-solid fa-circle-check me-1"></i> {{ session('status') }}
        </div>
      @endif

      @if ($errors->any())
        <div class="alert alert-danger py-2 px-3 small">
          <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ $errors->first() }}
        </div>
      @endif

      <ul class="nav nav-pills nav-fill mb-4 bg-light p-1 rounded-3 small" id="loginModeTabs">
        <li class="nav-item">
          <button type="button" class="nav-link active fw-semibold py-2" id="tab-btn-staff">
            <i class="fa-solid fa-user-shield me-1"></i> Staff / Admin
          </button>
        </li>
        <li class="nav-item">
          <button type="button" class="nav-link fw-semibold py-2" id="tab-btn-member">
            <i class="fa-solid fa-envelope-open-text me-1"></i> Member (Email OTP)
          </button>
        </li>
      </ul>

      <form method="POST" action="{{ route('login.post') }}" id="staffLoginForm">
        @csrf
        <div class="mb-3">
          <label class="form-label small fw-semibold">Username or Email</label>
          <div class="input-group">
            <span class="input-group-text bg-light"><i class="fa-solid fa-user"></i></span>
            <input type="text" name="username" class="form-control" value="{{ old('username') }}"
                   placeholder="Enter username or email..." autocomplete="username" required autofocus>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold">Password</label>
          <div class="input-group">
            <span class="input-group-text bg-light"><i class="fa-solid fa-lock"></i></span>
            <input type="password" name="password" id="loginPassword" class="form-control"
                   placeholder="Enter password..." autocomplete="current-password" required>
            <button type="button" class="btn btn-outline-secondary" id="togglePwdBtn" title="Show/Hide Password">
              <i class="fa-regular fa-eye"></i>
            </button>
          </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="remember" id="rememberMe">
            <label class="form-check-label small" for="rememberMe">Remember me</label>
          </div>
          <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold"
                  data-bs-toggle="modal" data-bs-target="#forgotOtpModal">
            <i class="fa-solid fa-key me-1"></i> Forgot Password?
          </button>
        </div>

        <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">
          <i class="fa-solid fa-right-to-bracket me-1"></i> Sign In
        </button>
      </form>

      <div id="memberOtpBox" class="d-none">
        <div id="memberOtpAlert" class="alert d-none py-2 px-3 small"></div>
        <div id="memberOtpStep1">
          <div class="mb-3">
            <label class="form-label small fw-semibold">Registered Member Email</label>
            <div class="input-group">
              <span class="input-group-text bg-light"><i class="fa-solid fa-envelope"></i></span>
              <input type="email" id="memOtpEmail" class="form-control" placeholder="Enter your email...">
            </div>
          </div>
          <button type="button" id="btnSendMemberOtp" class="btn btn-primary w-100 fw-semibold py-2">
            <i class="fa-solid fa-paper-plane me-1"></i> Send Login OTP
          </button>
        </div>
        <div id="memberOtpStep2" class="d-none">
          <div class="mb-3">
            <label class="form-label small fw-semibold">6-Digit OTP Code</label>
            <input type="text" id="memOtpCode" class="form-control text-center fw-bold fs-5" maxlength="6" placeholder="000000">
          </div>
          <div class="d-flex gap-2">
            <button type="button" id="btnBackMemberOtp" class="btn btn-light">Back</button>
            <button type="button" id="btnVerifyMemberOtp" class="btn btn-success flex-grow-1 fw-semibold">
              <i class="fa-solid fa-circle-check me-1"></i> Verify &amp; Sign In
            </button>
          </div>
        </div>
      </div>

      <div class="text-center mt-3 pt-2">
        <span class="text-muted small">New customer?</span>
        <a href="{{ route('join.show') }}" class="small text-decoration-none fw-semibold ms-1">
          <i class="fa-solid fa-user-plus me-1"></i>Register as Member
        </a>
      </div>

      <div class="text-center text-muted small mt-3 pt-3 border-top">
        <i class="fa-solid fa-code-branch me-1"></i>Version <strong>v{{ config('app.version') }}</strong>
        &bull; Updated {{ config('app.version_updated_at') }}
      </div>
    </div>
  </div>
</div>

<!-- Forgot Password via Email OTP Modal -->
<div class="modal fade" id="forgotOtpModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content rounded-4 border-0 shadow">
      <div class="modal-header bg-primary text-white py-3">
        <h6 class="modal-title fw-bold">
          <i class="fa-solid fa-envelope-circle-check me-2"></i>Reset Password via Email OTP
        </h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div id="otpAlert" class="alert d-none py-2 px-3 small"></div>

        <!-- Step 1: Request OTP -->
        <div id="otpStep1">
          <p class="small text-muted mb-3">
            Enter your registered <strong>Username</strong> or <strong>Email</strong>. We will send a 6-digit verification code (OTP) to your email.
          </p>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Username or Email</label>
            <input type="text" id="fpIdentifier" class="form-control" placeholder="e.g. admin or user@branch.com">
          </div>
          <button type="button" id="btnSendOtp" class="btn btn-primary w-100 fw-semibold">
            <i class="fa-solid fa-paper-plane me-1"></i> Send OTP to Email
          </button>
        </div>

        <!-- Step 2: Verify OTP & Set New Password -->
        <div id="otpStep2" class="d-none">
          <div class="mb-3">
            <label class="form-label small fw-semibold">6-Digit OTP Code</label>
            <input type="text" id="fpOtpCode" class="form-control text-center fw-bold fs-5 tracking-widest" maxlength="6" placeholder="000000">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">New Password (min. 6 characters)</label>
            <input type="password" id="fpNewPassword" class="form-control" placeholder="Enter new password">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Confirm New Password</label>
            <input type="password" id="fpConfirmPassword" class="form-control" placeholder="Repeat new password">
          </div>
          <div class="d-flex gap-2">
            <button type="button" id="btnBackOtp" class="btn btn-outline-secondary w-50">Back</button>
            <button type="button" id="btnVerifyOtp" class="btn btn-success w-50 fw-semibold">
              <i class="fa-solid fa-check me-1"></i> Reset Password
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
  $('#togglePwdBtn').on('click', function () {
    const $pwd = $('#loginPassword');
    const isPwd = $pwd.attr('type') === 'password';
    $pwd.attr('type', isPwd ? 'text' : 'password');
    $(this).find('i').toggleClass('fa-eye fa-eye-slash');
  });

  function showOtpAlert(msg, type) {
    $('#otpAlert')
      .removeClass('d-none alert-success alert-danger alert-info')
      .addClass('alert-' + type)
      .html(msg);
  }

  $('#btnSendOtp').on('click', function () {
    const identifier = $('#fpIdentifier').val().trim();
    if (!identifier) {
      showOtpAlert('Please enter your username or email.', 'danger');
      return;
    }
    const $btn = $(this).prop('disabled', true);
    $.post('{{ route("forgot.otp.request") }}', { identifier })
      .done(function (res) {
        let msg = res.message;
        if (res.dev_otp_preview) {
          msg += '<br><small class="text-muted">[Local Preview OTP: <strong>' + res.dev_otp_preview + '</strong>]</small>';
          $('#fpOtpCode').val(res.dev_otp_preview);
        }
        showOtpAlert(msg, 'success');
        $('#otpStep1').addClass('d-none');
        $('#otpStep2').removeClass('d-none');
      })
      .fail(function (xhr) {
        const err = xhr.responseJSON?.error || 'Failed to send OTP.';
        showOtpAlert(err, 'danger');
      })
      .always(function () { $btn.prop('disabled', false); });
  });

  $('#btnBackOtp').on('click', function () {
    $('#otpStep2').addClass('d-none');
    $('#otpStep1').removeClass('d-none');
  });

  $('#btnVerifyOtp').on('click', function () {
    const payload = {
      identifier: $('#fpIdentifier').val().trim(),
      otp: $('#fpOtpCode').val().trim(),
      password: $('#fpNewPassword').val(),
      password_confirmation: $('#fpConfirmPassword').val(),
    };
    const $btn = $(this).prop('disabled', true);
    $.post('{{ route("forgot.otp.reset") }}', payload)
      .done(function (res) {
        showOtpAlert(res.message, 'success');
        setTimeout(function () {
          bootstrap.Modal.getInstance(document.getElementById('forgotOtpModal')).hide();
        }, 1800);
      })
      .fail(function (xhr) {
        const firstErr = xhr.responseJSON?.errors ? Object.values(xhr.responseJSON.errors)[0][0] : null;
        showOtpAlert(xhr.responseJSON?.error || firstErr || 'Failed to reset password.', 'danger');
      })
      .always(function () { $btn.prop('disabled', false); });
  });

  function setLoginMode(mode) {
    const isMember = mode === 'member';
    $('#tab-btn-staff').toggleClass('active', !isMember);
    $('#tab-btn-member').toggleClass('active', isMember);
    $('#staffLoginForm').toggleClass('d-none', isMember);
    $('#memberOtpBox').toggleClass('d-none', !isMember);
  }
  $('#tab-btn-staff').on('click', () => setLoginMode('staff'));
  $('#tab-btn-member').on('click', () => setLoginMode('member'));
  if (new URLSearchParams(window.location.search).get('mode') === 'member') {
    setLoginMode('member');
  }

  function showMemberOtpAlert(msg, type) {
    $('#memberOtpAlert').removeClass('d-none alert-success alert-danger').addClass('alert-' + type).html(msg);
  }

  $('#btnSendMemberOtp').on('click', function () {
    const email = $('#memOtpEmail').val().trim();
    if (!email) return showMemberOtpAlert('Please enter your registered email.', 'danger');
    const $btn = $(this).prop('disabled', true);
    $.post('{{ route("member.otp.request") }}', { email })
      .done(res => {
        let msg = res.message;
        if (res.dev_otp_preview) {
          msg += '<br><small class="text-muted">[Local Preview OTP: <strong>' + res.dev_otp_preview + '</strong>]</small>';
          $('#memOtpCode').val(res.dev_otp_preview);
        }
        showMemberOtpAlert(msg, 'success');
        $('#memberOtpStep1').addClass('d-none');
        $('#memberOtpStep2').removeClass('d-none');
      })
      .fail(xhr => showMemberOtpAlert(xhr.responseJSON?.error || xhr.responseJSON?.message || 'Failed to send OTP.', 'danger'))
      .always(() => $btn.prop('disabled', false));
  });

  $('#btnBackMemberOtp').on('click', function () {
    $('#memberOtpStep2').addClass('d-none');
    $('#memberOtpStep1').removeClass('d-none');
  });

  $('#btnVerifyMemberOtp').on('click', function () {
    const $btn = $(this).prop('disabled', true);
    $.post('{{ route("member.otp.verify") }}', {
      email: $('#memOtpEmail').val().trim(),
      otp: $('#memOtpCode').val().trim()
    })
      .done(res => {
        window.location.href = res.redirect || '{{ route("dashboard") }}';
      })
      .fail(xhr => {
        const firstErr = xhr.responseJSON?.errors ? Object.values(xhr.responseJSON.errors)[0][0] : null;
        showMemberOtpAlert(xhr.responseJSON?.error || firstErr || 'Invalid OTP code.', 'danger');
      })
      .always(() => $btn.prop('disabled', false));
  });
});
</script>
@endpush
