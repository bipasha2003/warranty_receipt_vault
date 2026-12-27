<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\WarrantyResource;
use App\Models\Warranty;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WarrantyController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return WarrantyResource::collection(
            $request->user()->warranties()->orderBy('expires_at')->paginate(20)->withQueryString()
        );
    }

    public function show(Warranty $warranty): WarrantyResource
    {
        $this->authorize('view', $warranty);

        return new WarrantyResource($warranty);
    }
}
