<?php

use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\PaymentVoucher;
use Tests\Support\Scenario;

beforeEach(function () {
    config(['sepu.maker_checker' => true]);
    Scenario::chart();
});

// Returns the miscellaneous expense account, creating it when the test chart lacks it.
function miscExpense(): ChartOfAccount
{
    $account = ChartOfAccount::where('account_code', '51500')->first() ?? (new ChartOfAccount())->forceFill([
        'account_code' => '51500',
        'account_name' => 'Miscellaneous Expenses',
        'account_type' => 'expense',
        'account_category' => 'operating_expense',
        'normal_balance' => 'debit',
    ]);
    $account->save();

    return $account;
}

// Creates a voucher already approved by an admin.
function approvedVoucher(array $overrides = []): PaymentVoucher
{
    return PaymentVoucher::create(array_merge([
        'voucher_number' => 'PV-' . uniqid(),
        'voucher_type' => 'operational_expense',
        'payee_name' => 'Stationers Ltd',
        'amount' => 1500,
        'purpose' => 'Stationery',
        'status' => 'approved',
        'created_by' => Scenario::user('accountant')->id,
        'approved_by' => Scenario::user('admin')->id,
        'approval_date' => now(),
    ], $overrides));
}

// Creates a budget line of the given size on the expense account.
function budgetLine(ChartOfAccount $account, float $amount): BudgetItem
{
    $budget = Budget::create([
        'budget_year' => now()->year,
        'title' => 'Operating budget',
        'total_budget' => $amount,
        'status' => 'approved',
        'start_date' => now()->startOfYear()->toDateString(),
        'end_date' => now()->endOfYear()->toDateString(),
        'created_by' => Scenario::user('admin')->id,
    ]);

    return BudgetItem::create([
        'budget_id' => $budget->id,
        'chart_of_account_id' => $account->id,
        'category' => 'operating_expense',
        'item_name' => $account->account_name,
        'budgeted_amount' => $amount,
        'spent_amount' => 0,
        'remaining_amount' => $amount,
    ]);
}

it('pays a voucher by debiting the budget line account and crediting cash', function () {
    $expense = miscExpense();
    $item = budgetLine($expense, 5000);
    $voucher = approvedVoucher(['budget_item_id' => $item->id]);

    $this->actingAs(Scenario::user('accountant'))
        ->post(route('vouchers.pay', $voucher), ['payment_method' => 'cash'])
        ->assertSessionHasNoErrors();

    $entry = JournalEntry::where('reference_type', PaymentVoucher::class)->where('reference_id', $voucher->id)->firstOrFail();
    $lines = JournalEntryLine::where('journal_entry_id', $entry->id)->get();
    $cash = ChartOfAccount::where('account_code', '11100')->firstOrFail();

    expect($voucher->fresh()->status)->toBe('paid')
        ->and($lines->firstWhere('entry_type', 'debit')->account_id)->toEqual($expense->id)
        ->and($lines->firstWhere('entry_type', 'credit')->account_id)->toEqual($cash->id)
        ->and((float) $item->fresh()->spent_amount)->toBe(1500.0)
        ->and((float) $item->fresh()->remaining_amount)->toBe(3500.0);
})->group('vouchers');

it('cannot pay the same voucher twice', function () {
    $voucher = approvedVoucher();
    $payer = Scenario::user('accountant');
    $payload = ['payment_method' => 'cash', 'debit_account_id' => miscExpense()->id];

    $this->actingAs($payer)->post(route('vouchers.pay', $voucher), $payload)->assertSessionHasNoErrors();
    $this->actingAs($payer)->post(route('vouchers.pay', $voucher), $payload)->assertSessionHasErrors('error');

    expect(JournalEntry::where('reference_id', $voucher->id)->where('reference_type', PaymentVoucher::class)->count())->toBe(1);
})->group('vouchers');

it('asks for an expense account when the voucher has no budget line', function () {
    $voucher = approvedVoucher();

    $this->actingAs(Scenario::user('accountant'))
        ->post(route('vouchers.pay', $voucher), ['payment_method' => 'cash'])
        ->assertSessionHasErrors('error');

    expect($voucher->fresh()->status)->toBe('approved');
})->group('vouchers');

it('refuses to pay above what is left on the budget line', function () {
    $item = budgetLine(miscExpense(), 5000);
    $item->forceFill(['spent_amount' => 4900, 'remaining_amount' => 100])->save();
    $voucher = approvedVoucher(['budget_item_id' => $item->id]);

    $this->actingAs(Scenario::user('accountant'))
        ->post(route('vouchers.pay', $voucher), ['payment_method' => 'cash'])
        ->assertSessionHasErrors('error');

    expect($voucher->fresh()->status)->toBe('approved');
})->group('vouchers');

it('leaves loan disbursement vouchers to the loan process', function () {
    $voucher = approvedVoucher(['voucher_type' => 'loan_disbursement']);

    $this->actingAs(Scenario::user('accountant'))
        ->post(route('vouchers.pay', $voucher), ['payment_method' => 'cash', 'debit_account_id' => miscExpense()->id])
        ->assertSessionHasErrors('error');

    expect($voucher->fresh()->status)->toBe('approved');
})->group('vouchers');