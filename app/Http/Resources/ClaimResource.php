<?php

namespace App\Http\Resources;

use App\Models\WarrantyClaim;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/** @mixin WarrantyClaim */
class ClaimResource extends JsonApiResource
{
    public function toType(Request $request): string
    {
        return 'claims';
    }

    /** @return array<string, mixed> */
    public function toAttributes(Request $request): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'reference_number' => $this->reference_number,
            'status' => $this->status->value,
            'closed_at' => $this->closed_at,
            'created_at' => $this->created_at,
        ];
    }

    /** @return array<string, class-string> */
    public function toRelationships(Request $request): array
    {
        return ['warranty' => WarrantyResource::class];
    }
}
