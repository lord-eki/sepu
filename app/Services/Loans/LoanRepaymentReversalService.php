<?php

namespace App\Services\Loans;

use App\Models\JournalEntry;
use App\Models\Loan;
use App\Models\LoanPaymentAllocation;
use App\Models\LoanRepayment;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Accounts\AccountBalanceService;
use App\Services\Accounts\LedgerService;
use App\Services\Audit\AuditRecorder;
use Carbon\Carbon;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LoanRepaymentReversalService
{
    private const REVERSIBLE_STATUSES = ['active', 'defaulted', 'completed'];

    public function __construct(
        private AccountBalanceService $balances,
        private LedgerService $ledger,
        private GuaranteeService $guarantees,
        private AuditRecorder $audit,
    ) {}

    // Reverses the most recent repayment on a loan: money, journal entry, instalments, balances, status and guarantor locks.
    public function reverseLatest(Loan $loan, string $reason, User $by): array
    {
        return DB::transaction(function () use ($loan, $reason, $by) {
            $loan = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();

            $this->assertReversible($loan);

            $allocations = $this->latestPayment($loan);
            $entry = JournalEntry::whereKey($allocations->first()->journal_entry_id)->lockForUpdate()->firstOrFail();

            $this->assertNotInvolved($entry, $by);

            $totals = $this->totals($allocations);

            $this->reverseMoney($entry, $reason, $by);
            $this->restoreInstalments($allocations, $by);
            $reopened = $this->restoreLoan($loan, $totals);

            $this->audit->record('loan_repayment_reversed', $loan, $by, [], [
                'journal_entry_id' => $entry->id,
                'amount' => $totals['amount'],
                'reason' => $reason,
                'reopened' => $reopened,
            ]);

            return ['amount' => $totals['amount'], 'reopened' => $reopened];
        });
    }

    // Stops reversals on loans that are written off, not running yet, or were settled by a top-up.
    private function assertReversible(Loan $loan): void
    {
        if (! in_array($loan->status, self::REVERSIBLE_STATUSES, true)) {
            throw new DomainException("A repayment cannot be reversed on a loan with status '{$loan->status}'.");
        }

        $settledByTopUp = Loan::where('parent_loan_id', $loan->id)
            ->whereIn('status', ['active', 'completed', 'defaulted'])
            ->exists();

        if ($settledByTopUp) {
            throw new DomainException('This loan was settled by a top-up, so its repayments can no longer be reversed.');
        }
    }

    // Finds the allocations of the newest repayment that has not been reversed.
    private function latestPayment(Loan $loan): Collection
    {
        $latest = LoanPaymentAllocation::where('loan_id', $loan->id)->whereNull('reversed_at')->max('journal_entry_id');

        if (! $latest) {
            throw new DomainException('This loan has no repayment that can be reversed. Payments recorded before allocations were tracked must be corrected by an accountant.');
        }

        return LoanPaymentAllocation::where('loan_id', $loan->id)
            ->where('journal_entry_id', $latest)
            ->whereNull('reversed_at')
            ->lockForUpdate()
            ->get();
    }

    // Keeps the person who recorded the repayment from reversing it when maker-checker is on.
    private function assertNotInvolved(JournalEntry $entry, User $by): void
    {
        if (config('sepu.maker_checker') && (int) $entry->created_by === (int) $by->id) {
            throw new DomainException('You recorded this repayment, so another admin must reverse it.');
        }
    }

    // Adds up the amount and its principal, interest and penalty parts.
    private function totals(Collection $allocations): array
    {
        return [
            'amount' => round((float) $allocations->sum('amount'), 2),
            'principal' => round((float) $allocations->sum('principal_amount'), 2),
            'interest' => round((float) $allocations->sum('interest_amount'), 2),
            'penalty' => round((float) $allocations->sum('penalty_amount'), 2),
        ];
    }

    // Reverses the deposits and loan-account movements and the journal entry of the payment.
    private function reverseMoney(JournalEntry $entry, string $reason, User $by): void
    {
        $base = Str::beforeLast($entry->idempotency_key, ':ledger');

        $transactions = Transaction::whereIn('idempotency_key', [$base, "{$base}:principal"])
            ->where('status', 'completed')
            ->get();

        $linked = $transactions->contains(fn (Transaction $t) => (int) $t->journal_entry_id === (int) $entry->id);

        foreach ($transactions as $transaction) {
            $this->balances->reverse($transaction, $reason, $by, true);
        }

        if (! $linked) {
            $this->ledger->reverse($entry, $reason, $by->id, "{$base}:ledger-reverse");
        }
    }

    // Takes the payment back off each instalment it paid and marks the allocation reversed.
    private function restoreInstalments(Collection $allocations, User $by): void
    {
        foreach ($allocations as $allocation) {
            $instalment = LoanRepayment::whereKey($allocation->loan_repayment_id)->lockForUpdate()->firstOrFail();

            $paid = max(0.0, round((float) $instalment->paid_amount - (float) $allocation->amount, 2));
            $unpaid = $paid <= 0.004;

            $instalment->update([
                'paid_amount' => $paid,
                'outstanding_amount' => round((float) $instalment->outstanding_amount + (float) $allocation->amount, 2),
                'status' => $unpaid ? (Carbon::parse($instalment->due_date)->lt(today()) ? 'overdue' : 'pending') : 'partial',
                'payment_date' => $unpaid ? null : $instalment->payment_date,
                'transaction_id' => null,
            ]);

            $allocation->update(['reversed_at' => now(), 'reversed_by' => $by->id]);
        }
    }

    // Puts the loan balances back and re-opens a completed loan, locking its guarantors' deposits again.
    private function restoreLoan(Loan $loan, array $totals): bool
    {
        $loan->update([
            'outstanding_balance' => round((float) $loan->outstanding_balance + $totals['amount'], 2),
            'principal_balance' => round((float) $loan->principal_balance + $totals['principal'], 2),
            'interest_balance' => round((float) $loan->interest_balance + $totals['interest'], 2),
            'penalty_balance' => round((float) $loan->penalty_balance + $totals['penalty'], 2),
        ]);

        if ($loan->status !== 'completed') {
            return false;
        }

        $loan->update(['status' => 'active']);
        $this->guarantees->reinstateForLoan($loan);

        return true;
    }

    // Describes the repayment that would be reversed next, or null when nothing can be reversed.
    public function preview(Loan $loan): ?array
    {
        try {
            $this->assertReversible($loan);
        } catch (DomainException) {
            return null;
        }

        $latest = LoanPaymentAllocation::where('loan_id', $loan->id)->whereNull('reversed_at')->max('journal_entry_id');

        if (! $latest) {
            return null;
        }

        $allocations = LoanPaymentAllocation::where('loan_id', $loan->id)
            ->where('journal_entry_id', $latest)
            ->whereNull('reversed_at')
            ->get();

        return [
            'amount' => round((float) $allocations->sum('amount'), 2),
            'paid_on' => $allocations->first()->created_at->toDateString(),
            'instalments' => $allocations->count(),
            'reopens' => $loan->status === 'completed',
        ];
    }
}
