<?php

namespace Database\Factories;

use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Models\User;
use App\Models\Warranty;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Warranty>
 */
class WarrantyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'receipt_id' => fn (array $attributes) => Receipt::factory()->create(['user_id' => $attributes['user_id']])->id,
            'receipt_item_id' => fn (array $attributes) => ReceiptItem::factory()->create(['receipt_id' => $attributes['receipt_id']])->id,
            'starts_at' => today()->subMonths(2),
            'expires_at' => today()->addMonths(10),
        ];
    }

    public function expiringIn(int $days): static
    {
        return $this->state(['starts_at' => today()->subYear(), 'expires_at' => today()->addDays($days)]);
    }
}
