<?php

namespace App\Mail;

use App\Models\Client;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ClientPlanApprovedMail extends Mailable
{
    public Client $client;
    public string $setupUrl;
    public string $loginUrl;

    public function __construct(Client $client, string $setupUrl, ?string $loginUrl = null)
    {
        $this->client = $client->loadMissing('subscriptionRate');
        $this->setupUrl = $setupUrl;
        $this->loginUrl = $loginUrl ?? route('portal.websiteLogin');
    }

    public function envelope(): Envelope
    {
        $fromAddress = (string) config('mail.from.address');
        $fromName = (string) config('mail.from.name');

        return new Envelope(
            subject: 'Your Internet Plan Application Is Approved — ' . config('app.name'),
            replyTo: $fromAddress !== '' ? [new Address($fromAddress, $fromName)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.client-plan-approved',
            text: 'emails.client-plan-approved-text',
        );
    }
}
