<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\NotificationService;
use App\Services\Reports\MonthlyReportPack;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GenerateMonthlyReportsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    // Takes the month as Y-m, or builds last month's pack when none is given.
    public function __construct(private ?string $month = null) {}

    // Builds the month's report pack and tells the finance team it is ready to download.
    public function handle(MonthlyReportPack $pack, NotificationService $notifications): void
    {
        $month = $this->month
            ? Carbon::createFromFormat('!Y-m', $this->month)
            : now()->subMonthNoOverflow()->startOfMonth();

        $report = $pack->generate($month);

        $recipients = User::whereIn('role', ['admin', 'management', 'accountant'])->where('is_active', true)->get();

        foreach ($recipients as $user) {
            $notifications->create(
                $user->id,
                'Monthly reports ready',
                "The report pack for {$month->format('F Y')} is ready to download.",
                'report',
                'system',
                ['report_id' => $report->id]
            );
        }
    }
}
