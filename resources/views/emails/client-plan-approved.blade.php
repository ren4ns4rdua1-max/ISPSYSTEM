<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plan Approved — Account Setup</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:'Segoe UI',Arial,sans-serif;color:#0f172a;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9;padding:28px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background-color:#ffffff;border-radius:18px;overflow:hidden;border:1px solid #e2e8f0;">
                <tr>
                    <td align="center" style="background-color:#dc2626;padding:34px 32px;color:#ffffff;">
                        <div style="font-size:28px;line-height:1;margin-bottom:10px;">&#10004;</div>
                        <h1 style="margin:0;font-size:22px;font-weight:800;color:#ffffff;">Your Plan Application Is Approved!</h1>
                        <p style="margin:8px 0 0;font-size:14px;color:#fee2e2;">Please complete your account setup so we can verify your account and schedule installation.</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:32px;">
                        <p style="margin:0 0 12px;font-size:17px;font-weight:700;color:#0f172a;">Hello, {{ $client->name }}!</p>
                        <p style="margin:0 0 22px;font-size:14px;line-height:1.65;color:#475569;">
                            Great news! The internet plan you applied for has been <strong>approved</strong> by our admin team.
                            Before we assign a technician for your installation, please open your account setup page to upload a valid ID for verification and set your portal password.
                        </p>

                        <p style="margin:0 0 8px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#94a3b8;">Approved Plan Details</p>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;margin-bottom:22px;">
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;border-bottom:1px solid #e2e8f0;">Plan</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ $client->plan_description }}</td>
                            </tr>
                            @if($client->subscriptionRate)
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;border-bottom:1px solid #e2e8f0;">Speed</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ $client->subscriptionRate->speed }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;border-bottom:1px solid #e2e8f0;">Monthly Fee</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">&#8369;{{ number_format($client->subscriptionRate->monthly_fee, 2) }}</td>
                            </tr>
                            @endif
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;border-bottom:1px solid #e2e8f0;">Account Email</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ $client->email }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;">Barangay</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;">{{ $client->barangay }}</td>
                            </tr>
                        </table>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#fff7ed;border:1px solid #fed7aa;border-radius:12px;margin-bottom:24px;">
                            <tr>
                                <td style="padding:16px 18px;">
                                    <p style="margin:0 0 8px;font-size:14px;font-weight:700;color:#9a3412;">Next Steps to Complete Your Application</p>
                                    <p style="margin:0 0 6px;font-size:13px;line-height:1.55;color:#7c2d12;">1. Upload a clear photo of your Valid ID for admin verification.</p>
                                    <p style="margin:0 0 6px;font-size:13px;line-height:1.55;color:#7c2d12;">2. Create your personal account password.</p>
                                    <p style="margin:0;font-size:13px;line-height:1.55;color:#7c2d12;">3. Wait for final admin approval and technician assignment.</p>
                                </td>
                            </tr>
                        </table>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:24px 0;">
                            <tr>
                                <td align="center">
                                    <a href="{{ $setupUrl }}" style="display:inline-block;background-color:#dc2626;color:#ffffff;text-decoration:none;padding:14px 32px;border-radius:999px;font-size:14px;font-weight:700;">
                                        Open Account Setup &amp; Upload ID
                                    </a>
                                </td>
                            </tr>
                        </table>

                        <p style="margin:0 0 12px;font-size:12px;line-height:1.6;color:#64748b;text-align:center;">
                            This setup link is valid for 7 days. Once you have created your password, you can log in anytime via the
                            <a href="{{ $loginUrl }}" style="color:#dc2626;font-weight:600;">Client Portal Login</a>
                            using <strong>{{ $client->email }}</strong>.
                        </p>
                    </td>
                </tr>
                <tr>
                    <td align="center" style="background-color:#f8fafc;padding:20px 32px;border-top:1px solid #e2e8f0;">
                        <p style="margin:0;font-size:12px;color:#94a3b8;line-height:1.6;">
                            <strong>{{ config('app.name') }}</strong><br>
                            This is an automated service notification.
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
