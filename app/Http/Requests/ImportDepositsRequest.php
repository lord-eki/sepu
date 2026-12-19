<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportDepositsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Rules for the legacy deposits spreadsheet; future years are refused because the rows are history.
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:csv,xlsx,xls', 'max:5120'],
            'year' => ['required', 'integer', 'min:2020', 'max:' . now()->year],
        ];
    }
}