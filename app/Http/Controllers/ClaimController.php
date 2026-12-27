<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClaimRequest;
use App\Http\Requests\UpdateClaimRequest;
use App\Models\Warranty;
use App\Models\WarrantyClaim;
use App\Services\ClaimService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ClaimController extends Controller
{
    public function __construct(
        private readonly ClaimService $claims,
    ) {}

    public function store(StoreClaimRequest $request, Warranty $warranty): RedirectResponse
    {
        $this->authorize('claim', $warranty);

        $claim = $this->claims->open($warranty, $request->validated());

        return redirect()->route('claims.show', $claim)->with('status', 'Claim opened.');
    }

    public function show(WarrantyClaim $claim): View
    {
        $this->authorize('view', $claim);

        return view('claims.show', ['claim' => $claim->load(['warranty.item', 'warranty.receipt', 'events', 'documents'])]);
    }

    public function update(UpdateClaimRequest $request, WarrantyClaim $claim): RedirectResponse
    {
        $this->authorize('update', $claim);

        $this->claims->update($claim, $request->validated());

        return redirect()->route('claims.show', $claim)->with('status', 'Claim updated.');
    }

    public function destroy(WarrantyClaim $claim): RedirectResponse
    {
        $this->authorize('delete', $claim);

        $this->claims->delete($claim);

        return redirect()->route('warranties.show', $claim->warranty_id)->with('status', 'Claim deleted.');
    }
}
