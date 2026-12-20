<?php

use App\Models\Account;
use App\Models\GuaranteeLock;
use App\Models\JournalEntry;
use App\Models\LoanPaymentAllocation;
use App\Models\LoanRepayment;
use App\Services\Loans\LoanRepaymentReversalService;
use App\Services\Loans\LoanRepaymentService;
use App\Services\Schedule\ScheduleRunService;
use Illuminate\Support\Str;
use Tests\Support\Scenario;

beforeEach(function () {
    config(['sepu.maker_checker' => true]);
    Scenario::chart();
    $this->recorder = Scenario::user('admin');
    $this->reviewer = Scenario::user('admin');
    $this->member = Scenario::member();
    $this->deposits = Scenario::account($this->member, 'share_deposits', 5000);
    $this->loan = Scenario::loan($this->member);
    $this->repay = app(LoanRepaymentService::class);
    $this->reverser = app(LoanRepaymentReversalService::class);
});

// Returns the member's loan account balance.
function loanAccountOf($member): float
{
    return (float) Account::where('member_id', $member->id)->where('account_type', 'loan_outstanding')->value('balance');
}

it('reverses a cash repayment across instalment, loan, loan account and ledger', function () {
    $this->repay->record($this->loan, 1100, 'cash', (string) Str::uuid(), $this->recorder);

    $result = $this->reverser->reverseLatest($this->loan, 'Posted to the wrong loan', $this->reviewer);
    $first = LoanRepayment::where('loan_id', $this->loan->id)->orderBy('due_date')->first();

    expect($result['amount'])->toBe(1100.0)
        ->and($result['reopened'])->toBeFalse()
        ->and($first->status)->toBeIn(['pending', 'overdue'])
        ->and((float) $first->paid_amount)->toBe(0.0)
        ->and((float) $this->loan->fresh()->outstanding_balance)->toBe(2200.0)
        ->and((float) $this->loan->fresh()->principal_balance)->toBe(2000.0)
        ->and(loanAccountOf($this->member))->toBe(2000.0)
        ->and(Scenario::ledgerBalance('11100'))->toBe(0.0)
        ->and(Scenario::ledgerBalance('11301'))->toBe(0.0)
        ->and(Scenario::ledgerBalance('41100'))->toBe(0.0)
        ->and(LoanPaymentAllocation::whereNull('reversed_at')->count())->toBe(0);
})->group('reversal');

it('gives the money back to deposits and reverses the journal once', function () {
    $this->repay->record($this->loan, 1100, 'deposits', (string) Str::uuid(), $this->recorder);

    $this->reverser->reverseLatest($this->loan, 'Posted to the wrong loan', $this->reviewer);

    expect((float) $this->deposits->fresh()->balance)->toBe(5000.0)
        ->and(Scenario::ledgerBalance('21100'))->toBe(0.0)
        ->and(JournalEntry::whereNotNull('reversal_of_id')->count())->toBe(1);
})->group('reversal');

it('reverses only the latest repayment and then walks back one at a time', function () {
    $this->repay->record($this->loan, 1100, 'cash', (string) Str::uuid(), $this->recorder);
    $this->repay->record($this->loan, 500, 'cash', (string) Str::uuid(), $this->recorder);

    $this->reverser->reverseLatest($this->loan, 'Posted to the wrong loan', $this->reviewer);
    $instalments = LoanRepayment::where('loan_id', $this->loan->id)->orderBy('due_date')->get();

    expect($instalments[0]->status)->toBe('paid')
        ->and((float) $instalments[1]->paid_amount)->toBe(0.0)
        ->and(Scenario::ledgerBalance('11100'))->toBe(1100.0);

    $this->reverser->reverseLatest($this->loan, 'Posted to the wrong loan', $this->reviewer);

    expect(Scenario::ledgerBalance('11100'))->toBe(0.0);
})->group('reversal');

it('reverses a scheduled repayment and clears the instalment link', function () {
    $first = LoanRepayment::where('loan_id', $this->loan->id)->orderBy('due_date')->first();

    app(ScheduleRunService::class)->postLoanRepayment($first->id, 1100, '2026-11', $this->recorder);
    $this->reverser->reverseLatest($this->loan, 'Posted to the wrong loan', $this->reviewer);

    expect((float) $this->deposits->fresh()->balance)->toBe(5000.0)
        ->and($first->fresh()->transaction_id)->toBeNull()
        ->and((float) $first->fresh()->paid_amount)->toBe(0.0)
        ->and(JournalEntry::whereNotNull('reversal_of_id')->count())->toBe(1);
})->group('reversal');

it('stops the person who recorded the repayment from reversing it', function () {
    $this->repay->record($this->loan, 1100, 'cash', (string) Str::uuid(), $this->recorder);

    expect(fn () => $this->reverser->reverseLatest($this->loan, 'Posted to the wrong loan', $this->recorder))
        ->toThrow(DomainException::class, 'another admin');
})->group('reversal');

it('re-opens a completed loan and locks the guarantor deposits again', function () {
    $borrower = Scenario::member();
    Scenario::account($borrower, 'share_deposits', 0);
    $guarantor = Scenario::member();
    $guarantorDeposits = Scenario::account($guarantor, 'share_deposits', 3000);
    $loan = Scenario::loan($borrower, 1);
    Scenario::guarantee($loan, $guarantor, 1000);

    $this->repay->record($loan, 1100, 'cash', (string) Str::uuid(), $this->recorder);

    expect($loan->fresh()->status)->toBe('completed')
        ->and((float) $guarantorDeposits->fresh()->available_balance)->toBe(3000.0);

    $result = $this->reverser->reverseLatest($loan, 'Posted to the wrong loan', $this->reviewer);

    expect($result['reopened'])->toBeTrue()
        ->and($loan->fresh()->status)->toBe('active')
        ->and(GuaranteeLock::where('loan_id', $loan->id)->value('status'))->toBe('active')
        ->and((float) $guarantorDeposits->fresh()->available_balance)->toBe(2000.0);
})->group('reversal');

it('changes nothing when a guarantor can no longer cover the lock', function () {
    $borrower = Scenario::member();
    Scenario::account($borrower, 'share_deposits', 0);
    $guarantor = Scenario::member();
    $guarantorDeposits = Scenario::account($guarantor, 'share_deposits', 3000);
    $loan = Scenario::loan($borrower, 1);
    Scenario::guarantee($loan, $guarantor, 1000);

    $this->repay->record($loan, 1100, 'cash', (string) Str::uuid(), $this->recorder);
    $guarantorDeposits->fresh()->forceFill(['available_balance' => 500])->save();

    expect(fn () => $this->reverser->reverseLatest($loan, 'Posted to the wrong loan', $this->reviewer))
        ->toThrow(DomainException::class, 'Not enough available deposits');

    expect($loan->fresh()->status)->toBe('completed')
        ->and(Scenario::ledgerBalance('11100'))->toBe(1100.0)
        ->and(LoanPaymentAllocation::whereNull('reversed_at')->count())->toBe(1);
})->group('reversal');

it('refuses a payment that has no recorded allocations', function () {
    $this->repay->record($this->loan, 1100, 'cash', (string) Str::uuid(), $this->recorder);
    LoanPaymentAllocation::query()->delete();

    expect(fn () => $this->reverser->reverseLatest($this->loan, 'Posted to the wrong loan', $this->reviewer))
        ->toThrow(DomainException::class, 'no repayment that can be reversed');
})->group('reversal');

it('lets an admin reverse through the route', function () {
    $this->repay->record($this->loan, 1100, 'cash', (string) Str::uuid(), $this->recorder);

    $this->actingAs($this->reviewer)
        ->post(route('loans.reverse-repayment', $this->loan), ['reason' => 'Posted to the wrong loan'])
        ->assertSessionHasNoErrors();

    expect(Scenario::ledgerBalance('11100'))->toBe(0.0);
})->group('reversal');

it('describes the repayment that would be reversed next', function () {
    expect($this->reverser->preview($this->loan))->toBeNull();

    $this->repay->record($this->loan, 1100, 'cash', (string) Str::uuid(), $this->recorder);

    expect($this->reverser->preview($this->loan))
        ->toMatchArray(['amount' => 1100.0, 'instalments' => 1, 'reopens' => false]);
})->group('reversal');
