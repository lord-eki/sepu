<?php

namespace App\Services\Vouchers;

use App\Models\BudgetItem;
use App\Models\PaymentVoucher;
use App\Models\User;
use App\Services\Accounts\LedgerService;
use DomainException;
use Illuminate\Support\Facades\DB;

class VoucherPaymentService
{
    private const PAYABLE_TYPES = ['operational_expense', 'refund', 'other'];

    public function __construct(private LedgerService $ledger) {}

    // Marks an approved voucher paid, spends its budget line and books Dr expense, Cr cash or bank.
    public function pay(PaymentVoucher $voucher, User $by, array $data): PaymentVoucher
    {
        return DB::transaction(function () use ($voucher, $by, $data) {
            $locked = PaymentVoucher::whereKey($voucher->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'approved') {
                throw new DomainException('Only approved vouchers can be paid.');
            }

            if (!in_array($locked->voucher_type, self::PAYABLE_TYPES, true)) {
                throw new DomainException('This voucher type is paid by its own process (loan disbursement or the dividend run).');
            }

            $amount = round((float) $locked->amount, 2);
            $item = $locked->budget_item_id ? BudgetItem::whereKey($locked->budget_item_id)->lockForUpdate()->firstOrFail() : null;

            if ($item && (float) $item->remaining_amount + 0.005 < $amount) {
                throw new DomainException('The budget line has only KES ' . number_format((float) $item->remaining_amount, 2) . ' left.');
            }

            $debitAccountId = $item?->chart_of_account_id ?? ($data['debit_account_id'] ?? null);

            if (!$debitAccountId) {
                throw new DomainException('Choose the expense account this payment should be charged to.');
            }

            $cashRole = config('sepu_ledger.cash_by_method')[$data['payment_method']] ?? null;

            if (!$cashRole) {
                throw new DomainException('This payment method has no cash or bank account configured.');
            }

            $description = $this->description($locked, $data);

            $this->ledger->post([
                ['account' => (int) $debitAccountId, 'type' => 'debit', 'amount' => $amount, 'description' => $description],
                ['account' => $cashRole, 'type' => 'credit', 'amount' => $amount, 'description' => $description],
            ], $description, $locked, "voucher:{$locked->id}:payment", $by->id);

            if ($item) {
                $item->spent_amount = round((float) $item->spent_amount + $amount, 2);
                $item->remaining_amount = round((float) $item->budgeted_amount - (float) $item->spent_amount, 2);
                $item->save();
            }

            $locked->update(['status' => 'paid', 'paid_by' => $by->id, 'payment_date' => now()]);

            return $locked->fresh();
        });
    }

    // Builds the journal description with the payee and the payment method and reference.
    private function description(PaymentVoucher $voucher, array $data): string
    {
        $reference = trim(($data['payment_method'] ?? '') . ' ' . ($data['payment_reference'] ?? ''));

        return "Payment voucher {$voucher->voucher_number} - {$voucher->payee_name} [{$reference}]";
    }
}