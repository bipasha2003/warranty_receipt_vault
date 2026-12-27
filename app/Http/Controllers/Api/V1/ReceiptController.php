<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SearchReceiptsRequest;
use App\Http\Requests\StoreReceiptRequest;
use App\Http\Requests\UpdateReceiptRequest;
use App\Http\Resources\ReceiptResource;
use App\Models\Receipt;
use App\Services\ReceiptService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ReceiptController extends Controller
{
    public function __construct(
        private readonly ReceiptService $receipts,
    ) {}

    public function index(SearchReceiptsRequest $request): AnonymousResourceCollection
    {
        return ReceiptResource::collection($this->receipts->search($request->user(), array_filter($request->validated()), 20));
    }

    public function store(StoreReceiptRequest $request): ReceiptResource
    {
        return new ReceiptResource($this->receipts->upload($request->user(), $request->file('file'))->load('items'));
    }

    public function show(Receipt $receipt): ReceiptResource
    {
        $this->authorize('view', $receipt);

        return new ReceiptResource($receipt->load('items'));
    }

    public function update(UpdateReceiptRequest $request, Receipt $receipt): ReceiptResource
    {
        $this->authorize('update', $receipt);

        return new ReceiptResource($this->receipts->confirm($receipt, $request->validated()));
    }

    public function destroy(Receipt $receipt): Response
    {
        $this->authorize('delete', $receipt);

        $this->receipts->delete($receipt);

        return response()->noContent();
    }
}
