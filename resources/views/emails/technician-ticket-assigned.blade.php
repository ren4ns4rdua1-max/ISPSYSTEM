<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Support Ticket Assigned</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:'Segoe UI',Arial,sans-serif;color:#0f172a;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9;padding:28px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0;">
                <tr>
                    <td align="center" style="background-color:#dc2626;padding:28px 32px;color:#ffffff;">
                        <h1 style="margin:0;font-size:21px;font-weight:700;color:#ffffff;">New Support Ticket Assigned</h1>
                        <p style="margin:6px 0 0;font-size:13px;color:#fee2e2;">Ticket #{{ $ticket->id }} &middot; {{ config('app.name') }}</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:32px;">
                        <p style="margin:0 0 12px;font-size:16px;font-weight:700;color:#0f172a;">Hello {{ $technician->name }},</p>
                        <p style="margin:0 0 20px;font-size:14px;line-height:1.65;color:#475569;">
                            A client support ticket has been assigned to you to check and resolve. Please review the client and issue details below, and upload a proof photo when the work is finished.
                        </p>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;margin-bottom:20px;">
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;border-bottom:1px solid #e2e8f0;">Ticket #</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">#{{ $ticket->id }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;border-bottom:1px solid #e2e8f0;">Subject</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ $ticket->subject }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;border-bottom:1px solid #e2e8f0;">Priority</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#dc2626;border-bottom:1px solid #e2e8f0;">{{ ucfirst($ticket->priority ?? 'normal') }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;border-bottom:1px solid #e2e8f0;">Client Name</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ $ticket->client->name ?? 'Client' }}</td>
                            </tr>
                            @if($ticket->client?->phone_number)
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;border-bottom:1px solid #e2e8f0;">Phone</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ $ticket->client->phone_number }}</td>
                            </tr>
                            @endif
                            @if($ticket->client?->barangay || $ticket->client?->address)
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;border-bottom:1px solid #e2e8f0;">Location</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ collect([$ticket->client?->barangay, $ticket->client?->address])->filter()->implode(' - ') }}</td>
                            </tr>
                            @endif
                            @if($ticket->client?->pppoe_name)
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;">PPPoE Name</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;">{{ $ticket->client->pppoe_name }}</td>
                            </tr>
                            @endif
                        </table>

                        <div style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:14px 16px;margin-bottom:22px;">
                            <p style="margin:0 0 6px;font-size:11px;font-weight:700;text-transform:uppercase;color:#64748b;">Client Concern / Issue</p>
                            <p style="margin:0;font-size:13px;line-height:1.6;color:#1e293b;white-space:pre-wrap;">{{ $ticket->message }}</p>
                        </div>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:22px 0;">
                            <tr>
                                <td align="center">
                                    <a href="{{ route('technician.portalLogin') }}" style="display:inline-block;background-color:#dc2626;color:#ffffff;text-decoration:none;padding:12px 28px;border-radius:999px;font-size:14px;font-weight:700;">
                                        Open My Ticket Work
                                    </a>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td align="center" style="background-color:#f8fafc;padding:18px 32px;border-top:1px solid #e2e8f0;">
                        <p style="margin:0;font-size:12px;color:#94a3b8;line-height:1.6;">
                            <strong>{{ config('app.name') }}</strong> &middot; Technician Support Dispatch
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
