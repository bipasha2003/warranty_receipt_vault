<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'store_name' => ['required', 'string', 'max:255'],
            'item_name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999.99'],
            'purchase_date' => ['required', 'date', 'before_or_equal:today'],
            'warranty_months' => ['required', 'integer', 'min:0', 'max:120'],
        ];
    }

    public function messages(): array
    {
        return [
            'purchase_date.before_or_equal' => 'The purchase date cannot be in the future.',
            'warranty_months.max' => 'Warranty duration cannot exceed 10 years (120 months).',
        ];
    }
}
