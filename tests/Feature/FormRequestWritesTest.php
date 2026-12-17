<?php

use App\Models\Account;
use App\Models\Budget;
use App\Models\ChartOfAccount;
use App\Models\PaymentVoucher;
use App\Models\SystemSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Scenario;

// Creates an expense account a budget line can point at.
function budgetLineAccount(): ChartOfAccount
{
    $account = (new ChartOfAccount())->forceFill([
        'account_code' => '51000',
        'account_name' => 'Office Expenses',
        'account_type' => 'expense',
        'account_category' => 'operating_expense',
        'normal_balance' => 'debit',
    ]);
    $account->save();

    return $account;
}

// Builds a valid budget request body for next year.
function budgetPayload(ChartOfAccount $account, float $total = 5000): array
{
    return [
        'budget_year' => now()->year + 1,
        'title' => 'Next year budget',
        'total_budget' => $total,
        'start_date' => now()->addYear()->startOfYear()->toDateString(),
        'end_date' => now()->addYear()->endOfYear()->toDateString(),
        'budget_items' => [['chart_of_account_id' => $account->id, 'budgeted_amount' => 5000]],
    ];
}

it('creates a budget with its lines', function () {
    $account = budgetLineAccount();

    $this->actingAs(Scenario::user('accountant'))
        ->post(route('budgets.store'), budgetPayload($account))
        ->assertSessionHasNoErrors();

    expect(Budget::count())->toBe(1)
        ->and(Budget::first()->budgetItems()->count())->toBe(1);
})->group('writes');

it('rejects a budget whose lines do not add up to the total', function () {
    $account = budgetLineAccount();

    $this->actingAs(Scenario::user('accountant'))
        ->post(route('budgets.store'), budgetPayload($account, 9000))
        ->assertSessionHasErrors('error');

    expect(Budget::count())->toBe(0);
})->group('writes');

it('updates a draft budget keeping its own year', function () {
    $account = budgetLineAccount();
    $user = Scenario::user('accountant');

    $this->actingAs($user)->post(route('budgets.store'), budgetPayload($account));
    $budget = Budget::firstOrFail();

    $this->actingAs($user)
        ->put(route('budgets.update', $budget), array_merge(budgetPayload($account), ['title' => 'Renamed']))
        ->assertSessionHasNoErrors();

    expect($budget->fresh()->title)->toBe('Renamed');
})->group('writes');

it('adds a line to a draft budget', function () {
    $account = budgetLineAccount();
    $user = Scenario::user('admin');

    $this->actingAs($user)->post(route('budgets.store'), budgetPayload($account));
    $budget = Budget::firstOrFail();

    $this->actingAs($user)
        ->postJson(route('budgets.store-item', $budget), ['chart_of_account_id' => $account->id, 'budgeted_amount' => 250])
        ->assertOk();

    expect((float) $budget->fresh()->total_budget)->toBe(5250.0);
})->group('writes');

it('creates a payment voucher and keeps its supporting document', function () {
    Storage::fake('public');

    $this->actingAs(Scenario::user('accountant'))
        ->post(route('vouchers.store'), [
            'voucher_type' => 'operational_expense',
            'payee_name' => 'Stationers Ltd',
            'amount' => 1500,
            'purpose' => 'Stationery',
            'supporting_documents' => [UploadedFile::fake()->create('invoice.pdf', 100, 'application/pdf')],
        ])
        ->assertSessionHasNoErrors();

    $voucher = PaymentVoucher::firstOrFail();

    expect($voucher->payee_name)->toBe('Stationers Ltd')
        ->and($voucher->supporting_documents)->toHaveCount(1);
    Storage::disk('public')->assertExists($voucher->supporting_documents[0]['path']);
})->group('writes');

it('transfers share capital and leaves locked amounts locked', function () {
    $sender = Scenario::member();
    $recipient = Scenario::member();
    $account = Scenario::account($sender, 'share_capital', 1000);
    $account->forceFill(['available_balance' => 700])->save();

    $this->actingAs(Scenario::user('admin'))
        ->post(route('accounts.share-transfer', $account), ['amount' => 400, 'recipient_member_id' => $recipient->id])
        ->assertSessionHasNoErrors();

    $received = Account::where('member_id', $recipient->id)->where('account_type', 'share_capital')->firstOrFail();

    expect((float) $account->fresh()->balance)->toBe(600.0)
        ->and((float) $account->fresh()->available_balance)->toBe(300.0)
        ->and((float) $received->balance)->toBe(400.0);
})->group('writes');

it('refuses a share transfer above the available balance', function () {
    $sender = Scenario::member();
    $recipient = Scenario::member();
    $account = Scenario::account($sender, 'share_capital', 1000);

    $this->actingAs(Scenario::user('admin'))
        ->post(route('accounts.share-transfer', $account), ['amount' => 5000, 'recipient_member_id' => $recipient->id])
        ->assertSessionHasErrors('amount');

    expect((float) $account->fresh()->balance)->toBe(1000.0);
})->group('writes');

it('saves the general settings', function () {
    $this->actingAs(Scenario::user('admin'))
        ->post(route('admin.settings.update-general'), ['sacco_name' => 'SEPU SACCO', 'maintenance_mode' => '1'])
        ->assertSessionHasNoErrors();

    expect(SystemSetting::where('key', 'sacco_name')->value('value'))->toBe('SEPU SACCO');
})->group('writes');