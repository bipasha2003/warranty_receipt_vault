<?php

namespace App\Jobs;

use App\Enums\ReceiptStatus;
use App\Models\Receipt;
use App\Services\Ai\AiParsingException;
use App\Services\Ai\ReceiptDataNormalizer;
use App\Services\Ai\ReceiptParser;
use App\Services\ReceiptService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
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

    public function handle(ReceiptParser $parser, ReceiptDataNormalizer $normalizer, ReceiptService $receiptService): void
    {
        if (! $this->receipt->isPendingParse()) {
            return;
        }

        $path = $this->receipt->image_path;
        $contents = Storage::disk()->get($path);

        if ($contents === null) {
            $this->fail(new AiParsingException("Receipt file is missing: {$path}", retryable: false));

            return;
        }

        try {
            $raw = $parser->parse($contents, Storage::disk()->mimeType($path) ?: 'image/jpeg');
        } catch (AiParsingException $e) {
            // A wrong key or rejected file won't fix itself, so don't retry it.
            $e->retryable ? throw $e : $this->fail($e);

            return;
        }

        $parsed = $normalizer->normalize($raw);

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
            ->where('status', ReceiptStatus::PendingParse)
            ->update(['status' => ReceiptStatus::Failed]);
    }
}
