Hello {{ $client->name }},

Great news! Your internet plan application ({{ $client->plan_description }}) has been approved by {{ config('app.name') }}.

Before we assign a technician for your installation, please complete your account setup:
1. Open your setup link: {{ $setupUrl }}
2. Upload a clear photo of your Valid ID for admin verification.
3. Create your personal account password.
4. Wait for final admin approval and technician assignment.

Once you have set your password, you can log in anytime at {{ $loginUrl }} using your email ({{ $client->email }}).

Thank you,
{{ config('app.name') }}
