<?php

namespace App\Services;

use App\Jobs\ParseReceiptJob;
use App\Models\Receipt;
use App\Models\User;
use App\Models\Warranty;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReceiptService
{
    /**
     * Upload a receipt image, generate a thumbnail, and create the Receipt record.
     */
    public function upload(User $user, UploadedFile $image): Receipt
    {
        $filename = $this->generateFilename($image);

        // Store original image
        $imagePath = $image->storeAs(
            "receipts/{$user->id}",
            $filename,
        );

        // Generate compressed thumbnail
        $thumbnailPath = $this->generateThumbnail($user, $image, $filename);

        $receipt = Receipt::create([
            'user_id' => $user->id,
            'image_path' => $imagePath,
            'thumbnail_path' => $thumbnailPath,
            'status' => 'pending_parse',
        ]);

        // Dispatch AI parsing job if an API key is configured
        if (config('ai.api_key')) {
            ParseReceiptJob::dispatch($receipt);
        }

        return $receipt;
    }

    /**
     * Store the AI result, unless the user already handled the receipt.
     *
     * @param  array<string, mixed>  $data
     */
    public function applyParsedData(Receipt $receipt, array $data): bool
    {
        return DB::transaction(function () use ($receipt, $data): bool {
            $current = Receipt::whereKey($receipt->id)->lockForUpdate()->first();

            if (! $current?->isPendingParse()) {
                return false;
            }

            return $current->update([
                ...Arr::whereNotNull($data),
                'raw_ai_response' => $data,
                'status' => 'pending_review',
            ]);
        });
    }

    /**
     * Confirm a receipt's parsed data, mark as final, and create/update the warranty.
     */
    public function confirm(Receipt $receipt, array $data = []): Receipt
    {
        return DB::transaction(function () use ($receipt, $data) {
            $receipt->update(array_merge(
                Arr::whereNotNull(Arr::only($data, [
                    'store_name', 'item_name', 'price', 'purchase_date', 'warranty_months',
                ])),
                ['status' => 'confirmed']
            ));

            $receipt->refresh();

            // Auto-create or update warranty if the receipt has warranty data
            $this->syncWarranty($receipt);

            return $receipt;
        });
    }

    /**
     * Delete a receipt and its associated files.
     */
    public function delete(Receipt $receipt): void
    {
        // Remove files from storage
        if ($receipt->image_path) {
            Storage::disk()->delete($receipt->image_path);
        }
        if ($receipt->thumbnail_path) {
            Storage::disk()->delete($receipt->thumbnail_path);
        }

        $receipt->delete();
    }

    /**
     * Get paginated receipts for a user.
     */
    public function listForUser(User $user, int $perPage = 12): LengthAwarePaginator
    {
        return Receipt::forUser($user->id)
            ->latest()
            ->paginate($perPage);
    }

    // ── Private helpers ───────────────────────────────────────

    /**
     * Generate a unique, URL-safe filename preserving the extension.
     */
    private function generateFilename(UploadedFile $file): string
    {
        $extension = $file->extension() ?: 'jpg';

        return Str::ulid().'.'.$extension;
    }

    /**
     * Generate a compressed thumbnail of the receipt image.
     *
     * Returns null when the image can't be processed; the original is still shown.
     */
    private function generateThumbnail(User $user, UploadedFile $image, string $filename): ?string
    {
        $thumbnailPath = "receipts/{$user->id}/thumbs/".pathinfo($filename, PATHINFO_FILENAME).'.jpg';

        try {
            $thumbnail = Image::fromUpload($image)
                ->orient()
                ->scale(width: 400)
                ->toJpg()
                ->quality(60)
                ->toBytes();

            Storage::disk()->put($thumbnailPath, $thumbnail);

            return $thumbnailPath;
        } catch (\Throwable $e) {
            // If image processing fails (missing GD/Imagick), skip thumbnail.
            // The original image will still be available.
            report($e);

            return null;
        }
    }

    /**
     * Create or update a warranty record linked to a confirmed receipt.
     */
    private function syncWarranty(Receipt $receipt): void
    {
        if (! $receipt->purchase_date || ! $receipt->warranty_months) {
            $receipt->warranty()->delete();

            return;
        }

        $startsAt = Carbon::parse($receipt->purchase_date);
        $expiresAt = $startsAt->copy()->addMonthsNoOverflow($receipt->warranty_months);

        $warranty = Warranty::firstOrNew(['receipt_id' => $receipt->id]);
        $warranty->fill([
            'user_id' => $receipt->user_id,
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
            'status' => Warranty::statusFor($expiresAt),
        ]);

        // A corrected expiry date needs its own set of reminders.
        if ($warranty->isDirty('expires_at')) {
            $warranty->resetReminders();
        }

        $warranty->save();
    }
}
