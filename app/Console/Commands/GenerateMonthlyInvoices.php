<?php

namespace App\Console\Commands;

use App\Mail\BillingDueNoticeMail;
use App\Models\Billing;
use App\Models\Client;
use App\Models\Setting;
use App\Models\SubscriptionRate;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class GenerateMonthlyInvoices extends Command
{
    protected $signature = 'billing:generate-monthly-invoices {--dry-run : Do not create anything}';

    protected $description = 'Automatically generate monthly invoices for all active subscribers.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $dueDays = (int) Setting::getValue('billing_due_days', '15');
        $shouldEmailClients = (bool) (int) Setting::getValue('billing_email_clients', '0');

        $month = now()->format('Y-m');
        $billingDate = now()->toDateString();
        $dueDate = now()->addDays($dueDays)->toDateString();

        $clients = Client::query()
            ->where('status', 'active')
            ->whereNotNull('subscription_rate_id')
            ->with('subscriptionRate')
            ->get();

        $createdCount = 0;
        $skippedCount = 0;

        foreach ($clients as $client) {
            try {
                // Idempotency: skip if invoice already exists for this client + month
                $alreadyExists = Billing::query()
                    ->where('client_id', $client->id)
                    ->where('billing_type', 'monthly')
                    ->whereYear('billing_date', (int) now()->year)
                    ->whereMonth('billing_date', (int) now()->month)
                    ->exists();

                if ($alreadyExists) {
                    $skippedCount++;
                    continue;
                }

                $rate = $client->subscriptionRate;
                if (!$rate instanceof SubscriptionRate) {
                    $skippedCount++;
                    Log::warning("Monthly invoice skipped: missing subscription rate for client {$client->id}");
                    continue;
                }

                $amount = (float) $rate->monthly_fee;
                $taxAmount = 0.0;
                $discountAmount = 0.0;
                $totalAmount = ($amount + $taxAmount) - $discountAmount;

                $invoiceNumber = Billing::generateInvoiceNumber();

                $data = [
                    'client_id' => $client->id,
                    'subscription_rate_id' => $rate->id,
                    'invoice_number' => $invoiceNumber,
                    'amount' => $amount,
                    'tax_amount' => $taxAmount,
                    'discount_amount' => $discountAmount,
                    'total_amount' => $totalAmount,
                    'billing_type' => 'monthly',
                    'status' => 'pending',
                    'billing_date' => $billingDate,
                    'due_date' => $dueDate,
                    'paid_date' => null,
                    'payment_method' => null,
                    'payment_reference' => null,
                    'notes' => 'Auto-generated monthly invoice',
                    'created_by' => null,
                ];

                if ($dryRun) {
                    $createdCount++;
                    continue;
                }

                $billing = Billing::create($data);

                if ($shouldEmailClients) {
                    // Optional: send immediate notice (or you can rely on due-soon job instead)
                    Mail::to($client->email)->send(new BillingDueNoticeMail($billing));
                }

                $createdCount++;
            } catch (Throwable $e) {
                $this->error('Error generating invoice for client ' . ($client->id ?? 'unknown') . ': ' . $e->getMessage());
                Log::error('GenerateMonthlyInvoices failed for client: ' . ($client->id ?? 'unknown') . ' ' . $e->getMessage(), [
                    'exception' => $e,
                ]);
            }
        }

        $this->info("Monthly invoice generation complete. Created: {$createdCount}, Skipped: {$skippedCount}, Dry-run: {$dryRun}");

        return Command::SUCCESS;
    }
}

