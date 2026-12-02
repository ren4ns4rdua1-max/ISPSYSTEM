<?php

namespace App\Mail;

use App\Models\Technician;
use App\Models\InstallationJob;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TechnicianJobAssignedMail extends Mailable
{
    public function __construct(
        public Technician $technician,
        public InstallationJob $job
    ) {
        $this->job->loadMissing('client');
    }

    public function envelope(): Envelope
    {
        $fromAddress = (string) config('mail.from.address');
        $fromName = (string) config('mail.from.name');
        $jobLabel = $this->job->job_type_label;

        return new Envelope(
            subject: "New {$jobLabel} Job Assigned — " . config('app.name'),
            replyTo: $fromAddress !== '' ? [new Address($fromAddress, $fromName)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.technician-job-assigned',
            text: 'emails.technician-job-assigned-text',
        );
    }
}
