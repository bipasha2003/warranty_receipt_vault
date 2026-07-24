<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReceiptRequest;
use App\Http\Requests\UpdateReceiptRequest;
use App\Models\Receipt;
use App\Services\ReceiptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    public function __construct(
        private readonly ReceiptService $receiptService,
    ) {}

    /**
     * Display a listing of the user's receipts.
     */
    public function index(): View
    {
        $receipts = $this->receiptService->listForUser(auth()->user());

        return view('receipts.index', compact('receipts'));
    }

    /**
     * Show the upload form.
     */
    public function create(): View
    {
        return view('receipts.create');
    }

    /**
     * Upload a receipt image.
     */
    public function store(StoreReceiptRequest $request): RedirectResponse
    {
        $receipt = $this->receiptService->upload(
            auth()->user(),
            $request->validated()['image'],
        );

        return redirect()
            ->route('receipts.edit', $receipt)
            ->with('status', 'Receipt uploaded. Fill in the details below, or wait for AI parsing.');
    }

    /**
     * Display a single receipt.
     */
    public function show(Receipt $receipt): View
    {
        $this->authorize('view', $receipt);

        return view('receipts.show', compact('receipt'));
    }

    /**
     * Show the form for editing/confirming receipt data.
     */
    public function edit(Receipt $receipt): View
    {
        $this->authorize('update', $receipt);

        return view('receipts.edit', compact('receipt'));
    }

    /**
     * Update receipt data (save parsed/manual data).
     */
    public function update(UpdateReceiptRequest $request, Receipt $receipt): RedirectResponse
    {
        $this->authorize('update', $receipt);

        $this->receiptService->confirm($receipt, $request->validated());

        return redirect()
            ->route('receipts.show', $receipt)
            ->with('status', 'Receipt confirmed successfully.');
    }

    /**
     * Delete a receipt and its files.
     */
    public function destroy(Receipt $receipt): RedirectResponse
    {
        $this->authorize('delete', $receipt);

        $this->receiptService->delete($receipt);

        return redirect()
            ->route('receipts.index')
            ->with('status', 'Receipt deleted.');
    }
}
