<?php

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Services\Accounts\LedgerService;
use App\Services\Reports\LedgerReportService;
use Carbon\Carbon;
use Tests\Support\Scenario;

beforeEach(function () {
    Scenario::chart();
    (new ChartOfAccount())->forceFill([
        'account_code' => '51000',
        'account_name' => 'Staff Costs',
        'account_type' => 'expense',
        'account_category' => 'operating_expenses',
        'normal_balance' => 'debit',
    ])->save();

    $this->ledger = app(LedgerService::class);
    $this->reports = app(LedgerReportService::class);
    $this->admin = Scenario::user('admin');

    postEntry($this, '2026-01-10', 'Shares paid in', [['11201', 'debit', 10000], ['31000', 'credit', 10000]]);
    postEntry($this, '2026-02-05', 'Loan disbursed', [['11301', 'debit', 5000], ['11201', 'credit', 5000]]);
    postEntry($this, '2026-03-01', 'Loan repaid', [['11201', 'debit', 600], ['11301', 'credit', 500], ['41100', 'credit', 100]]);
    postEntry($this, '2026-03-15', 'Salaries', [['51000', 'debit', 300], ['11201', 'credit', 300]]);
});

// Returns a chart account's id by its code.
function chartId(string $code): int
{
    return (int) ChartOfAccount::where('account_code', $code)->value('id');
}

// Posts a dated journal entry from [code, side, amount] lines.
function postEntry($test, string $date, string $description, array $lines)
{
    $rows = array_map(fn ($line) => ['account' => chartId($line[0]), 'type' => $line[1], 'amount' => $line[2]], $lines);

    return $test->ledger->post($rows, $description, null, null, $test->admin->id, $date);
}

it('lists balances on their normal side and balances to zero', function () {
    $report = $this->reports->trialBalance(Carbon::parse('2026-03-31'));
    $byCode = collect($report['accounts'])->keyBy('account_code');

    expect($byCode['11201']['debit'])->toBe(5300.0)
        ->and($byCode['11301']['debit'])->toBe(4500.0)
        ->and($byCode['31000']['credit'])->toBe(10000.0)
        ->and($byCode['41100']['credit'])->toBe(100.0)
        ->and($byCode['51000']['debit'])->toBe(300.0)
        ->and($report['totals']['debits'])->toBe(10100.0)
        ->and($report['totals']['credits'])->toBe(10100.0)
        ->and($report['balanced'])->toBeTrue();
})->group('reports');

it('only counts entries up to the date asked for', function () {
    $report = $this->reports->trialBalance(Carbon::parse('2026-01-31'));

    expect(collect($report['accounts'])->pluck('account_code')->all())->toBe(['11201', '31000'])
        ->and($report['totals']['debits'])->toBe(10000.0);
})->group('reports');

it('includes opening balances', function () {
    ChartOfAccount::where('account_code', '11201')->update(['opening_balance' => 1000]);
    ChartOfAccount::where('account_code', '31000')->update(['opening_balance' => 1000]);

    $report = $this->reports->trialBalance(Carbon::parse('2026-03-31'));

    expect(collect($report['accounts'])->keyBy('account_code')['11201']['debit'])->toBe(6300.0)->and($report['balanced'])->toBeTrue();
})->group('reports');

it('reports revenue and expenses for a period', function () {
    $report = $this->reports->incomeStatement(Carbon::parse('2026-01-01'), Carbon::parse('2026-03-31'));

    expect($report['totals'])->toBe(['revenue' => 100.0, 'expenses' => 300.0, 'net_surplus' => -200.0]);
})->group('reports');

it('leaves out income and expenses dated outside the period', function () {
    $report = $this->reports->incomeStatement(Carbon::parse('2026-01-01'), Carbon::parse('2026-02-28'));

    expect($report['totals'])->toBe(['revenue' => 0.0, 'expenses' => 0.0, 'net_surplus' => 0.0]);
})->group('reports');

it('balances the balance sheet by adding the unclosed surplus to equity', function () {
    $report = $this->reports->balanceSheet(Carbon::parse('2026-03-31'));

    expect($report['totals']['assets'])->toBe(9800.0)
        ->and($report['totals']['liabilities'])->toBe(0.0)
        ->and($report['unclosed_surplus'])->toBe(-200.0)
        ->and($report['totals']['equity'])->toBe(9800.0)
        ->and($report['balanced'])->toBeTrue();
})->group('reports');

it('shows an empty but balanced sheet before anything was posted', function () {
    $report = $this->reports->balanceSheet(Carbon::parse('2025-12-31'));

    expect($report['totals']['assets'])->toBe(0.0)->and($report['balanced'])->toBeTrue();
})->group('reports');

it('lists an account with a running balance from its opening position', function () {
    $statement = $this->reports->accountStatement(ChartOfAccount::where('account_code', '11201')->first(), Carbon::parse('2026-02-01'), Carbon::parse('2026-03-31'));

    expect($statement['opening_balance'])->toBe(10000.0)
        ->and(array_column($statement['lines'], 'balance'))->toBe([5000.0, 5600.0, 5300.0])
        ->and($statement['total_debit'])->toBe(600.0)
        ->and($statement['total_credit'])->toBe(5300.0)
        ->and($statement['closing_balance'])->toBe(5300.0);
})->group('reports');

it('attributes cash movement to the accounts on the other side and reconciles', function () {
    $report = $this->reports->cashMovements(Carbon::parse('2026-02-01'), Carbon::parse('2026-03-31'));
    $sources = collect($report['sources'])->keyBy('source');

    expect($report['totals'])->toBe(['opening' => 10000.0, 'net_movement' => -4700.0, 'closing' => 5300.0])
        ->and($sources['asset']['total'])->toBe(-4500.0)
        ->and($sources['income_and_expenses']['total'])->toBe(-200.0)
        ->and($report['reconciles'])->toBeTrue();
})->group('reports');

it('counts a reversed entry and its reversal so they cancel', function () {
    Carbon::setTestNow('2026-04-02');
    $salaries = JournalEntry::where('description', 'Salaries')->first();
    $this->ledger->reverse($salaries, 'Posted in error', $this->admin->id);

    $before = $this->reports->incomeStatement(Carbon::parse('2026-01-01'), Carbon::parse('2026-03-31'));
    $after = $this->reports->incomeStatement(Carbon::parse('2026-01-01'), Carbon::parse('2026-04-30'));

    expect($before['totals']['expenses'])->toBe(300.0)->and($after['totals']['expenses'])->toBe(0.0);

    Carbon::setTestNow();
})->group('reports');

it('serves the statements to staff who may generate reports and refuses members', function () {
    $this->actingAs($this->admin)
        ->get(route('reports.financial.trial-balance', ['date' => '2026-03-31']))
        ->assertInertia(fn ($page) => $page->where('report.balanced', true)->where('date', '2026-03-31'));

    $this->actingAs($this->admin)
        ->get(route('reports.financial.income-statement', ['start_date' => '2026-01-01', 'end_date' => '2026-03-31']))
        ->assertInertia(fn ($page) => $page->where('report.totals.net_surplus', -200));

    $this->actingAs($this->admin)
        ->get(route('reports.financial.balance-sheet', ['date' => '2026-03-31']))
        ->assertInertia(fn ($page) => $page->where('report.balanced', true));

    $this->actingAs($this->admin)
        ->get(route('reports.financial.general-ledger', [chartId('11201'), 'start_date' => '2026-02-01', 'end_date' => '2026-03-31']))
        ->assertInertia(fn ($page) => $page->where('report.closing_balance', 5300));

    $this->actingAs(Scenario::member()->user)->get(route('reports.financial.trial-balance'))->assertStatus(302);
})->group('reports');

it('rejects an end date before the start date', function () {
    $this->actingAs($this->admin)
        ->get(route('reports.financial.income-statement', ['start_date' => '2026-03-31', 'end_date' => '2026-01-01']))
        ->assertSessionHasErrors('end_date');
})->group('reports');