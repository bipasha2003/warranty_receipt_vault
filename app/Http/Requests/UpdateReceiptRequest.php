<?php

namespace App\Http\Requests;

use App\Enums\ItemCategory;
use App\Models\Receipt;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReceiptRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'store_name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999.99'],
            'purchase_date' => ['required', 'date', 'before_or_equal:today'],
            'items' => ['required', 'array', 'list', 'min:1', 'max:50'],
            'items.*.id' => ['nullable', 'integer', 'distinct', Rule::exists('receipt_items', 'id')->where('receipt_id', $this->receipt()->id)],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.category' => ['required', Rule::enum(ItemCategory::class)],
            'items.*.price' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'items.*.warranty_months' => ['required', 'integer', 'min:0', 'max:120'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'price' => 'total',
            'items.*.name' => 'item name',
            'items.*.category' => 'item category',
            'items.*.price' => 'item price',
            'items.*.warranty_months' => 'warranty',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'purchase_date.before_or_equal' => 'The purchase date cannot be in the future.',
            'items.*.warranty_months.max' => 'A warranty cannot be longer than 10 years (120 months).',
        ];
    }

    private function receipt(): Receipt
    {
        return $this->route('receipt');
    }
}
