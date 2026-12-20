<?php

use App\Models\AuditLog;
use App\Models\Loan;
use App\Models\LoanGuarantor;
use App\Models\LoanProduct;
use App\Services\LoanEligibilityService;
use App\Services\Loans\LoanRepaymentService;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Tests\Support\Scenario;

beforeEach(function () {
    Carbon::setTestNow('2026-11-27 10:00:00');
    config(['sepu.maker_checker' => false, 'sepu.settlement_interest' => 'accrued']);
    Scenario::chart();
    $this->mock(LoanEligibilityService::class, fn ($mock) => $mock->shouldReceive('checkEligibility')->andReturn(['eligible' => true, 'checks' => [], 'messages' => [], 'requirements' => []]));
    $this->admin = Scenario::user('admin');
    $this->member = Scenario::member();
    Scenario::account($this->member, 'share_deposits', 5000);
    $this->guarantor = Scenario::member();
    Scenario::account($this->guarantor, 'share_deposits', 20000);
    $this->product = Scenario::loanProduct(['allow_top_up' => true, 'min_amount' => 100, 'top_up_eligibility_percent' => 50]);
});

afterEach(fn () => Carbon::setTestNow());

// Builds a valid application payload for the member, with any fields overridden.
function applicationPayload($test, array $override = []): array
{
    return array_merge([
        'loan_product_id' => $test->product->id,
        'applied_amount' => 3000,
        'term_months' => 12,
        'purpose' => 'School fees',
        'guarantors' => [['member_id' => $test->guarantor->id, 'guaranteed_amount' => 3000]],
    ], $override);
}

// Creates an active loan for the member under the test product, with the first instalment repaid.
function halfRepaidLoan($test)
{
    $loan = Scenario::loan($test->member, 2);
    $loan->update(['loan_product_id' => $test->product->id]);
    app(LoanRepaymentService::class)->record($loan, 1100, 'cash', (string) Str::uuid(), $test->admin);

    return $loan->fresh();
}

it('submits a new loan application and notifies the guarantor', function () {
    $this->actingAs($this->member->user)
        ->postJson(route('loans.store'), applicationPayload($this))
        ->assertOk()
        ->assertJsonPath('success', true);

    $loan = Loan::first();

    expect($loan->status)->toBe('pending_guarantor_approval')
        ->and($loan->application_type)->toBe('new')
        ->and(LoanGuarantor::where('loan_id', $loan->id)->count())->toBe(1)
        ->and(AuditLog::where('action', 'loan_application_created')->count())->toBe(1);
})->group('topup');

it('answers bad input with the same JSON shape as before', function () {
    $this->actingAs($this->member->user)
        ->postJson(route('loans.store'), applicationPayload($this, ['purpose' => '']))
        ->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Validation failed')
        ->assertJsonValidationErrors('purpose');
})->group('topup');

it('always applies as the signed-in member', function () {
    $other = Scenario::member();

    $this->actingAs($this->member->user)
        ->postJson(route('loans.store'), applicationPayload($this, ['member_id' => $other->id]))
        ->assertOk();

    expect(Loan::first()->member_id)->toEqual($this->member->id);
})->group('topup');

it('points a member with an active loan under the product to a top-up', function () {
    halfRepaidLoan($this);

    $this->actingAs($this->member->user)
        ->postJson(route('loans.store'), applicationPayload($this))
        ->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('top_up.eligible', true);
})->group('topup');

it('accepts a top-up application on an eligible loan', function () {
    $parent = halfRepaidLoan($this);

    $this->actingAs($this->member->user)
        ->postJson(route('loans.store'), applicationPayload($this, ['application_type' => 'top_up', 'parent_loan_id' => $parent->id, 'applied_amount' => 3000]))
        ->assertOk()
        ->assertJsonPath('success', true);

    $loan = Loan::where('application_type', 'top_up')->first();

    expect($loan->parent_loan_id)->toEqual($parent->id)->and($loan->status)->toBe('pending_guarantor_approval');
})->group('topup');

it('refuses a top-up before the repayment threshold', function () {
    $parent = Scenario::loan($this->member, 2);
    $parent->update(['loan_product_id' => $this->product->id]);

    $this->actingAs($this->member->user)
        ->postJson(route('loans.store'), applicationPayload($this, ['application_type' => 'top_up', 'parent_loan_id' => $parent->id]))
        ->assertStatus(422)
        ->assertJsonPath('top_up.eligible', false);

    expect(Loan::where('application_type', 'top_up')->count())->toBe(0);
})->group('topup');

it('refuses a top-up that would not cover the settlement', function () {
    $parent = halfRepaidLoan($this);

    $this->actingAs($this->member->user)
        ->postJson(route('loans.store'), applicationPayload($this, ['application_type' => 'top_up', 'parent_loan_id' => $parent->id, 'applied_amount' => 900, 'guarantors' => [['member_id' => $this->guarantor->id, 'guaranteed_amount' => 900]]]))
        ->assertStatus(422);

    expect(Loan::where('application_type', 'top_up')->count())->toBe(0);
})->group('topup');

it('refuses a top-up above the product cap', function () {
    $this->product->update(['max_top_up_amount' => 2000]);
    $parent = halfRepaidLoan($this);

    $this->actingAs($this->member->user)
        ->postJson(route('loans.store'), applicationPayload($this, ['application_type' => 'top_up', 'parent_loan_id' => $parent->id, 'applied_amount' => 3000]))
        ->assertStatus(422);
})->group('topup');

it('refuses to top up another member loan', function () {
    $other = Scenario::member();
    $parent = Scenario::loan($other, 2);

    $this->actingAs($this->member->user)
        ->postJson(route('loans.store'), applicationPayload($this, ['application_type' => 'top_up', 'parent_loan_id' => $parent->id]))
        ->assertStatus(422)
        ->assertJsonPath('message', 'The loan being topped up does not belong to the applicant.');
})->group('topup');

it('refuses a guarantor listed twice', function () {
    $this->actingAs($this->member->user)
        ->postJson(route('loans.store'), applicationPayload($this, ['guarantors' => [
            ['member_id' => $this->guarantor->id, 'guaranteed_amount' => 1500],
            ['member_id' => $this->guarantor->id, 'guaranteed_amount' => 1500],
        ]]))
        ->assertStatus(422);

    expect(Loan::count())->toBe(0);
})->group('topup');

it('shows the borrower whether a loan can be topped up', function () {
    $parent = halfRepaidLoan($this);

    $this->actingAs($this->member->user)
        ->getJson(route('loans.top-up-eligibility', $parent))
        ->assertOk()
        ->assertJsonPath('eligible', true)
        ->assertJsonPath('progress_percent', 50);

    $other = Scenario::member();

    $this->actingAs($other->user)->getJson(route('loans.top-up-eligibility', $parent))->assertForbidden();
})->group('topup');

it('saves top-up settings on a product and rejects bad ones', function () {
    $payload = [
        'name' => 'Top-up Product', 'code' => 'TOPUP-1', 'description' => 'Test', 'min_amount' => 1000, 'max_amount' => 100000,
        'interest_rate' => 12, 'min_term_months' => 1, 'max_term_months' => 24, 'processing_fee_rate' => 1, 'insurance_rate' => 0,
        'grace_period_days' => 0, 'penalty_rate' => 5,
        'eligibility_criteria' => ['minimum_membership_months' => 6, 'minimum_shares_balance' => 5000, 'maximum_loan_to_shares_ratio' => 3, 'maximum_salary_deduction_ratio' => 0.67, 'clean_credit_history' => true, 'regular_deposits_required' => true],
        'required_documents' => ['National ID'], 'requires_guarantor' => true, 'min_guarantors' => 1, 'is_active' => true,
        'allow_top_up' => true, 'top_up_eligibility_percent' => 60, 'max_top_ups' => 2, 'settle_existing_balance' => true, 'max_top_up_amount' => 50000,
    ];

    $this->actingAs($this->admin)->post(route('loan-products.store'), $payload)->assertSessionHasNoErrors();

    $product = LoanProduct::where('code', 'TOPUP-1')->first();

    expect((bool) $product->allow_top_up)->toBeTrue()->and((int) $product->max_top_ups)->toBe(2);

    $this->actingAs($this->admin)
        ->put(route('loan-products.update', $product), array_merge($payload, ['top_up_eligibility_percent' => 150]))
        ->assertSessionHasErrors('top_up_eligibility_percent');

    $this->actingAs($this->admin)
        ->put(route('loan-products.update', $product), $payload)
        ->assertSessionHasNoErrors();
})->group('topup');
