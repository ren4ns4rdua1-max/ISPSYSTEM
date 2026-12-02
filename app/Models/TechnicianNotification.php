<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TechnicianNotification extends Model
{
    use HasFactory;

    public const TYPE_JOB_ASSIGNED = 'job_assigned';
    public const TYPE_TICKET_ASSIGNED = 'ticket_assigned';

    protected $fillable = [
        'technician_id',
        'installation_job_id',
        'type',
        'title',
        'message',
        'data',
        'is_read',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'is_read' => 'boolean',
            'read_at' => 'datetime',
        ];
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(Technician::class);
    }

    public function installationJob(): BelongsTo
    {
        return $this->belongsTo(InstallationJob::class);
    }

    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public function markAsRead(): void
    {
        $this->update([
            'is_read' => true,
            'read_at' => now(),
        ]);
    }

    /**
     * Create an in-app notification for a technician when a job is assigned.
     */
    public static function notifyJobAssigned(Technician $technician, InstallationJob $job): self
    {
        $job->loadMissing('client');
        $clientName = $job->client?->name ?? 'Client';
        $barangay = $job->client?->barangay ?? 'N/A';
        $schedule = $job->scheduled_date
            ? $job->scheduled_date->format('M d, Y g:i A')
            : 'TBD';

        return static::create([
            'technician_id' => $technician->id,
            'installation_job_id' => $job->id,
            'type' => self::TYPE_JOB_ASSIGNED,
            'title' => 'New Job Assigned',
            'message' => "You have been assigned to {$job->job_type_label} for {$clientName} ({$barangay}) on {$schedule}.",
            'data' => [
                'job_id' => $job->id,
                'client_id' => $job->client_id,
                'client_name' => $clientName,
                'barangay' => $barangay,
                'scheduled_date' => $job->scheduled_date?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Create an in-app notification for a technician when a support ticket is assigned.
     */
    public static function notifyTicketAssigned(Technician $technician, SupportTicket $ticket): self
    {
        $ticket->loadMissing('client');
        $clientName = $ticket->client?->name ?? 'Client';

        return static::create([
            'technician_id' => $technician->id,
            'type' => self::TYPE_TICKET_ASSIGNED,
            'title' => 'Support Ticket Assigned',
            'message' => "Ticket \"{$ticket->subject}\" for {$clientName} has been assigned to you (Priority: " . ucfirst($ticket->priority ?? 'normal') . ').',
            'data' => [
                'ticket_id' => $ticket->id,
                'client_id' => $ticket->client_id,
                'client_name' => $clientName,
            ],
        ]);
    }
}
