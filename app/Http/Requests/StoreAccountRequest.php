<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreAccountRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'account_number' => 'required|string|max:20|unique:accounts,account_number',
            'account_type' => 'required|string|in:share_capital,share_deposits,dividend',
            'balance' => 'required|numeric|min:0',
            'available_balance' => 'required|numeric|min:0',
            'is_active' => 'boolean',
            'last_transaction_at' => 'nullable|date',
            'member_id' => 'required|exists:members,id',
        ];
    }
}
