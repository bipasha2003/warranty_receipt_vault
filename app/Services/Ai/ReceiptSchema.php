<?php

namespace App\Services\Ai;

use App\Enums\ItemCategory;

class ReceiptSchema
{
    /**
     * JSON schema both providers must follow (structured outputs).
     *
     * @return array<string, mixed>
     */
    public static function schema(): array
    {
        return self::object([
            'store_name' => ['type' => ['string', 'null']],
            'purchase_date' => ['type' => ['string', 'null'], 'description' => 'YYYY-MM-DD'],
            'total' => ['type' => ['number', 'null'], 'description' => 'Total amount paid'],
            'confidence' => self::object([
                'store_name' => ['type' => 'number'],
                'purchase_date' => ['type' => 'number'],
                'price' => ['type' => 'number', 'description' => 'Confidence in the total'],
            ]),
            'items' => [
                'type' => 'array',
                'items' => self::object([
                    'name' => ['type' => 'string'],
                    'price' => ['type' => ['number', 'null'], 'description' => 'Price paid for this line'],
                    'category' => ['type' => 'string', 'enum' => array_column(ItemCategory::cases(), 'value')],
                    'warranty_months' => ['type' => 'integer'],
                    'confidence' => ['type' => 'number'],
                ]),
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    private static function object(array $properties): array
    {
        return [
            'type' => 'object',
            'properties' => $properties,
            'required' => array_keys($properties),
            'additionalProperties' => false,
        ];
    }
}
