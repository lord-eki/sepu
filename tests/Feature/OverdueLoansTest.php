<?php

use App\Jobs\CheckOverdueLoansJob;
use App\Models\AuditLog;
use App\Models\LoanRepayment;
use App\Models\Notification;
use App\Services\Loans\LoanRepaymentService;
use App\Services\Loans\OverdueLoanService;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Tests\Support\Scenario;

beforeEach(function () {
    Scenario::chart();
    config(['sepu.default_after_days' => 90]);
    $this->admin = Scenario::user('admin');
    $this->member = Scenario::member();
    Scenario::account($this->member, 'share_deposits', 5000);
    $this->loan = Scenario::loan($this->member, 2, ['penalty_rate' => 5, 'grace_period_days' => 3]);
    $this->overdue = app(OverdueLoanService::class);
});

// Runs the overdue check as of a date.
function runOverdue($test, string $date): array
{
    return $test->overdue->run(Carbon::parse($date));
}

// Returns the loan's instalments in due date order.
function instalmentsOf($loan)
{
    return LoanRepayment::where('loan_id', $loan->id)->orderBy('due_date')->get();
}

it('leaves instalments alone until they are past due', function () {
    $result = runOverdue($this, '2026-11-01');

    expect($result['loans'])->toBe(0)
        ->and(instalmentsOf($this->loan)->first()->status)->toBe('pending')
        ->and((float) $this->loan->fresh()->penalty_balance)->toBe(0.0);
})->group('jobs');

it('marks an instalment overdue without a penalty while inside the grace period', function () {
    runOverdue($this, '2026-11-03');

    $first = instalmentsOf($this->loan)->first();

    expect($first->status)->toBe('overdue')
        ->and($first->days_late)->toBe(2)
        ->and((float) $first->penalty_amount)->toBe(0.0)
        ->and($this->loan->fresh()->days_in_arrears)->toBe(2);
})->group('jobs');

it('charges the product penalty once the grace period has passed', function () {
    runOverdue($this, '2026-11-10');

    $first = instalmentsOf($this->loan)->first();
    $loan = $this->loan->fresh();

    expect((float) $first->penalty_amount)->toBe(55.0)
        ->and((float) $first->outstanding_amount)->toBe(1155.0)
        ->and((float) $loan->penalty_balance)->toBe(55.0)
        ->and((float) $loan->outstanding_balance)->toBe(2255.0);
})->group('jobs');

it('adds no more penalty when it is run again the same day', function () {
    runOverdue($this, '2026-11-10');
    runOverdue($this, '2026-11-10');

    expect((float) $this->loan->fresh()->penalty_balance)->toBe(55.0);
})->group('jobs');

it('adds a further penalty for each 30 days late and for newly overdue instalments', function () {
    runOverdue($this, '2026-11-10');
    runOverdue($this, '2026-12-05');

    $instalments = instalmentsOf($this->loan);

    expect((float) $instalments[0]->penalty_amount)->toBe(110.0)
        ->and((float) $instalments[1]->penalty_amount)->toBe(55.0)
        ->and((float) $this->loan->fresh()->penalty_balance)->toBe(165.0);
})->group('jobs');

it('never lowers a penalty after a partial payment', function () {
    runOverdue($this, '2026-11-10');
    app(LoanRepaymentService::class)->record($this->loan->fresh(), 100, 'cash', (string) Str::uuid(), $this->admin);
    runOverdue($this, '2026-11-12');

    $first = instalmentsOf($this->loan)->first();

    expect((float) $first->penalty_amount)->toBeGreaterThanOrEqual(55.0)->and($first->status)->toBe('partial');
})->group('jobs');

it('ignores instalments that are already paid', function () {
    app(LoanRepaymentService::class)->record($this->loan, 1100, 'cash', (string) Str::uuid(), $this->admin);

    runOverdue($this, '2026-11-20');

    expect((float) $this->loan->fresh()->penalty_balance)->toBe(0.0)->and(instalmentsOf($this->loan)->first()->status)->toBe('paid');
})->group('jobs');

it('moves a loan to defaulted after the configured days in arrears', function () {
    config(['sepu.default_after_days' => 20]);

    $result = runOverdue($this, '2026-11-25');

    expect($result['defaulted'])->toBe(1)
        ->and($this->loan->fresh()->status)->toBe('defaulted')
        ->and(AuditLog::where('action', 'loan.defaulted')->count())->toBe(1);
})->group('jobs');

it('returns a defaulted loan to active when the arrears are cleared', function () {
    config(['sepu.default_after_days' => 20]);
    runOverdue($this, '2026-11-25');

    $owed = (float) instalmentsOf($this->loan)->first()->outstanding_amount;
    app(LoanRepaymentService::class)->record($this->loan->fresh(), $owed, 'cash', (string) Str::uuid(), $this->admin);

    $result = runOverdue($this, '2026-11-25');
    $loan = $this->loan->fresh();

    expect($result['recovered'])->toBe(1)->and($loan->status)->toBe('active')->and($loan->days_in_arrears)->toBe(0);
})->group('jobs');

it('asks for a reminder exactly when a loan is a whole number of weeks late', function () {
    $week = runOverdue($this, '2026-11-08');
    $other = runOverdue($this, '2026-11-09');

    expect($week['reminders'])->toHaveCount(1)
        ->and($week['reminders'][0]['days_late'])->toBe(7)
        ->and($week['reminders'][0]['amount'])->toBe(1155.0)
        ->and($other['reminders'])->toHaveCount(0);
})->group('jobs');

it('sends the reminder as a notification when the job runs', function () {
    CheckOverdueLoansJob::dispatchSync(Carbon::parse('2026-11-08'));

    $notification = Notification::where('user_id', $this->member->user_id)->first();

    expect($notification)->not->toBeNull()
        ->and($notification->title)->toBe('Overdue Loan Payment')
        ->and($notification->message)->toContain('7 days late');
})->group('jobs');

it('runs from the artisan command for a given date', function () {
    $this->artisan('loans:check-overdue', ['--date' => '2026-11-10'])->assertSuccessful();

    expect((float) $this->loan->fresh()->penalty_balance)->toBe(55.0);
})->group('jobs');
