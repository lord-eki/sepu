<?php

namespace App\Services\Reports;

use App\Models\GeneratedReport;
use App\Models\User;
use App\Support\ErrorMessage;
use App\Support\SheetWriter;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

class MonthlyReportPack
{
    public const TYPE = 'monthly_pack';

    private const SOURCE_LABELS = [
        'income_and_expenses' => 'Income and expenses',
        'asset' => 'Loans and other assets',
        'liability' => 'Deposits and other liabilities',
        'equity' => 'Shares and reserves',
    ];

    public function __construct(
        private LedgerReportService $ledger,
        private OperationalReportService $operations,
    ) {}

    // Builds the month's workbook, saves it on the private disk and records it, replacing an earlier run for the same month.
    public function generate(CarbonInterface $month, ?User $by = null): GeneratedReport
    {
        $from = Carbon::instance($month)->startOfMonth();
        $to = $from->copy()->endOfMonth();
        $path = 'reports/monthly/' . $from->format('Y-m') . '.xlsx';

        try {
            $contents = $this->workbook($from, $to);
            Storage::disk('local')->put($path, $contents);
        } catch (Throwable $e) {
            $this->record($from, $to, null, 0, 'failed', ErrorMessage::from($e), $by);

            throw $e;
        }

        return $this->record($from, $to, $path, strlen($contents), 'completed', null, $by);
    }

    // Saves or updates the record of the month's report.
    private function record(Carbon $from, Carbon $to, ?string $path, int $size, string $status, ?string $error, ?User $by): GeneratedReport
    {
        return GeneratedReport::updateOrCreate(
            ['report_type' => self::TYPE, 'period_start' => $from->toDateString()],
            [
                'period_end' => $to->toDateString(),
                'file_path' => $path,
                'file_size' => $size,
                'status' => $status,
                'error' => $error,
                'generated_by' => $by?->id,
                'generated_at' => now(),
            ]
        );
    }

    // Assembles the seven sheets and returns the xlsx file contents.
    private function workbook(Carbon $from, Carbon $to): string
    {
        $spreadsheet = new Spreadsheet();

        $sheets = [
            'Trial Balance' => $this->trialBalanceRows($to),
            'Income Statement' => $this->incomeStatementRows($from, $to),
            'Balance Sheet' => $this->balanceSheetRows($to),
            'Cash Movements' => $this->cashRows($from, $to),
            'Loan Portfolio' => $this->loanPortfolioRows($from, $to),
            'Member Activity' => $this->memberActivityRows($from, $to),
            'Transactions' => $this->transactionRows($from, $to),
        ];

        foreach (array_keys($sheets) as $index => $title) {
            $sheet = $index === 0 ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $sheet->setTitle($title);
            SheetWriter::fill($sheet, $sheets[$title]);
        }

        $temp = tempnam(sys_get_temp_dir(), 'pack');
        (new Xlsx($spreadsheet))->save($temp);
        $contents = (string) file_get_contents($temp);
        unlink($temp);

        return $contents;
    }

    // Builds the trial balance sheet rows.
    private function trialBalanceRows(Carbon $to): array
    {
        $report = $this->ledger->trialBalance($to);
        $rows = [$this->heading(['Trial balance as at ' . $report['as_of']]), $this->heading(['Code', 'Account', 'Debit', 'Credit'])];

        foreach ($report['accounts'] as $account) {
            $rows[] = ['values' => [$account['account_code'], $account['account_name'], $account['debit'], $account['credit']]];
        }

        $rows[] = $this->heading(['Total', '', $report['totals']['debits'], $report['totals']['credits']]);

        return $rows;
    }

    // Builds the income statement sheet rows.
    private function incomeStatementRows(Carbon $from, Carbon $to): array
    {
        $report = $this->ledger->incomeStatement($from, $to);

        return array_merge(
            [$this->heading(['Income statement ' . $report['start_date'] . ' to ' . $report['end_date']])],
            $this->sectionRows('Revenue', $report['revenue']),
            [$this->heading(['Total revenue', $report['totals']['revenue']])],
            $this->sectionRows('Expenses', $report['expenses']),
            [$this->heading(['Total expenses', $report['totals']['expenses']]), $this->heading(['Net surplus', $report['totals']['net_surplus']])]
        );
    }

    // Builds the balance sheet rows.
    private function balanceSheetRows(Carbon $to): array
    {
        $report = $this->ledger->balanceSheet($to);

        return array_merge(
            [$this->heading(['Balance sheet as at ' . $report['as_of']])],
            $this->sectionRows('Assets', $report['assets']),
            [$this->heading(['Total assets', $report['totals']['assets']])],
            $this->sectionRows('Liabilities', $report['liabilities']),
            [$this->heading(['Total liabilities', $report['totals']['liabilities']])],
            $this->sectionRows('Equity', $report['equity']),
            [
                ['values' => ['Surplus not yet closed', $report['unclosed_surplus']]],
                $this->heading(['Total equity', $report['totals']['equity']]),
                $this->heading(['Total liabilities and equity', $report['totals']['liabilities_and_equity']]),
                ['values' => ['Balanced', $report['balanced'] ? 'Yes' : 'No']],
            ]
        );
    }

    // Builds the cash and bank movement rows.
    private function cashRows(Carbon $from, Carbon $to): array
    {
        $report = $this->ledger->cashMovements($from, $to);
        $rows = [$this->heading(['Cash and bank ' . $report['start_date'] . ' to ' . $report['end_date']]), $this->heading(['Code', 'Account', 'Opening', 'Receipts', 'Payments', 'Closing'])];

        foreach ($report['accounts'] as $account) {
            $rows[] = ['values' => [$account['account_code'], $account['account_name'], $account['opening'], $account['receipts'], $account['payments'], $account['closing']]];
        }

        $rows[] = $this->heading(['Total', '', $report['totals']['opening'], array_sum(array_column($report['accounts'], 'receipts')), array_sum(array_column($report['accounts'], 'payments')), $report['totals']['closing']]);
        $rows[] = ['values' => ['']];
        $rows[] = $this->heading(['Where the cash movement came from']);

        foreach ($report['sources'] as $source) {
            $rows[] = $this->heading([self::SOURCE_LABELS[$source['source']] ?? $source['source'], $source['total']]);

            foreach ($source['accounts'] as $account) {
                $rows[] = ['values' => ["{$account['account_code']} {$account['account_name']}", $account['amount']]];
            }
        }

        return $rows;
    }

    // Builds the loan portfolio rows.
    private function loanPortfolioRows(Carbon $from, Carbon $to): array
    {
        $report = $this->operations->loanPortfolio($from, $to);

        return [
            $this->heading(['Loan portfolio ' . $from->toDateString() . ' to ' . $to->toDateString()]),
            ['values' => ['Running loans', $report['running_loans']]],
            ['values' => ['Defaulted loans', $report['defaulted_loans']]],
            ['values' => ['Loans in arrears', $report['loans_in_arrears']]],
            ['values' => ['Outstanding principal', $report['outstanding_principal']]],
            ['values' => ['Principal over 30 days late', $report['par_30_amount']]],
            ['values' => ['Portfolio at risk over 30 days (%)', $report['par_30_percent']]],
            ['values' => ['Disbursed in the month', $report['disbursed_in_period']]],
            ['values' => ['Principal repaid in the month', $report['principal_repaid_in_period']]],
        ];
    }

    // Builds the member activity rows.
    private function memberActivityRows(Carbon $from, Carbon $to): array
    {
        $report = $this->operations->memberActivity($from, $to);

        return [
            $this->heading(['Member activity ' . $from->toDateString() . ' to ' . $to->toDateString()]),
            ['values' => ['Active members', $report['active_members']]],
            ['values' => ['New members in the month', $report['new_members']]],
            ['values' => ['Members who transacted', $report['members_transacting']]],
            ['values' => ['Activity rate (%)', $report['activity_rate_percent']]],
        ];
    }

    // Builds the transaction summary rows.
    private function transactionRows(Carbon $from, Carbon $to): array
    {
        $report = $this->operations->transactionSummary($from, $to);
        $rows = [$this->heading(['Transactions ' . $from->toDateString() . ' to ' . $to->toDateString()]), $this->heading(['Type', 'Count', 'Amount'])];

        foreach ($report['rows'] as $row) {
            $rows[] = ['values' => [$row['type'], $row['count'], $row['amount']]];
        }

        $rows[] = $this->heading(['Total', $report['total_count'], $report['total_amount']]);

        return $rows;
    }

    // Lays out a statement section as a heading, its categories and their accounts.
    private function sectionRows(string $title, array $section): array
    {
        $rows = [$this->heading([$title])];

        foreach ($section['groups'] as $group) {
            $rows[] = $this->heading(['  ' . ucwords(str_replace('_', ' ', $group['category'])), $group['total']]);

            foreach ($group['accounts'] as $account) {
                $rows[] = ['values' => ["    {$account['account_code']} {$account['account_name']}", $account['amount']]];
            }
        }

        return $rows;
    }

    // Marks a row as bold.
    private function heading(array $values): array
    {
        return ['values' => $values, 'bold' => true];
    }
}