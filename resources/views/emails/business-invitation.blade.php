<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Undangan OCTAGONUSA</title>
</head>
<body style="margin:0; padding:0; background:#f1f5f9; font-family:Arial,sans-serif; color:#334155;">

    <div style="max-width:600px; margin:40px auto; background:#ffffff; border-radius:14px; overflow:hidden;">

        <div style="background:#0f172a; padding:30px; text-align:center;">
            <h1 style="margin:0; color:#ffffff; font-size:25px; letter-spacing:1px;">
                OCTAGONUSA
            </h1>
            <p style="margin:8px 0 0; color:#cbd5e1; font-size:13px;">
                Business Management Platform
            </p>
        </div>

        <div style="padding:35px 30px;">
            <h2 style="margin-top:0; color:#0f172a;">
                Kamu Mendapat Undangan!
            </h2>

            <p>
                Halo,
            </p>

            <p>
                <strong>{{ $invitation->invited_email }}</strong>,
                kamu diundang untuk bergabung dengan bisnis berikut:
            </p>

            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:20px; margin:25px 0;">
                <p style="margin:0 0 12px; color:#64748b; font-size:13px;">
                    NAMA BISNIS
                </p>
                <h2 style="margin:0 0 18px; color:#0f172a;">
                    {{ $invitation->business->name }}
                </h2>

                <p style="margin:0 0 6px; color:#64748b; font-size:13px;">
                    ROLE YANG DITAWARKAN
                </p>
                <strong style="color:#0f172a;">
                    {{ $invitation->role->name }}
                </strong>

                <p style="margin:18px 0 0; color:#64748b; font-size:13px;">
                    DIUNDANG OLEH
                </p>
                <strong style="color:#0f172a;">
                    {{ $invitation->invitedBy?->name ?? 'Administrator' }}
                </strong>
            </div>

            <p>
                Klik tombol di bawah untuk melihat detail dan menerima undangan.
            </p>

            <div style="text-align:center; margin:30px 0;">
                <a href="{{ $invitationUrl }}"
                   style="display:inline-block; background:#2563eb; color:#ffffff; text-decoration:none; padding:14px 28px; border-radius:8px; font-weight:bold;">
                    Lihat Undangan
                </a>
            </div>

            <p style="font-size:13px; color:#64748b;">
                Undangan ini berlaku sampai
                <strong>{{ $invitation->expires_at->format('d M Y, H:i') }}</strong>.
            </p>

            <p style="font-size:13px; color:#64748b;">
                Jika kamu tidak mengenal pengirim undangan ini, abaikan email ini.
            </p>
        </div>

        <div style="background:#f8fafc; padding:20px; text-align:center; border-top:1px solid #e2e8f0;">
            <p style="margin:0; color:#94a3b8; font-size:12px;">
                &copy; {{ date('Y') }} OCTAGONUSA. All rights reserved.
            </p>
        </div>

    </div>

</body>
</html>
