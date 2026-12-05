Hello {{ $client->name }},

Your support ticket has been checked and marked as resolved on {{ config('app.name') }}.

Ticket #: #{{ $ticket->id }}
Subject: {{ $ticket->subject }}
Status: {{ ucfirst(str_replace('_', ' ', $ticket->status)) }}
@if($ticket->technician)Handled By: {{ $ticket->technician->name }}
@endif

@if($ticket->troubleshooting_notes)Troubleshooting Performed:
{{ $ticket->troubleshooting_notes }}

@endif
@if($ticket->solution)Resolution / Solution:
{{ $ticket->solution }}

@endif
@if($ticket->proof_photo)A proof-of-completion photo is attached to this email.
@endif

View your ticket and confirm resolution:
{{ route('portal.ticketEmailEntry', $ticket) }}

Thank you,
{{ config('app.name') }}
