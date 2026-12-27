<?php

namespace App\Http\Controllers;

use App\Enums\WarrantyState;
use App\Models\Warranty;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WarrantyController extends Controller
{
    public function index(Request $request): View
    {
        $state = WarrantyState::tryFrom($request->string('state')->value());

        $warranties = $request->user()->warranties()
            ->with(['item', 'receipt'])
            ->withCount('claims')
            ->when($state === WarrantyState::Active, fn ($query) => $query->active())
            ->when($state === WarrantyState::ExpiringSoon, fn ($query) => $query->expiringSoon())
            ->when($state === WarrantyState::Expired, fn ($query) => $query->expired())
            // Valid warranties first (soonest expiry on top), expired ones after.
            ->orderByRaw('case when expires_at < ? then 1 else 0 end', [today()])
            ->orderBy('expires_at')
            ->paginate(15)
            ->withQueryString();

        return view('warranties.index', compact('warranties', 'state'));
    }

    public function show(Warranty $warranty): View
    {
        $this->authorize('view', $warranty);

        return view('warranties.show', ['warranty' => $warranty->load(['item', 'receipt', 'claims'])]);
    }
}
