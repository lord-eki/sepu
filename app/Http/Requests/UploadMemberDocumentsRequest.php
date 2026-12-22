<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadMemberDocumentsRequest extends FormRequest
{
    // The members route middleware already limits who can upload.
    public function authorize(): bool
    {
        return true;
    }

    // Rules for uploading member documents.
    public function rules(): array
    {
        return [
            'documents' => ['required', 'array', 'min:1'],
            'documents.*' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx'],
        ];
    }
}