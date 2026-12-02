<?php

namespace App\Mail;

use App\Models\Client;
use App\Models\Technician;
use App\Models\InstallationJob;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ClientApprovedMail extends Mailable
{
    public Client $client;
    public ?Technician $technician;
    public ?InstallationJob $job;
    public ?string $customMessage;
    public string $portalUrl;

    public function __construct(Client $client, ?Technician $technician = null, ?InstallationJob $job = null, ?string $customMessage = null)
    {
        $this->client        = $client->loadMissing('subscriptionRate');
        $this->technician    = $technician;
        $this->job           = $job;
        $this->customMessage = $customMessage;
        $this->portalUrl     = route('portal.websiteLogin');
    }

    public function envelope(): Envelope
    {
        $fromAddress = (string) config('mail.from.address');
        $fromName = (string) config('mail.from.name');

        $subject = $this->technician
            ? 'Your Account Is Verified & Technician Assigned — ' . config('app.name')
            : 'Your Internet Service Application Has Been Approved — ' . config('app.name');

        return new Envelope(
            subject: $subject,
            replyTo: $fromAddress !== '' ? [new Address($fromAddress, $fromName)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.client-approved',
        );
    }
}
