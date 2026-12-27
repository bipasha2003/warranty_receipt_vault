<?php

namespace App\Http\Requests;

use App\Enums\ItemCategory;
use App\Enums\ReceiptStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchReceiptsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(ReceiptStatus::class)],
            'category' => ['nullable', Rule::enum(ItemCategory::class)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'sort' => ['nullable', 'in:newest,purchased,price'],
        ];
    }
}
