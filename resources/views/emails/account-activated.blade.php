<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akun Anda Sudah Aktif</title>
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
                                Konfirmasi Aktivasi Akun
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
                                Pendaftaran akun Anda telah dikonfirmasi oleh Superadmin. <strong>Akun Anda sudah aktif</strong> dan siap digunakan untuk masuk ke Portal E-Learning.
                            </p>

                            <!-- Status Box -->
                            <div style="background-color:#ecfdf5; border:1px solid #a7f3d0; border-radius:16px; padding:20px 22px; margin-bottom:24px;">
                                <div style="font-size:11px; font-weight:700; color:#047857; text-transform:uppercase; letter-spacing:1.2px; margin-bottom:10px;">
                                    Status Akun: Aktif
                                </div>
                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="font-size:13px; color:#0f172a;">
                                    <tr>
                                        <td style="padding:4px 0; color:#475569; width:120px;">Nama</td>
                                        <td style="padding:4px 0; font-weight:600;">{{ $userName }}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding:4px 0; color:#475569;">Email</td>
                                        <td style="padding:4px 0; font-weight:600;">{{ $userEmail }}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding:4px 0; color:#475569;">Peran</td>
                                        <td style="padding:4px 0; font-weight:600;">{{ $roleLabel }}</td>
                                    </tr>
                                    @if(!empty($sekolahName))
                                        <tr>
                                            <td style="padding:4px 0; color:#475569;">Lembaga</td>
                                            <td style="padding:4px 0; font-weight:600;">{{ $sekolahName }}</td>
                                        </tr>
                                    @endif
                                </table>
                            </div>

                            <!-- Button -->
                            <div style="text-align:center; margin-bottom:24px;">
                                <a href="{{ $loginUrl }}" style="display:inline-block; background-color:#2563eb; color:#ffffff; text-decoration:none; font-size:14px; font-weight:700; padding:12px 28px; border-radius:12px;">
                                    Masuk ke Portal E-Learning
                                </a>
                            </div>

                            <p style="margin:0; font-size:13px; line-height:1.6; color:#64748b;">
                                Silakan gunakan email/NIP dan kata sandi yang Anda daftarkan (atau akun Google terdaftar) untuk masuk ke sistem. Jika Anda merasa tidak melakukan pendaftaran ini, segera hubungi administrator.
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
