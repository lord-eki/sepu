<?php

namespace App\Services\Loans;

use App\Models\Account;
use App\Models\GuaranteeLock;
use App\Models\Loan;
use App\Models\LoanGuarantor;
use App\Models\LoanProduct;
use App\Models\Member;
use App\Services\Accounts\AccountBalanceService;
use DomainException;
use Illuminate\Support\Facades\DB;

class GuaranteeService
{
    private const CHANGEABLE = ['pending_guarantor_approval', 'pending'];

    public function __construct(private AccountBalanceService $balances) {}

    /** Guarantor accepts: lock their deposits, mark accepted, move the loan on if fully covered. */
    public function accept(Loan $loan, Member $guarantorMember): LoanGuarantor
    {
        return DB::transaction(function () use ($loan, $guarantorMember) {
            $loan = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if ($loan->status !== 'pending_guarantor_approval') {
                throw new DomainException('This loan is no longer waiting for guarantor responses.');
            }

            $g = LoanGuarantor::where('loan_id', $loan->id)
                ->where('guarantor_member_id', $guarantorMember->id)
                ->lockForUpdate()
                ->first();

            if (!$g) {
                throw new DomainException('You are not a guarantor for this loan.');
            }
            if ($g->status !== 'pending') {
                throw new DomainException('You have already responded to this request.');
            }

            $account = $this->depositsAccount($guarantorMember->id);
            if (!$account) {
                throw new DomainException('You have no active deposits account to guarantee with.');
            }

            $carried = $this->carryableFrom($loan->parent_loan_id, $loan->loanProduct, $guarantorMember->id, (float) $g->guaranteed_amount);
            $held    = round((float) $g->guaranteed_amount - $carried, 2);

            if ($held > 0) {
                $this->balances->hold($account->id, $held);
            }

            GuaranteeLock::create([
                'loan_id'             => $loan->id,
                'loan_guarantor_id'   => $g->id,
                'guarantor_member_id' => $guarantorMember->id,
                'account_id'          => $account->id,
                'amount'              => $g->guaranteed_amount,
                'carried_amount'      => $carried,
                'status'              => 'active',
            ]);

            $g->update(['status' => 'accepted', 'response_date' => now()]);

            $this->syncLoanStatus($loan);

            return $g->refresh();
        });
    }

    /** Guarantor declines. The loan keeps waiting; the applicant must add a replacement. */
    public function reject(Loan $loan, Member $guarantorMember, ?string $comments = null): LoanGuarantor
    {
        return DB::transaction(function () use ($loan, $guarantorMember, $comments) {
            $loan = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if ($loan->status !== 'pending_guarantor_approval') {
                throw new DomainException('This loan is no longer waiting for guarantor responses.');
            }

            $g = LoanGuarantor::where('loan_id', $loan->id)
                ->where('guarantor_member_id', $guarantorMember->id)
                ->lockForUpdate()
                ->first();

            if (!$g) {
                throw new DomainException('You are not a guarantor for this loan.');
            }
            if ($g->status !== 'pending') {
                throw new DomainException('You have already responded to this request.');
            }

            $g->update(['status' => 'rejected', 'response_date' => now(), 'comments' => $comments]);

            return $g->refresh();
        });
    }

    /** Add (or re-request) a guarantor before the loan is approved. */
    public function add(Loan $loan, int $memberId, float $amount): LoanGuarantor
    {
        return DB::transaction(function () use ($loan, $memberId, $amount) {
            $loan = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if (!in_array($loan->status, self::CHANGEABLE, true)) {
                throw new DomainException('Guarantors can only be changed before the loan is approved.');
            }
            if ($memberId === (int) $loan->member_id) {
                throw new DomainException('The applicant cannot be their own guarantor.');
            }
            if ($amount <= 0) {
                throw new DomainException('Guaranteed amount must be greater than zero.');
            }

            $member = Member::where('membership_status', 'active')->find($memberId);
            if (!$member) {
                throw new DomainException('The guarantor must be an active member.');
            }

            $existing = LoanGuarantor::where('loan_id', $loan->id)->where('guarantor_member_id', $memberId)->first();
            if ($existing && $existing->status !== 'rejected') {
                throw new DomainException('This member is already a guarantor on the loan.');
            }

            $available = (float) $member->accounts()->where('account_type', 'share_deposits')->sum('available_balance');
            $available += $this->carryableFrom($loan->parent_loan_id, $loan->loanProduct, $memberId, $amount);
            if ($available + 0.005 < $amount) {
                throw new DomainException(
                    trim($member->first_name . ' ' . $member->last_name) .
                        ' does not have enough available deposits to guarantee KES ' . number_format($amount, 2) . '.'
                );
            }

            if ($existing) {
                $existing->update([
                    'guaranteed_amount' => $amount,
                    'status'            => 'pending',
                    'response_date'     => null,
                    'comments'          => null,
                ]);
                $g = $existing;
            } else {
                $g = LoanGuarantor::create([
                    'loan_id'             => $loan->id,
                    'guarantor_member_id' => $memberId,
                    'guaranteed_amount'   => $amount,
                    'status'              => 'pending',
                ]);
            }

            $this->syncLoanStatus($loan);

            return $g->refresh();
        });
    }

    /** Remove a guarantor before approval; releases their lock.*/
    public function remove(Loan $loan, LoanGuarantor $guarantor): void
    {
        DB::transaction(function () use ($loan, $guarantor) {
            $loan = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if (!in_array($loan->status, self::CHANGEABLE, true)) {
                throw new DomainException('Guarantors can only be changed before the loan is approved.');
            }

            $g = LoanGuarantor::whereKey($guarantor->id)->lockForUpdate()->firstOrFail();

            if ((int) $g->loan_id !== (int) $loan->id) {
                throw new DomainException('That guarantor does not belong to this loan.');
            }

            $lock = GuaranteeLock::where('loan_guarantor_id', $g->id)->where('status', 'active')->lockForUpdate()->first();
            if ($lock) {
                $this->releaseLock($lock, 'Guarantor removed before approval');
            }

            $g->update(['status' => 'rejected', 'response_date' => now(), 'comments' => 'Removed from the loan']);

            $this->syncLoanStatus($loan);
        });
    }

    /** Release every active lock on a loan: on rejection, completion, write-off or top-up settlement. */
    public function releaseForLoan(Loan $loan, string $reason): void
    {
        DB::transaction(function () use ($loan, $reason) {
            GuaranteeLock::where('loan_id', $loan->id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->get()
                ->each(fn($lock) => $this->releaseLock($lock, $reason));
        });
    }

    // Holds the guarantors' deposits again for the locks that were released when the loan completed.
    public function reinstateForLoan(Loan $loan): void
    {
        DB::transaction(function () use ($loan) {
            GuaranteeLock::where('loan_id', $loan->id)
                ->where('status', 'released')
                ->where('release_reason', 'loan_completed')
                ->lockForUpdate()
                ->get()
                ->each(fn(GuaranteeLock $lock) => $this->reinstateLock($lock));
        });
    }

    // Re-holds one lock's deposits, leaving out any part still covered by the parent loan's lock.
    private function reinstateLock(GuaranteeLock $lock): void
    {
        $held = round((float) $lock->amount - (float) $lock->carried_amount, 2);

        if ($held > 0) {
            $this->balances->hold($lock->account_id, $held);
        }

        $lock->update(['status' => 'active', 'released_at' => null, 'release_reason' => null]);
    }

    // Records an already-accepted guarantee for a migrated loan and holds the guarantor's deposits.
    public function lockMigrated(Loan $loan, Member $guarantorMember, float $amount): GuaranteeLock
    {
        return DB::transaction(function () use ($loan, $guarantorMember, $amount) {
            $account = $this->depositsAccount($guarantorMember->id);

            if (! $account) {
                throw new DomainException("{$guarantorMember->membership_id} has no active deposits account to guarantee with.");
            }

            $this->balances->hold($account->id, $amount);

            $guarantor = LoanGuarantor::create([
                'loan_id' => $loan->id,
                'guarantor_member_id' => $guarantorMember->id,
                'guaranteed_amount' => $amount,
                'status' => 'accepted',
                'response_date' => now(),
                'comments' => 'Migrated from legacy system',
            ]);

            return GuaranteeLock::create([
                'loan_id' => $loan->id,
                'loan_guarantor_id' => $guarantor->id,
                'guarantor_member_id' => $guarantorMember->id,
                'account_id' => $account->id,
                'amount' => $amount,
                'carried_amount' => 0,
                'status' => 'active',
            ]);
        });
    }

    /** Keep the loan's status consistent with its guarantors. */
    public function syncLoanStatus(Loan $loan): void
    {
        $pending  = $loan->guarantors()->where('status', 'pending')->count();
        $accepted = (float) $loan->guarantors()->where('status', 'accepted')->sum('guaranteed_amount');
        $covered  = $accepted + 0.005 >= (float) $loan->applied_amount;

        if ($loan->status === 'pending_guarantor_approval' && $pending === 0 && $covered) {
            $loan->transitionTo('pending');
        } elseif ($loan->status === 'pending' && !$covered) {
            $loan->transitionTo('pending_guarantor_approval');
        }
    }

    // Releases a lock's held deposits, leaving out any part still covered by the parent loan's lock.
    private function releaseLock(GuaranteeLock $lock, string $reason): void
    {
        $held = round((float) $lock->amount - (float) $lock->carried_amount, 2);

        if ($held > 0) {
            $this->balances->releaseHold($lock->account_id, $held);
        }

        $lock->update([
            'status'         => 'released',
            'released_at'    => now(),
            'release_reason' => $reason,
        ]);
    }

    // Returns how much of a guarantee the guarantor's lock on the loan being topped up already covers.
    public function carryableFrom(?int $parentLoanId, ?LoanProduct $product, int $memberId, float $amount): float
    {
        if (! $parentLoanId || ! $product?->settle_existing_balance) {
            return 0.0;
        }

        $locked = (float) GuaranteeLock::where('loan_id', $parentLoanId)
            ->where('guarantor_member_id', $memberId)
            ->where('status', 'active')
            ->sum('amount');

        return round(min($amount, $locked), 2);
    }

    // Swaps the settled parent's locks for the top-up's: releases the parent's, then holds what the top-up had carried over.
    public function rolloverToTopUp(Loan $parent, Loan $topUp): void
    {
        DB::transaction(function () use ($parent, $topUp) {
            $this->releaseForLoan($parent, 'top_up_settled');

            GuaranteeLock::where('loan_id', $topUp->id)
                ->where('status', 'active')
                ->where('carried_amount', '>', 0)
                ->lockForUpdate()
                ->get()
                ->each(function (GuaranteeLock $lock) {
                    $this->balances->hold($lock->account_id, $lock->carried_amount);
                    $lock->update(['carried_amount' => 0]);
                });
        });
    }

    private function depositsAccount(int $memberId): ?Account
    {
        return Account::where('member_id', $memberId)
            ->where('account_type', 'share_deposits')
            ->where('is_active', true)
            ->orderBy('id')
            ->first();
    }
}
