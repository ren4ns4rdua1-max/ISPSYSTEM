<?php

namespace App\Services;

use App\Models\AdminNotification;
use App\Models\Billing;
use App\Models\Client;
use App\Models\Setting;
use App\Models\SubscriptionRate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class MonthlyBillingScheduleService
{
    public const DEFAULT_PENALTY_AMOUNT = 100.00;
    public const LATE_FEE_MARKER = 'LATE_FEE_APPLIED';

    /**
     * Resolve whether automatic late penalty is enabled and what default penalty applies.
     */
    public function getPenaltySettings(): array
    {
        return [
            'enabled' => Setting::getValue('billing_late_fee_once_enabled', '1') === '1',
            'amount' => (float) Setting::getValue('billing_late_fee_amount', (string) self::DEFAULT_PENALTY_AMOUNT),
        ];
    }

    /**
     * Resolve the penalty fee for a specific delayed invoice.
     */
    public function resolvePenaltyAmount(Billing $billing, ?float $overridePenalty = null): float
    {
        if ($overridePenalty !== null && $overridePenalty > 0) {
            return round($overridePenalty, 2);
        }

        if (Setting::getValue('billing_late_fee_once_enabled', '1') !== '1') {
            return 0.0;
        }

        $configuredAmount = (float) Setting::getValue('billing_late_fee_amount', '0');
        if ($configuredAmount > 0) {
            return round($configuredAmount, 2);
        }

        $billing->loadMissing('subscriptionRate');
        if ($billing->subscriptionRate && (float) $billing->subscriptionRate->late_penalty > 0) {
            return round((float) $billing->subscriptionRate->late_penalty, 2);
        }

        return self::DEFAULT_PENALTY_AMOUNT;
    }

    /**
     * Mark overdue and apply late penalty once when an unpaid invoice passes its due date.
     */
    public function applyLatePenaltyIfDelayed(Billing $billing, ?float $overridePenalty = null, bool $notifyAdmins = true): bool
    {
        if (!in_array($billing->status, ['pending', 'partial', 'overdue'], true) || !$billing->due_date) {
            return false;
        }

        if ($billing->due_date->copy()->startOfDay()->gte(now()->startOfDay())) {
            return false;
        }

        $alreadyApplied = $billing->penalty_applied_at !== null
            || (float) $billing->penalty_amount > 0
            || str_contains((string) $billing->notes, self::LATE_FEE_MARKER);

        if ($alreadyApplied) {
            if ($billing->status !== 'overdue') {
                $billing->update(['status' => 'overdue']);
            }
            return false;
        }

        $penalty = $this->resolvePenaltyAmount($billing, $overridePenalty);
        if ($penalty <= 0) {
            if ($billing->status !== 'overdue') {
                $billing->update(['status' => 'overdue']);
            }
            return false;
        }

        $baseTotal = (float) $billing->amount + (float) $billing->tax_amount - (float) $billing->discount_amount;
        $newTotal = max(0, round($baseTotal + $penalty, 2));
        $noteLine = 'Late Payment Penalty: +₱' . number_format($penalty, 2) . ' added for delayed payment. ' . self::LATE_FEE_MARKER;

        $billing->update([
            'status' => 'overdue',
            'penalty_amount' => $penalty,
            'penalty_applied_at' => now(),
            'total_amount' => $newTotal,
            'notes' => trim(($billing->notes ? $billing->notes . "\n" : '') . $noteLine),
        ]);

        if ($notifyAdmins) {
            $billing->loadMissing('client');
            AdminNotification::notifyAdmins(
                AdminNotification::TYPE_PAYMENT_OVERDUE,
                'Payment Overdue (Extra Penalty Added)',
                "Client {$billing->client->name} delayed payment on invoice {$billing->invoice_number}. Extra penalty of ₱" . number_format($penalty, 2) . ' was added (Total: ₱' . number_format($newTotal, 2) . ').',
                [
                    'client_id' => $billing->client_id,
                    'billing_id' => $billing->id,
                    'penalty_amount' => $penalty,
                ]
            );
        }

        return true;
    }

    /**
     * Apply overdue penalties across all delayed unpaid invoices for a client (or system-wide when null).
     */
    public function applyLatePenalties(?Client $client = null, bool $notifyAdmins = true): int
    {
        $today = now()->toDateString();

        $query = Billing::with(['client', 'subscriptionRate'])
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->whereDate('due_date', '<', $today)
            ->whereNull('penalty_applied_at');

        if ($client) {
            $query->where('client_id', $client->id);
        }

        $applied = 0;
        foreach ($query->get() as $billing) {
            if ($this->applyLatePenaltyIfDelayed($billing, null, $notifyAdmins)) {
                $applied++;
            }
        }

        return $applied;
    }

    /**
     * Ensure every active month from client's start_date up to current month has a monthly invoice.
     */
    public function syncMonthlyBillsForClient(Client $client, ?int $createdBy = null): int
    {
        if ($client->status !== 'active') {
            return 0;
        }

        $client->loadMissing('subscriptionRate');
        $rate = $client->subscriptionRate;
        if (!$rate instanceof SubscriptionRate || (float) $rate->monthly_fee <= 0) {
            return 0;
        }

        $startBase = $client->start_date
            ? Carbon::parse($client->start_date)
            : Carbon::parse($client->created_at ?? now());

        $startMonth = $startBase->copy()->startOfMonth();
        $floor = now()->startOfMonth()->subMonths(24);
        if ($startMonth->lt($floor)) {
            $startMonth = $floor;
        }

        $endMonth = now()->startOfMonth();
        if ($startMonth->gt($endMonth)) {
            $startMonth = $endMonth->copy();
        }

        $billingDay = max(1, (int) $startBase->day);
        $dueDays = max(1, (int) Setting::getValue('billing_due_days', '15'));
        $created = 0;

        $cursor = $startMonth->copy();
        while ($cursor->lte($endMonth)) {
            $exists = Billing::where('client_id', $client->id)
                ->where('billing_type', 'monthly')
                ->where('status', '!=', 'cancelled')
                ->whereYear('billing_date', $cursor->year)
                ->whereMonth('billing_date', $cursor->month)
                ->exists();

            if (!$exists) {
                $day = min($billingDay, $cursor->daysInMonth);
                $billingDate = Carbon::createFromDate($cursor->year, $cursor->month, $day);
                $dueDate = $billingDate->copy()->addDays($dueDays);

                if ($client->due_date_time && $cursor->year === $startBase->year && $cursor->month === $startBase->month) {
                    $dueDate = Carbon::parse($client->due_date_time);
                }

                $amount = (float) $rate->monthly_fee;
                $isPastDue = $dueDate->copy()->startOfDay()->lt(now()->startOfDay());

                $billing = Billing::create([
                    'client_id' => $client->id,
                    'subscription_rate_id' => $rate->id,
                    'invoice_number' => Billing::generateInvoiceNumber(),
                    'amount' => $amount,
                    'tax_amount' => 0,
                    'discount_amount' => 0,
                    'penalty_amount' => 0,
                    'total_amount' => $amount,
                    'billing_type' => 'monthly',
                    'status' => $isPastDue ? 'overdue' : 'pending',
                    'billing_date' => $billingDate->toDateString(),
                    'due_date' => $dueDate->toDateString(),
                    'notes' => 'Monthly bill for ' . $cursor->format('F Y'),
                    'created_by' => $createdBy,
                ]);

                if ($isPastDue) {
                    $this->applyLatePenaltyIfDelayed($billing, null, false);
                }

                $created++;
            }

            $cursor->addMonth();
        }

        return $created;
    }

    /**
     * Convenience wrapper to sync monthly invoices AND apply delayed payment penalties for a client.
     */
    public function syncMonthlyBillsAndPenalties(Client $client): void
    {
        $this->syncMonthlyBillsForClient($client);
        $this->applyLatePenalties($client);
        $client->load(['subscriptionRate', 'billings.payments', 'billings.creator', 'billings.subscriptionRate']);
    }

    /**
     * Return the next $count upcoming unbilled calendar months eligible for Advance Payment.
     *
     * @return Collection<int, array{year:int,month:int,label:string,billing_date:Carbon,due_date:Carbon,amount:float}>
     */
    public function getNextAdvanceMonths(Client $client, int $count = 1): Collection
    {
        $client->loadMissing('subscriptionRate');
        $amount = (float) ($client->subscriptionRate?->monthly_fee ?? 0);
        if ($amount <= 0) {
            return collect();
        }

        $existingKeys = $client->billings()
            ->where('billing_type', 'monthly')
            ->where('status', '!=', 'cancelled')
            ->get()
            ->map(fn($b) => $b->billing_date->format('Y-m'))
            ->flip();

        $billingDay = $client->start_date ? max(1, (int) Carbon::parse($client->start_date)->day) : 1;
        $dueDays = max(1, (int) Setting::getValue('billing_due_days', '15'));

        $months = collect();
        $cursor = now()->startOfMonth();
        $guard = 0;

        while ($months->count() < $count && $guard < 48) {
            $key = $cursor->format('Y-m');
            if (!$existingKeys->has($key)) {
                $day = min($billingDay, $cursor->daysInMonth);
                $billingDate = Carbon::createFromDate($cursor->year, $cursor->month, $day);
                $months->push([
                    'key' => $key,
                    'year' => (int) $cursor->year,
                    'month' => (int) $cursor->month,
                    'label' => $cursor->format('F Y'),
                    'billing_date' => $billingDate,
                    'due_date' => $billingDate->copy()->addDays($dueDays),
                    'amount' => $amount,
                ]);
            }
            $cursor->addMonth();
            $guard++;
        }

        return $months;
    }

    /**
     * Build a 12-month billing schedule grouped by year (newest year first) for Admin & Client views.
     */
    public function buildYearlySchedule(Client $client): Collection
    {
        $billings = $client->billings
            ->sortBy('billing_date')
            ->values();

        $startMonth = ($client->start_date
            ? Carbon::parse($client->start_date)
            : Carbon::parse($client->created_at ?? now()))->copy()->startOfMonth();

        $currentMonth = now()->startOfMonth();

        $years = collect([(int) now()->year, (int) $startMonth->year]);
        foreach ($billings as $bill) {
            if ($bill->billing_date) {
                $years->push((int) $bill->billing_date->year);
            }
        }

        $years = $years->unique()->sortDesc()->values();

        $monthlyByKey = $billings
            ->where('status', '!=', 'cancelled')
            ->groupBy(fn($b) => $b->billing_date->format('Y-m'));

        $canAdvanceBase = $client->status === 'active'
            && $client->subscriptionRate
            && (float) $client->subscriptionRate->monthly_fee > 0;

        return $years->map(function (int $year) use ($monthlyByKey, $startMonth, $currentMonth, $canAdvanceBase) {
            $months = collect();
            $paidTotal = 0.0;
            $unpaidTotal = 0.0;
            $penaltyTotal = 0.0;
            $paidCount = 0;
            $billedCount = 0;

            for ($m = 1; $m <= 12; $m++) {
                $key = sprintf('%04d-%02d', $year, $m);
                $slotStart = Carbon::createFromDate($year, $m, 1)->startOfMonth();
                $slotEnd = $slotStart->copy()->endOfMonth();
                $monthBills = $monthlyByKey->get($key, collect());

                $primaryBill = $monthBills->sortByDesc('id')->first();
                $hasBill = $monthBills->isNotEmpty();
                $isBeforeStart = $slotEnd->lt($startMonth);
                $isFuture = $slotStart->gt($currentMonth);

                foreach ($monthBills as $b) {
                    $billedCount++;
                    $penaltyTotal += (float) ($b->penalty_amount ?? 0);
                    if ($b->status === 'paid') {
                        $paidTotal += (float) $b->total_amount;
                        $paidCount++;
                    } elseif (in_array($b->status, ['pending', 'overdue', 'partial'], true)) {
                        $unpaidTotal += (float) $b->total_amount;
                    }
                }

                $months->push([
                    'key' => $key,
                    'year' => $year,
                    'month' => $m,
                    'month_name' => $slotStart->format('F'),
                    'month_short' => $slotStart->format('M'),
                    'billings' => $monthBills,
                    'primary' => $primaryBill,
                    'has_bill' => $hasBill,
                    'is_before_start' => $isBeforeStart,
                    'is_current_month' => $slotStart->equalTo($currentMonth),
                    'is_future' => $isFuture,
                    'can_advance_pay' => !$hasBill && !$isBeforeStart && ($isFuture || $slotStart->equalTo($currentMonth)) && $canAdvanceBase,
                ]);
            }

            return [
                'year' => $year,
                'months' => $months,
                'paid_total' => $paidTotal,
                'unpaid_total' => $unpaidTotal,
                'penalty_total' => $penaltyTotal,
                'paid_count' => $paidCount,
                'billed_count' => $billedCount,
            ];
        });
    }
}
