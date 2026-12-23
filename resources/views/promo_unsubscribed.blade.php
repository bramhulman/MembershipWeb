@extends('layouts.app')

@section('title', 'Unsubscribed — ' . ($branding['brand_title'] ?? 'Membership'))

@section('content')
<div class="min-vh-100 d-flex align-items-center justify-content-center p-3" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);">
    <div class="card border-0 shadow-lg w-100 text-center p-4" style="max-width: 440px; border-radius: 16px;">
        <div class="mx-auto mb-3 rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
            <i class="fa-solid fa-envelope-circle-check fs-3"></i>
        </div>
        <h1 class="h5 fw-bold mb-2">Preferensi Email Diperbarui</h1>
        <p class="small text-muted mb-3">
            Member <strong>{{ $member->Name }}</strong> (<code>{{ $member->Number }}</code>) telah berhenti berlangganan email promosi dari <strong>{{ $branding['brand_title'] ?? 'Membership' }}</strong>.
        </p>
        <p class="text-xs text-muted mb-4">
            Anda tetap dapat login menggunakan OTP Email untuk mengecek saldo poin &amp; Kartu Member Digital Anda.
        </p>
        <a href="{{ route('login', ['mode' => 'member']) }}" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-right-to-bracket me-1"></i> Kembali ke Portal Member
        </a>
    </div>
</div>
@endsection
