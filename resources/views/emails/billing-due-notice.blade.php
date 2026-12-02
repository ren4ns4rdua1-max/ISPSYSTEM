<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing Reminder</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:'Segoe UI',Arial,sans-serif;color:#0f172a;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9;padding:28px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0;">
                <tr>
                    <td align="center" style="background-color:#b45309;padding:30px 32px;color:#ffffff;">
                        <h1 style="margin:0;font-size:21px;font-weight:700;color:#ffffff;">Payment Due Reminder</h1>
                        <p style="margin:6px 0 0;font-size:13px;color:#fef3c7;">Friendly billing notice from {{ config('app.name') }}</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:32px;">
                        <p style="margin:0 0 12px;font-size:16px;font-weight:700;color:#0f172a;">Hello {{ $billing->client->name }},</p>
                        <p style="margin:0 0 20px;font-size:14px;line-height:1.65;color:#475569;">
                            @if($billing->isOverdue() || $billing->status === 'overdue')
                                This is a reminder that your invoice <strong>{{ $billing->invoice_number }}</strong> (due on <strong>{{ $billing->due_date->format('F j, Y') }}</strong>) is currently past due. Please settle your balance soon to keep your internet service active.
                            @else
                                This is a friendly reminder that your invoice <strong>{{ $billing->invoice_number }}</strong> is due on <strong>{{ $billing->due_date->format('F j, Y') }}</strong>. Please settle your payment on or before the due date to continue enjoying uninterrupted service.
                            @endif
                        </p>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#fffbeb;border:1px solid #fde68a;border-radius:12px;margin-bottom:20px;">
                            <tr>
                                <td align="center" style="padding:18px;">
                                    <p style="margin:0;font-size:26px;font-weight:800;color:#b45309;">&#8369;{{ number_format($billing->total_amount, 2) }}</p>
                                    <p style="margin:4px 0 0;font-size:12px;font-weight:600;color:#92400e;">Amount Due</p>
                                </td>
                            </tr>
                        </table>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;margin-bottom:22px;">
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;border-bottom:1px solid #e2e8f0;">Invoice Number</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ $billing->invoice_number }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;border-bottom:1px solid #e2e8f0;">Plan</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ $billing->client->plan_description }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;border-bottom:1px solid #e2e8f0;">Billing Date</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ $billing->billing_date->format('F j, Y') }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;border-bottom:1px solid #e2e8f0;">Due Date</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#b45309;border-bottom:1px solid #e2e8f0;">{{ $billing->due_date->format('F j, Y') }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;">Status</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;">{{ ucfirst($billing->status) }}</td>
                            </tr>
                        </table>

                        @if(!empty($gcash['enabled']) && !empty($gcash['manual_configured']))
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;margin-bottom:20px;">
                            <tr>
                                <td style="padding:16px;">
                                    <p style="margin:0 0 6px;font-size:13px;font-weight:700;color:#1d4ed8;">How to Pay via GCash</p>
                                    <p style="margin:0;font-size:13px;color:#1e3a8a;line-height:1.6;">
                                        Send <strong>&#8369;{{ number_format($billing->total_amount, 2) }}</strong> via GCash to:<br>
                                        <strong>Account Name:</strong> {{ $gcash['account_name'] }}<br>
                                        @if(!empty($gcash['account_number']))
                                        <strong>GCash Number:</strong> {{ $gcash['account_number'] }}<br>
                                        @endif
                                        Then sign in to the Client Portal to upload your GCash screenshot and Reference Number.
                                    </p>
                                </td>
                            </tr>
                        </table>
                        @endif

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:22px 0;">
                            <tr>
                                <td align="center">
                                    <a href="{{ $portalUrl }}" style="display:inline-block;background-color:#dc2626;color:#ffffff;text-decoration:none;padding:12px 28px;border-radius:999px;font-size:14px;font-weight:700;">
                                        View Billing in Client Portal
                                    </a>
                                </td>
                            </tr>
                        </table>

                        <p style="margin:0;font-size:12px;line-height:1.65;color:#64748b;text-align:center;">
                            Thank you for choosing <strong>{{ config('app.name') }}</strong>. If you have already settled this invoice, please disregard this reminder.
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
