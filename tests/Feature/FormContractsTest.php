<?php

use App\Jobs\SendNotificationJob;
use App\Models\Account;
use App\Models\Notification as SystemNotification;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Scenario;

it('opens an account from just the member and the type', function () {
    $member = Scenario::member();

    $this->actingAs(Scenario::user('admin'))
        ->post(route('accounts.store'), ['member_id' => $member->id, 'account_type' => 'dividend'])
        ->assertSessionHasNoErrors();

    expect(Account::where('member_id', $member->id)->where('account_type', 'dividend')->exists())->toBeTrue();
})->group('forms');

it('lets an account update change only whether it is active', function () {
    $account = Scenario::account(Scenario::member(), 'share_deposits', 500);

    $this->actingAs(Scenario::user('admin'))
        ->put(route('accounts.update', $account), ['is_active' => false, 'account_type' => 'dividend', 'available_balance' => 99999])
        ->assertSessionHasNoErrors();

    $fresh = $account->fresh();

    expect($fresh->is_active)->toBeFalse()
        ->and($fresh->account_type)->toBe('share_deposits')
        ->and((float) $fresh->available_balance)->toBe(500.0);
})->group('forms');

it('queues a bulk notification for each recipient and channel', function () {
    Queue::fake();
    Scenario::member();

    $this->actingAs(Scenario::user('admin'))
        ->post(route('notifications.bulk.send'), [
            'title' => 'Meeting',
            'message' => 'The annual meeting is on Saturday.',
            'type' => 'general',
            'channels' => ['sms', 'system'],
            'recipient_group' => 'active_members',
        ])
        ->assertRedirect(route('notifications.index'));

    Queue::assertPushed(SendNotificationJob::class, 2);
    expect(SystemNotification::count())->toBe(2);
})->group('forms');

it('tells the sender when a group has no recipients', function () {
    Queue::fake();

    $this->actingAs(Scenario::user('admin'))
        ->post(route('notifications.bulk.send'), [
            'title' => 'Meeting',
            'message' => 'The annual meeting is on Saturday.',
            'type' => 'general',
            'channels' => ['system'],
            'recipient_group' => 'loan_defaulters',
        ])
        ->assertSessionHasErrors('recipient_group');

    Queue::assertNothingPushed();
})->group('forms');

it('lists the active loans a member can top up on a product', function () {
    $member = Scenario::member();
    $loan = Scenario::loan($member);
    $loan->loanProduct->forceFill(['allow_top_up' => true, 'top_up_eligibility_percent' => 0, 'max_top_ups' => 2])->save();

    $this->actingAs(Scenario::user('admin'))
        ->getJson(route('loans.top-up-candidates', ['member_id' => $member->id, 'loan_product_id' => $loan->loan_product_id]))
        ->assertOk()
        ->assertJsonPath('allowed', true)
        ->assertJsonPath('loans.0.loan_number', $loan->loan_number);
})->group('forms');

it('returns nothing when the product does not allow top-ups', function () {
    $member = Scenario::member();
    $loan = Scenario::loan($member);

    $this->actingAs(Scenario::user('admin'))
        ->getJson(route('loans.top-up-candidates', ['member_id' => $member->id, 'loan_product_id' => $loan->loan_product_id]))
        ->assertOk()
        ->assertJsonPath('allowed', false);
})->group('forms');

it('stops a member listing another member\'s loans', function () {
    $member = Scenario::member();
    $loan = Scenario::loan($member);

    $this->actingAs(Scenario::user('member'))
        ->getJson(route('loans.top-up-candidates', ['member_id' => $member->id, 'loan_product_id' => $loan->loan_product_id]))
        ->assertForbidden();
})->group('forms');
