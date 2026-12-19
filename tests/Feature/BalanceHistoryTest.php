<?php

use App\Models\Account;
use App\Services\Accounts\AccountBalanceService;
use App\Services\Accounts\BalanceHistoryService;
use Carbon\Carbon;
use Tests\Support\Scenario;

// Builds a deposits account with credits, a debit, an unsettled deposit and a later reversal.
function accountWithHistory(): Account
{
    $user = Scenario::user('accountant');
    $account = Scenario::account(Scenario::member(), 'share_deposits', 0);
    $balances = app(AccountBalanceService::class);
    $by = ['processed_by' => $user->id, 'created_by' => $user->id];

    Carbon::setTestNow('2026-01-10');
    $balances->credit($account->id, 1000, $by);

    Carbon::setTestNow('2026-02-05');
    $debit = $balances->debit($account->id, 400, $by);

    Carbon::setTestNow('2026-02-20');
    $balances->requestPending($account->id, 'deposit', 5000, [], $user);

    Carbon::setTestNow('2026-03-02');
    $balances->credit($account->id, 100, $by);

    Carbon::setTestNow('2026-04-15');
    $balances->reverse($debit, 'entered in error', Scenario::user('admin'));
    Carbon::setTestNow();

    return $account->fresh();
}

it('rebuilds month-end balances ignoring unsettled rows and honouring reversals', function () {
    $months = app(BalanceHistoryService::class)->monthEndBalances(accountWithHistory()->id, 2026);

    expect($months[1])->toBe(1000.0)
        ->and($months[2])->toBe(600.0)
        ->and($months[3])->toBe(700.0)
        ->and($months[4])->toBe(1100.0)
        ->and($months[12])->toBe(1100.0);
})->group('dividends');

it('returns the balance as at a given day', function () {
    $account = accountWithHistory();
    $history = app(BalanceHistoryService::class);

    expect($history->balanceAsAt($account->id, '2025-12-31'))->toBe(0.0)
        ->and($history->balanceAsAt($account->id, '2026-02-04'))->toBe(1000.0)
        ->and($history->balanceAsAt($account->id, '2026-02-05'))->toBe(600.0);
})->group('dividends');

it('uses real balances in the dividend preview', function () {
    $member = Scenario::member();
    $user = Scenario::user('accountant');
    $shares = Scenario::account($member, 'share_capital', 0);
    $deposits = Scenario::account($member, 'share_deposits', 0);
    $balances = app(AccountBalanceService::class);
    $by = ['processed_by' => $user->id, 'created_by' => $user->id];

    Carbon::setTestNow('2026-01-10');
    $balances->credit($deposits->id, 12000, $by);

    Carbon::setTestNow('2026-02-01');
    $balances->credit($shares->id, 12000, array_merge($by, ['transaction_type' => 'share_capital_contribution']));

    Carbon::setTestNow('2026-06-01');
    $balances->debit($shares->id, 2000, array_merge($by, ['transaction_type' => 'share_sale']));

    Carbon::setTestNow();

    $response = $this->actingAs($user)->postJson(route('dividends.preview'), ['dividend_year' => 2026])->assertOk();
    $row = collect($response->json('preview'))->firstWhere('member_id', $member->id);
    $rate = (float) $response->json('settings.deposit_interest_rate');

    expect($row['share_capital'])->toEqual(10000)
        ->and($row['deposit_interest'])->toEqualWithDelta(round(12000 * $rate / 100, 2), 0.1);
})->group('dividends');

it('flags an account whose balance drifted from its history', function () {
    $account = accountWithHistory();

    $this->artisan('sepu:balance-history-check')->assertSuccessful();

    $account->forceFill(['balance' => 999])->save();

    $this->artisan('sepu:balance-history-check')->assertFailed();
})->group('dividends');
