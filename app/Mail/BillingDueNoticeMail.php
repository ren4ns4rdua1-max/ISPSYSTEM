<?php

namespace App\Mail;

use App\Models\Billing;
use App\Services\GcashSettingsService;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class BillingDueNoticeMail extends Mailable
{
    public Billing $billing;
    public string $portalUrl;
    public array $gcash;

    public function __construct(Billing $billing)
    {
        $this->billing = $billing->loadMissing(['client', 'subscriptionRate']);
        $this->portalUrl = route('portal.websiteLogin');
        $this->gcash = app(GcashSettingsService::class)->getPublicSettings();
    }

    public function envelope(): Envelope
    {
        $fromAddress = (string) config('mail.from.address');
        $fromName = (string) config('mail.from.name');

        return new Envelope(
            subject: 'Billing Reminder for Invoice ' . $this->billing->invoice_number . ' — ' . config('app.name'),
            replyTo: $fromAddress !== '' ? [new Address($fromAddress, $fromName)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.billing-due-notice',
            text: 'emails.billing-due-notice-text',
        );
    }
}
