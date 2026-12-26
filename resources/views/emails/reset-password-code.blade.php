<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kode Reset Kata Sandi</title>
</head>

<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f1f5f9; padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px; background-color:#ffffff; border-radius:20px; overflow:hidden; border:1px solid #e2e8f0; box-shadow:0 4px 16px rgba(15,23,42,0.06);">
                    <!-- Header -->
                    <tr>
                        <td style="background:linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%); padding:28px 32px; text-align:center;">
                            <div style="font-size:20px; font-weight:800; color:#ffffff; letter-spacing:-0.3px;">
                                Portal E-Learning
                            </div>
                            <div style="font-size:12px; color:#bfdbfe; margin-top:4px; text-transform:uppercase; letter-spacing:1px;">
                                Verifikasi Reset Kata Sandi
                            </div>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 12px; font-size:15px; color:#0f172a;">
                                Halo <strong>{{ $userName }}</strong>,
                            </p>
                            <p style="margin:0 0 24px; font-size:14px; line-height:1.6; color:#475569;">
                                Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda. Gunakan kode verifikasi berikut untuk melanjutkan proses penggantian kata sandi baru:
                            </p>

                            <!-- OTP Box -->
                            <div style="background-color:#eff6ff; border:2px dashed #3b82f6; border-radius:16px; padding:22px 16px; text-align:center; margin-bottom:24px;">
                                <div style="font-size:11px; font-weight:700; color:#1d4ed8; text-transform:uppercase; letter-spacing:1.2px; margin-bottom:8px;">
                                    Kode Verifikasi Anda
                                </div>
                                <div style="font-size:36px; font-weight:800; color:#0f172a; letter-spacing:10px; font-family:'Courier New', Courier, monospace; padding-left:10px;">
                                    {{ $code }}
                                </div>
                                <div style="font-size:12px; color:#64748b; margin-top:10px;">
                                    Berlaku selama <strong>{{ $expiresInMinutes }} menit</strong>
                                </div>
                            </div>

                            <p style="margin:0 0 12px; font-size:13px; line-height:1.6; color:#64748b;">
                                Demi keamanan akun Anda, <strong>jangan bagikan kode ini kepada siapa pun</strong> termasuk pihak yang mengatasnamakan admin.
                            </p>
                            <p style="margin:0; font-size:13px; line-height:1.6; color:#64748b;">
                                Jika Anda tidak merasa melakukan permintaan reset kata sandi, silakan abaikan email ini. Kata sandi akun Anda tidak akan berubah.
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color:#f8fafc; border-top:1px solid #e2e8f0; padding:18px 32px; text-align:center;">
                            <p style="margin:0; font-size:12px; color:#94a3b8;">
                                &copy; {{ date('Y') }} {{ config('app.name', 'Portal E-Learning') }}. Email ini dikirim otomatis, mohon tidak membalas.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
