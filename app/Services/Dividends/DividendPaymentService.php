<?php

namespace App\Services\Dividends;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\MemberDividend;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Accounts\AccountBalanceService;
use App\Services\Accounts\LedgerService;
use DomainException;
use Illuminate\Support\Facades\DB;

class DividendPaymentService
{
    private const ACCOUNT_ROLES = [
        'share_deposits' => 'member_deposits',
        'share_capital' => 'share_capital',
        'dividend' => 'dividends_payable',
        'loan_outstanding' => 'loans_performing',
    ];

    public function __construct(
        private AccountBalanceService $balances,
        private LedgerService $ledger,
        private DividendAccountProvider $accounts,
    ) {}

    // Pays one member's net dividend into their dividend account, or into a given deposits account, and books the deductions.
    public function pay(MemberDividend $memberDividend, User $by, ?Account $into = null): Transaction
    {
        return DB::transaction(function () use ($memberDividend, $by, $into) {
            $record = MemberDividend::with(['dividend', 'member.financeConfig'])->whereKey($memberDividend->id)->lockForUpdate()->firstOrFail();

            if ($record->dividend->status !== 'approved') {
                throw new DomainException('The dividend must be approved before payments are made.');
            }

            if ($record->status !== 'pending') {
                throw new DomainException('This member dividend is not waiting for payment.');
            }

            if ($into && ((int) $into->member_id !== (int) $record->member_id || $into->account_type !== 'share_deposits')) {
                throw new DomainException("A dividend can only be reinvested into the member's own deposits account.");
            }

            $account = $into ?? $this->accounts->forMember($record->member);
            $figures = $this->figures($record);
            $label = $into ? 'Dividend reinvested for' : 'Dividend for';
            $description = "{$label} {$record->dividend->dividend_year} - {$record->member->membership_id}";

            $transaction = $this->balances->credit($account->id, $figures['net'], [
                'transaction_type' => $into ? 'deposit' : 'dividend_payment',
                'description' => $description,
                'reference_number' => "DIV-{$record->dividend->dividend_year}-{$record->member->membership_id}",
                'payment_method' => 'system_transfer',
                'processed_by' => $by->id,
                'created_by' => $by->id,
                'idempotency_key' => "dividend:{$record->id}:pay",
                'metadata' => $figures + ['mode' => $into ? 'reinvest' : 'payout'],
            ]);

            $entry = $this->postPayment($record, $account, $figures, $description, $by);
            $transaction->update(['journal_entry_id' => $entry->id]);

            $record->update(['status' => 'paid', 'payment_date' => now(), 'transaction_id' => $transaction->id]);

            return $transaction;
        });
    }

    // Takes a paid dividend back out of the member's account and reverses its journal entry.
    public function reversePayment(MemberDividend $memberDividend, string $reason, User $by): void
    {
        DB::transaction(function () use ($memberDividend, $reason, $by) {
            $record = MemberDividend::with(['dividend', 'member', 'transaction'])->whereKey($memberDividend->id)->lockForUpdate()->firstOrFail();

            if ($record->status !== 'paid' || ! $record->transaction) {
                throw new DomainException('This member dividend has not been paid.');
            }

            $payment = $record->transaction;
            $figures = $this->figures($record);

            $this->balances->debit($payment->account_id, $figures['net'], [
                'transaction_type' => 'dividend_reversal',
                'description' => "Dividend reversal for {$record->dividend->dividend_year} - {$reason}",
                'reference_number' => "DIV-REV-{$record->dividend->dividend_year}-{$record->member->membership_id}",
                'payment_method' => 'system_transfer',
                'processed_by' => $by->id,
                'created_by' => $by->id,
                'idempotency_key' => "dividend:{$record->id}:reverse",
                'metadata' => ['reason' => $reason],
            ]);

            $this->ledger->reverse(JournalEntry::findOrFail($payment->journal_entry_id), $reason, $by->id, "dividend:{$record->id}:reversal");

            $record->update(['status' => 'pending', 'payment_date' => null, 'transaction_id' => null]);
        });
    }

    // Reads the gross, deductions and net from the member's saved breakdown.
    private function figures(MemberDividend $record): array
    {
        $meta = $record->metadata ?? [];

        if (! isset($meta['gross'])) {
            throw new DomainException('This member dividend has no saved breakdown. Calculate the dividend again.');
        }

        $net = round((float) $record->dividend_amount, 2);
        $fee = round((float) ($meta['processing_fee'] ?? 0), 2);
        $excise = round((float) ($meta['excise_duty'] ?? 0), 2);
        $gross = round((float) $meta['gross'], 2);

        return [
            'gross' => $gross,
            'tax' => round($gross - $net - $fee - $excise, 2),
            'processing_fee' => $fee,
            'excise_duty' => $excise,
            'net' => $net,
        ];
    }

    // Posts Dr dividends payable (gross) against Cr the receiving account (net), tax payable, fee income and excise payable.
    private function postPayment(MemberDividend $record, Account $account, array $figures, string $description, User $by): JournalEntry
    {
        $lines = [
            ['account' => 'dividends_payable', 'type' => 'debit', 'amount' => $figures['gross'], 'description' => $description],
            ['account' => self::ACCOUNT_ROLES[$account->account_type] ?? 'dividends_payable', 'type' => 'credit', 'amount' => $figures['net'], 'description' => $description],
        ];

        foreach (['tax' => 'withholding_tax_payable', 'processing_fee' => 'dividend_fee_income', 'excise_duty' => 'excise_duty_payable'] as $part => $role) {
            if ($figures[$part] > 0) {
                $lines[] = ['account' => $role, 'type' => 'credit', 'amount' => $figures[$part], 'description' => $description];
            }
        }

        return $this->ledger->post($lines, $description, $record, "dividend:{$record->id}:payment", $by->id);
    }
}
