<?php

use App\Services\Settings\SaccoRules;
use Tests\Support\Scenario;

function saveRules($test, array $overrides = [])
{
    return $test->actingAs(Scenario::user('admin'))->post(route('admin.settings.update-rules'), array_merge([
        'activation_min_deposits' => 3000,
        'activation_min_share_capital' => 2000,
        'loan_min_share_capital' => 4000,
        'loan_min_membership_months' => 3,
        'loan_max_deduction_percent' => 50,
    ], $overrides));
}

it('uses the built-in values until a rule is saved', function () {
    $rules = app(SaccoRules::class);

    expect($rules->activationDeposits())->toBe(7500.0)
        ->and($rules->activationShareCapital())->toBe(5000.0)
        ->and($rules->loanMinShareCapital())->toBe(5000.0)
        ->and($rules->loanMinMembershipMonths())->toBe(6)
        ->and($rules->maxDeductionRatio())->toBe(0.67);
})->group('rules');

it('saves the rules from the settings page and reads them back', function () {
    saveRules($this)->assertSessionHasNoErrors();

    $rules = app(SaccoRules::class);

    expect($rules->activationDeposits())->toBe(3000.0)
        ->and($rules->loanMinShareCapital())->toBe(4000.0)
        ->and($rules->loanMinMembershipMonths())->toBe(3)
        ->and($rules->maxDeductionRatio())->toBe(0.5);
})->group('rules');

it('refuses a deduction percentage above 100', function () {
    saveRules($this, ['loan_max_deduction_percent' => 150])->assertSessionHasErrors('loan_max_deduction_percent');
})->group('rules');

it('activates a member only once the saved amounts are held', function () {
    $member = Scenario::member(['membership_status' => 'approved']);
    Scenario::account($member, 'share_deposits', 3000);
    Scenario::account($member, 'share_capital', 2000);
    $admin = Scenario::user('admin');

    $this->actingAs($admin)->post(route('members.activate', $member));

    expect($member->fresh()->membership_status)->toBe('approved');

    saveRules($this)->assertSessionHasNoErrors();
    $this->actingAs($admin)->post(route('members.activate', $member));

    expect($member->fresh()->membership_status)->toBe('active');
})->group('rules');