@php
    $proofAbsPath = ($ticket->proof_photo && \Illuminate\Support\Facades\Storage::disk('public')->exists($ticket->proof_photo))
        ? \Illuminate\Support\Facades\Storage::disk('public')->path($ticket->proof_photo)
        : null;
    $proofImgSrc = ($proofAbsPath && isset($message))
        ? $message->embed($proofAbsPath)
        : ($ticket->proof_photo ? asset('storage/' . $ticket->proof_photo) : null);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support Ticket Completed</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:'Segoe UI',Arial,sans-serif;color:#0f172a;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9;padding:28px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0;">
                <tr>
                    <td align="center" style="background-color:#059669;padding:28px 32px;color:#ffffff;">
                        <h1 style="margin:0;font-size:21px;font-weight:700;color:#ffffff;">Support Ticket Completed</h1>
                        <p style="margin:6px 0 0;font-size:13px;color:#d1fae5;">Ticket #{{ $ticket->id }} &middot; {{ config('app.name') }}</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:32px;">
                        <p style="margin:0 0 12px;font-size:16px;font-weight:700;color:#0f172a;">Hello {{ $client->name }},</p>
                        <p style="margin:0 0 20px;font-size:14px;line-height:1.65;color:#475569;">
                            Your support ticket has been checked and marked as <strong>resolved</strong>@if($ticket->technician) by technician <strong>{{ $ticket->technician->name }}</strong>@endif.
                        </p>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;margin-bottom:18px;">
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;border-bottom:1px solid #e2e8f0;">Ticket #</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">#{{ $ticket->id }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;border-bottom:1px solid #e2e8f0;">Subject</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ $ticket->subject }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;border-bottom:1px solid #e2e8f0;">Status</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#059669;border-bottom:1px solid #e2e8f0;">{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</td>
                            </tr>
                            @if($ticket->technician)
                            <tr>
                                <td style="padding:10px 16px;font-size:12px;font-weight:600;color:#64748b;">Handled By</td>
                                <td align="right" style="padding:10px 16px;font-size:13px;font-weight:700;color:#0f172a;">{{ $ticket->technician->name }}</td>
                            </tr>
                            @endif
                        </table>

                        @if($ticket->troubleshooting_notes)
                        <div style="background-color:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:14px 16px;margin-bottom:14px;">
                            <p style="margin:0 0 4px;font-size:11px;font-weight:700;text-transform:uppercase;color:#1d4ed8;">Troubleshooting Performed</p>
                            <p style="margin:0;font-size:13px;line-height:1.6;color:#1e3a8a;white-space:pre-wrap;">{{ $ticket->troubleshooting_notes }}</p>
                        </div>
                        @endif

                        @if($ticket->solution)
                        <div style="background-color:#f0fdf4;border:1px solid #bbf7d0;border-radius:12px;padding:14px 16px;margin-bottom:16px;">
                            <p style="margin:0 0 4px;font-size:11px;font-weight:700;text-transform:uppercase;color:#047857;">Resolution / Solution</p>
                            <p style="margin:0;font-size:13px;line-height:1.6;color:#065f46;white-space:pre-wrap;">{{ $ticket->solution }}</p>
                        </div>
                        @endif

                        @if($proofImgSrc)
                        <div style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:14px 16px;margin-bottom:20px;text-align:center;">
                            <p style="margin:0 0 10px;font-size:11px;font-weight:700;text-transform:uppercase;color:#475569;text-align:left;">Proof of Completion Photo</p>
                            <img src="{{ $proofImgSrc }}" alt="Completion Proof Photo" style="max-width:100%;height:auto;border-radius:8px;border:1px solid #cbd5e1;">
                        </div>
                        @endif

                        <p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#475569;">
                            Please log in to your Client Portal to review the completion proof and confirm resolution.
                        </p>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:18px 0;">
                            <tr>
                                <td align="center">
                                    <a href="{{ route('portal.ticketEmailEntry', $ticket) }}" style="display:inline-block;background-color:#059669;color:#ffffff;text-decoration:none;padding:12px 28px;border-radius:999px;font-size:14px;font-weight:700;">
                                        View Ticket &amp; Confirm
                                    </a>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td align="center" style="background-color:#f8fafc;padding:18px 32px;border-top:1px solid #e2e8f0;">
                        <p style="margin:0;font-size:12px;color:#94a3b8;line-height:1.6;">
                            Thank you, <strong>{{ config('app.name') }}</strong>
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
