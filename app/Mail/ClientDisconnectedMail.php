<?php

namespace App\Mail;

use App\Models\Client;
use App\Models\InstallationJob;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ClientDisconnectedMail extends Mailable
{
    public Client $client;
    public InstallationJob $job;
    public string $portalUrl;

    public function __construct(Client $client, InstallationJob $job)
    {
        $this->client = $client;
        $this->job = $job->loadMissing('technician');
        $this->portalUrl = route('portal.websiteLogin');
    }

    public function envelope(): Envelope
    {
        $fromAddress = (string) config('mail.from.address');
        $fromName = (string) config('mail.from.name');

        return new Envelope(
            subject: 'Internet Service Disconnection Confirmation — ' . config('app.name'),
            replyTo: $fromAddress !== '' ? [new Address($fromAddress, $fromName)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.client-disconnected',
            text: 'emails.client-disconnected-text',
        );
    }
}
