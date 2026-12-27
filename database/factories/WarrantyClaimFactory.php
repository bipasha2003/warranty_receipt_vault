<?php

namespace Database\Factories;

use App\Enums\ClaimStatus;
use App\Models\Warranty;
use App\Models\WarrantyClaim;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WarrantyClaim>
 */
class WarrantyClaimFactory extends Factory
{
    public function definition(): array
    {
        return [
            'warranty_id' => Warranty::factory(),
            'user_id' => fn (array $attributes) => Warranty::findOrFail($attributes['warranty_id'])->user_id,
            'title' => 'Screen flickers',
            'description' => 'The screen flickers after ten minutes of use.',
            'status' => ClaimStatus::Open,
        ];
    }
}
