<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Internet Service Disconnection Confirmation</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:'Segoe UI',Arial,sans-serif;color:#0f172a;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9;padding:28px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0;">
                <tr>
                    <td align="center" style="background-color:#991b1b;padding:30px 32px;color:#ffffff;">
                        <h1 style="margin:0;font-size:21px;font-weight:700;color:#ffffff;">Internet Service Disconnected</h1>
                        <p style="margin:6px 0 0;font-size:13px;color:#fee2e2;">Service update from {{ config('app.name') }}</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:32px;">
                        <p style="margin:0 0 12px;font-size:16px;font-weight:700;color:#0f172a;">Hello {{ $client->name }},</p>
                        <p style="margin:0 0 20px;font-size:14px;line-height:1.65;color:#475569;">
                            This is to confirm that your internet connection has been disconnected by our field technician and your account status is now <strong>Inactive</strong>.
                        </p>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;margin-bottom:22px;">
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;border-bottom:1px solid #e2e8f0;">Service Plan</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ $client->plan_description }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;border-bottom:1px solid #e2e8f0;">Technician</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ $job->technician?->name ?? 'Field Technician' }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;{{ $job->completion_notes ? 'border-bottom:1px solid #e2e8f0;' : '' }}">Disconnected On</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;{{ $job->completion_notes ? 'border-bottom:1px solid #e2e8f0;' : '' }}">{{ ($job->completed_at ?? now())->format('F j, Y g:i A') }}</td>
                            </tr>
                            @if($job->completion_notes)
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;">Notes</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:600;color:#0f172a;">{{ $job->completion_notes }}</td>
                            </tr>
                            @endif
                        </table>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:22px 0;">
                            <tr>
                                <td align="center">
                                    <a href="{{ $portalUrl }}" style="display:inline-block;background-color:#dc2626;color:#ffffff;text-decoration:none;padding:12px 28px;border-radius:999px;font-size:14px;font-weight:700;">
                                        Open Client Portal
                                    </a>
                                </td>
                            </tr>
                        </table>

                        <p style="margin:0;font-size:12px;line-height:1.65;color:#64748b;text-align:center;">
                            To settle your outstanding balance and request reconnection, please sign in on the Client Portal or contact our office.
                        </p>
                    </td>
                </tr>
                <tr>
                    <td align="center" style="background-color:#f8fafc;padding:18px 32px;border-top:1px solid #e2e8f0;">
                        <p style="margin:0;font-size:12px;color:#94a3b8;line-height:1.6;">
                            <strong>{{ config('app.name') }}</strong> &middot; Service Notification
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
