<?php

namespace App\Services\Loans;

use App\Models\Loan;
use App\Models\LoanRepayment;
use App\Services\Audit\AuditRecorder;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class OverdueLoanService
{
    private const PENALTY_PERIOD_DAYS = 30;

    public function __construct(private AuditRecorder $audit) {}

    // Marks unpaid instalments overdue, accrues penalties, updates arrears and defaults, and returns the reminders that are due.
    public function run(CarbonInterface $asOf): array
    {
        $today = Carbon::instance($asOf)->startOfDay();

        $loanIds = LoanRepayment::whereIn('status', ['pending', 'overdue', 'partial'])
            ->where('due_date', '<', $today->toDateString())
            ->distinct()
            ->pluck('loan_id');

        $summary = ['loans' => 0, 'penalty_added' => 0.0, 'defaulted' => 0, 'recovered' => 0, 'reminders' => []];

        foreach ($loanIds as $loanId) {
            $result = DB::transaction(fn () => $this->processLoan((int) $loanId, $today));

            if (! $result) {
                continue;
            }

            $summary['loans']++;
            $summary['penalty_added'] = round($summary['penalty_added'] + $result['penalty'], 2);
            $summary['defaulted'] += $result['defaulted'] ? 1 : 0;

            if ($result['reminder']) {
                $summary['reminders'][] = $result['reminder'];
            }
        }

        $summary['recovered'] = $this->clearRecoveredLoans($loanIds->all());

        return $summary;
    }

    // Updates one running loan's overdue instalments, penalties, arrears and default status.
    private function processLoan(int $loanId, Carbon $today): ?array
    {
        $loan = Loan::with(['loanProduct', 'member'])->whereKey($loanId)->lockForUpdate()->first();

        if (! $loan || ! in_array($loan->status, Loan::RUNNING_STATUSES, true)) {
            return null;
        }

        $instalments = LoanRepayment::where('loan_id', $loan->id)
            ->whereIn('status', ['pending', 'overdue', 'partial'])
            ->where('due_date', '<', $today->toDateString())
            ->orderBy('due_date')
            ->lockForUpdate()
            ->get();

        $penalty = 0.0;
        $oldest = 0;
        $overdueAmount = 0.0;

        foreach ($instalments as $instalment) {
            $late = (int) Carbon::parse($instalment->due_date)->startOfDay()->diffInDays($today, false);
            $penalty += $this->accrue($instalment, $loan, $late);
            $oldest = max($oldest, $late);
            $overdueAmount += (float) $instalment->outstanding_amount;
        }

        $penalty = round($penalty, 2);

        $loan->update([
            'days_in_arrears' => $oldest,
            'penalty_balance' => round((float) $loan->penalty_balance + $penalty, 2),
            'outstanding_balance' => round((float) $loan->outstanding_balance + $penalty, 2),
        ]);

        return [
            'penalty' => $penalty,
            'defaulted' => $this->defaultIfDue($loan, $oldest),
            'reminder' => $this->reminder($loan, $oldest, $overdueAmount),
        ];
    }

    // Flags the instalment overdue and raises its penalty to what is owed today, never lowering it, returning the amount added.
    private function accrue(LoanRepayment $instalment, Loan $loan, int $late): float
    {
        $added = $this->penaltyToAdd($instalment, $loan, $late);

        $instalment->update([
            'status' => $instalment->status === 'pending' ? 'overdue' : $instalment->status,
            'days_late' => $late,
            'penalty_amount' => round((float) $instalment->penalty_amount + $added, 2),
            'outstanding_amount' => round((float) $instalment->outstanding_amount + $added, 2),
        ]);

        return $added;
    }

    // Works out how much more penalty the instalment owes: the product rate on its unpaid amount for each 30 days late after the grace period.
    private function penaltyToAdd(LoanRepayment $instalment, Loan $loan, int $late): float
    {
        $rate = (float) ($loan->loanProduct->penalty_rate ?? 0);
        $lateAfterGrace = $late - (int) ($loan->loanProduct->grace_period_days ?? 0);

        if ($rate <= 0 || $lateAfterGrace <= 0) {
            return 0.0;
        }

        $periods = 1 + intdiv($lateAfterGrace - 1, self::PENALTY_PERIOD_DAYS);
        $penaltyUnpaid = max(0, (float) $instalment->penalty_amount - (float) $instalment->paid_amount);
        $base = max(0, (float) $instalment->outstanding_amount - $penaltyUnpaid);
        $target = round($base * $rate / 100 * $periods, 2);

        return round(max(0, $target - (float) $instalment->penalty_amount), 2);
    }

    // Moves an active loan to defaulted once it has been in arrears for the configured number of days.
    private function defaultIfDue(Loan $loan, int $daysInArrears): bool
    {
        if ($loan->status !== 'active' || $daysInArrears < (int) config('sepu.default_after_days', 90)) {
            return false;
        }

        $loan->transitionTo('defaulted');
        $this->audit->record('loan.defaulted', $loan, null, ['status' => 'active'], ['status' => 'defaulted', 'days_in_arrears' => $daysInArrears]);

        return true;
    }

    // Returns the reminder to send when the loan is a whole number of weeks late.
    private function reminder(Loan $loan, int $daysInArrears, float $overdueAmount): ?array
    {
        if ($daysInArrears === 0 || $daysInArrears % 7 !== 0 || ! $loan->member?->user_id) {
            return null;
        }

        return [
            'user_id' => $loan->member->user_id,
            'loan_number' => $loan->loan_number,
            'days_late' => $daysInArrears,
            'amount' => round($overdueAmount, 2),
        ];
    }

    // Clears the arrears of running loans with nothing overdue any more, and returns defaulted loans to active.
    private function clearRecoveredLoans(array $loansWithOverdue): int
    {
        $recovered = 0;

        $loans = Loan::whereIn('status', Loan::RUNNING_STATUSES)
            ->where('days_in_arrears', '>', 0)
            ->whereNotIn('id', $loansWithOverdue)
            ->get();

        foreach ($loans as $loan) {
            if ($loan->status === 'defaulted') {
                $loan->transitionTo('active', ['days_in_arrears' => 0]);
                $this->audit->record('loan.recovered', $loan, null, ['status' => 'defaulted'], ['status' => 'active']);
                $recovered++;
            } else {
                $loan->update(['days_in_arrears' => 0]);
            }
        }

        return $recovered;
    }
}
