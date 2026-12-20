<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
{
    // The route middleware already limits who can record manual transactions.
    public function authorize(): bool
    {
        return true;
    }

    // Rules for a manual deposit or withdrawal request on a member's deposits or share capital account.
    public function rules(): array
    {
        return [
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->whereIn('account_type', ['share_deposits', 'share_capital'])],
            'transaction_type' => ['required', Rule::in(['deposit', 'withdrawal'])],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999.99'],
            'description' => ['required', 'string', 'max:500'],
            'payment_method' => ['required', Rule::in(['cash', 'mobile_money', 'bank_transfer', 'cheque'])],
            'payment_reference' => ['nullable', 'string', 'max:100'],
        ];
    }
}
