<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBudgetItemRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }
    // Rules for one budget line.
    public function rules(): array
    {
        return [
            'chart_of_account_id' => ['required', 'exists:charts_of_accounts,id'],
            'description' => ['nullable', 'string'],
            'budgeted_amount' => ['required', 'numeric', 'min:0'],
        ];
    }
}
