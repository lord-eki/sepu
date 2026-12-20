<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateLoanProductRequest extends LoanProductRequest
{
    // Adds the product code, which must stay unique apart from the product being edited.
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'code' => ['required', 'string', 'max:50', Rule::unique('loan_products', 'code')->ignore($this->route('loanProduct')?->id)],
        ]);
    }
}
