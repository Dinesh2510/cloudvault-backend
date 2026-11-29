@php
    $logo = $appLogoUrl ?? null;
    $brandName = config('mail.from.name') ?: 'CloudVault';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $purpose === 'password_reset' ? 'Reset Your ' . $brandName . ' Password' : 'Verify Your ' . $brandName . ' Email' }}</title>
</head>
<body style="margin:0; padding:0; background-color:#eef2f7; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#0f172a;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#eef2f7; padding:32px 14px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:520px; background-color:#ffffff; border-radius:18px; border:1px solid #e2e8f0; overflow:hidden; box-shadow:0 10px 28px rgba(15,23,42,0.08);">
                    <tr>
                        <td style="background:linear-gradient(135deg, #0b132b 0%, #1d4ed8 100%); background-color:#1d4ed8; padding:28px 32px; text-align:center;">
                            @if(!empty($logo))
                                <div style="margin-bottom:12px;">
                                    <img src="{{ $logo }}" alt="{{ $brandName }} Logo" style="height:52px; max-width:170px; width:auto; border-radius:12px; background-color:#ffffff; padding:6px; object-fit:contain;">
                                </div>
                            @endif
                            <div style="display:inline-block; padding:5px 12px; background-color:rgba(255,255,255,0.16); border-radius:999px; color:#dbeafe; font-size:11px; font-weight:700; letter-spacing:0.6px; text-transform:uppercase; margin-bottom:8px;">
                                {{ $purpose === 'password_reset' ? 'Password Recovery' : 'Email Verification' }}
                            </div>
                            <h1 style="margin:0; font-size:22px; font-weight:800; color:#ffffff;">
                                {{ $brandName }}
                            </h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <h2 style="margin:0 0 10px; font-size:20px; font-weight:700; color:#0f172a;">
                                {{ $purpose === 'password_reset' ? 'Reset Your Password' : 'Verify Your Email Address' }}
                            </h2>
                            <p style="margin:0 0 22px; font-size:15px; line-height:1.6; color:#475569;">
                                @if($purpose === 'password_reset')
                                    Use the 6-digit verification PIN below in the {{ $brandName }} app to reset your password:
                                @else
                                    Welcome to {{ $brandName }}! Enter the 6-digit verification PIN below in the app to verify your email:
                                @endif
                            </p>
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 22px;">
                                <tr>
                                    <td align="center" style="background-color:#f8fafc; border:2px dashed #93c5fd; border-radius:12px; padding:20px 16px;">
                                        <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:1.2px; color:#64748b; margin-bottom:8px;">
                                            6-Digit Verification PIN
                                        </div>
                                        <div style="font-family:'Courier New', Courier, monospace; font-size:34px; font-weight:800; letter-spacing:10px; color:#1d4ed8; padding-left:10px;">
                                            {{ $otp }}
                                        </div>
                                    </td>
                                </tr>
                            </table>
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#fefce8; border-left:4px solid #eab308; border-radius:6px; margin-bottom:18px;">
                                <tr>
                                    <td style="padding:12px 14px; font-size:13px; line-height:1.5; color:#713f12;">
                                        <strong>Valid for 10 minutes.</strong> Never share this PIN with anyone.
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:0; font-size:13px; color:#64748b;">
                                If you didn't request this code, you can ignore this email.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#f8fafc; border-top:1px solid #e2e8f0; padding:16px 32px; text-align:center; font-size:12px; color:#94a3b8;">
                            &copy; {{ date('Y') }} {{ $brandName }} &bull; storage.pixeldev.in
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
