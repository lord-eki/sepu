<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadVoucherDocumentsRequest extends FormRequest
{
    // The voucher route middleware already limits who can upload.
    public function authorize(): bool
    {
        return true;
    }

    // Rules for adding supporting documents to a voucher.
    public function rules(): array
    {
        return [
            'documents' => ['required', 'array', 'min:1'],
            'documents.*' => ['file', 'max:5120', 'mimes:pdf,doc,docx,jpg,jpeg,png'],
        ];
    }
}