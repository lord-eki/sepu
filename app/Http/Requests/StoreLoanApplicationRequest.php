<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class StoreLoanApplicationRequest extends FormRequest
{
    // Allows the request; members may only apply for themselves, which is enforced when preparing the input.
    public function authorize(): bool
    {
        return true;
    }

    // Forces the applicant to be the signed-in member and defaults the application type to a new loan.
    protected function prepareForValidation(): void
    {
        $user = $this->user();

        if ($user->role === 'member') {
            abort_unless($user->member, 403, 'No member profile is linked to this account.');
            $this->merge(['member_id' => $user->member->id]);
        }

        $this->merge(['application_type' => $this->input('application_type', 'new')]);
    }

    // Validates a loan or top-up application with its guarantors and documents.
    public function rules(): array
    {
        return [
            'member_id' => ['required', 'integer', 'exists:members,id'],
            'loan_product_id' => ['required', 'integer', 'exists:loan_products,id'],
            'application_type' => ['required', Rule::in(['new', 'top_up'])],
            'parent_loan_id' => ['required_if:application_type,top_up', 'nullable', 'integer', 'exists:loans,id'],
            'applied_amount' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:99999999.99'],
            'term_months' => ['required', 'integer', 'min:1', 'max:600'],
            'purpose' => ['required', 'string', 'max:500'],
            'guarantors' => ['required', 'array', 'min:1'],
            'guarantors.*.member_id' => ['required', 'integer', 'exists:members,id'],
            'guarantors.*.guaranteed_amount' => ['required', 'numeric', 'decimal:0,2', 'min:1'],
            'documents' => ['sometimes', 'array', 'max:10'],
            'documents.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'document_types' => ['sometimes', 'array'],
            'document_types.*' => ['nullable', 'string', 'max:100'],
        ];
    }

    // Answers a failed validation with the JSON shape the application form already reads.
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $validator->errors(),
        ], 422));
    }
}
