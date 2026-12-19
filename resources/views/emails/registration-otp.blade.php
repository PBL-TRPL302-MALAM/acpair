<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kode Verifikasi OTP AcPair</title>
</head>
<body style="margin:0;padding:24px;background-color:#F8F7F4;font-family:Arial,Helvetica,sans-serif;color:#2B2D42;">
    <div style="max-width:520px;margin:0 auto;background:#FFFFFF;border:1px solid #EAE7E1;border-radius:16px;padding:28px;">
        <h2 style="margin:0 0 12px 0;font-size:20px;color:#0369A1;">
            {{ ($purpose ?? 'register') === 'reset_pin' ? 'Verifikasi Reset PIN AcPair' : 'Verifikasi Email Pendaftaran AcPair' }}
        </h2>
        <p style="margin:0 0 16px 0;font-size:14px;line-height:1.6;">
            Gunakan kode OTP berikut untuk
            {{ ($purpose ?? 'register') === 'reset_pin' ? 'mengatur ulang PIN akun' : 'menyelesaikan pendaftaran akun' }}
            <strong>{{ $role === 'teknisi' ? 'Teknisi' : 'Pelanggan' }}</strong> AcPair Anda:
        </p>

        <div style="margin:20px 0;padding:16px;text-align:center;background:#F0F9FF;border:1px dashed #38BDF8;border-radius:12px;">
            <span style="font-size:32px;font-weight:bold;letter-spacing:8px;color:#0369A1;">{{ $otpCode }}</span>
        </div>

        <p style="margin:0 0 10px 0;font-size:13px;line-height:1.6;color:#4A4E69;">
            Kode ini berlaku selama <strong>{{ $ttlMinutes }} menit</strong>.
        </p>
        <p style="margin:0 0 10px 0;font-size:12px;line-height:1.5;color:#6E7385;">
            Demi keamanan, jangan bagikan kode OTP ini kepada siapa pun termasuk pihak yang mengaku dari AcPair.
        </p>
        <p style="margin:0;font-size:11px;line-height:1.5;color:#8D99AE;">
            Email ini dikirim secara otomatis oleh sistem AcPair, mohon tidak membalas email ini.
        </p>
    </div>
</body>
</html>
