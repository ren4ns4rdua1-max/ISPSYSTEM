Hello {{ $client->name }},

Your internet service account with {{ config('app.name') }} has been deactivated because invoice {{ $billing->invoice_number }} remained unpaid more than 7 days past its due date ({{ $billing->due_date->format('F j, Y') }}).

Invoice Number: {{ $billing->invoice_number }}
Amount Due: PHP {{ number_format($billing->total_amount, 2) }}
Due Date: {{ $billing->due_date->format('F j, Y') }}
@if($technician)
Assigned Technician for Disconnection: {{ $technician->name }}
@endif

To settle your balance and request reconnection, please log in to your Client Portal: {{ $portalUrl }}

Thank you,
{{ config('app.name') }}
