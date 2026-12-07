<?php

use App\Jobs\GenerateMonthlyReportsJob;
use App\Models\Account;
use App\Models\ChartOfAccount;
use App\Models\GeneratedReport;
use App\Models\Member;
use App\Models\Notification;
use App\Models\Transaction;
use App\Services\Accounts\LedgerService;
use App\Services\Reports\MonthlyReportPack;
use Carbon\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\Support\Scenario;

beforeEach(function () {
    Storage::fake('local');
    Scenario::chart();
    (new ChartOfAccount())->forceFill([
        'account_code' => '51000', 'account_name' => 'Staff Costs', 'account_type' => 'expense',
        'account_category' => 'operating_expenses', 'normal_balance' => 'debit',
    ])->save();

    $this->admin = Scenario::user('admin');
    $this->accountant = Scenario::user('accountant');
    $this->management = Scenario::user('management');
    $this->member = Scenario::member();
    $this->pack = app(MonthlyReportPack::class);

    packEntry($this, '2026-01-10', 'Shares paid in', [['11201', 'debit', 10000], ['31000', 'credit', 10000]]);
    packEntry($this, '2026-02-05', 'Loan disbursed', [['11301', 'debit', 5000], ['11201', 'credit', 5000]]);
    packEntry($this, '2026-03-01', 'Loan repaid', [['11201', 'debit', 600], ['11301', 'credit', 500], ['41100', 'credit', 100]]);
    packEntry($this, '2026-03-15', 'Salaries', [['51000', 'debit', 300], ['11201', 'credit', 300]]);
});

afterEach(fn () => Carbon::setTestNow());

// Posts a dated journal entry from [code, side, amount] lines.
function packEntry($test, string $date, string $description, array $lines): void
{
    $rows = array_map(fn ($line) => [
        'account' => (int) ChartOfAccount::where('account_code', $line[0])->value('id'),
        'type' => $line[1],
        'amount' => $line[2],
    ], $lines);

    app(LedgerService::class)->post($rows, $description, null, null, $test->admin->id, $date);
}

// Opens a generated report's workbook from the fake disk.
function openPack(GeneratedReport $report)
{
    return IOFactory::load(Storage::disk('local')->path($report->file_path));
}

// Finds the row number of a label in column A of a sheet.
function labelRow(Worksheet $sheet, string $label): ?int
{
    foreach ($sheet->toArray(null, false, false, false) as $index => $row) {
        if (trim((string) $row[0]) === $label) {
            return $index + 1;
        }
    }

    return null;
}

// Reads the number beside a label in column B.
function valueBeside(Worksheet $sheet, string $label): mixed
{
    return $sheet->getCell('B' . labelRow($sheet, $label))->getValue();
}

// Creates a completed transaction for a member in a given date.
function packTransaction($test, Member $member, Account $account, string $type, float $amount, string $date, string $status = 'completed'): void
{
    static $n = 0;

    (new Transaction())->forceFill([
        'transaction_id' => 'PACK-' . ++$n,
        'account_id' => $account->id,
        'member_id' => $member->id,
        'transaction_type' => $type,
        'amount' => $amount,
        'balance_before' => 0,
        'balance_after' => $amount,
        'description' => 'Test',
        'status' => $status,
        'processed_at' => $date . ' 10:00:00',
    ])->save();
}

it('saves the workbook with its seven sheets and records it', function () {
    $report = $this->pack->generate(Carbon::parse('2026-03-15'), $this->accountant);

    Storage::disk('local')->assertExists($report->file_path);

    expect($report->status)->toBe('completed')
        ->and($report->period_start->toDateString())->toBe('2026-03-01')
        ->and($report->period_end->toDateString())->toBe('2026-03-31')
        ->and($report->file_size)->toBeGreaterThan(0)
        ->and(openPack($report)->getSheetNames())->toBe(['Trial Balance', 'Income Statement', 'Balance Sheet', 'Cash Movements', 'Loan Portfolio', 'Member Activity', 'Transactions']);
})->group('reports');

it('takes the income statement from the ledger for that month only', function () {
    $sheet = openPack($this->pack->generate(Carbon::parse('2026-03-01')))->getSheetByName('Income Statement');

    expect(valueBeside($sheet, 'Total revenue'))->toEqual(100)
        ->and(valueBeside($sheet, 'Total expenses'))->toEqual(300)
        ->and(valueBeside($sheet, 'Net surplus'))->toEqual(-200);
})->group('reports');

it('balances the trial balance and balance sheet at month end', function () {
    $book = openPack($this->pack->generate(Carbon::parse('2026-03-01')));
    $trial = $book->getSheetByName('Trial Balance');
    $row = labelRow($trial, 'Total');
    $balance = $book->getSheetByName('Balance Sheet');

    expect($trial->getCell("C{$row}")->getValue())->toEqual(10100)
        ->and($trial->getCell("D{$row}")->getValue())->toEqual(10100)
        ->and(valueBeside($balance, 'Total assets'))->toEqual(9800)
        ->and(valueBeside($balance, 'Total liabilities and equity'))->toEqual(9800)
        ->and(valueBeside($balance, 'Balanced'))->toBe('Yes');
})->group('reports');

it('keeps one record and replaces the file when a month is generated again', function () {
    $this->pack->generate(Carbon::parse('2026-03-01'));
    $this->pack->generate(Carbon::parse('2026-03-20'));

    expect(GeneratedReport::count())->toBe(1);
})->group('reports');

it('reports the loan book with portfolio at risk', function () {
    $first = Scenario::loan(Scenario::member());
    $second = Scenario::loan(Scenario::member());
    $first->update(['days_in_arrears' => 45, 'disbursement_date' => '2026-03-10', 'approved_amount' => 2000]);

    $sheet = openPack($this->pack->generate(Carbon::parse('2026-03-01')))->getSheetByName('Loan Portfolio');

    expect(valueBeside($sheet, 'Running loans'))->toEqual(2)
        ->and(valueBeside($sheet, 'Loans in arrears'))->toEqual(1)
        ->and(valueBeside($sheet, 'Outstanding principal'))->toEqual(4000)
        ->and(valueBeside($sheet, 'Portfolio at risk over 30 days (%)'))->toEqual(50)
        ->and(valueBeside($sheet, 'Disbursed in the month'))->toEqual(2000);
})->group('reports');

it('counts members who joined and who transacted in the month', function () {
    $joined = Scenario::member();
    $joined->update(['membership_date' => '2026-03-05']);
    $this->member->update(['membership_date' => '2025-01-01']);
    packTransaction($this, $joined, Scenario::account($joined, 'share_deposits'), 'deposit', 500, '2026-03-20');
    packTransaction($this, $joined, Account::where('member_id', $joined->id)->first(), 'deposit', 100, '2026-04-02');

    $sheet = openPack($this->pack->generate(Carbon::parse('2026-03-01')))->getSheetByName('Member Activity');

    expect(valueBeside($sheet, 'Active members'))->toEqual(Member::where('membership_status', 'active')->count())
        ->and(valueBeside($sheet, 'New members in the month'))->toEqual(1)
        ->and(valueBeside($sheet, 'Members who transacted'))->toEqual(1);
})->group('reports');

it('totals only completed transactions of the month by type', function () {
    $account = Scenario::account($this->member, 'share_deposits');
    packTransaction($this, $this->member, $account, 'deposit', 500, '2026-03-02');
    packTransaction($this, $this->member, $account, 'deposit', 300, '2026-03-12');
    packTransaction($this, $this->member, $account, 'deposit', 100, '2026-03-13', 'pending');
    packTransaction($this, $this->member, $account, 'deposit', 50, '2026-04-01');

    $sheet = openPack($this->pack->generate(Carbon::parse('2026-03-01')))->getSheetByName('Transactions');
    $row = labelRow($sheet, 'deposit');

    expect($sheet->getCell("B{$row}")->getValue())->toEqual(2)->and($sheet->getCell("C{$row}")->getValue())->toEqual(800);
})->group('reports');

it('builds the pack from the job and tells the finance team, not members', function () {
    GenerateMonthlyReportsJob::dispatchSync('2026-03');

    $report = GeneratedReport::first();

    expect($report->status)->toBe('completed')
        ->and(Notification::where('title', 'Monthly reports ready')->pluck('user_id')->sort()->values()->all())
        ->toEqual(collect([$this->admin->id, $this->accountant->id, $this->management->id])->sort()->values()->all());
})->group('reports');

it('defaults to last month when no month is given', function () {
    Carbon::setTestNow('2026-04-01 10:00:00');

    GenerateMonthlyReportsJob::dispatchSync();

    expect(GeneratedReport::first()->period_start->toDateString())->toBe('2026-03-01');
})->group('reports');

it('runs from the artisan command', function () {
    $this->artisan('reports:monthly', ['--month' => '2026-03'])->assertSuccessful();

    expect(GeneratedReport::count())->toBe(1);
})->group('reports');

it('lets finance staff list and download packs and keeps members out', function () {
    $report = $this->pack->generate(Carbon::parse('2026-03-01'));

    $this->actingAs($this->accountant)
        ->get(route('reports.generated.index'))
        ->assertInertia(fn ($page) => $page->has('reports', 1));

    $this->actingAs($this->accountant)
        ->get(route('reports.generated.download', $report))
        ->assertDownload('SEPU-monthly-reports-2026-03.xlsx');

    $this->actingAs($this->member->user)->get(route('reports.generated.download', $report))->assertStatus(302);
})->group('reports');

it('answers a download for a missing file with not found', function () {
    $report = $this->pack->generate(Carbon::parse('2026-03-01'));
    Storage::disk('local')->delete($report->file_path);

    $this->actingAs($this->accountant)->get(route('reports.generated.download', $report))->assertNotFound();
})->group('reports');

it('queues a pack for a chosen month and refuses a future one', function () {
    Queue::fake();

    $this->actingAs($this->accountant)->post(route('reports.generated.generate'), ['month' => '2026-03'])->assertSessionHasNoErrors();

    Queue::assertPushed(GenerateMonthlyReportsJob::class);

    $this->actingAs($this->accountant)
        ->post(route('reports.generated.generate'), ['month' => now()->addMonths(2)->format('Y-m')])
        ->assertSessionHasErrors('month');
})->group('reports');