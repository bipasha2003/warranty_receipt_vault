<?php

namespace App\Jobs;

use App\Models\Receipt;
use App\Services\AiParsingService;
use App\Services\ReceiptService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class ParseReceiptJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Longer than the HTTP timeout, shorter than the queue's retry_after. */
    public int $timeout = 80;

    public int $backoff = 30;

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public readonly Receipt $receipt,
    ) {}

    public function handle(AiParsingService $aiService, ReceiptService $receiptService): void
    {
        if (! $this->receipt->isPendingParse()) {
            return;
        }

        $parsed = $aiService->parseReceipt($this->receipt->image_path);

        // The AI call takes seconds. If the user confirmed meanwhile, keep their data.
        if (! $receiptService->applyParsedData($this->receipt, $parsed)) {
            Log::info('AI result discarded: receipt was already handled.', ['receipt_id' => $this->receipt->id]);
        }
    }

    /**
     * Called once every attempt has failed.
     */
    public function failed(?Throwable $e): void
    {
        Log::error('Receipt parsing failed.', ['receipt_id' => $this->receipt->id, 'error' => $e?->getMessage()]);

        Receipt::whereKey($this->receipt->id)
            ->where('status', 'pending_parse')
            ->update(['status' => 'failed']);
    }
}
