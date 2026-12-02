<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\InstallationJob;
use App\Models\SupportTicket;

class Client extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone_number',
        'pppoe_name',
        'pppoe_password',
        'barangay',
        'nap_box',
        'start_date',
        'plan_description',
        'due_date_time',
        'subscription_rate_id',
        'user_id',
        'status',
        'notes',
        'photo',
        'id_photo',
        'id_verified_at',
        'email_verification_token',
        'email_verified_at',
        'latitude',
        'longitude',
        'client_user_id',
        'portal_temp_password',
        'password_set_at',
        'magic_login_token',
        'magic_token_expires_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'due_date_time' => 'datetime',
            'email_verified_at' => 'datetime',
            'id_verified_at' => 'datetime',
            'password_set_at' => 'datetime',
            'magic_token_expires_at' => 'datetime',
        ];
    }

    /**
     * Get the subscription rate associated with the client.
     */
    public function subscriptionRate(): BelongsTo
    {
        return $this->belongsTo(SubscriptionRate::class);
    }

    /**
     * Get the user who created this client.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function billings(): HasMany { return $this->hasMany(Billing::class)->latest(); }
    public function payments(): HasMany { return $this->hasMany(Payment::class)->latest(); }
    public function tickets(): HasMany  { return $this->hasMany(SupportTicket::class)->latest(); }
    public function installationJobs(): HasMany { return $this->hasMany(InstallationJob::class)->latest(); }

/**
     * Get the status badge class.
     */
    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'active' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
            'inactive' => 'bg-gray-100 text-gray-700 border-gray-200',
            'suspended' => 'bg-amber-100 text-amber-700 border-amber-200',
            'cancelled' => 'bg-red-100 text-red-700 border-red-200',
            'pending_approval' => 'bg-purple-100 text-purple-700 border-purple-200',
            'pending_setup' => 'bg-amber-100 text-amber-700 border-amber-200',
            'pending_verification' => 'bg-sky-100 text-sky-700 border-sky-200',
            'pending_installation' => 'bg-blue-100 text-blue-700 border-blue-200',
            default => 'bg-gray-100 text-gray-700 border-gray-200',
        };
    }

    /**
     * Check if client is pending approval.
     */
    public function isPendingApproval(): bool
    {
        return $this->status === 'pending_approval';
    }

    /**
     * Approve the client.
     */
    public function approve(): bool
    {
        return $this->update(['status' => 'active']);
    }

    /**
     * Reject the client.
     */
    public function reject(): bool
    {
        return $this->update(['status' => 'cancelled']);
    }

    /**
     * Get status label for display.
     */
    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'pending_approval' => 'Pending Approval',
            'pending_setup' => 'Awaiting ID & Password',
            'pending_verification' => 'Pending ID Verification',
            'pending_installation' => 'Pending Installation',
            default => ucfirst($this->status),
        };
    }

    /**
     * Check if the client is active.
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Check if the client has overdue payment.
     */
    public function isOverdue(): bool
    {
        return $this->status === 'active' && $this->due_date_time->isPast();
    }
}
