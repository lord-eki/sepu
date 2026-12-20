<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Services\Accounts\BalanceHistoryService;
use Illuminate\Console\Command;

class BalanceHistoryCheck extends Command
{
    protected $signature = 'sepu:balance-history-check';

    protected $description = 'Compare each account balance with the balance its latest completed transaction recorded';

    // Lists accounts whose stored balance differs from their transaction history.
    public function handle(BalanceHistoryService $history): int
    {
        $rows = [];

        foreach (Account::orderBy('id')->cursor() as $account) {
            $recorded = $history->balanceAsAt($account->id, today());

            if (abs((float) $account->balance - $recorded) > 0.005) {
                $rows[] = [$account->account_number, $account->account_type, $account->balance, $recorded];
            }
        }

        if ($rows === []) {
            $this->info('Every account balance matches its transaction history.');

            return self::SUCCESS;
        }

        $this->table(['Account', 'Type', 'Stored balance', 'History says'], $rows);

        return self::FAILURE;
    }
}
