<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReverseDividendRequest extends FormRequest
{
    // Allows the request; the route middleware limits who may reverse a distribution.
    public function authorize(): bool
    {
        return true;
    }

    // Validates the reason recorded when a distribution is reversed.
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }
}
