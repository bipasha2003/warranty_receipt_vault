<?php

namespace App\Http\Resources;

use App\Models\Warranty;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/** @mixin Warranty */
class WarrantyResource extends JsonApiResource
{
    public function toType(Request $request): string
    {
        return 'warranties';
    }

    /** @return array<string, mixed> */
    public function toAttributes(Request $request): array
    {
        return [
            'starts_at' => $this->starts_at->toDateString(),
            'expires_at' => $this->expires_at->toDateString(),
            'state' => $this->state->value,
            'days_remaining' => $this->daysRemaining(),
        ];
    }

    /** @return array<string, class-string> */
    public function toRelationships(Request $request): array
    {
        return ['item' => ReceiptItemResource::class, 'receipt' => ReceiptResource::class, 'claims' => ClaimResource::class];
    }
}
