<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TopUpCandidatesRequest extends FormRequest
{
    // The controller checks that a member only looks up their own loans.
    public function authorize(): bool
    {
        return true;
    }

    // Rules for looking up the loans a member can top up on a product.
    public function rules(): array
    {
        return [
            'member_id' => ['required', 'integer', 'exists:members,id'],
            'loan_product_id' => ['required', 'integer', 'exists:loan_products,id'],
        ];
    }
}
