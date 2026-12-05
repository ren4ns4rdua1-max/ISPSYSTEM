Hello {{ $contactMessage->name }},

Thank you for contacting {{ config('app.name') }}. Here is our support team's response to your message:

--- Admin Response{{ $adminName ? ' (' . $adminName . ')' : '' }} ---
{{ $replyBody }}

--- Your Original Message ---
{{ $contactMessage->message }}

Visit {{ config('app.name') }}: {{ url('/') }}

Thank you,
{{ config('app.name') }} Support Team
