<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentVoucherRequest extends FormRequest
{
    // The controller checks who may pay this particular voucher.
    public function authorize(): bool
    {
        return true;
    }

    // Rules for paying a voucher; the debit account is needed only when the voucher has no budget line.
    public function rules(): array
    {
        return [
            'payment_method' => ['required', Rule::in(['cash', 'mobile_money', 'bank_transfer', 'cheque'])],
            'payment_reference' => ['nullable', 'string', 'max:255'],
            'payment_notes' => ['nullable', 'string', 'max:1000'],
            'debit_account_id' => ['nullable', 'integer', Rule::exists('charts_of_accounts', 'id')->where('is_active', true)->whereIn('account_type', ['expense', 'liability'])],
        ];
    }
}
