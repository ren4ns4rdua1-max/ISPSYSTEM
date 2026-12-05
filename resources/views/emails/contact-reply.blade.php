<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support Reply</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:'Segoe UI',Arial,sans-serif;color:#0f172a;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9;padding:28px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0;">
                <tr>
                    <td align="center" style="background-color:#dc2626;padding:28px 32px;color:#ffffff;">
                        <h1 style="margin:0;font-size:21px;font-weight:700;color:#ffffff;">Reply from {{ config('app.name') }} Support</h1>
                        <p style="margin:6px 0 0;font-size:13px;color:#fee2e2;">Response to your website support inquiry</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:32px;">
                        <p style="margin:0 0 12px;font-size:16px;font-weight:700;color:#0f172a;">Hello {{ $contactMessage->name }},</p>
                        <p style="margin:0 0 18px;font-size:14px;line-height:1.65;color:#475569;">
                            Thank you for contacting <strong>{{ config('app.name') }}</strong>. Here is our support team's response to your inquiry:
                        </p>

                        <div style="background-color:#f0fdf4;border:1px solid #bbf7d0;border-left:4px solid #059669;border-radius:12px;padding:16px 18px;margin-bottom:20px;">
                            <p style="margin:0 0 6px;font-size:11px;font-weight:700;text-transform:uppercase;color:#047857;">Admin Response{{ $adminName ? ' (' . $adminName . ')' : '' }}</p>
                            <p style="margin:0;font-size:14px;line-height:1.65;color:#064e3b;white-space:pre-wrap;">{{ $replyBody }}</p>
                        </div>

                        <div style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:14px 16px;margin-bottom:22px;">
                            <p style="margin:0 0 6px;font-size:11px;font-weight:700;text-transform:uppercase;color:#64748b;">Your Original Message</p>
                            <p style="margin:0;font-size:13px;line-height:1.6;color:#475569;white-space:pre-wrap;">{{ $contactMessage->message }}</p>
                        </div>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:20px 0;">
                            <tr>
                                <td align="center">
                                    <a href="{{ url('/') }}" style="display:inline-block;background-color:#0f172a;color:#ffffff;text-decoration:none;padding:12px 28px;border-radius:999px;font-size:14px;font-weight:700;">
                                        Visit {{ config('app.name') }}
                                    </a>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td align="center" style="background-color:#f8fafc;padding:18px 32px;border-top:1px solid #e2e8f0;">
                        <p style="margin:0;font-size:12px;color:#94a3b8;line-height:1.6;">
                            <strong>{{ config('app.name') }}</strong> &middot; Support Team
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
