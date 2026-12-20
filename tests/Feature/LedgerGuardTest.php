<?php

use App\Services\Accounts\AccountBalanceService;
use App\Services\MpesaService;
use Tests\Support\Scenario;

beforeEach(function () {
    config(['sepu.maker_checker' => true]);
    Scenario::chart();
});

it('refuses to reverse a loan payment transaction on its own', function () {
    $maker = Scenario::user('accountant');
    $admin = Scenario::user('admin');
    $deposits = Scenario::account(Scenario::member(), 'share_deposits', 1000);
    $service = app(AccountBalanceService::class);

    $payment = $service->debit($deposits->id, 200, [
        'transaction_type' => 'loan_repayment',
        'processed_by' => $maker->id,
        'created_by' => $maker->id,
    ]);

    expect(fn () => $service->reverse($payment, 'mistake', $admin))
        ->toThrow(DomainException::class, 'Loan payments cannot be reversed');

    expect((float) $deposits->fresh()->balance)->toBe(800.0)
        ->and($payment->fresh()->status)->toBe('completed');
})->group('ledger');

it('does not move a balance when no ledger rule exists for it', function () {
    $maker = Scenario::user('accountant');
    $admin = Scenario::user('admin');
    $deposits = Scenario::account(Scenario::member(), 'share_deposits', 500);
    $service = app(AccountBalanceService::class);

    $pending = $service->requestPending($deposits->id, 'loan_repayment', 100, ['payment_method' => 'cash'], $maker);

    expect(fn () => $service->settlePending($pending, $admin))
        ->toThrow(DomainException::class, 'No ledger rule');

    expect((float) $deposits->fresh()->balance)->toBe(500.0)
        ->and($pending->fresh()->status)->toBe('pending');
})->group('ledger');

it('keeps M-Pesa switched off unless it is enabled', function () {
    config(['sepu.mpesa_enabled' => false]);

    expect(fn () => app(MpesaService::class))->toThrow(DomainException::class, 'switched off');
})->group('ledger');
