<?php

namespace App\Mail;

use App\Models\SupportTicket;
use App\Models\Technician;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TechnicianTicketAssignedMail extends Mailable
{
    public function __construct(
        public Technician $technician,
        public SupportTicket $ticket
    ) {
        $this->ticket->loadMissing('client');
    }

    public function envelope(): Envelope
    {
        $fromAddress = (string) config('mail.from.address');
        $fromName = (string) config('mail.from.name');

        return new Envelope(
            subject: "New Support Ticket #{$this->ticket->id} Assigned — " . config('app.name'),
            replyTo: $fromAddress !== '' ? [new Address($fromAddress, $fromName)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.technician-ticket-assigned',
            text: 'emails.technician-ticket-assigned-text',
        );
    }
}
