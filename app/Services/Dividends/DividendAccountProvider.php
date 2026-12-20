<?php

namespace App\Services\Dividends;

use App\Models\Account;
use App\Models\Member;
use App\Models\MemberDepositCommitment;
use DomainException;

class DividendAccountProvider
{
    // Returns the account a member's dividend is paid into: the configured one, else their dividend account, else a new one.
    public function forMember(Member $member): Account
    {
        $configured = $member->financeConfig?->dividend_account_id;

        if ($configured) {
            $account = Account::where('id', $configured)->where('is_active', true)->first();

            if ($account) {
                return $account;
            }
        }

        $existing = Account::where('member_id', $member->id)
            ->where('account_type', 'dividend')
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        return $existing ?? $this->create($member);
    }

    // Opens a dividend account for the member with a fresh account number.
    private function create(Member $member): Account
    {
        do {
            $number = '02'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT);
        } while (Account::where('account_number', $number)->exists());

        return Account::create([
            'member_id' => $member->id,
            'account_number' => $number,
            'account_type' => 'dividend',
            'balance' => 0,
            'available_balance' => 0,
            'is_active' => true,
        ]);
    }

    // Returns the deposits account named in the member's active dividend reinvestment agreement.
    public function forReinvestment(Member $member): Account
    {
        $today = now()->toDateString();

        $commitment = MemberDepositCommitment::query()
            ->where('member_id', $member->id)
            ->where('type', 'dividend')
            ->where('dividend_mode', 'reinvest')
            ->where('is_active', true)
            ->where('effective_from', '<=', $today)
            ->where(fn ($query) => $query->whereNull('effective_to')->orWhere('effective_to', '>=', $today))
            ->latest('id')
            ->first();

        $account = $commitment
            ? Account::where('id', $commitment->account_id)
                ->where('member_id', $member->id)
                ->where('account_type', 'share_deposits')
                ->where('is_active', true)
                ->first()
            : null;

        return $account ?? throw new DomainException("Member {$member->membership_id} has no active reinvestment deposit account or agreement.");
    }
}
