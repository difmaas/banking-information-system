<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kode OTP BIS</title>
</head>
<body style="margin:0;padding:24px;background:#f5f5f5;font-family:Arial,Helvetica,sans-serif;color:#111111;">
    <div style="max-width:520px;margin:0 auto;background:#ffffff;border:1px solid #111111;border-radius:16px;padding:28px;">
        <h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;">Kode OTP BIS</h1>
        <p style="margin:0 0 16px;font-size:14px;line-height:1.6;">Halo {{ $recipientName }},</p>
        <p style="margin:0 0 20px;font-size:14px;line-height:1.6;">
            Gunakan kode berikut untuk <strong>{{ $purposeLabel }}</strong>:
        </p>
        <div style="margin:0 0 20px;padding:16px;border:2px dashed #111111;border-radius:12px;text-align:center;">
            <span style="font-size:32px;font-weight:800;letter-spacing:8px;">{{ $code }}</span>
        </div>
        <p style="margin:0 0 16px;font-size:14px;line-height:1.6;">
            Kode ini berlaku selama {{ $ttlMinutes }} menit dan hanya dapat digunakan sekali.
        </p>
        <p style="margin:0;font-size:12px;line-height:1.6;color:#555555;">
            Jangan bagikan kode ini kepada siapa pun, termasuk petugas BIS. Jika Anda tidak merasa melakukan permintaan ini, abaikan email ini.
        </p>
    </div>
</body>
</html>
