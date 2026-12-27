<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClaimRequest;
use App\Http\Requests\UpdateClaimRequest;
use App\Http\Resources\ClaimResource;
use App\Models\Warranty;
use App\Models\WarrantyClaim;
use App\Services\ClaimService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ClaimController extends Controller
{
    public function __construct(
        private readonly ClaimService $claims,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return ClaimResource::collection($request->user()->claims()->latest('id')->paginate(20)->withQueryString());
    }

    public function store(StoreClaimRequest $request, Warranty $warranty): ClaimResource
    {
        $this->authorize('claim', $warranty);

        return new ClaimResource($this->claims->open($warranty, $request->validated()));
    }

    public function show(WarrantyClaim $claim): ClaimResource
    {
        $this->authorize('view', $claim);

        return new ClaimResource($claim);
    }

    public function update(UpdateClaimRequest $request, WarrantyClaim $claim): ClaimResource
    {
        $this->authorize('update', $claim);

        return new ClaimResource($this->claims->update($claim, $request->validated()));
    }
}
