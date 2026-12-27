<?php

namespace Database\Factories;

use App\Enums\ReceiptStatus;
use App\Models\Receipt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Receipt>
 */
class ReceiptFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'image_path' => 'receipts/test/'.fake()->uuid().'.jpg',
            'store_name' => fake()->company(),
            'price' => fake()->randomFloat(2, 10, 900),
            'purchase_date' => today()->subMonths(2),
            'status' => ReceiptStatus::Confirmed,
        ];
    }

    public function pendingParse(): static
    {
        return $this->state(['store_name' => null, 'price' => null, 'purchase_date' => null, 'status' => ReceiptStatus::PendingParse]);
    }
}
