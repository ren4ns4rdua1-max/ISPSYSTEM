Hello {{ $technician->name }},

A new {{ $job->job_type_label }} job has been assigned to you on {{ config('app.name') }}.

Client Name: {{ $job->client->name }}
Phone: {{ $job->client->phone_number }}
Barangay: {{ $job->client->barangay }}
Plan: {{ $job->client->plan_description }}
@if($job->scheduled_date)
Schedule: {{ \Carbon\Carbon::parse($job->scheduled_date)->format('M d, Y g:i A') }}
@endif
@if($job->notes)
Notes: {{ $job->notes }}
@endif

Open your Technician Tasks page (login required) to view details and update job progress: {{ route('technician.portalLogin') }}

Thank you,
{{ config('app.name') }}
