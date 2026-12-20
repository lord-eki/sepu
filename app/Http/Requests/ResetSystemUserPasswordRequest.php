<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ResetSystemUserPasswordRequest extends FormRequest
{
    // Allows the request; the route middleware limits it to administrators.
    public function authorize(): bool
    {
        return true;
    }

    // Validates the new password and its confirmation.
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }
}
