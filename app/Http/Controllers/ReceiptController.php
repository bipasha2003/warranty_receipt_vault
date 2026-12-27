<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchReceiptsRequest;
use App\Http\Requests\StoreReceiptRequest;
use App\Http\Requests\UpdateReceiptRequest;
use App\Models\Receipt;
use App\Services\ReceiptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    public function __construct(
        private readonly ReceiptService $receipts,
    ) {}

    public function index(SearchReceiptsRequest $request): View
    {
        $filters = array_filter($request->validated());

        return view('receipts.index', [
            'receipts' => $this->receipts->search($request->user(), $filters),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('receipts.create');
    }

    public function store(StoreReceiptRequest $request): RedirectResponse
    {
        $receipt = $this->receipts->upload($request->user(), $request->file('file'));

        return redirect()->route('receipts.edit', $receipt)->with('status', 'Receipt uploaded.');
    }

    public function show(Receipt $receipt): View
    {
        $this->authorize('view', $receipt);

        return view('receipts.show', ['receipt' => $receipt->load('items.warranty')]);
    }

    public function edit(Receipt $receipt): View
    {
        $this->authorize('update', $receipt);

        return view('receipts.edit', ['receipt' => $receipt->load('items')]);
    }

    public function update(UpdateReceiptRequest $request, Receipt $receipt): RedirectResponse
    {
        $this->authorize('update', $receipt);

        $this->receipts->confirm($receipt, $request->validated());

        return redirect()->route('receipts.show', $receipt)->with('status', 'Receipt saved.');
    }

    public function destroy(Receipt $receipt): RedirectResponse
    {
        $this->authorize('delete', $receipt);

        $this->receipts->delete($receipt);

        return redirect()->route('receipts.index')->with('status', 'Receipt deleted.');
    }

    /**
     * Polled by the edit page while the AI is reading the receipt.
     */
    public function status(Receipt $receipt): JsonResponse
    {
        $this->authorize('view', $receipt);

        return response()->json(['processing' => $receipt->isPendingParse()]);
    }

    public function parse(Receipt $receipt): RedirectResponse
    {
        $this->authorize('update', $receipt);

        $started = $this->receipts->startParsing($receipt);

        return redirect()->route('receipts.edit', $receipt)
            ->with('status', $started ? 'Reading the receipt again.' : 'AI reading is not available for this receipt.');
    }
}
