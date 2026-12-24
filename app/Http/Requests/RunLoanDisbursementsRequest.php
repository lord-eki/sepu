<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RunLoanDisbursementsRequest extends FormRequest
{
    // The schedule route middleware already limits who can run disbursements.
    public function authorize(): bool
    {
        return true;
    }

    // Rules for disbursing the selected approved loans.
    public function rules(): array
    {
        return [
            'loan_ids' => ['required', 'array', 'min:1'],
            'loan_ids.*' => ['required', 'integer', 'exists:loans,id'],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
        ];
    }
}