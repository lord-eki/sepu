<?php

namespace App\Services\Reports;

use App\Models\Loan;
use App\Models\Member;
use App\Models\Transaction;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class OperationalReportService
{
    // Summarises the loan book: what is outstanding, what is at risk, and what moved in the period.
    public function loanPortfolio(CarbonInterface $from, CarbonInterface $to): array
    {
        $running = fn () => Loan::whereIn('status', Loan::RUNNING_STATUSES);
        $principal = round((float) $running()->sum('principal_balance'), 2);
        $atRisk = round((float) $running()->where('days_in_arrears', '>', 30)->sum('principal_balance'), 2);

        return [
            'running_loans' => $running()->count(),
            'defaulted_loans' => Loan::where('status', 'defaulted')->count(),
            'loans_in_arrears' => $running()->where('days_in_arrears', '>', 0)->count(),
            'outstanding_principal' => $principal,
            'par_30_amount' => $atRisk,
            'par_30_percent' => $principal > 0 ? round($atRisk / $principal * 100, 2) : 0.0,
            'disbursed_in_period' => round((float) Loan::whereBetween('disbursement_date', [$from->toDateString(), $to->toDateString()])->sum('approved_amount'), 2),
            'principal_repaid_in_period' => $this->principalRepaid($from, $to),
        ];
    }

    // Counts the active members, the members who joined in the period and those who transacted in it.
    public function memberActivity(CarbonInterface $from, CarbonInterface $to): array
    {
        $active = Member::where('membership_status', 'active')->count();
        $transacting = Transaction::where('status', 'completed')
            ->whereBetween('processed_at', [$from, $to])
            ->distinct()
            ->count('member_id');

        return [
            'active_members' => $active,
            'new_members' => Member::whereBetween('membership_date', [$from->toDateString(), $to->toDateString()])->count(),
            'members_transacting' => $transacting,
            'activity_rate_percent' => $active > 0 ? round($transacting / $active * 100, 2) : 0.0,
        ];
    }

    // Totals the completed transactions of the period by type.
    public function transactionSummary(CarbonInterface $from, CarbonInterface $to): array
    {
        $rows = Transaction::where('status', 'completed')
            ->whereBetween('processed_at', [$from, $to])
            ->groupBy('transaction_type')
            ->orderBy('transaction_type')
            ->selectRaw('transaction_type, count(*) as total_count, sum(amount) as total_amount')
            ->get()
            ->map(fn ($row) => ['type' => $row->transaction_type, 'count' => (int) $row->total_count, 'amount' => round((float) $row->total_amount, 2)])
            ->all();

        return [
            'rows' => $rows,
            'total_count' => array_sum(array_column($rows, 'count')),
            'total_amount' => round(array_sum(array_column($rows, 'amount')), 2),
        ];
    }

    // Adds up the principal repaid on loan accounts in the period.
    private function principalRepaid(CarbonInterface $from, CarbonInterface $to): float
    {
        return round((float) DB::table('transactions')
            ->join('accounts', 'accounts.id', '=', 'transactions.account_id')
            ->where('accounts.account_type', 'loan_outstanding')
            ->where('transactions.transaction_type', 'loan_repayment')
            ->where('transactions.status', 'completed')
            ->whereBetween('transactions.processed_at', [$from, $to])
            ->sum('transactions.amount'), 2);
    }
}
