<?php

namespace App\Mail;

use App\Models\Billing;
use App\Models\Client;
use App\Models\Technician;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ClientDeactivatedMail extends Mailable
{
    public Client $client;
    public Billing $billing;
    public ?Technician $technician;
    public string $portalUrl;

    public function __construct(Client $client, Billing $billing, ?Technician $technician = null)
    {
        $this->client = $client;
        $this->billing = $billing;
        $this->technician = $technician;
        $this->portalUrl = route('portal.websiteLogin');
    }

    public function envelope(): Envelope
    {
        $fromAddress = (string) config('mail.from.address');
        $fromName = (string) config('mail.from.name');

        return new Envelope(
            subject: 'Account Deactivation Notice for Invoice ' . $this->billing->invoice_number . ' — ' . config('app.name'),
            replyTo: $fromAddress !== '' ? [new Address($fromAddress, $fromName)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.client-deactivated',
            text: 'emails.client-deactivated-text',
        );
    }
}
