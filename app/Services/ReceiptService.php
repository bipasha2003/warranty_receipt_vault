<?php

namespace App\Services;

use App\Jobs\ParseReceiptJob;
use App\Models\Receipt;
use App\Models\User;
use App\Models\Warranty;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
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
            'local'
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
     * Update a receipt with manually entered or AI-parsed data.
     */
    public function updateParsedData(Receipt $receipt, array $data): Receipt
    {
        $receipt->update([
            'store_name' => $data['store_name'] ?? $receipt->store_name,
            'item_name' => $data['item_name'] ?? $receipt->item_name,
            'price' => $data['price'] ?? $receipt->price,
            'purchase_date' => $data['purchase_date'] ?? $receipt->purchase_date,
            'warranty_months' => $data['warranty_months'] ?? $receipt->warranty_months,
            'status' => 'pending_review',
        ]);

        return $receipt->fresh();
    }

    /**
     * Confirm a receipt's parsed data, mark as final, and create/update the warranty.
     */
    public function confirm(Receipt $receipt, array $data = []): Receipt
    {
        return DB::transaction(function () use ($receipt, $data) {
            $receipt->update(array_merge(
                array_filter([
                    'store_name' => $data['store_name'] ?? null,
                    'item_name' => $data['item_name'] ?? null,
                    'price' => $data['price'] ?? null,
                    'purchase_date' => $data['purchase_date'] ?? null,
                    'warranty_months' => $data['warranty_months'] ?? null,
                ]),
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
            Storage::disk('local')->delete($receipt->image_path);
        }
        if ($receipt->thumbnail_path) {
            Storage::disk('local')->delete($receipt->thumbnail_path);
        }

        $receipt->delete();
    }

    /**
     * Get paginated receipts for a user.
     */
    public function listForUser(User $user, int $perPage = 12): \Illuminate\Contracts\Pagination\LengthAwarePaginator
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
        $extension = $file->getClientOriginalExtension() ?: 'jpg';

        return Str::ulid() . '.' . $extension;
    }

    /**
     * Generate a compressed thumbnail of the receipt image.
     *
     * Uses Laravel's Image facade (Intervention Image via Laravel's built-in
     * image processing). Falls back to storing a copy if GD/Imagick isn't available.
     */
    private function generateThumbnail(User $user, UploadedFile $image, string $filename): ?string
    {
        $thumbnailFilename = 'thumb_' . $filename;
        $thumbnailPath = "receipts/{$user->id}/thumbs/{$thumbnailFilename}";

        try {
            // Use Laravel 13's built-in Image facade for resizing
            $resized = \Illuminate\Support\Facades\Image::read($image->getRealPath())
                ->scaleDown(width: 400)
                ->toJpeg(quality: 60);

            Storage::disk('local')->put($thumbnailPath, (string) $resized);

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
        if (! $receipt->purchase_date || ! $receipt->warranty_months || $receipt->warranty_months <= 0) {
            return;
        }

        $startsAt = Carbon::parse($receipt->purchase_date);
        $expiresAt = $startsAt->copy()->addMonths($receipt->warranty_months);

        $status = match (true) {
            $expiresAt->isPast() => 'expired',
            $expiresAt->diffInDays(now()) <= 30 => 'expiring_soon',
            default => 'active',
        };

        Warranty::updateOrCreate(
            ['receipt_id' => $receipt->id],
            [
                'user_id' => $receipt->user_id,
                'starts_at' => $startsAt,
                'expires_at' => $expiresAt,
                'status' => $status,
            ]
        );
    }
}
