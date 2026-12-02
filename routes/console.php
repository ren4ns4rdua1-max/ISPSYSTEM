<?php

use App\Models\AdminNotification;
use App\Models\Billing;
use App\Models\Client;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;


Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Send 3-day pre-due Gmail reminders & notify admins of 7+ day overdue accounts needing deactivation
Schedule::command('billing:process-due-notifications')->dailyAt('08:00')->name('billing.process-due-notifications');

// Notify admins when a client is overdue (runs daily)
Schedule::call(function () {
    Client::where('status', 'active')
        ->where('due_date_time', '<', now())
        ->each(function (Client $client) {
            // Only send once per day per client
            $alreadySent = AdminNotification::where('type', AdminNotification::TYPE_PAYMENT_OVERDUE)
                ->whereDate('created_at', today())
                ->whereJsonContains('data->client_id', $client->id)
                ->exists();

            if (!$alreadySent) {
                AdminNotification::notifyAdmins(
                    AdminNotification::TYPE_PAYMENT_OVERDUE,
                    'Payment Overdue',
                    "Client {$client->name} has not paid. Due date was " . $client->due_date_time->format('M d, Y') . '.',
                    ['client_id' => $client->id, 'due_date' => $client->due_date_time->toDateString()]
                );
            }
        });
})->dailyAt('08:05')->name('notify.overdue');

// Generate monthly invoices based on each client's billing_date (runs daily)
Schedule::command('billing:generate-monthly-invoices')->dailyAt('08:00')->name('billing.generate-monthly');


// Apply overdue + one-time late fees (runs daily)
Schedule::command('billing:apply-late-fees-overdue')->dailyAt('09:00')->name('billing.apply-late-fees');

