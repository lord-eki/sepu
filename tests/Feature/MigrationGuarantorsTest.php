<?php

use App\Enums\LoanMigrationProcessingStatus;
use App\Models\GuaranteeLock;
use App\Models\Loan;
use App\Models\LoanMigrationBatch;
use App\Services\LoanMigration\LoanMigrationProcessor;
use App\Services\LoanMigration\LoanMigrationRecordService;
use App\Services\LoanMigration\LoanMigrationRecordValidator;
use App\Services\LoanMigration\LoanMigrationWorkflow;
use App\Services\Loans\LoanRepaymentService;
use Illuminate\Support\Str;
use Tests\Support\Scenario;

beforeEach(function () {
    config(['sepu.maker_checker' => false]);
    Scenario::chart();
    $this->officer = Scenario::user('loan_officer');
    $this->accountant = Scenario::user('accountant');
    $this->admin = Scenario::user('admin');
    $this->guarantor = Scenario::member();
    $this->deposits = Scenario::account($this->guarantor, 'share_deposits', 5000);
});

// Builds a one-record draft batch with the guarantor listed for the given amount.
function guaranteedBatch($test, float $amount = 2000): LoanMigrationBatch
{
    $batch = Scenario::migrationBatch($test->officer, 1);

    $batch->records()->firstOrFail()->guarantors()->create([
        'guarantor_member_id' => $test->guarantor->id,
        'guarantor_member_number' => $test->guarantor->membership_id,
        'amount' => $amount,
    ]);

    return $batch;
}

// Walks a batch through validation, submission, verification and approval.
function approveBatch($test, LoanMigrationBatch $batch): LoanMigrationBatch
{
    $workflow = app(LoanMigrationWorkflow::class);

    $workflow->validate($batch, $test->officer);
    $workflow->submit($batch, $test->officer);
    $workflow->verifyAccounts($batch, $test->accountant);

    return $workflow->approve($batch, $test->admin);
}

// Returns the validator's errors for the batch's only record.
function guarantorErrorsOf(LoanMigrationBatch $batch): array
{
    return app(LoanMigrationRecordValidator::class)->errors($batch->records()->firstOrFail()->fresh());
}

it('accepts a guarantor with enough free deposits', function () {
    expect(guarantorErrorsOf(guaranteedBatch($this)))->toBe([]);
})->group('migration');

it('flags a guarantor without enough free deposits', function () {
    $this->deposits->forceFill(['available_balance' => 500])->save();

    expect(guarantorErrorsOf(guaranteedBatch($this))['guarantors'][0])->toContain('free deposits');
})->group('migration');

it('flags guarantees that add up to more than the balance', function () {
    $this->deposits->forceFill(['balance' => 10000, 'available_balance' => 10000])->save();

    expect(guarantorErrorsOf(guaranteedBatch($this, 7000))['guarantors'][0])->toContain('more than the outstanding balance');
})->group('migration');

it('flags a member guaranteeing their own loan', function () {
    $batch = Scenario::migrationBatch($this->officer, 1);
    $record = $batch->records()->firstOrFail();
    $record->guarantors()->create([
        'guarantor_member_id' => $record->member_id,
        'guarantor_member_number' => $record->member_number,
        'amount' => 1000,
    ]);

    expect(guarantorErrorsOf($batch)['guarantors'][0])->toContain('own loan');
})->group('migration');

it('counts deposits pledged on other records of the same batch', function () {
    $this->deposits->forceFill(['balance' => 3000, 'available_balance' => 3000])->save();
    $batch = Scenario::migrationBatch($this->officer, 2);

    foreach ($batch->records as $record) {
        $record->guarantors()->create([
            'guarantor_member_id' => $this->guarantor->id,
            'guarantor_member_number' => $this->guarantor->membership_id,
            'amount' => 2000,
        ]);
    }

    $errors = app(LoanMigrationRecordValidator::class)->errors($batch->records()->orderBy('id')->first()->fresh());

    expect($errors['guarantors'][0])->toContain('already pledged');
})->group('migration');

it('adds a manual record with its guarantors', function () {
    $batch = Scenario::migrationBatch($this->officer, 1);
    $member = Scenario::member();

    $record = app(LoanMigrationRecordService::class)->create($batch, [
        'member_id' => $member->id,
        'loan_product_id' => Scenario::loanProduct()->id,
        'loan_number' => 'MAN-0001',
        'original_loan_amount' => 10000,
        'date_disbursed' => '2026-01-01',
        'interest_rate' => 12,
        'repayment_period' => 12,
        'remaining_period' => 6,
        'outstanding_balance' => 6000,
        'total_amount_paid' => 4000,
        'next_due_date' => '2026-12-01',
        'loan_status' => 'active',
        'is_top_up' => false,
        'guarantors' => [['member_id' => $this->guarantor->id, 'amount' => 2000]],
    ], $this->officer);

    expect($record->guarantors()->count())->toBe(1)
        ->and($record->validation_errors)->toBeNull();
})->group('migration');

it('locks the guarantor deposits when the loan is created and releases them on completion', function () {
    $batch = approveBatch($this, guaranteedBatch($this, 2000));

    $result = app(LoanMigrationProcessor::class)->process($batch, $this->admin);
    $loan = Loan::where('loan_number', $batch->records()->value('loan_number'))->firstOrFail();

    expect($result['created'])->toBe(1)
        ->and(GuaranteeLock::where('loan_id', $loan->id)->value('status'))->toBe('active')
        ->and((float) $this->deposits->fresh()->available_balance)->toBe(3000.0);

    $owed = round((float) $loan->repayments()->sum('outstanding_amount'), 2);
    app(LoanRepaymentService::class)->record($loan, $owed, 'cash', (string) Str::uuid(), $this->admin);

    expect($loan->fresh()->status)->toBe('completed')
        ->and(GuaranteeLock::where('loan_id', $loan->id)->value('status'))->toBe('released')
        ->and((float) $this->deposits->fresh()->available_balance)->toBe(5000.0);
})->group('migration');

it('fails only the record whose guarantor can no longer cover the lock', function () {
    $batch = approveBatch($this, guaranteedBatch($this, 2000));
    $this->deposits->forceFill(['available_balance' => 0])->save();

    $result = app(LoanMigrationProcessor::class)->process($batch, $this->admin);
    $record = $batch->records()->firstOrFail()->fresh();

    expect($result['created'])->toBe(0)
        ->and($result['failed'])->toHaveCount(1)
        ->and($record->processing_status)->toBe(LoanMigrationProcessingStatus::FAILED)
        ->and(Loan::where('loan_number', $record->loan_number)->exists())->toBeFalse();
})->group('migration');
