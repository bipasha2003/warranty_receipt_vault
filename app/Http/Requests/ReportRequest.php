<?php

namespace App\Http\Requests;

use App\Enums\ItemCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'year' => ['nullable', 'integer', 'between:1970,2100'],
            'category' => ['nullable', Rule::enum(ItemCategory::class)],
        ];
    }

    public function year(): ?int
    {
        return $this->filled('year') ? $this->integer('year') : null;
    }

    public function category(): ?ItemCategory
    {
        return $this->enum('category', ItemCategory::class);
    }
}
