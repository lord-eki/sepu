<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApproveDividendRequest extends FormRequest
{
    // Allows the request; the route middleware limits who may approve a dividend.
    public function authorize(): bool
    {
        return true;
    }

    // Validates the certified distributable surplus and the optional approval notes.
    public function rules(): array
    {
        return [
            'distributable_surplus' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999999.99'],
            'approval_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
