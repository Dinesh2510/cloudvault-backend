@php
    $logo = $appLogoUrl ?? null;
    $brandName = config('mail.from.name') ?: 'CloudVault';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $headline }}</title>
</head>
<body style="margin:0; padding:0; background-color:#eef2f7; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#0f172a;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#eef2f7; padding:32px 14px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:560px; background-color:#ffffff; border-radius:18px; overflow:hidden; border:1px solid #e2e8f0; box-shadow:0 10px 28px rgba(15,23,42,0.08);">
                    <!-- Brand Header -->
                    <tr>
                        <td style="background:linear-gradient(135deg, #0b132b 0%, #1d4ed8 100%); background-color:#1d4ed8; padding:30px 32px; text-align:center;">
                            @if(!empty($logo))
                                <div style="margin-bottom:14px;">
                                    <img src="{{ $logo }}" alt="{{ $brandName }} Logo" style="height:56px; max-width:180px; width:auto; border-radius:12px; background-color:#ffffff; padding:6px; object-fit:contain;">
                                </div>
                            @endif
                            <div style="font-size:22px; font-weight:800; color:#ffffff; letter-spacing:-0.3px;">
                                {{ $brandName }}
                            </div>
                            <div style="font-size:12px; color:#bfdbfe; margin-top:4px; letter-spacing:0.4px;">
                                Secure Cloud Storage &bull; Anytime, Anywhere
                            </div>
                        </td>
                    </tr>

                    <!-- Main Body -->
                    <tr>
                        <td style="padding:32px;">
                            <h1 style="margin:0 0 12px; font-size:22px; font-weight:700; color:#0f172a; line-height:1.3;">
                                {{ $headline }}
                            </h1>
                            <p style="margin:0 0 24px; font-size:15px; color:#475569; line-height:1.65;">
                                {{ $messageBody }}
                            </p>

                            <!-- Highlights Card -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; margin-bottom:26px;">
                                <tr>
                                    <td style="padding:18px 20px;">
                                        <div style="font-size:13px; font-weight:700; color:#0f172a; margin-bottom:10px;">What you get with {{ $brandName }}:</div>
                                        <div style="font-size:13px; color:#334155; line-height:1.7;">
                                            &#10003; Dedicated personal cloud storage quota<br>
                                            &#10003; Fast upload, download, and file organization<br>
                                            &#10003; Multi-device access &amp; protected account security
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <!-- CTA Button -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:22px;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $downloadUrl }}" target="_blank" style="display:inline-block; background-color:#1d4ed8; color:#ffffff; text-decoration:none; font-size:15px; font-weight:700; padding:14px 32px; border-radius:10px; box-shadow:0 4px 12px rgba(29,78,216,0.28);">
                                            Download {{ $brandName }} App
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0; font-size:12px; color:#64748b; line-height:1.6; word-break:break-all;">
                                Button not working? Copy and open this link in your browser:<br>
                                <a href="{{ $downloadUrl }}" style="color:#1d4ed8; text-decoration:underline;">{{ $downloadUrl }}</a>
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color:#f8fafc; border-top:1px solid #e2e8f0; padding:18px 32px; text-align:center; font-size:12px; color:#94a3b8;">
                            &copy; {{ date('Y') }} {{ $brandName }} &bull; storage.pixeldev.in
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
