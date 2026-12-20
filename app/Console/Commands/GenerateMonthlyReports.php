<?php

namespace App\Console\Commands;

use App\Jobs\GenerateMonthlyReportsJob;
use Illuminate\Console\Command;

class GenerateMonthlyReports extends Command
{
    protected $signature = 'reports:monthly {--month= : The month as Y-m, last month when omitted}';

    protected $description = 'Build the monthly report pack and notify the finance team';

    // Builds the pack straight away for the given month or last month.
    public function handle(): int
    {
        GenerateMonthlyReportsJob::dispatchSync($this->option('month'));

        $this->info('Monthly report pack generated.');

        return self::SUCCESS;
    }
}
