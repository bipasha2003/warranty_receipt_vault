<?php

namespace App\Http\Controllers;

use App\Models\ClaimDocument;
use App\Models\WarrantyClaim;
use App\Services\ClaimService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClaimDocumentController extends Controller
{
    public function __construct(
        private readonly ClaimService $claims,
    ) {}

    public function store(Request $request, WarrantyClaim $claim): RedirectResponse
    {
        $this->authorize('update', $claim);

        $request->validate(['document' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240']]);
        $this->claims->attach($claim, $request->file('document'));

        return redirect()->route('claims.show', $claim)->with('status', 'Document added.');
    }

    public function show(WarrantyClaim $claim, ClaimDocument $document): StreamedResponse
    {
        $this->authorize('view', $claim);

        return Storage::disk()->download($document->path, $document->original_name);
    }

    public function destroy(WarrantyClaim $claim, ClaimDocument $document): RedirectResponse
    {
        $this->authorize('update', $claim);

        $this->claims->removeDocument($document);

        return redirect()->route('claims.show', $claim)->with('status', 'Document removed.');
    }
}
