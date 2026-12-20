<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StoreLoanProductRequest extends LoanProductRequest
{
    // Adds the unique product code and the detailed eligibility criteria required for a new product.
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'code' => ['required', 'string', 'max:50', Rule::unique('loan_products', 'code')],
            'eligibility_criteria.minimum_membership_months' => ['required', 'integer', 'min:0'],
            'eligibility_criteria.minimum_shares_balance' => ['required', 'numeric', 'min:0'],
            'eligibility_criteria.maximum_loan_to_shares_ratio' => ['required', 'numeric', 'min:0'],
            'eligibility_criteria.maximum_salary_deduction_ratio' => ['required', 'numeric', 'min:0', 'max:1'],
            'eligibility_criteria.clean_credit_history' => ['required', 'boolean'],
            'eligibility_criteria.regular_deposits_required' => ['required', 'boolean'],
        ]);
    }
}
