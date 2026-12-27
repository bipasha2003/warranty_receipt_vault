<?php

namespace App\Http\Resources;

use App\Models\ReceiptItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/** @mixin ReceiptItem */
class ReceiptItemResource extends JsonApiResource
{
    public function toType(Request $request): string
    {
        return 'receipt-items';
    }

    /** @return array<string, mixed> */
    public function toAttributes(Request $request): array
    {
        return [
            'name' => $this->name,
            'category' => $this->category->value,
            'price' => $this->price,
            'warranty_months' => $this->warranty_months,
            'confidence' => $this->confidence,
        ];
    }

    /** @return array<string, class-string> */
    public function toRelationships(Request $request): array
    {
        return ['warranty' => WarrantyResource::class];
    }
}
