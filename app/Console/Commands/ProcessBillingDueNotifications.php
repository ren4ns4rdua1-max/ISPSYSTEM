<?php

namespace App\Console\Commands;

use App\Services\BillingNotificationService;
use Illuminate\Console\Command;

class ProcessBillingDueNotifications extends Command
{
    protected $signature = 'billing:process-due-notifications';

    protected $description = 'Send 3-day due reminders via Gmail and notify admins for 7+ day overdue deactivations.';

    public function handle(BillingNotificationService $service): int
    {
        $result = $service->process();

        $this->info("Processed billing notifications. 3-day reminders sent: {$result['reminders_sent']}, 7-day deactivation alerts: {$result['deactivation_alerts']}.");

        return Command::SUCCESS;
    }
}
