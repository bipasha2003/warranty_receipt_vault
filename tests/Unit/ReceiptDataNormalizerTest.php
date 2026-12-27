<?php

namespace Tests\Unit;

use App\Enums\ItemCategory;
use App\Services\Ai\ReceiptDataNormalizer;
use PHPUnit\Framework\TestCase;

class ReceiptDataNormalizerTest extends TestCase
{
    public function test_valid_data_is_kept(): void
    {
        $data = (new ReceiptDataNormalizer)->normalize([
            'store_name' => ' Croma ', 'purchase_date' => '2026-01-31', 'total' => '99.999',
            'confidence' => ['store_name' => 0.9],
            'items' => [['name' => 'TV', 'price' => 0, 'category' => 'electronics', 'warranty_months' => 24, 'confidence' => 1]],
        ]);

        $this->assertSame(['Croma', '2026-01-31', 100.0, 0.9], [$data['store_name'], $data['purchase_date'], $data['price'], $data['confidence']['store_name']]);
        $this->assertSame(['name' => 'TV', 'price' => 0.0, 'category' => ItemCategory::Electronics, 'warranty_months' => 24, 'confidence' => 1.0], $data['items'][0]);
    }

    public function test_bad_data_is_dropped_instead_of_guessed(): void
    {
        $data = (new ReceiptDataNormalizer)->normalize([
            'store_name' => ['x'], 'purchase_date' => '2999-01-01', 'total' => -5, 'confidence' => 'high',
            'items' => ['junk', ['name' => str_repeat('a', 300), 'price' => 'free', 'category' => 'spaceship', 'warranty_months' => 5000, 'confidence' => 7]],
        ]);

        $this->assertNull($data['store_name']);
        $this->assertNull($data['purchase_date']);
        $this->assertNull($data['price']);
        $this->assertNull($data['confidence']['price']);
        $this->assertCount(1, $data['items']);
        $this->assertSame([255, null, ItemCategory::Other, 120, 1.0], [strlen($data['items'][0]['name']), ...array_slice(array_values($data['items'][0]), 1)]);
    }

    public function test_empty_output_is_safe(): void
    {
        $this->assertSame([], (new ReceiptDataNormalizer)->normalize([])['items']);
        $this->assertNull((new ReceiptDataNormalizer)->normalize(['purchase_date' => 'last week'])['purchase_date']);
    }
}
