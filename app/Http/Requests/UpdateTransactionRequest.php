<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTransactionRequest extends FormRequest
{
    // The route middleware already limits who can edit pending transactions.
    public function authorize(): bool
    {
        return true;
    }

    // Rules for editing the details of a pending transaction.
    public function rules(): array
    {
        return [
            'amount' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999.99'],
            'description' => ['sometimes', 'required', 'string', 'max:500'],
            'payment_method' => ['sometimes', 'required', Rule::in(['cash', 'mobile_money', 'bank_transfer', 'cheque'])],
            'payment_reference' => ['nullable', 'string', 'max:255'],
        ];
    }
}
