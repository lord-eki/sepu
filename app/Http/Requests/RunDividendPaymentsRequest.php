<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RunDividendPaymentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Rules for paying the selected member dividends as a payout or a reinvestment.
    public function rules(): array
    {
        return [
            'dividend_id' => ['required', 'integer', 'exists:dividends,id'],
            'distribution_mode' => ['required', Rule::in(['payout', 'reinvest'])],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.member_dividend_id' => ['required', 'integer', 'exists:member_dividends,id'],
        ];
    }
}
