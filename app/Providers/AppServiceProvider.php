<?php

namespace App\Providers;

use App\Models\Loan;
use App\Policies\LoanPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use App\Services\Sms\AfricasTalkingGateway;
use App\Services\Sms\LogSmsGateway;
use App\Services\Sms\SmsGateway;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SmsGateway::class, fn () => match (config('sms.driver')) {
            'africastalking' => new AfricasTalkingGateway(),
            default => new LogSmsGateway(),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {

        RateLimiter::for('money', function (Request $request) {
            return Limit::perMinute(20)->by($request->user()?->id ?: $request->ip());
        });

        Gate::policy(Loan::class, LoanPolicy::class);

        Gate::define('view-dashboard', function ($user) {
            return in_array($user->role, ['admin', 'management', 'accountant', 'loan_officer', 'member']);
        });

        Gate::define('view-dividends', function ($user) {
            return in_array($user->role, ['admin', 'management', 'accountant', 'member']);
        });

        Gate::define('view-budgets', function ($user) {
            return in_array($user->role, ['admin', 'management', 'accountant']);
        });

        Gate::define('view-vouchers', function ($user) {
            return in_array($user->role, ['admin', 'management', 'accountant']);
        });

        Gate::define('view-loans', function ($user) {
            return in_array($user->role, ['admin', 'management', 'accountant', 'loan_officer', 'member']);
        });

        Gate::define('view-members', function ($user) {
            return in_array($user->role, ['admin', 'management', 'accountant', 'loan_officer']);
        });

        Gate::define('view-accounts', function ($user) {
            return in_array($user->role, ['admin', 'management', 'accountant', 'member']);
        });

        // Admin gates
        Gate::define('manage-users', function ($user) {
            return $user->role === 'admin';
        });

        Gate::define('manage-system-settings', function ($user) {
            return $user->role === 'admin';
        });

        // Management gates
        Gate::define('approve-loans', fn($user) => in_array($user->role, ['admin', 'loan_officer'], true));


        Gate::define('approve-budgets', function ($user) {
            return in_array($user->role, ['admin', 'management']);
        });

        Gate::define('approve-vouchers', function ($user) {
            return in_array($user->role, ['admin', 'management']);
        });

        // Accountant gates
        Gate::define('process-transactions', function ($user) {
            return in_array($user->role, ['admin', 'accountant']);
        });

        Gate::define('generate-reports', function ($user) {
            return in_array($user->role, ['admin', 'management', 'accountant']);
        });

        // Loan Officer gates
        Gate::define('process-loan-applications', fn($user) => in_array($user->role, ['admin', 'loan_officer'], true));
    }
}
