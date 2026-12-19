<?php

namespace App\Services\Accounts;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AccountBalanceService
{
    private const DIRECTION = [
        'deposit'                    => 'credit',
        'share_capital_contribution' => 'credit',
        'loan_disbursement'          => 'credit',
        'withdrawal'                 => 'debit',
        'loan_repayment'             => 'debit',
        'share_sale'                 => 'debit'
    ];

    private const LOAN_PAYMENT_TYPES = ['loan_repayment', 'loan_disbursement'];


    private const LEDGER_ROLE = [
        'share_deposits'   => 'member_deposits',
        'share_capital'    => 'share_capital',
        'dividend'         => 'dividends_payable',
        'loan_outstanding' => 'loans_performing',
    ];

    public function __construct(private LedgerService $ledger) {}


    public function credit(int $accountId, float|int|string $amount, array $attrs = []): Transaction
    {
        return $this->apply('credit', $accountId, $amount, $attrs);
    }

    public function debit(int $accountId, float|int|string $amount, array $attrs = []): Transaction
    {
        return $this->apply('debit', $accountId, $amount, $attrs);
    }


    public function settlePending(Transaction $pending, User $approver): Transaction
    {
        return DB::transaction(function () use ($pending, $approver) {
            $tx = Transaction::whereKey($pending->id)->lockForUpdate()->firstOrFail();

            if ($tx->status !== 'pending') {
                throw new DomainException('Only pending transactions can be approved.');
            }

            $this->assertMakerChecker($tx, $approver);

            $direction = self::DIRECTION[$tx->transaction_type] ?? null;
            if (!$direction) {
                throw new DomainException("Transactions of type '{$tx->transaction_type}' cannot be approved here.");
            }

            $account = Account::whereKey($tx->account_id)->lockForUpdate()->firstOrFail();
            [$before, $after] = $this->move($direction, $account, $this->toCents($tx->amount));

            $tx->update([
                'status'         => 'completed',
                'balance_before' => $before / 100,
                'balance_after'  => $after / 100,
                'approved_by'    => $approver->id,
                'approved_at'    => now(),
                'processed_by'   => $approver->id,
                'processed_at'   => now(),
            ]);

            $entryId = $this->postLedger($tx, $account, $direction, $approver->id);
            if ($entryId) {
                $tx->update(['journal_entry_id' => $entryId]);
            }

            return $tx->refresh();
        });
    }


    // Reverses a completed transaction with an opposite posting and reverses its journal entry; loan payments only through the loan reversal service.
    public function reverse(Transaction $original, string $reason, User $user, bool $viaLoanReversal = false): Transaction
    {
        return DB::transaction(function () use ($original, $reason, $user, $viaLoanReversal) {
            $orig = Transaction::whereKey($original->id)->lockForUpdate()->firstOrFail();

            if ($orig->status !== 'completed') {
                throw new DomainException('Only completed transactions can be reversed.');
            }

            if ($orig->reversal_of_id) {
                throw new DomainException('A reversal cannot itself be reversed.');
            }

            if (! $viaLoanReversal && in_array($orig->transaction_type, self::LOAN_PAYMENT_TYPES, true)) {
                throw new DomainException('Loan payments cannot be reversed here: the loan balances, schedule and ledger would not follow. They need a loan repayment reversal.');
            }

            $this->assertReversalAllowed($orig, $user);

            $originalDirection = self::DIRECTION[$orig->transaction_type] ?? null;

            if (! $originalDirection) {
                throw new DomainException("Transactions of type '{$orig->transaction_type}' cannot be reversed here yet.");
            }

            $direction = $originalDirection === 'credit' ? 'debit' : 'credit';

            $reversal = $this->apply($direction, $orig->account_id, $orig->amount, [
                'transaction_type' => 'reversal',
                'description'      => 'Reversal of ' . $orig->transaction_id,
                'payment_method'   => $orig->payment_method,
                'reference_number' => $orig->transaction_id,
                'processed_by'     => $user->id,
                'created_by'       => $user->id,
                'approved_by'      => $user->id,
                'reversal_of_id'   => $orig->id,
                'idempotency_key'  => "tx:{$orig->id}:reverse",
                'metadata'         => [
                    'original_transaction_id' => $orig->id,
                    'reversal_reason'         => $reason,
                    'reversed_by'             => $user->id,
                    'reversed_at'             => now()->toDateTimeString(),
                ],
            ]);

            if ($orig->journal_entry_id) {
                $entry = $this->ledger->reverse(
                    JournalEntry::findOrFail($orig->journal_entry_id),
                    $reason,
                    $user->id,
                    "tx:{$orig->id}:ledger-reverse",
                );

                $reversal->update(['journal_entry_id' => $entry->id]);
            }

            $orig->update([
                'status'   => 'reversed',
                'metadata' => array_merge($orig->metadata ?? [], ['reversal_transaction_id' => $reversal->id]),
            ]);

            return $reversal;
        });
    }


    private function apply(string $direction, int $accountId, float|int|string $amount, array $attrs): Transaction
    {
        $cents = $this->toCents($amount);

        if ($cents <= 0) {
            throw new DomainException('Amount must be greater than zero');
        }

        return DB::transaction(function () use ($direction, $accountId, $cents, $attrs) {
            $account = Account::whereKey($accountId)->lockForUpdate()->firstOrFail();

            if (!empty($attrs['idempotency_key'])) {
                $existing = Transaction::where('idempotency_key', $attrs['idempotency_key'])->first();
                if ($existing) {
                    return $existing;
                }
            }

            [$before, $after] = $this->move($direction, $account, $cents);

            $postedAt = isset($attrs['posted_at']) ? Carbon::parse($attrs['posted_at']) : now();

            $transaction = Transaction::create([
                'transaction_id'    => $this->newTransactionId(),
                'account_id'        => $account->id,
                'member_id'         => $account->member_id,
                'transaction_type'  => $attrs['transaction_type'] ?? ($direction === 'credit' ? 'deposit' : 'withdrawal'),
                'amount'            => $cents / 100,
                'balance_before'    => $before / 100,
                'balance_after'     => $after / 100,
                'description'       => $attrs['description'] ?? ucfirst($direction),
                'reference_number'  => $attrs['reference_number'] ?? null,
                'payment_method'    => $attrs['payment_method'] ?? null,
                'payment_reference' => $attrs['payment_reference'] ?? null,
                'status'            => 'completed',
                'processed_by'      => $attrs['processed_by'] ?? Auth::id(),
                'processed_at'      => $postedAt,
                'created_by'        => $attrs['created_by'] ?? Auth::id(),
                'approved_by'       => $attrs['approved_by'] ?? null,
                'approved_at'       => isset($attrs['approved_by']) ? now() : null,
                'idempotency_key'   => $attrs['idempotency_key'] ?? null,
                'reversal_of_id'    => $attrs['reversal_of_id'] ?? null,
                'metadata'          => $attrs['metadata'] ?? null,
            ]);

            if (isset($attrs['posted_at'])) {
                $transaction->forceFill(['created_at' => $postedAt])->saveQuietly();
            }

            return $transaction;
        });
    }


    private function move(string $direction, Account $account, int $cents): array
    {
        if (!$account->is_active) {
            throw new DomainException('This account is not active.');
        }

        $isLoanAccount = $account->account_type === 'loan_outstanding';
        $before    = $this->toCents($account->balance);
        $available = $this->toCents($account->available_balance);
        $delta     = $direction === 'credit' ? $cents : -$cents;

        if ($direction === 'debit') {
            $spendable = $isLoanAccount ? $before : $available;

            if ($cents > $spendable) {
                throw new DomainException(
                    $isLoanAccount
                        ? 'Amount exceeds the outstanding loan balance.'
                        : 'Insufficient available balance.'
                );
            }
        }

        $after = $before + $delta;

        $account->balance = $after / 100;
        if (!$isLoanAccount) {
            $account->available_balance = ($available + $delta) / 100;
        }
        $account->last_transaction_at = now();
        $account->save();

        return [$before, $after];
    }

    // Stops the person who made a transaction from approving it when maker-checker is on.
    private function assertMakerChecker(Transaction $tx, User $approver): void
    {
        if (!config('sepu.maker_checker')) {
            return;
        }

        $maker = $tx->created_by ?? $tx->processed_by;

        if ($maker && (int) $maker === (int) $approver->id) {
            throw new DomainException('You cannot approve a transaction you created. Another authorised user must approve it.');
        }
    }

    // Stops a user reversing a transaction they created, processed or approved when maker-checker is on.
    private function assertReversalAllowed(Transaction $original, User $user): void
    {
        if (!config('sepu.maker_checker')) {
            return;
        }

        $involved = array_filter([$original->created_by, $original->processed_by, $original->approved_by]);

        if (in_array($user->id, array_map('intval', $involved), true)) {
            throw new DomainException('You cannot reverse a transaction you were involved in. Another authorised user must do this.');
        }
    }

    //Posts the journal entry for a transaction created through credit or debit once
    public function postLedgerFor(Transaction $transaction, ?int $userId =  null): ?int
    {
        if ($transaction->journal_entry_id) {
            return (int) $transaction->journal_entry_id;
        }

        $direction = self::DIRECTION[$transaction->transaction_type] ?? null;

        if (!$direction) {
            return null;
        }

        $account =  Account::findOrFail($transaction->account_id);
        $entryId = $this->postLedger($transaction, $account, $direction, $userId);

        if ($entryId) {
            $transaction->update(['journal_entry_id' => $entryId]);
        }

        return $entryId;
    }

    private function postLedger(Transaction $tx, Account $account, string $direction, ?int $userId): ?int
    {
        $role = self::LEDGER_ROLE[$account->account_type] ?? null;

        if (!$role || !in_array($tx->transaction_type, ['deposit', 'share_capital_contribution', 'withdrawal', 'share_sale'], true)) {
            throw new DomainException("No ledger rule for a {$tx->transaction_type} on a {$account->account_type} account, so it was not posted.");
        }

        $method = $tx->payment_method ?: 'cash';
        $cashByMethod = config('sepu_ledger.cash_by_method');

        if (empty($cashByMethod[$method])) {
            throw new DomainException("Payment method '{$method}' has no ledger cash account configured.");
        }

        $cash = $cashByMethod[$method];
        $desc = "{$tx->description} ({$tx->transaction_id})";

        $lines = $direction === 'credit'
            ? [
                ['account' => $cash, 'type' => 'debit',  'amount' => $tx->amount, 'description' => $desc],
                ['account' => $role, 'type' => 'credit', 'amount' => $tx->amount, 'description' => $desc],
            ]
            : [
                ['account' => $role, 'type' => 'debit',  'amount' => $tx->amount, 'description' => $desc],
                ['account' => $cash, 'type' => 'credit', 'amount' => $tx->amount, 'description' => $desc],
            ];

        return $this->ledger->post($lines, $desc, $tx, "tx:{$tx->id}:post", $userId)->id;
    }

    private function toCents(float|int|string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function newTransactionId(): string
    {
        do {
            $id = 'TXN' . date('Ymd') . strtoupper(Str::random(6));
        } while (Transaction::where('transaction_id', $id)->exists());

        return $id;
    }


    public function hold(int $accountId, float|int|string $amount): void
    {
        $cents = $this->toCents($amount);

        if ($cents <= 0) {
            throw new DomainException('Amount to lock must be greater than zero.');
        }

        DB::transaction(function () use ($accountId, $cents) {
            $account = Account::whereKey($accountId)->lockForUpdate()->firstOrFail();

            if (!$account->is_active) {
                throw new DomainException('This account is not active.');
            }

            $available = $this->toCents($account->available_balance);

            if ($cents > $available) {
                throw new DomainException(
                    'Not enough available deposits: KES ' . number_format($available / 100, 2) .
                        ' is available, KES ' . number_format($cents / 100, 2) . ' is needed.'
                );
            }

            $account->available_balance = ($available - $cents) / 100;
            $account->save();
        });
    }

    public function releaseHold(int $accountId, float|int|string $amount): void
    {
        $cents = $this->toCents($amount);

        DB::transaction(function () use ($accountId, $cents) {
            $account = Account::whereKey($accountId)->lockForUpdate()->firstOrFail();

            $balance   = $this->toCents($account->balance);
            $available = $this->toCents($account->available_balance);

            $account->available_balance = min($balance, $available + $cents) / 100;
            $account->save();
        });
    }


    public function requestPending(int $accountId, string $type, float|int|string $amount, array $attrs, User $by): Transaction
    {
        $direction = self::DIRECTION[$type] ?? null;

        if (!$direction) {
            throw new DomainException("Transactions of type '{$type}' cannot be requested here.");
        }

        $cents = $this->toCents($amount);

        if ($cents <= 0) {
            throw new DomainException('Amount must be greater than zero.');
        }

        $account = Account::findOrFail($accountId);

        if (!$account->is_active) {
            throw new DomainException('This account is not active.');
        }

        if ($direction === 'debit' && $cents > $this->toCents($account->available_balance)) {
            throw new DomainException(
                'Insufficient available balance. KES ' . number_format($account->available_balance, 2) .
                    ' can be withdrawn (amounts locked as loan guarantees cannot be withdrawn).'
            );
        }

        return Transaction::create([
            'transaction_id'    => $this->newTransactionId(),
            'account_id'        => $account->id,
            'member_id'         => $account->member_id,
            'transaction_type'  => $type,
            'amount'            => $cents / 100,
            'balance_before'    => $account->balance,
            'balance_after'     => $account->balance,
            'description'       => $attrs['description'] ?? ucfirst($type),
            'payment_method'    => $attrs['payment_method'] ?? null,
            'payment_reference' => $attrs['payment_reference'] ?? null,
            'status'            => 'pending',
            'created_by'        => $by->id,
        ]);
    }
}
