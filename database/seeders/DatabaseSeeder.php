<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\ClaimService;
use App\Services\ReceiptService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

/**
 * Demo data. Sign in with test@example.com / password.
 */
class DatabaseSeeder extends Seeder
{
    public function run(ReceiptService $receipts, ClaimService $claims): void
    {
        config(['ai.api_key' => null]);
        $user = User::factory()->create(['name' => 'Test User', 'email' => 'test@example.com']);

        $purchases = [
            ['Best Buy', 2, [['Laptop', 'electronics', 1199, 24], ['Laptop sleeve', 'other', 29.99, 0]]],
            ['IKEA', 5, [['Office chair', 'furniture', 249, 120]]],
            ['Home Depot', 11, [['Cordless drill', 'tools', 129.5, 12], ['Drill bits', 'tools', 24.5, 0]]],
            ['Samsung Store', 14, [['Washing machine', 'appliances', 749, 24]]],
            ['Decathlon', 8, [['Running shoes', 'clothing', 89, 6]]],
        ];

        foreach ($purchases as [$store, $monthsAgo, $items]) {
            $receipt = $receipts->upload($user, UploadedFile::fake()->image('receipt.jpg', 600, 800));
            $receipts->confirm($receipt, [
                'store_name' => $store,
                'price' => array_sum(array_column($items, 2)),
                'purchase_date' => today()->subMonthsNoOverflow($monthsAgo)->addDays(4)->toDateString(),
                'items' => array_map(fn (array $item): array => array_combine(['name', 'category', 'price', 'warranty_months'], $item), $items),
            ]);
        }

        $receipts->upload($user, UploadedFile::fake()->image('receipt.jpg', 600, 800));

        $claims->update($claims->open($user->warranties()->firstOrFail(), [
            'title' => 'Battery drains fast',
            'description' => 'The battery lasts less than an hour.',
        ]), ['status' => 'in_repair', 'note' => 'Sent to the service centre.']);
    }
}
