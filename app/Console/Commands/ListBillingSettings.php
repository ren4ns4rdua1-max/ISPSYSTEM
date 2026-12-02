<?php

namespace App\Console\Commands;

use App\Models\Setting;
use Illuminate\Console\Command;

class ListBillingSettings extends Command
{
    protected $signature = 'billing:settings:list';
    protected $description = 'List billing-related settings keys used by scheduled jobs.';

    public function handle(): int
    {
        $keys = [
            'billing_due_days',
            'billing_email_clients',
            'billing_late_fee_once_enabled',
            'billing_late_fee_amount',
        ];

        foreach ($keys as $key) {
            $this->line($key . ' = ' . Setting::getValue($key, '(missing)'));
        }

        return Command::SUCCESS;
    }
}

