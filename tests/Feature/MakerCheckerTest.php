<?php

use App\Models\PaymentVoucher;
use App\Models\Transaction;
use App\Services\Accounts\AccountBalanceService;
use Tests\Support\Scenario;

beforeEach(function () {
    config(['sepu.maker_checker' => true]);
    Scenario::chart();
});

// Submits a manual deposit request as the given user and returns the pending transaction.
function submitDeposit($test, $user, $account): Transaction
{
    $test->actingAs($user)
        ->post(route('transactions.store'), [
            'account_id' => $account->id,
            'transaction_type' => 'deposit',
            'amount' => 500,
            'description' => 'Counter deposit',
            'payment_method' => 'cash',
        ])
        ->assertSessionHasNoErrors();

    return Transaction::latest('id')->firstOrFail();
}

it('records who made a manual transaction and blocks them from approving it', function () {
    $maker = Scenario::user('accountant');
    $checker = Scenario::user('admin');
    $account = Scenario::account(Scenario::member(), 'share_deposits', 0);

    $transaction = submitDeposit($this, $maker, $account);

    expect($transaction->created_by)->toEqual($maker->id);

    $this->actingAs($maker)->post(route('transactions.approve', $transaction->id))->assertSessionHasErrors('general');
    expect($transaction->fresh()->status)->toBe('pending');

    $this->actingAs($checker)->post(route('transactions.approve', $transaction->id))->assertSessionHasNoErrors();
    expect($transaction->fresh()->status)->toBe('completed');
})->group('maker-checker');

it('treats the processor of an older pending row as its maker', function () {
    $maker = Scenario::user('accountant');
    $account = Scenario::account(Scenario::member(), 'share_deposits', 0);

    $legacy = (new Transaction())->forceFill([
        'transaction_id' => 'TXNLEGACY0001',
        'account_id' => $account->id,
        'member_id' => $account->member_id,
        'transaction_type' => 'deposit',
        'amount' => 300,
        'balance_before' => 0,
        'balance_after' => 0,
        'payment_method' => 'cash',
        'status' => 'pending',
        'description' => 'Some description',
        'processed_by' => $maker->id,
    ]);
    $legacy->save();

    expect(fn() => app(AccountBalanceService::class)->settlePending($legacy, $maker))->toThrow(DomainException::class);
})->group('maker-checker');

it('makes whoever edits a pending transaction its maker', function () {
    $first = Scenario::user('accountant');
    $second = Scenario::user('admin');
    $account = Scenario::account(Scenario::member(), 'share_deposits', 0);

    $transaction = submitDeposit($this, $first, $account);

    $this->actingAs($second)->putJson(route('transactions.update', $transaction->id), ['amount' => 600])->assertOk();

    $this->actingAs($second)->post(route('transactions.approve', $transaction->id))->assertSessionHasErrors('general');
    $this->actingAs($first)->post(route('transactions.approve', $transaction->id))->assertSessionHasNoErrors();

    expect((float) $transaction->fresh()->amount)->toBe(600.0);
})->group('maker-checker');

it('stops a user reversing a transaction they were involved in', function () {
    $maker = Scenario::user('accountant');
    $other = Scenario::user('admin');
    $account = Scenario::account(Scenario::member(), 'share_deposits', 0);
    $service = app(AccountBalanceService::class);

    $transaction = $service->credit($account->id, 400, ['processed_by' => $maker->id, 'created_by' => $maker->id]);

    expect(fn() => $service->reverse($transaction, 'mistake', $maker))->toThrow(DomainException::class);

    $service->reverse($transaction, 'mistake', $other);

    expect((float) $account->fresh()->balance)->toBe(0.0);
})->group('maker-checker');

it('only auto-approves vouchers when maker-checker is off', function () {
    $accountant = Scenario::user('accountant');
    $payload = ['voucher_type' => 'operational_expense', 'payee_name' => 'Stationers', 'amount' => 1500, 'purpose' => 'Stationery'];

    $this->actingAs($accountant)->post(route('vouchers.store'), $payload)->assertSessionHasNoErrors();
    expect(PaymentVoucher::latest('id')->first()->status)->toBe('pending');

    config(['sepu.maker_checker' => false]);

    $this->actingAs($accountant)->post(route('vouchers.store'), $payload)->assertSessionHasNoErrors();
    expect(PaymentVoucher::latest('id')->first()->status)->toBe('approved');
})->group('maker-checker');

it('stops the approver of a voucher from paying it', function () {
    $accountant = Scenario::user('accountant');
    $admin = Scenario::user('admin');

    $this->actingAs($accountant)->post(route('vouchers.store'), [
        'voucher_type' => 'operational_expense',
        'payee_name' => 'Stationers',
        'amount' => 1500,
        'purpose' => 'Stationery',
    ]);
    $voucher = PaymentVoucher::firstOrFail();

    $this->actingAs($admin)->post(route('vouchers.approve', $voucher))->assertSessionHasNoErrors();
    expect($voucher->fresh()->status)->toBe('approved');

    $this->actingAs($admin)->post(route('vouchers.pay', $voucher), ['payment_method' => 'cash'])->assertSessionHasErrors('error');
    expect($voucher->fresh()->status)->toBe('approved');
})->group('maker-checker');

it('redirects after a page edit of a pending transaction', function () {
    $first = Scenario::user('accountant');
    $second = Scenario::user('admin');
    $account = Scenario::account(Scenario::member(), 'share_deposits', 0);

    $transaction = submitDeposit($this, $first, $account);

    $this->actingAs($second)
        ->put(route('transactions.update', $transaction->id), ['amount' => 600])
        ->assertRedirect(route('transactions.index'));

    expect((float) $transaction->fresh()->amount)->toBe(600.0);
})->group('maker-checker');
