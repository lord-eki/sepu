<?php

namespace App\Services\Users;

use App\Models\User;
use App\Services\Audit\AuditRecorder;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SystemUserPasswordService
{
    public function __construct(private AuditRecorder $audit) {}

    // Sets a new password on a staff user, forces a change at next login and ends their open sessions.
    public function reset(User $target, User $by, string $password): void
    {
        if ($target->role === 'member') {
            throw new DomainException('Members reset their own passwords.');
        }

        if ($target->id === $by->id) {
            throw new DomainException('Use your profile settings to change your own password.');
        }

        DB::transaction(function () use ($target, $by, $password) {
            $target->forceFill(['password' => Hash::make($password), 'must_change_password' => true])->save();

            if (config('session.driver') === 'database') {
                DB::table('sessions')->where('user_id', $target->id)->delete();
            }

            $this->audit->record('system_user.password_reset', $target, $by);
        });
    }
}
