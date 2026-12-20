<?php

use App\Models\Account;
use App\Models\GuaranteeLock;
use App\Services\Loans\GuaranteeService;
use App\Services\Loans\LoanService;
use Carbon\Carbon;
use Tests\Support\Scenario;

beforeEach(function () {
    Carbon::setTestNow('2026-11-27 10:00:00');
    config(['sepu.maker_checker' => false, 'sepu.settlement_interest' => 'accrued']);
    Scenario::chart();
    $this->cashier = Scenario::user('accountant');
    $this->borrower = Scenario::member();
    Scenario::account($this->borrower, 'share_deposits', 5000);
    $this->parent = Scenario::loan($this->borrower, 2, ['allow_top_up' => true, 'settle_existing_balance' => true]);
    $this->guarantor = Scenario::member();
    $this->deposits = Scenario::account($this->guarantor, 'share_deposits', 2500);
    $this->parentLock = Scenario::guarantee($this->parent, $this->guarantor, 2000);
    $this->topUp = Scenario::topUpLoan($this->parent, ['status' => 'pending_guarantor_approval']);
    $this->guarantees = app(GuaranteeService::class);
});

afterEach(fn () => Carbon::setTestNow());

// Returns the guarantor's available deposit balance as a float.
function guarantorAvailable($account): float
{
    return (float) Account::whereKey($account->id)->value('available_balance');
}

it('counts the lock on the parent loan toward the top-up guarantee', function () {
    expect(guarantorAvailable($this->deposits))->toBe(500.0);

    $record = $this->guarantees->add($this->topUp, $this->guarantor->id, 2400);

    expect($record->status)->toBe('pending');
})->group('topup');

it('still refuses a guarantee larger than free deposits plus the parent lock', function () {
    expect(fn () => $this->guarantees->add($this->topUp, $this->guarantor->id, 3000))
        ->toThrow(DomainException::class, 'does not have enough');
})->group('topup');

it('holds only the extra deposits when the guarantor accepts', function () {
    $this->guarantees->add($this->topUp, $this->guarantor->id, 2400);
    $this->guarantees->accept($this->topUp, $this->guarantor);

    $lock = GuaranteeLock::where('loan_id', $this->topUp->id)->first();

    expect(guarantorAvailable($this->deposits))->toBe(100.0)
        ->and((float) $lock->amount)->toBe(2400.0)
        ->and((float) $lock->carried_amount)->toBe(2000.0);
})->group('topup');

it('swaps the parent lock for the top-up lock when the top-up is disbursed', function () {
    $this->guarantees->add($this->topUp, $this->guarantor->id, 2400);
    $this->guarantees->accept($this->topUp, $this->guarantor);
    $this->topUp->update(['status' => 'approved']);

    app(LoanService::class)->disburse($this->topUp->id, 'cash', null, $this->cashier);

    $lock = GuaranteeLock::where('loan_id', $this->topUp->id)->first();

    expect($this->parentLock->fresh()->status)->toBe('released')
        ->and((float) $lock->carried_amount)->toBe(0.0)
        ->and($lock->status)->toBe('active')
        ->and(guarantorAvailable($this->deposits))->toBe(100.0);
})->group('topup');

it('gives back only the deposits a top-up lock actually held when it is released early', function () {
    $this->guarantees->add($this->topUp, $this->guarantor->id, 2400);
    $this->guarantees->accept($this->topUp, $this->guarantor);

    $this->guarantees->releaseForLoan($this->topUp, 'rejected');

    expect(guarantorAvailable($this->deposits))->toBe(500.0)
        ->and($this->parentLock->fresh()->status)->toBe('active');
})->group('topup');

it('gives no carry-over when the product keeps the parent running', function () {
    $this->parent->loanProduct->update(['settle_existing_balance' => false]);

    expect(fn () => $this->guarantees->add($this->topUp->fresh(), $this->guarantor->id, 2400))
        ->toThrow(DomainException::class, 'does not have enough');
})->group('topup');

it('gives no carry-over to a guarantor who is not on the parent loan', function () {
    $other = Scenario::member();
    $account = Scenario::account($other, 'share_deposits', 2500);

    $this->guarantees->add($this->topUp, $other->id, 2400);
    $this->guarantees->accept($this->topUp, $other);

    expect((float) GuaranteeLock::where('loan_id', $this->topUp->id)->first()->carried_amount)->toBe(0.0)
        ->and(guarantorAvailable($account))->toBe(100.0);
})->group('topup');
