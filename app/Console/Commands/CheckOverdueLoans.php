<?php

namespace App\Console\Commands;

use App\Jobs\CheckOverdueLoansJob;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class CheckOverdueLoans extends Command
{
    protected $signature = 'loans:check-overdue {--date= : Check as of this date (Y-m-d), today when omitted}';

    protected $description = 'Mark overdue instalments, accrue penalties, update arrears and default loans';

    // Runs the overdue check straight away, for a given date or today.
    public function handle(): int
    {
        $date = $this->option('date') ? Carbon::parse($this->option('date')) : null;

        CheckOverdueLoansJob::dispatchSync($date);

        $this->info('Overdue loan check finished. See the log for the summary.');

        return self::SUCCESS;
    }
}
