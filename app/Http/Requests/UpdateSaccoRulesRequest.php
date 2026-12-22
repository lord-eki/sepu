<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSaccoRulesRequest extends FormRequest
{
    // The settings route middleware already limits who can save these rules.
    public function authorize(): bool
    {
        return true;
    }

    // Rules for the membership and loan rules form.
    public function rules(): array
    {
        return [
            'activation_min_deposits' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'activation_min_share_capital' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'loan_min_share_capital' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'loan_min_membership_months' => ['required', 'integer', 'min:0', 'max:120'],
            'loan_max_deduction_percent' => ['required', 'numeric', 'min:1', 'max:100'],
        ];
    }
}