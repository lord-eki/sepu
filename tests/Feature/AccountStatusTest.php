<?php

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Transaction;
use Tests\Support\Scenario;

beforeEach(function () {
    $this->accountant = Scenario::user('accountant');
    $this->member = Scenario::member();
    $this->account = Scenario::account($this->member, 'share_deposits', 1000);
});

it('deactivates an idle account with a recorded reason', function () {
    $this->actingAs($this->accountant)
        ->post(route('accounts.deactivate', $this->account), ['reason' => 'Dormant for two years'])
        ->assertSessionHasNoErrors();

    expect($this->account->fresh()->is_active)->toBeFalse()
        ->and(AuditLog::where('action', 'account.deactivated')->count())->toBe(1);
})->group('accounts');

it('requires a reason to deactivate', function () {
    $this->actingAs($this->accountant)
        ->post(route('accounts.deactivate', $this->account), ['reason' => ''])
        ->assertSessionHasErrors('reason');

    expect($this->account->fresh()->is_active)->toBeTrue();
})->group('accounts');

it('refuses to deactivate an account with pending transactions', function () {
    (new Transaction())->forceFill([
        'transaction_id' => 'TXN-PENDING-1',
        'account_id' => $this->account->id,
        'member_id' => $this->member->id,
        'transaction_type' => 'deposit',
        'amount' => 500,
        'balance_before' => 1000,
        'balance_after' => 1500,
        'description' => 'Pending deposit',
        'status' => 'pending',
    ])->save();

    $this->actingAs($this->accountant)
        ->post(route('accounts.deactivate', $this->account), ['reason' => 'Closing the account'])
        ->assertSessionHasErrors('account');

    expect($this->account->fresh()->is_active)->toBeTrue();
})->group('accounts');

it('refuses to deactivate deposits locked as a guarantee', function () {
    $loan = Scenario::loan(Scenario::member());
    Scenario::guarantee($loan, $this->member, 500);

    $this->actingAs($this->accountant)
        ->post(route('accounts.deactivate', $this->account), ['reason' => 'Closing the account'])
        ->assertSessionHasErrors('account');
})->group('accounts');

it('refuses to deactivate a loan account that still carries a balance', function () {
    $loan = Scenario::loan($this->member);
    $loanAccount = Account::where('member_id', $this->member->id)->where('account_type', 'loan_outstanding')->first();

    $this->actingAs($this->accountant)
        ->post(route('accounts.deactivate', $loanAccount), ['reason' => 'Closing the account'])
        ->assertSessionHasErrors('account');
})->group('accounts');

it('reactivates an inactive account', function () {
    $this->account->update(['is_active' => false]);

    $this->actingAs($this->accountant)
        ->post(route('accounts.activate', $this->account))
        ->assertSessionHasNoErrors();

    expect($this->account->fresh()->is_active)->toBeTrue()
        ->and(AuditLog::where('action', 'account.activated')->count())->toBe(1);
})->group('accounts');

it('will not reactivate an account of a member who is not active', function () {
    $this->account->update(['is_active' => false]);
    $this->member->update(['membership_status' => 'pending']);

    $this->actingAs($this->accountant)
        ->post(route('accounts.activate', $this->account))
        ->assertSessionHasErrors('account');

    expect($this->account->fresh()->is_active)->toBeFalse();
})->group('accounts');

it('keeps account status changes to staff', function () {
    $this->actingAs($this->member->user)
        ->post(route('accounts.deactivate', $this->account), ['reason' => 'Trying it on'])
        ->assertStatus(302);

    expect($this->account->fresh()->is_active)->toBeTrue();
})->group('accounts');