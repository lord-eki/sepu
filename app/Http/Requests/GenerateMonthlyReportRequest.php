<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateMonthlyReportRequest extends FormRequest
{
    // Allows the request; the route middleware limits who may generate reports.
    public function authorize(): bool
    {
        return true;
    }

    // Validates the month as Y-m, no later than this month.
    public function rules(): array
    {
        return [
            'month' => ['required', 'date_format:Y-m', 'before_or_equal:today'],
        ];
    }
}
