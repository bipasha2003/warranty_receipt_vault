<?php

namespace Database\Factories;

use App\Enums\ItemCategory;
use App\Models\Receipt;
use App\Models\ReceiptItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReceiptItem>
 */
class ReceiptItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'receipt_id' => Receipt::factory(),
            'name' => ucfirst(fake()->words(2, true)),
            'category' => ItemCategory::Electronics,
            'price' => fake()->randomFloat(2, 10, 900),
            'warranty_months' => 12,
        ];
    }
}
