<?php

use App\Models\Account;
use App\Models\Dividend;
use App\Models\DividendSetting;
use App\Models\JournalEntry;
use App\Models\MemberDividend;
use App\Services\Dividends\DividendDeclarationService;
use App\Services\Dividends\DividendDeductions;
use App\Services\Dividends\DividendPaymentService;
use App\Services\Dividends\DividendSettings;
use Carbon\Carbon;
use Tests\Support\Scenario;

beforeEach(function () {
    Carbon::setTestNow('2026-11-27 10:00:00');
    config(['sepu.maker_checker' => false]);
    Scenario::chart();
    $this->admin = Scenario::user('admin');
    $this->accountant = Scenario::user('accountant');

    foreach (['share_dividend_rate' => 17, 'deposit_interest_rate' => 11, 'tax_rate' => 5, 'processing_fee' => 300, 'excise_duty' => 60, 'statutory_reserve_percent' => 0] as $key => $value) {
        DividendSetting::updateOrCreate(['key' => $key], ['value' => $value, 'label' => $key]);
    }

    $this->member = Scenario::member();
    $this->dividend = makeDividend($this->admin);
    $this->record = memberDividendFor($this->dividend, $this->member, 1000);
});

afterEach(fn () => Carbon::setTestNow());

// Creates a calculated dividend for 2026.
function makeDividend($calculatedBy): Dividend
{
    $dividend = (new Dividend())->forceFill([
        'dividend_year' => 2026,
        'total_profit' => 0,
        'dividend_rate' => 17,
        'total_dividends' => 590,
        'status' => 'calculated',
        'calculation_date' => now()->toDateString(),
        'calculated_by' => $calculatedBy->id,
    ]);
    $dividend->save();

    return $dividend;
}

// Creates a member dividend with its saved breakdown for the given gross amount.
function memberDividendFor(Dividend $dividend, $member, float $gross): MemberDividend
{
    $parts = DividendDeductions::calculate($gross, 5, 300, 60);

    return MemberDividend::create([
        'dividend_id' => $dividend->id,
        'member_id' => $member->id,
        'shares_balance' => 10000,
        'dividend_amount' => $parts['net_payable'],
        'status' => 'pending',
        'metadata' => ['gross' => $gross, 'processing_fee' => $parts['processing_fee'], 'excise_duty' => $parts['excise_duty'], 'tax' => $parts['tax']],
    ]);
}

// Approves the test dividend with a comfortable surplus.
function approveDividend($test, float $surplus = 5000): Dividend
{
    return app(DividendDeclarationService::class)->declare($test->dividend, $test->accountant, $surplus, 'Approved in test');
}

it('refuses to load settings when one is missing', function () {
    DividendSetting::where('key', 'excise_duty')->delete();

    expect(fn () => app(DividendSettings::class)->load())->toThrow(DomainException::class, "'excise_duty'");
})->group('dividends');

it('loads the settings with the reserve defaulting to off', function () {
    DividendSetting::where('key', 'statutory_reserve_percent')->delete();

    $settings = app(DividendSettings::class)->load();

    expect($settings['tax_rate'])->toBe(5.0)->and($settings['statutory_reserve_percent'])->toBe(0.0);
})->group('dividends');

it('books the declaration and saves the approval details', function () {
    $dividend = approveDividend($this);

    expect($dividend->status)->toBe('approved')
        ->and($dividend->approval_notes)->toBe('Approved in test')
        ->and((float) $dividend->distributable_surplus)->toBe(5000.0)
        ->and(Scenario::ledgerBalance('34000'))->toBe(-1000.0)
        ->and(Scenario::ledgerBalance('21700'))->toBe(1000.0);
})->group('dividends');

it('moves the statutory reserve before dividends when a percentage is set', function () {
    DividendSetting::where('key', 'statutory_reserve_percent')->update(['value' => 10]);

    $dividend = approveDividend($this, 2000);

    expect((float) $dividend->statutory_reserve)->toBe(200.0)
        ->and(Scenario::ledgerBalance('32000'))->toBe(200.0)
        ->and(Scenario::ledgerBalance('34000'))->toBe(-1200.0);
})->group('dividends');

it('refuses a dividend larger than the distributable surplus', function () {
    DividendSetting::where('key', 'statutory_reserve_percent')->update(['value' => 10]);

    expect(fn () => approveDividend($this, 1000))->toThrow(DomainException::class, 'exceed the distributable surplus');

    expect($this->dividend->fresh()->status)->toBe('calculated')->and(JournalEntry::count())->toBe(0);
})->group('dividends');

it('cannot be approved twice', function () {
    approveDividend($this);

    expect(fn () => approveDividend($this))->toThrow(DomainException::class, 'Only calculated');
})->group('dividends');

it('keeps the person who calculated the dividend from approving it', function () {
    config(['sepu.maker_checker' => true]);

    expect(fn () => app(DividendDeclarationService::class)->declare($this->dividend, $this->admin, 5000))
        ->toThrow(DomainException::class, 'cannot approve');
})->group('dividends');

it('refuses to approve figures that were saved without a breakdown', function () {
    $this->record->update(['metadata' => null]);

    expect(fn () => approveDividend($this))->toThrow(DomainException::class, 'no member breakdown');
})->group('dividends');

it('pays the net dividend, opens a dividend account when there is none and books every deduction', function () {
    approveDividend($this);

    app(DividendPaymentService::class)->pay($this->record, $this->accountant);

    $account = Account::where('member_id', $this->member->id)->where('account_type', 'dividend')->first();

    expect((float) $account->balance)->toBe(590.0)
        ->and($this->record->fresh()->status)->toBe('paid')
        ->and(Scenario::ledgerBalance('21700'))->toBe(590.0)
        ->and(Scenario::ledgerBalance('21600'))->toBe(110.0)
        ->and(Scenario::ledgerBalance('42200'))->toBe(300.0);
})->group('dividends');

it('cannot pay the same member dividend twice', function () {
    approveDividend($this);
    app(DividendPaymentService::class)->pay($this->record, $this->accountant);

    expect(fn () => app(DividendPaymentService::class)->pay($this->record, $this->accountant))
        ->toThrow(DomainException::class, 'not waiting for payment');
})->group('dividends');

it('will not pay before the dividend is approved', function () {
    expect(fn () => app(DividendPaymentService::class)->pay($this->record, $this->accountant))
        ->toThrow(DomainException::class, 'must be approved');
})->group('dividends');

it('reverses a payment completely', function () {
    approveDividend($this);
    $payments = app(DividendPaymentService::class);
    $payments->pay($this->record, $this->accountant);

    $payments->reversePayment($this->record->fresh(), 'Paid in error', $this->accountant);

    $account = Account::where('member_id', $this->member->id)->where('account_type', 'dividend')->first();

    expect((float) $account->balance)->toBe(0.0)
        ->and($this->record->fresh()->status)->toBe('pending')
        ->and(Scenario::ledgerBalance('21700'))->toBe(1000.0)
        ->and(Scenario::ledgerBalance('21600'))->toBe(0.0)
        ->and(Scenario::ledgerBalance('42200'))->toBe(0.0);
})->group('dividends');

it('will not reverse a payment the member has already spent', function () {
    approveDividend($this);
    $payments = app(DividendPaymentService::class);
    $payments->pay($this->record, $this->accountant);
    Account::where('member_id', $this->member->id)->where('account_type', 'dividend')->update(['available_balance' => 0]);

    expect(fn () => $payments->reversePayment($this->record->fresh(), 'Paid in error', $this->accountant))->toThrow(DomainException::class);

    expect($this->record->fresh()->status)->toBe('paid')->and(Scenario::ledgerBalance('21700'))->toBe(590.0);
})->group('dividends');

it('approves, distributes and reverses through the forms', function () {
    $this->actingAs($this->accountant)
        ->post(route('dividends.approve', $this->dividend), ['distributable_surplus' => 5000])
        ->assertSessionHasNoErrors();

    expect($this->dividend->fresh()->status)->toBe('approved');

    $this->actingAs($this->accountant)->post(route('dividends.distribute', $this->dividend));

    expect($this->dividend->fresh()->status)->toBe('distributed')->and($this->record->fresh()->status)->toBe('paid');

    $this->actingAs($this->accountant)
        ->post(route('dividends.reverse', $this->dividend), ['reason' => 'Rates were wrong'])
        ->assertSessionHasNoErrors();

    $dividend = $this->dividend->fresh();

    expect($dividend->status)->toBe('approved')->and($dividend->reversal_reason)->toBe('Rates were wrong')->and($this->record->fresh()->status)->toBe('pending');
})->group('dividends');

it('requires a certified surplus to approve', function () {
    $this->actingAs($this->accountant)
        ->post(route('dividends.approve', $this->dividend), ['approval_notes' => 'No surplus given'])
        ->assertSessionHasErrors('distributable_surplus');

    expect($this->dividend->fresh()->status)->toBe('calculated');
})->group('dividends');

it('pays one member through the form', function () {
    approveDividend($this);

    $this->actingAs($this->accountant)
        ->post(route('dividends.pay-member', [$this->dividend, $this->member]))
        ->assertSessionHasNoErrors();

    expect($this->record->fresh()->status)->toBe('paid');
})->group('dividends');