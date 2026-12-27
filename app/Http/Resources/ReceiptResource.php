<?php

namespace App\Http\Resources;

use App\Models\Receipt;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/** @mixin Receipt */
class ReceiptResource extends JsonApiResource
{
    public function toType(Request $request): string
    {
        return 'receipts';
    }

    /** @return array<string, mixed> */
    public function toAttributes(Request $request): array
    {
        return [
            'title' => $this->title,
            'store_name' => $this->store_name,
            'price' => $this->price,
            'purchase_date' => $this->purchase_date?->toDateString(),
            'status' => $this->status->value,
            'confidence' => $this->confidence,
            'created_at' => $this->created_at,
        ];
    }

    /** @return array<string, class-string> */
    public function toRelationships(Request $request): array
    {
        return ['items' => ReceiptItemResource::class, 'warranties' => WarrantyResource::class];
    }
}
