<?php

use App\Models\ChartOfAccount;
use App\Models\JournalEntryLine;
use App\Models\LoanProduct;
use App\Models\User;
use App\Services\Accounts\LedgerService;
use Database\Seeders\ChartOfAccountSeeder;
use Database\Seeders\DatabaseSeeder;
use Tests\Support\Scenario;

it('seeds every ledger account the application posts to', function () {
    $this->seed(ChartOfAccountSeeder::class);

    $missing = [];

    foreach (config('sepu_ledger.accounts') as $role => $code) {
        $account = ChartOfAccount::where('account_code', $code)->first();

        if (! $account || $account->account_type === 'header') {
            $missing[] = "{$role} -> {$code}";
        }
    }

    expect($missing)->toBe([]);
})->group('hygiene');

it('can run the chart seeder again without touching accounts, balances or postings', function () {
    $this->seed(ChartOfAccountSeeder::class);
    $user = Scenario::user('admin');
    app(LedgerService::class)->post([
        ['account' => 'cash', 'type' => 'debit', 'amount' => 500],
        ['account' => 'member_deposits', 'type' => 'credit', 'amount' => 500],
    ], 'Opening test', null, null, $user->id);

    $cash = ChartOfAccount::where('account_code', config('sepu_ledger.accounts.cash'))->first();
    $count = ChartOfAccount::count();
    $lines = JournalEntryLine::count();
    ChartOfAccount::whereKey($cash->id)->update(['account_name' => 'Cash Box (renamed)']);

    $this->seed(ChartOfAccountSeeder::class);

    $after = $cash->fresh();

    expect(ChartOfAccount::count())->toBe($count)
        ->and(JournalEntryLine::count())->toBe($lines)
        ->and($after->id)->toBe($cash->id)
        ->and((float) $after->current_balance)->toBe(500.0)
        ->and($after->account_name)->toBe('Cash Box (renamed)');
})->group('hygiene');

it('seeds a fresh install completely and can be run twice', function () {
    $this->seed(DatabaseSeeder::class);

    $counts = [ChartOfAccount::count(), LoanProduct::count(), User::count()];

    $this->seed(DatabaseSeeder::class);

    expect([ChartOfAccount::count(), LoanProduct::count(), User::count()])->toBe($counts)
        ->and($counts[0])->toBeGreaterThan(0)
        ->and($counts[1])->toBeGreaterThan(0);
})->group('hygiene');
