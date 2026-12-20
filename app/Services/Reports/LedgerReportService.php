<?php

namespace App\Services\Reports;

use App\Models\ChartOfAccount;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LedgerReportService
{
    private const COUNTED_STATUSES = ['posted', 'reversed'];

    public function trialBalance(CarbonInterface $asOf, bool $includeZero = false): array
    {
        $movements = $this->movements(null, $asOf);
        $rows = [];

        foreach ($this->accounts() as $account) {
            $balance = $this->balanceOf($account, $movements->get($account->id), true);

            if (! $includeZero && abs($balance) < 0.005) {
                continue;
            }

            $onNormalSide = $balance >= 0;
            $debitSide = ($account->normal_balance === 'debit') === $onNormalSide;

            $rows[] = [
                'account_id' => $account->id,
                'account_code' => $account->account_code,
                'account_name' => $account->account_name,
                'account_type' => $account->account_type,
                'debit' => $debitSide ? round(abs($balance), 2) : 0.0,
                'credit' => $debitSide ? 0.0 : round(abs($balance), 2),
            ];
        }

        $debits = round(array_sum(array_column($rows, 'debit')), 2);
        $credits = round(array_sum(array_column($rows, 'credit')), 2);

        return [
            'as_of' => $asOf->toDateString(),
            'accounts' => $rows,
            'totals' => ['debits' => $debits, 'credits' => $credits, 'difference' => round($debits - $credits, 2)],
            'balanced' => abs($debits - $credits) < 0.005,
        ];
    }

    // Reports revenue and expenses between two dates, grouped by category, with the surplus or deficit.
    public function incomeStatement(CarbonInterface $from, CarbonInterface $to): array
    {
        $movements = $this->movements($from, $to);
        $revenue = $this->section('revenue', $movements, false);
        $expenses = $this->section('expense', $movements, false);

        return [
            'start_date' => $from->toDateString(),
            'end_date' => $to->toDateString(),
            'revenue' => $revenue,
            'expenses' => $expenses,
            'totals' => [
                'revenue' => $revenue['total'],
                'expenses' => $expenses['total'],
                'net_surplus' => round($revenue['total'] - $expenses['total'], 2),
            ],
        ];
    }

    // Reports assets, liabilities and equity as at a date, adding the surplus not yet closed into equity.
    public function balanceSheet(CarbonInterface $asOf): array
    {
        $movements = $this->movements(null, $asOf);

        $assets = $this->section(['asset', 'contra_asset'], $movements, true);
        $liabilities = $this->section('liability', $movements, true);
        $equity = $this->section('equity', $movements, true);
        $surplus = round($this->section('revenue', $movements, true)['total'] - $this->section('expense', $movements, true)['total'], 2);

        $totalEquity = round($equity['total'] + $surplus, 2);

        return [
            'as_of' => $asOf->toDateString(),
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'unclosed_surplus' => $surplus,
            'totals' => [
                'assets' => $assets['total'],
                'liabilities' => $liabilities['total'],
                'equity' => $totalEquity,
                'liabilities_and_equity' => round($liabilities['total'] + $totalEquity, 2),
            ],
            'balanced' => abs($assets['total'] - ($liabilities['total'] + $totalEquity)) < 0.005,
        ];
    }

    // Lists every posting on one account between two dates with a running balance.
    public function accountStatement(ChartOfAccount $account, CarbonInterface $from, CarbonInterface $to): array
    {
        $before = $this->movements(null, $from->copy()->subDay())->get($account->id);
        $opening = $this->balanceOf($account, $before, true);
        $running = $opening;
        $debits = 0.0;
        $credits = 0.0;
        $lines = [];

        $postings = DB::table('journal_entry_lines as l')
            ->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->where('l.account_id', $account->id)
            ->whereIn('e.status', self::COUNTED_STATUSES)
            ->whereNull('e.deleted_at')
            ->whereBetween('e.entry_date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('e.entry_date')->orderBy('e.id')->orderBy('l.id')
            ->get(['e.entry_date', 'e.entry_number', 'e.description', 'l.entry_type', 'l.amount']);

        foreach ($postings as $posting) {
            $amount = (float) $posting->amount;
            $isDebit = $posting->entry_type === 'debit';
            $running = round($running + ($isDebit === ($account->normal_balance === 'debit') ? $amount : -$amount), 2);
            $isDebit ? $debits += $amount : $credits += $amount;

            $lines[] = [
                'date' => (string) $posting->entry_date,
                'entry_number' => $posting->entry_number,
                'description' => $posting->description,
                'debit' => $isDebit ? $amount : 0.0,
                'credit' => $isDebit ? 0.0 : $amount,
                'balance' => $running,
            ];
        }

        return [
            'account' => ['id' => $account->id, 'code' => $account->account_code, 'name' => $account->account_name, 'normal_balance' => $account->normal_balance],
            'start_date' => $from->toDateString(),
            'end_date' => $to->toDateString(),
            'opening_balance' => $opening,
            'lines' => $lines,
            'total_debit' => round($debits, 2),
            'total_credit' => round($credits, 2),
            'closing_balance' => $running,
        ];
    }

    // Reports the cash and bank accounts' opening, receipts, payments and closing, and where the cash movement came from.
    public function cashMovements(CarbonInterface $from, CarbonInterface $to): array
    {
        $codes = array_filter([config('sepu_ledger.accounts.cash'), config('sepu_ledger.accounts.bank')]);
        $cashAccounts = ChartOfAccount::whereIn('account_code', $codes)->get();
        $cashIds = $cashAccounts->pluck('id')->all();

        $before = $this->movements(null, $from->copy()->subDay());
        $during = $this->movements($from, $to);
        $upToEnd = $this->movements(null, $to);
        $accounts = [];

        foreach ($cashAccounts as $account) {
            $opening = $this->balanceOf($account, $before->get($account->id), true);
            $closing = $this->balanceOf($account, $upToEnd->get($account->id), true);

            $accounts[] = [
                'account_code' => $account->account_code,
                'account_name' => $account->account_name,
                'opening' => $opening,
                'receipts' => round((float) ($during->get($account->id)->debit ?? 0), 2),
                'payments' => round((float) ($during->get($account->id)->credit ?? 0), 2),
                'closing' => $closing,
            ];
        }

        $opening = round(array_sum(array_column($accounts, 'opening')), 2);
        $closing = round(array_sum(array_column($accounts, 'closing')), 2);
        $sources = $this->cashSources($cashIds, $from, $to);

        return [
            'start_date' => $from->toDateString(),
            'end_date' => $to->toDateString(),
            'accounts' => $accounts,
            'sources' => $sources,
            'totals' => [
                'opening' => $opening,
                'net_movement' => round($closing - $opening, 2),
                'closing' => $closing,
            ],
            'reconciles' => abs(array_sum(array_column($sources, 'total')) - ($closing - $opening)) < 0.005,
        ];
    }

    // Sums each account's debits and credits for entries dated within the range, keyed by account id.
    private function movements(?CarbonInterface $from, CarbonInterface $to): Collection
    {
        return DB::table('journal_entry_lines as l')
            ->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->whereIn('e.status', self::COUNTED_STATUSES)
            ->whereNull('e.deleted_at')
            ->when($from, fn ($query) => $query->where('e.entry_date', '>=', $from->toDateString()))
            ->where('e.entry_date', '<=', $to->toDateString())
            ->groupBy('l.account_id')
            ->selectRaw("l.account_id, sum(case when l.entry_type = 'debit' then l.amount else 0 end) as debit, sum(case when l.entry_type = 'credit' then l.amount else 0 end) as credit")
            ->get()
            ->keyBy('account_id');
    }

    // Returns every postable account in code order.
    private function accounts(): Collection
    {
        return ChartOfAccount::where('account_type', '!=', 'header')->orderBy('account_code')->get();
    }

    // Works out an account's balance on its normal side, optionally including its opening balance.
    private function balanceOf(ChartOfAccount $account, ?object $movement, bool $withOpening): float
    {
        $debit = (float) ($movement->debit ?? 0);
        $credit = (float) ($movement->credit ?? 0);
        $net = $account->normal_balance === 'debit' ? $debit - $credit : $credit - $debit;

        return round(($withOpening ? (float) $account->opening_balance : 0) + $net, 2);
    }

    // Builds a report section of accounts of the given types, grouped by category, with contra accounts deducted.
    private function section(string|array $types, Collection $movements, bool $withOpening): array
    {
        $groups = [];

        foreach ($this->accounts()->whereIn('account_type', (array) $types) as $account) {
            $balance = $this->balanceOf($account, $movements->get($account->id), $withOpening);

            if (abs($balance) < 0.005) {
                continue;
            }

            $amount = $account->account_type === 'contra_asset' ? -$balance : $balance;
            $category = $account->account_category ?: 'other';

            $groups[$category]['category'] = $category;
            $groups[$category]['accounts'][] = ['account_id' => $account->id, 'account_code' => $account->account_code, 'account_name' => $account->account_name, 'amount' => $amount];
            $groups[$category]['total'] = round(($groups[$category]['total'] ?? 0) + $amount, 2);
        }

        return ['groups' => array_values($groups), 'total' => round(array_sum(array_column($groups, 'total')), 2)];
    }

    // Attributes the cash movement of each entry to the non-cash accounts on the other side of it.
    private function cashSources(array $cashIds, CarbonInterface $from, CarbonInterface $to): array
    {
        $entryIds = DB::table('journal_entry_lines as l')
            ->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->whereIn('l.account_id', $cashIds)
            ->whereIn('e.status', self::COUNTED_STATUSES)
            ->whereNull('e.deleted_at')
            ->whereBetween('e.entry_date', [$from->toDateString(), $to->toDateString()])
            ->pluck('l.journal_entry_id')
            ->unique();

        $effects = [];

        foreach (DB::table('journal_entry_lines')->whereIn('journal_entry_id', $entryIds)->whereNotIn('account_id', $cashIds)->get() as $line) {
            $effects[$line->account_id] = ($effects[$line->account_id] ?? 0) - ($line->entry_type === 'debit' ? (float) $line->amount : -(float) $line->amount);
        }

        $sections = [];

        foreach (ChartOfAccount::whereIn('id', array_keys($effects))->orderBy('account_code')->get() as $account) {
            $amount = round($effects[$account->id], 2);
            $key = in_array($account->account_type, ['revenue', 'expense'], true) ? 'income_and_expenses' : $account->account_type;

            $sections[$key]['source'] = $key;
            $sections[$key]['accounts'][] = ['account_code' => $account->account_code, 'account_name' => $account->account_name, 'amount' => $amount];
            $sections[$key]['total'] = round(($sections[$key]['total'] ?? 0) + $amount, 2);
        }

        return array_values($sections);
    }
}
