<?php

namespace App\Services\Accounts;

use App\Models\Account;
use App\Models\GuaranteeLock;
use App\Models\Member;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use DomainException;
use Illuminate\Support\Facades\DB;

class AccountStatusService
{
    public function __construct(private AuditRecorder $audit) {}

    // Stops an account from taking part in transactions after checking that nothing depends on it.
    public function deactivate(Account $account, User $by, string $reason): Account
    {
        return DB::transaction(function () use ($account, $by, $reason) {
            $account = Account::whereKey($account->id)->lockForUpdate()->firstOrFail();

            if (! $account->is_active) {
                throw new DomainException('The account is already inactive.');
            }

            $this->assertNothingDependsOn($account);

            $account->update(['is_active' => false]);
            $this->audit->record('account.deactivated', $account, $by, ['is_active' => true], ['is_active' => false, 'reason' => $reason]);

            return $account;
        });
    }

    // Reopens an inactive account for a member who is still active.
    public function activate(Account $account, User $by): Account
    {
        return DB::transaction(function () use ($account, $by) {
            $account = Account::whereKey($account->id)->lockForUpdate()->firstOrFail();

            if ($account->is_active) {
                throw new DomainException('The account is already active.');
            }

            if (Member::whereKey($account->member_id)->value('membership_status') !== 'active') {
                throw new DomainException('The account belongs to a member who is not active.');
            }

            $account->update(['is_active' => true]);
            $this->audit->record('account.activated', $account, $by, ['is_active' => false], ['is_active' => true]);

            return $account;
        });
    }

    // Throws when pending transactions, guarantee locks or an outstanding loan balance rely on the account.
    private function assertNothingDependsOn(Account $account): void
    {
        if (Transaction::where('account_id', $account->id)->where('status', 'pending')->exists()) {
            throw new DomainException('The account has pending transactions. Approve or reject them first.');
        }

        if (GuaranteeLock::where('account_id', $account->id)->where('status', 'active')->exists()) {
            throw new DomainException('Deposits on this account are locked as loan guarantees.');
        }

        if ($account->account_type === 'loan_outstanding' && (float) $account->balance > 0) {
            throw new DomainException('The account carries an outstanding loan balance.');
        }
    }
}
