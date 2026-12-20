<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReverseLoanRepaymentRequest extends FormRequest
{
    // The route middleware limits this to admins.
    public function authorize(): bool
    {
        return true;
    }

    // Rules for reversing a repayment: a written reason is required for the audit trail.
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }
}
