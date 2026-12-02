Hello {{ $billing->client->name }},

This is a billing reminder from {{ config('app.name') }} regarding your invoice {{ $billing->invoice_number }}.

Invoice Number: {{ $billing->invoice_number }}
Plan: {{ $billing->client->plan_description }}
Billing Date: {{ $billing->billing_date->format('F j, Y') }}
Due Date: {{ $billing->due_date->format('F j, Y') }}
Amount Due: PHP {{ number_format($billing->total_amount, 2) }}
Status: {{ ucfirst($billing->status) }}

@if(!empty($gcash['enabled']) && !empty($gcash['manual_configured']))
How to Pay via GCash:
Send PHP {{ number_format($billing->total_amount, 2) }} via GCash to:
Account Name: {{ $gcash['account_name'] }}
@if(!empty($gcash['account_number']))
GCash Number: {{ $gcash['account_number'] }}
@endif
Then sign in to the Client Portal to upload your GCash screenshot and Reference Number.

@endif
Please settle your payment on or before the due date to avoid service interruption.
You can view your invoice and submit payment proof in the Client Portal: {{ $portalUrl }}

If you have already made your payment, please disregard this message.

Thank you,
{{ config('app.name') }}
