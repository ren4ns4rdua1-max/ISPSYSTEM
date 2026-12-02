<?php

namespace App\Console\Commands;

use App\Models\Billing;
use App\Services\MonthlyBillingScheduleService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class ApplyLateFeesAndMarkOverdue extends Command
{
    protected $signature = 'billing:apply-late-fees-overdue {--dry-run : Do not update anything}';

    protected $description = 'Daily job: mark unpaid billings as overdue and apply late fee once when delayed past due date.';

    public function handle(MonthlyBillingScheduleService $scheduleService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $today = now()->toDateString();

        $billings = Billing::query()
            ->with(['client', 'subscriptionRate'])
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->whereDate('due_date', '<', $today)
            ->get();

        $markedOverdue = 0;
        $lateFeesApplied = 0;
        $skippedLateFee = 0;

        foreach ($billings as $billing) {
            try {
                $alreadyApplied = $billing->penalty_applied_at !== null
                    || (float) $billing->penalty_amount > 0
                    || str_contains((string) $billing->notes, MonthlyBillingScheduleService::LATE_FEE_MARKER);

                if ($dryRun) {
                    if ($alreadyApplied) {
                        $skippedLateFee++;
                    }
                    continue;
                }

                $wasNotOverdue = $billing->status !== 'overdue';
                if ($scheduleService->applyLatePenaltyIfDelayed($billing)) {
                    $lateFeesApplied++;
                    $markedOverdue++;
                } elseif ($wasNotOverdue && $billing->fresh()->status === 'overdue') {
                    $markedOverdue++;
                    $skippedLateFee++;
                } else {
                    $skippedLateFee++;
                }
            } catch (Throwable $e) {
                Log::error('ApplyLateFeesAndMarkOverdue failed: ' . $e->getMessage(), ['exception' => $e]);
                $this->error('Failed billing id=' . ($billing->id ?? 'unknown') . ': ' . $e->getMessage());
            }
        }

        $this->info("Overdue marking complete. Marked: {$markedOverdue}, LateFeeApplied: {$lateFeesApplied}, SkippedLateFee: {$skippedLateFee}, Dry-run: {$dryRun}");

        return Command::SUCCESS;
    }
}

