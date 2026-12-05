Hello {{ $technician->name }},

A new support ticket has been assigned to you on {{ config('app.name') }}. Please log in to check the issue and update it once completed (with a proof photo).

Ticket #: #{{ $ticket->id }}
Subject: {{ $ticket->subject }}
Priority: {{ ucfirst($ticket->priority ?? 'normal') }}
Client: {{ $ticket->client->name ?? 'Client' }}
@if($ticket->client?->phone_number)Phone: {{ $ticket->client->phone_number }}
@endif
@if($ticket->client?->barangay || $ticket->client?->address)Location: {{ collect([$ticket->client?->barangay, $ticket->client?->address])->filter()->implode(' - ') }}
@endif
@if($ticket->client?->pppoe_name)PPPoE Name: {{ $ticket->client->pppoe_name }}
@endif

Client Message:
{{ $ticket->message }}

Log in to open your work:
{{ route('technician.portalLogin') }}

Thank you,
{{ config('app.name') }}
