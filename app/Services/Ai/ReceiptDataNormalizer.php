<?php

namespace App\Services\Ai;

use App\Enums\ItemCategory;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Throwable;

/**
 * AI output is untrusted input: keep only values the database accepts.
 */
class ReceiptDataNormalizer
{
    private const int MAX_ITEMS = 50;

    private const int MAX_WARRANTY_MONTHS = 120;

    /**
     * @param  array<string, mixed>  $data
     * @return array{store_name: ?string, price: ?float, purchase_date: ?string, confidence: array<string, ?float>, items: list<array<string, mixed>>}
     */
    public function normalize(array $data): array
    {
        $confidence = is_array($data['confidence'] ?? null) ? $data['confidence'] : [];
        $items = is_array($data['items'] ?? null) ? array_filter($data['items'], is_array(...)) : [];

        return [
            'store_name' => $this->text($data['store_name'] ?? null),
            'price' => $this->price($data['total'] ?? null),
            'purchase_date' => $this->date($data['purchase_date'] ?? null),
            'confidence' => [
                'store_name' => $this->confidence($confidence['store_name'] ?? null),
                'purchase_date' => $this->confidence($confidence['purchase_date'] ?? null),
                'price' => $this->confidence($confidence['price'] ?? null),
            ],
            'items' => array_map($this->item(...), array_slice(array_values($items), 0, self::MAX_ITEMS)),
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function item(array $item): array
    {
        $category = $item['category'] ?? null;
        $months = filter_var($item['warranty_months'] ?? null, FILTER_VALIDATE_INT);

        return [
            'name' => $this->text($item['name'] ?? null) ?? 'Untitled item',
            'price' => $this->price($item['price'] ?? null),
            'category' => (is_string($category) ? ItemCategory::tryFrom($category) : null) ?? ItemCategory::Other,
            'warranty_months' => $months === false ? 0 : min(self::MAX_WARRANTY_MONTHS, max(0, $months)),
            'confidence' => $this->confidence($item['confidence'] ?? null),
        ];
    }

    private function text(mixed $value): ?string
    {
        $text = is_string($value) ? Str::limit(trim($value), 255, '') : '';

        return $text === '' ? null : $text;
    }

    private function price(mixed $value): ?float
    {
        $price = filter_var($value, FILTER_VALIDATE_FLOAT);

        return $price === false || $price < 0 || $price > 9_999_999.99 ? null : round($price, 2);
    }

    private function confidence(mixed $value): ?float
    {
        return is_numeric($value) ? round(min(1, max(0, (float) $value)), 2) : null;
    }

    private function date(mixed $value): ?string
    {
        try {
            $date = is_string($value) ? CarbonImmutable::createFromFormat('!Y-m-d', $value) : null;
        } catch (Throwable) {
            return null;
        }

        return $date === null || $date->isAfter(today()) ? null : $date->toDateString();
    }
}
