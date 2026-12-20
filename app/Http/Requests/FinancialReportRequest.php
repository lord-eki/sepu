<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class FinancialReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date' => ['nullable', 'date'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'include_zero' => ['nullable', 'boolean'],
        ];
    }

    public function asOf(): Carbon
    {
        return Carbon::parse($this->validated('date') ?? today())->endOfDay();
    }

    public function start(): Carbon
    {
        return Carbon::parse($this->validated('start_date') ?? now()->startOfYear())->startOfDay();
    }

    public function end(): Carbon
    {
        return Carbon::parse($this->validated('end_date') ?? today())->endOfDay();
    }
}
