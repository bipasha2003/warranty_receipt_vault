<?php

namespace App\Http\Requests;

use App\Enums\ClaimStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClaimRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ClaimStatus::class)],
            'note' => ['nullable', 'string', 'max:5000'],
            'reference_number' => ['nullable', 'string', 'max:100'],
        ];
    }
}
