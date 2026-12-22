<?php

namespace App\Http\Middleware;

use App\Models\Member;
use App\Models\Notification;
use App\Models\PaymentVoucher;
use App\Models\Transaction;
use App\Services\Settings\SaccoRules;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');
        $user = $request->user();
        $isStaff = $user && in_array($user->role, [
            'admin',
            'management',
            'accountant',
        ], true);

        $notificationCounts = [
            'unread_notifications' => $user
                ? Notification::where('user_id', $user->id)
                ->where('is_read', false)
                ->count()
                : 0,

            'pending_transactions' => $isStaff
                ? Transaction::where('status', 'pending')->count()
                : 0,

            'pending_vouchers' => $isStaff
                ? PaymentVoucher::where('status', 'pending')->count()
                : 0,
        ];


        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'notificationCounts' => $notificationCounts,
            'saccoRules' => fn() => $request->user() ? app(SaccoRules::class)->activationRequirements() : null,
            'auth' => [
                'user' => $request->user() ? array_merge(
                    $request->user()->toArray(),
                    [
                        'active_role' => session('acting_as_role', $request->user()->role),
                    ]
                ) : null,

                'member' => $request->user()
                    ? Member::where('user_id', $request->user()->id)->first()
                    : null,
            ],

            'status' => fn() => $request->session()->get('status'),
            'ziggy' => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',

            'can' => [
                'view-dashboard' => Gate::allows('view-dashboard'),
                'view-dividends' => Gate::allows('view-dividends'),
                'view-budgets' => Gate::allows('view-budgets'),
                'view-vouchers' => Gate::allows('view-vouchers'),
                'view-loans' => Gate::allows('view-loans'),
                'view-members' => Gate::allows('view-members'),
                'view-accounts' => Gate::allows('view-accounts'),
            ],
            'flash' => [
                'success' => fn() => $request->session()->get('success'),
                'error' => fn() => $request->session()->get('error'),
            ],
            'import_errors' => fn() => $request->session()->get('import_errors'),
        ];
    }
}
