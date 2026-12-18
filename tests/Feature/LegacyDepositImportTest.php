<?php

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\Transaction;
use App\Services\Accounts\AccountBalanceService;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Support\Scenario;

beforeEach(function () {
    Scenario::chart();
});

// Builds an uploaded spreadsheet from the given rows.
function depositSheet(array $rows): UploadedFile
{
    $spreadsheet = new Spreadsheet();
    $spreadsheet->getActiveSheet()->fromArray($rows);
    $path = tempnam(sys_get_temp_dir(), 'dep') . '.xlsx';
    (new Xlsx($spreadsheet))->save($path);

    return new UploadedFile($path, 'deposits.xlsx', null, null, true);
}

// Posts the sheet to the import route as an admin.
function importSheet($test, array $rows, int $year = 2025)
{
    return $test->actingAs(Scenario::user('admin'))
        ->post(route('members.deposits.import'), ['year' => $year, 'file' => depositSheet($rows)]);
}

it('imports opening shares and monthly deposits with dated transactions and journal entries', function () {
    $member = Scenario::member(['first_name' => 'Francis', 'middle_name' => 'Peter', 'last_name' => 'Mbuqua']);

    importSheet($this, [['name', 'shares', 'JAN', 'FEB'], ['FRANCIS P. MBUQUA', 5000, 1000, 1500]])->assertSessionHasNoErrors();

    $shares = Account::where('member_id', $member->id)->where('account_type', 'share_capital')->firstOrFail();
    $deposits = Account::where('member_id', $member->id)->where('account_type', 'share_deposits')->firstOrFail();
    $first = Transaction::where('account_id', $deposits->id)->orderBy('id')->firstOrFail();

    expect((float) $shares->balance)->toBe(5000.0)
        ->and((float) $deposits->balance)->toBe(2500.0)
        ->and((float) $deposits->available_balance)->toBe(2500.0)
        ->and($first->processed_at->toDateString())->toBe('2025-01-01')
        ->and(Transaction::whereNull('journal_entry_id')->count())->toBe(0)
        ->and(JournalEntry::count())->toBe(3);
})->group('import');

it('does nothing when the same sheet is uploaded again', function () {
    $member = Scenario::member(['first_name' => 'Francis', 'middle_name' => 'Peter', 'last_name' => 'Mbuqua']);
    $rows = [['name', 'shares', 'JAN'], ['FRANCIS P. MBUQUA', 5000, 1000]];

    importSheet($this, $rows);
    importSheet($this, $rows);

    $deposits = Account::where('member_id', $member->id)->where('account_type', 'share_deposits')->firstOrFail();

    expect((float) $deposits->balance)->toBe(1000.0)
        ->and(JournalEntry::count())->toBe(2);
})->group('import');

it('keeps locked amounts locked when importing into an existing account', function () {
    $member = Scenario::member(['first_name' => 'Jane', 'last_name' => 'Wanjiru']);
    $account = Scenario::account($member, 'share_deposits', 1000);
    $account->forceFill(['available_balance' => 600])->save();

    importSheet($this, [['name', 'JAN'], ['JANE WANJIRU', 1000]]);

    expect((float) $account->fresh()->balance)->toBe(2000.0)
        ->and((float) $account->fresh()->available_balance)->toBe(1600.0);
})->group('import');

it('refuses to guess between members with the same first and last name', function () {
    Scenario::member(['first_name' => 'Samuel', 'middle_name' => 'Gitau', 'last_name' => 'Mutune']);
    Scenario::member(['first_name' => 'Samuel', 'middle_name' => 'Kioko', 'last_name' => 'Mutune']);

    importSheet($this, [['name', 'JAN'], ['SAMUEL MUTUNE', 1000]])
        ->assertSessionHas('import_errors', fn ($errors) => str_contains($errors[0]['errors'][0], 'Several members'));

    expect(Transaction::count())->toBe(0);
})->group('import');

it('identifies the member by membership_id when the name is ambiguous', function () {
    $target = Scenario::member(['first_name' => 'Samuel', 'middle_name' => 'Gitau', 'last_name' => 'Mutune']);
    Scenario::member(['first_name' => 'Samuel', 'middle_name' => 'Kioko', 'last_name' => 'Mutune']);

    importSheet($this, [['name', 'membership_id', 'JAN'], ['SAMUEL MUTUNE', $target->membership_id, 1000]])->assertSessionHasNoErrors();

    $deposits = Account::where('member_id', $target->id)->where('account_type', 'share_deposits')->firstOrFail();

    expect((float) $deposits->balance)->toBe(1000.0);
})->group('import');

it('refuses to backdate before an account already has later activity', function () {
    $member = Scenario::member(['first_name' => 'Jane', 'last_name' => 'Wanjiru']);
    $account = Scenario::account($member, 'share_deposits', 0);
    app(AccountBalanceService::class)->credit($account->id, 100, ['processed_by' => Scenario::user('admin')->id]);

    importSheet($this, [['name', 'JAN'], ['JANE WANJIRU', 1000]])
        ->assertSessionHas('import_errors', fn ($errors) => str_contains($errors[0]['errors'][0], 'already has transactions after'));

    expect(Transaction::where('account_id', $account->id)->count())->toBe(1);
})->group('import');