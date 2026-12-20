<?php

namespace App\Services\Accounts;

use App\Models\Transaction;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class BalanceHistoryService
{
    private const EFFECTIVE_STATUSES = ['completed', 'reversed'];

    // Returns an account's balance at the end of the given day, from the last transaction posted on or before it.
    public function balanceAsAt(int $accountId, CarbonInterface|string $date): float
    {
        $cutoff = Carbon::parse($date)->toDateString();

        $balance = $this->effective($accountId)
            ->whereRaw('date(coalesce(processed_at, created_at)) <= ?', [$cutoff])
            ->orderByRaw('coalesce(processed_at, created_at) desc')
            ->orderByDesc('id')
            ->value('balance_after');

        return max(0.0, round((float) $balance, 2));
    }

    // Returns the balance at the end of each month of the year, indexed 1 to 12.
    public function monthEndBalances(int $accountId, int $year): array
    {
        $rows = $this->effective($accountId)
            ->whereRaw('date(coalesce(processed_at, created_at)) <= ?', ["{$year}-12-31"])
            ->selectRaw('balance_after, date(coalesce(processed_at, created_at)) as posted_on')
            ->orderByRaw('coalesce(processed_at, created_at)')
            ->orderBy('id')
            ->get();

        $total = $rows->count();
        $position = 0;
        $running = 0.0;
        $balances = [];

        foreach (range(1, 12) as $month) {
            $monthEnd = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

            while ($position < $total && $rows[$position]->posted_on <= $monthEnd) {
                $running = (float) $rows[$position]->balance_after;
                $position++;
            }

            $balances[$month] = max(0.0, round($running, 2));
        }

        return $balances;
    }

    // Starts a query for the transactions that changed the account's balance.
    private function effective(int $accountId): Builder
    {
        return Transaction::query()
            ->where('account_id', $accountId)
            ->whereIn('status', self::EFFECTIVE_STATUSES);
    }
}
