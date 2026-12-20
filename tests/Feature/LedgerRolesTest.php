<?php

use App\Services\Accounts\LedgerService;
use Database\Seeders\ChartOfAccountSeeder;

it('resolves every ledger role the code posts to against the seeded chart', function () {
    $this->seed(ChartOfAccountSeeder::class);
    $ledger = app(LedgerService::class);

    $roles = [
        'cash', 'bank', 'member_deposits', 'share_capital', 'dividends_payable',
        'loans_performing', 'interest_income', 'penalty_income', 'processing_fee_income',
        'insurance_payable', 'top_up_settlement', 'dividend_appropriation', 'statutory_reserve',
        'withholding_tax_payable', 'excise_duty_payable', 'dividend_fee_income', 'opening_balance',
    ];

    foreach ($roles as $role) {
        expect($ledger->accountId($role))->toBeInt();
    }
})->group('ledger');
