<?php

namespace App\Mail;

use App\Models\Client;
use App\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class ClientTicketResolvedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Client $client, public SupportTicket $ticket)
    {
        $this->ticket->loadMissing(['client', 'technician']);
    }

    public function envelope(): Envelope
    {
        $fromAddress = (string) config('mail.from.address');
        $fromName = (string) config('mail.from.name');

        return new Envelope(
            subject: "Support Ticket #{$this->ticket->id} Completed & Resolved — " . config('app.name'),
            replyTo: $fromAddress !== '' ? [new Address($fromAddress, $fromName)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.ticket-resolved',
            text: 'emails.ticket-resolved-text',
            with: [
                'client' => $this->client,
                'ticket' => $this->ticket,
            ],
        );
    }

    /**
     * Attach the completion proof photo when available.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if ($this->ticket->proof_photo && Storage::disk('public')->exists($this->ticket->proof_photo)) {
            return [
                Attachment::fromStorageDisk('public', $this->ticket->proof_photo),
            ];
        }

        return [];
    }
}
