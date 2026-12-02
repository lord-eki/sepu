<?php

namespace App\Jobs;

use App\Services\Loans\OverdueLoanService;
use App\Services\NotificationService;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

class CheckOverdueLoansJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // Takes the date to check as of, which is today when none is given.
    public function __construct(private ?CarbonInterface $asOf = null) {}

    // Runs the overdue check and notifies members whose loans are a whole number of weeks late.
    public function handle(OverdueLoanService $overdue, NotificationService $notifications): void
    {
        $result = $overdue->run($this->asOf ?? now());

        foreach ($result['reminders'] as $reminder) {
            $notifications->create(
                $reminder['user_id'],
                'Overdue Loan Payment',
                "Your loan {$reminder['loan_number']} has KES " . number_format($reminder['amount'], 2) . " overdue, {$reminder['days_late']} days late. Please pay to avoid further penalties.",
                'loan',
                'system'
            );
        }

        Log::info('Overdue loan check finished', Arr::except($result, 'reminders'));
    }
}