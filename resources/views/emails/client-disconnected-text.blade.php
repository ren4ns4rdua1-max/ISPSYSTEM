Hello {{ $client->name }},

This is to confirm that your internet connection with {{ config('app.name') }} has been disconnected by our technician and your account status is now Inactive.

Service Plan: {{ $client->plan_description }}
Technician: {{ $job->technician?->name ?? 'Field Technician' }}
Disconnected On: {{ ($job->completed_at ?? now())->format('F j, Y g:i A') }}
@if($job->completion_notes)
Notes: {{ $job->completion_notes }}
@endif

To settle your balance and request reconnection, please sign in on the Client Portal: {{ $portalUrl }}

Thank you,
{{ config('app.name') }}
