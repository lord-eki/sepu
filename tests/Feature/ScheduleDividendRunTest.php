<?php

use App\Models\Account;
use App\Models\Dividend;
use App\Models\JournalEntry;
use App\Models\MemberDepositCommitment;
use App\Models\MemberDividend;
use App\Models\Transaction;
use Tests\Support\Scenario;

beforeEach(function () {
    config(['sepu.maker_checker' => false]);
    Scenario::chart();
    $this->admin = Scenario::user('admin');
});

// Creates a dividend for 2026 in the given status.
function scheduleDividend(string $status = 'approved'): Dividend
{
    $dividend = (new Dividend())->forceFill([
        'dividend_year' => 2026,
        'total_profit' => 0,
        'dividend_rate' => 17,
        'total_dividends' => 1180,
        'status' => $status,
        'calculation_date' => now()->toDateString(),
        'calculated_by' => Scenario::user('admin')->id,
    ]);
    $dividend->save();

    return $dividend;
}

// Creates a pending member dividend of KES 1,000 gross and 590 net.
function pendingDividend(Dividend $dividend, $member): MemberDividend
{
    return MemberDividend::create([
        'dividend_id' => $dividend->id,
        'member_id' => $member->id,
        'shares_balance' => 10000,
        'dividend_amount' => 590,
        'status' => 'pending',
        'metadata' => ['gross' => 1000, 'processing_fee' => 300, 'excise_duty' => 60, 'tax' => 50],
    ]);
}

// Posts the run request for the given member dividends.
function runDividends($test, Dividend $dividend, array $records, string $mode = 'payout')
{
    return $test->actingAs($test->admin)->post(route('schedule.dividend-payment.run'), [
        'dividend_id' => $dividend->id,
        'distribution_mode' => $mode,
        'entries' => collect($records)->map(fn($record) => ['member_dividend_id' => $record->id])->all(),
    ]);
}

it('pays through the dividend service with a journal entry for the deductions', function () {
    $member = Scenario::member();
    $dividend = scheduleDividend();
    $record = pendingDividend($dividend, $member);

    runDividends($this, $dividend, [$record])->assertSessionHasNoErrors();

    $account = Account::where('member_id', $member->id)->where('account_type', 'dividend')->firstOrFail();
    $transaction = Transaction::where('account_id', $account->id)->firstOrFail();

    expect($record->fresh()->status)->toBe('paid')
        ->and((float) $account->balance)->toBe(590.0)
        ->and($transaction->journal_entry_id)->not->toBeNull()
        ->and(JournalEntry::where('reference_type', MemberDividend::class)->where('reference_id', $record->id)->count())->toBe(1)
        ->and($dividend->fresh()->status)->toBe('distributed');
})->group('dividends');

it('refuses a dividend that is not approved', function () {
    $dividend = scheduleDividend('calculated');
    $record = pendingDividend($dividend, Scenario::member());

    runDividends($this, $dividend, [$record])->assertSessionHasErrors('schedule');

    expect($record->fresh()->status)->toBe('pending');
})->group('dividends');

it('lets the remaining members be paid after a partial run', function () {
    $dividend = scheduleDividend();
    $first = pendingDividend($dividend, Scenario::member());
    $second = pendingDividend($dividend, Scenario::member());

    runDividends($this, $dividend, [$first])->assertSessionHasNoErrors();
    expect($dividend->fresh()->status)->toBe('approved');

    runDividends($this, $dividend, [$first, $second])->assertSessionHasNoErrors();

    expect($second->fresh()->status)->toBe('paid')
        ->and($dividend->fresh()->status)->toBe('distributed');
})->group('dividends');

it('reinvests into the deposits account named in the agreement', function () {
    $member = Scenario::member();
    $deposits = Scenario::account($member, 'share_deposits', 0);
    $dividend = scheduleDividend();
    $record = pendingDividend($dividend, $member);

    (new MemberDepositCommitment())->forceFill([
        'member_id' => $member->id,
        'type' => 'dividend',
        'account_id' => $deposits->id,
        'monthly_amount' => 0,
        'dividend_mode' => 'reinvest',
        'effective_from' => now()->subDay()->toDateString(),
        'is_active' => true,
        'set_by' => $this->admin->id,
        'account_type' => 'share_deposits',
    ])->save();

    runDividends($this, $dividend, [$record], 'reinvest')->assertSessionHasNoErrors();

    $transaction = Transaction::where('account_id', $deposits->id)->firstOrFail();

    expect((float) $deposits->fresh()->balance)->toBe(590.0)
        ->and($transaction->transaction_type)->toBe('deposit')
        ->and($record->fresh()->status)->toBe('paid');
})->group('dividends');

it('reports a member without a reinvestment agreement and leaves them pending', function () {
    $dividend = scheduleDividend();
    $record = pendingDividend($dividend, Scenario::member());

    runDividends($this, $dividend, [$record], 'reinvest')->assertSessionHasNoErrors();

    expect($record->fresh()->status)->toBe('pending');
})->group('dividends');
