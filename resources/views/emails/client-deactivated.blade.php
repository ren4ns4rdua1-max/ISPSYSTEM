<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Deactivation Notice</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:'Segoe UI',Arial,sans-serif;color:#0f172a;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9;padding:28px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0;">
                <tr>
                    <td align="center" style="background-color:#991b1b;padding:30px 32px;color:#ffffff;">
                        <h1 style="margin:0;font-size:21px;font-weight:700;color:#ffffff;">Account Deactivation Notice</h1>
                        <p style="margin:6px 0 0;font-size:13px;color:#fee2e2;">Service notice from {{ config('app.name') }}</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:32px;">
                        <p style="margin:0 0 12px;font-size:16px;font-weight:700;color:#0f172a;">Hello {{ $client->name }},</p>
                        <p style="margin:0 0 20px;font-size:14px;line-height:1.65;color:#475569;">
                            Your internet service account has been deactivated because invoice <strong>{{ $billing->invoice_number }}</strong> remained unpaid more than 7 days past its due date ({{ $billing->due_date->format('F j, Y') }}).
                            @if($technician)
                                A technician (<strong>{{ $technician->name }}</strong>) has been scheduled for line disconnection.
                            @endif
                        </p>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;margin-bottom:22px;">
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;border-bottom:1px solid #e2e8f0;">Invoice Number</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ $billing->invoice_number }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;border-bottom:1px solid #e2e8f0;">Amount Due</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#b91c1c;border-bottom:1px solid #e2e8f0;">&#8369;{{ number_format($billing->total_amount, 2) }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;">Due Date</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;">{{ $billing->due_date->format('F j, Y') }}</td>
                            </tr>
                        </table>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:22px 0;">
                            <tr>
                                <td align="center">
                                    <a href="{{ $portalUrl }}" style="display:inline-block;background-color:#dc2626;color:#ffffff;text-decoration:none;padding:12px 28px;border-radius:999px;font-size:14px;font-weight:700;">
                                        Settle Balance in Client Portal
                                    </a>
                                </td>
                            </tr>
                        </table>

                        <p style="margin:0;font-size:12px;line-height:1.65;color:#64748b;text-align:center;">
                            Please settle your balance or contact our billing team to restore your service.
                        </p>
                    </td>
                </tr>
                <tr>
                    <td align="center" style="background-color:#f8fafc;padding:18px 32px;border-top:1px solid #e2e8f0;">
                        <p style="margin:0;font-size:12px;color:#94a3b8;line-height:1.6;">
                            <strong>{{ config('app.name') }}</strong> &middot; Automated Billing Notification
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
