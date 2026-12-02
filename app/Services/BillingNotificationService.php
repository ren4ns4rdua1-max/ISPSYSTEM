<?php

namespace App\Services;

use App\Mail\BillingDueNoticeMail;
use App\Models\AdminNotification;
use App\Models\Billing;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class BillingNotificationService
{
    /**
     * Process 3-day pre-due Gmail reminders and 7-day overdue deactivation alerts.
     *
     * @return array{reminders_sent:int,deactivation_alerts:int}
     */
    public function process(): array
    {
        app(MonthlyBillingScheduleService::class)->applyLatePenalties();
        $remindersSent = $this->sendThreeDayDueReminders();
        $deactivationAlerts = $this->notifySevenDayOverdueDeactivations();

        return [
            'reminders_sent' => $remindersSent,
            'deactivation_alerts' => $deactivationAlerts,
        ];
    }

    /**
     * Run automatically on admin page visits (throttled every 10 minutes)
     * so reminders fire on local XAMPP setups even without cron/Task Scheduler.
     */
    public function runThrottled(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        if (Cache::add('billing:auto-notice-check-lock', true, now()->addMinutes(10))) {
            $this->process();
        }
    }

    /**
     * Notify clients via Gmail 3 days before due date and notify admins.
     */
    public function sendThreeDayDueReminders(): int
    {
        $today = now()->toDateString();
        $windowEnd = now()->addDays(3)->toDateString();
        $count = 0;

        $billings = Billing::with(['client', 'subscriptionRate'])
            ->whereIn('status', ['pending', 'partial'])
            ->whereNull('due_reminder_sent_at')
            ->whereDate('due_date', '>=', $today)
            ->whereDate('due_date', '<=', $windowEnd)
            ->whereHas('client', function ($q) {
                $q->where('status', 'active')->whereNotNull('email')->where('email', '!=', '');
            })
            ->get();

        foreach ($billings as $billing) {
            try {
                $recipient = trim((string) $billing->client->email);
                Mail::to($recipient)->send(new BillingDueNoticeMail($billing));

                $billing->update(['due_reminder_sent_at' => now()]);

                AdminNotification::notifyAdmins(
                    AdminNotification::TYPE_PAYMENT_DUE_SOON,
                    'Due Date Reminder Sent to Client',
                    "System notified {$billing->client->name} via Gmail for invoice {$billing->invoice_number} (₱" . number_format((float) $billing->total_amount, 2) . "), due on {$billing->due_date->format('M d, Y')}.",
                    [
                        'client_id' => $billing->client_id,
                        'billing_id' => $billing->id,
                        'invoice_number' => $billing->invoice_number,
                        'due_date' => $billing->due_date->toDateString(),
                    ]
                );

                $count++;
            } catch (Throwable $e) {
                Log::error('3-day due reminder failed for billing #' . $billing->id . ': ' . $e->getMessage(), [
                    'exception' => $e,
                ]);
            }
        }

        return $count;
    }

    /**
     * Notify admins when a client has not paid 7+ days after due date so admin can deactivate & assign technician.
     */
    public function notifySevenDayOverdueDeactivations(): int
    {
        $cutoffDate = now()->subDays(7)->toDateString();
        $count = 0;

        $billings = Billing::with(['client', 'subscriptionRate'])
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->whereNull('deactivation_notice_sent_at')
            ->whereDate('due_date', '<=', $cutoffDate)
            ->whereHas('client', function ($q) {
                $q->where('status', 'active');
            })
            ->get();

        foreach ($billings as $billing) {
            try {
                $updates = ['deactivation_notice_sent_at' => now()];
                if ($billing->status !== 'overdue') {
                    $updates['status'] = 'overdue';
                }
                $billing->update($updates);

                AdminNotification::notifyAdmins(
                    AdminNotification::TYPE_CLIENT_DEACTIVATION_NEEDED,
                    'Client Deactivation Needed (7+ Days Overdue)',
                    "Client {$billing->client->name} has not paid invoice {$billing->invoice_number} (₱" . number_format((float) $billing->total_amount, 2) . ") more than 7 days after due date ({$billing->due_date->format('M d, Y')}). Account needs deactivation and technician disconnection.",
                    [
                        'client_id' => $billing->client_id,
                        'billing_id' => $billing->id,
                        'invoice_number' => $billing->invoice_number,
                        'amount' => (float) $billing->total_amount,
                        'due_date' => $billing->due_date->toDateString(),
                    ]
                );

                $count++;
            } catch (Throwable $e) {
                Log::error('7-day deactivation notice failed for billing #' . $billing->id . ': ' . $e->getMessage(), [
                    'exception' => $e,
                ]);
            }
        }

        return $count;
    }
}
