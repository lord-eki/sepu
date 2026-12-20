<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class LoanProductRequest extends FormRequest
{
    // Allows the request; the route middleware limits who may manage products.
    public function authorize(): bool
    {
        return true;
    }

    // Validates the product terms, eligibility, guarantor rules and top-up settings.
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'min_amount' => ['required', 'numeric', 'min:0'],
            'max_amount' => ['required', 'numeric', 'gt:min_amount'],
            'interest_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'min_term_months' => ['required', 'integer', 'min:1'],
            'max_term_months' => ['required', 'integer', 'gt:min_term_months'],
            'processing_fee_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'insurance_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'grace_period_days' => ['required', 'integer', 'min:0'],
            'penalty_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'eligibility_criteria' => ['required', 'array'],
            'required_documents' => ['required', 'array'],
            'requires_guarantor' => ['required', 'boolean'],
            'min_guarantors' => ['required', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
            'allow_top_up' => ['sometimes', 'boolean'],
            'top_up_eligibility_percent' => ['sometimes', 'numeric', 'between:0,100'],
            'max_top_ups' => ['sometimes', 'integer', 'between:1,10'],
            'settle_existing_balance' => ['sometimes', 'boolean'],
            'max_top_up_amount' => ['nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999.99'],
        ];
    }
}
