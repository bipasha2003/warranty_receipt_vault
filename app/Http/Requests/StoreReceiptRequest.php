<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReceiptRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'file.required' => 'Please select a receipt to upload.',
            'file.mimes' => 'The receipt must be a JPEG, PNG, WebP or PDF file.',
            'file.max' => 'The receipt must not be larger than 10MB.',
        ];
    }
}
