<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DeactivateAccountRequest extends FormRequest
{
    // Allows the request; the route middleware limits who may change an account's status.
    public function authorize(): bool
    {
        return true;
    }

    // Validates the reason recorded when an account is deactivated.
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }
}
