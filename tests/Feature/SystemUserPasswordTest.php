<?php

use App\Models\AuditLog;
use Illuminate\Support\Facades\Hash;
use Tests\Support\Scenario;

beforeEach(function () {
    $this->admin = Scenario::user('admin');
    $this->staff = Scenario::user('accountant');
});

// Builds a password reset payload, with any fields overridden.
function resetPayload(array $override = []): array
{
    return array_merge(['password' => 'N3w!Strong#Pass26', 'password_confirmation' => 'N3w!Strong#Pass26'], $override);
}

it('lets an admin reset a staff password and forces a change at next login', function () {
    $this->actingAs($this->admin)
        ->patch(route('system-users.update-password', $this->staff), resetPayload())
        ->assertSessionHasNoErrors();

    $staff = $this->staff->fresh();

    expect(Hash::check('N3w!Strong#Pass26', $staff->password))->toBeTrue()
        ->and((bool) $staff->must_change_password)->toBeTrue()
        ->and(AuditLog::where('action', 'system_user.password_reset')->count())->toBe(1);
})->group('security');

it('rejects a weak or unconfirmed password', function (array $override) {
    $this->actingAs($this->admin)
        ->patch(route('system-users.update-password', $this->staff), resetPayload($override))
        ->assertSessionHasErrors('password');

    expect(Hash::check('password', $this->staff->fresh()->password))->toBeTrue();
})->with([
    'too short' => [['password' => 'Ab1!', 'password_confirmation' => 'Ab1!']],
    'not confirmed' => [['password_confirmation' => 'Different!Pass26']],
])->group('security');

it('will not reset the admin own password through this route', function () {
    $this->actingAs($this->admin)
        ->patch(route('system-users.update-password', $this->admin), resetPayload())
        ->assertSessionHasErrors('password');
})->group('security');

it('will not reset a member password', function () {
    $member = Scenario::member();

    $this->actingAs($this->admin)
        ->patch(route('system-users.update-password', $member->user), resetPayload())
        ->assertSessionHasErrors('password');

    expect(Hash::check('password', $member->user->fresh()->password))->toBeTrue();
})->group('security');

it('keeps password resets to administrators', function () {
    $other = Scenario::user('accountant');

    $this->actingAs($this->staff)
        ->patch(route('system-users.update-password', $other), resetPayload());

    expect(Hash::check('password', $other->fresh()->password))->toBeTrue();
})->group('security');
