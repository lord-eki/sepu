<?php

use App\Jobs\CheckOverdueLoansJob;
use App\Jobs\GenerateMonthlyReportsJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new CheckOverdueLoansJob)->dailyAt('01:00')->withoutOverlapping();
Schedule::job(new GenerateMonthlyReportsJob)->monthlyOn(1, '02:00')->withoutOverlapping();
