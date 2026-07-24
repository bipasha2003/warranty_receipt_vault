<?php

namespace App\Jobs;

use App\Models\Receipt;
use App\Services\AiParsingService;
use App\Services\ReceiptService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ParseReceiptJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     */
    public int $backoff = 30;

    /**
     * Delete the job if its model no longer exists.
     */
    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public readonly Receipt $receipt,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(AiParsingService $aiService, ReceiptService $receiptService): void
    {
        // Skip if the receipt is no longer pending parse
        if (! $this->receipt->isPendingParse()) {
            Log::info('ParseReceiptJob skipped — receipt is no longer pending.', [
                'receipt_id' => $this->receipt->id,
                'status' => $this->receipt->status,
            ]);
            return;
        }

        try {
            $parsedData = $aiService->parseReceipt($this->receipt->image_path);

            Log::info('Receipt parsed successfully.', [
                'receipt_id' => $this->receipt->id,
                'parsed_data' => $parsedData,
            ]);

            // Store the raw AI response for auditability
            $this->receipt->update(['raw_ai_response' => $parsedData]);

            // Update the receipt with parsed data and set to pending_review
            $receiptService->updateParsedData($this->receipt, $parsedData);

        } catch (\Throwable $e) {
            Log::error('Receipt parsing failed.', [
                'receipt_id' => $this->receipt->id,
                'error' => $e->getMessage(),
                'attempt' => $this->attempts(),
            ]);

            // On final attempt, mark the receipt as failed
            if ($this->attempts() >= $this->tries) {
                $this->receipt->update([
                    'status' => 'failed',
                    'raw_ai_response' => ['error' => $e->getMessage()],
                ]);
                return;
            }

            throw $e; // Rethrow to trigger retry
        }
    }
}
