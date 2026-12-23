<?php

namespace App\Services;

use App\Support\BranchBranding;
use App\Support\PortalErrorLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class MemberCommunicationService
{
    public static function unsubscribeUrl(string $memberNo): string
    {
        return URL::signedRoute('promo.unsubscribe', ['member' => $memberNo]);
    }

    public static function sendWelcomeEmail(string $memberNo, string $name, string $email, string $outletName, float $welcomePts = 0): void
    {
        $email = strtolower(trim($email));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $branding   = BranchBranding::get();
        $brandTitle = $branding['brand_title'] ?? 'Membership';
        $loginUrl   = route('login', ['mode' => 'member']);
        $unsubUrl   = self::unsubscribeUrl($memberNo);
        $bonusHtml  = $welcomePts > 0
            ? "<p style=\"color:#16a34a;font-weight:700;\">Welcome Bonus: +{$welcomePts} Points telah ditambahkan ke akun Anda!</p>"
            : '';

        $html = "
            <div style=\"font-family:Arial,sans-serif;max-width:520px;margin:0 auto;color:#1e293b;\">
                <h2 style=\"color:#1d4ed8;margin-bottom:8px;\">Selamat Datang di {$brandTitle}!</h2>
                <p>Halo <strong>" . e($name) . "</strong>,</p>
                <p>Terima kasih telah bergabung sebagai member di <strong>" . e($outletName) . "</strong>.</p>
                <div style=\"background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:14px;margin:16px 0;\">
                    <div style=\"font-size:12px;color:#64748b;\">NOMOR MEMBER ANDA</div>
                    <div style=\"font-size:20px;font-weight:700;color:#1d4ed8;\">" . e($memberNo) . "</div>
                </div>
                {$bonusHtml}
                <p>Anda dapat melihat Kartu Member Digital (QR), saldo poin, dan riwayat transaksi kapan saja dengan login menggunakan <strong>OTP Email</strong>:</p>
                <p><a href=\"{$loginUrl}\" style=\"display:inline-block;background:#2563eb;color:#fff;text-decoration:none;padding:10px 18px;border-radius:8px;font-weight:600;\">Buka Portal Member</a></p>
                <hr style=\"border:none;border-top:1px solid #e2e8f0;margin:20px 0;\">
                <p style=\"font-size:11px;color:#64748b;\">
                    Tidak ingin menerima email promo? <a href=\"{$unsubUrl}\" style=\"color:#475569;\">Berhenti berlangganan (Unsubscribe)</a>.
                </p>
            </div>
        ";

        try {
            Mail::html($html, function ($msg) use ($email, $brandTitle) {
                $msg->to($email)->subject("Selamat Datang di {$brandTitle}!");
            });

            DB::table('cld_portal_audit')->insert([
                'actor_usr'   => 'SYSTEM_WELCOME',
                'actor_role'  => 'system',
                'action'      => 'SEND_WELCOME_EMAIL',
                'target_type' => 'cld_member',
                'target_id'   => $memberNo,
                'summary'     => "Sent welcome email to {$email}",
                'created_at'  => now()->format('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            PortalErrorLogger::capture($e, 'MemberCommunicationService::sendWelcomeEmail');
        }
    }
}
