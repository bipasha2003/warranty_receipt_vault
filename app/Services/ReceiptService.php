<?php

namespace App\Services;

use App\Enums\ReceiptStatus;
use App\Jobs\ParseReceiptJob;
use App\Models\ClaimDocument;
use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Models\User;
use App\Models\Warranty;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReceiptService
{
    private const array SORTS = [
        'newest' => ['created_at', 'desc'],
        'purchased' => ['purchase_date', 'desc'],
        'price' => ['price', 'desc'],
    ];

    /**
     * @param  array<string, mixed>  $filters  q, status, category, from, to, sort
     * @return LengthAwarePaginator<int, Receipt>
     */
    public function search(User $user, array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        [$column, $direction] = self::SORTS[$filters['sort'] ?? 'newest'];

        return $user->receipts()
            ->with('items')
            ->when($filters['q'] ?? null, fn ($query, string $term) => $query->where(fn ($query) => $query
                ->whereLike('store_name', "%{$term}%")
                ->orWhereHas('items', fn ($items) => $items->whereLike('name', "%{$term}%"))))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['category'] ?? null, fn ($query, string $category) => $query->whereRelation('items', 'category', $category))
            ->when($filters['from'] ?? null, fn ($query, string $from) => $query->whereDate('purchase_date', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, string $to) => $query->whereDate('purchase_date', '<=', $to))
            ->orderBy($column, $direction)
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function upload(User $user, UploadedFile $file): Receipt
    {
        $name = (string) Str::ulid();

        $receipt = $user->receipts()->create([
            'image_path' => $file->storeAs("receipts/{$user->id}", "{$name}.{$file->extension()}"),
            'thumbnail_path' => $this->createThumbnail($file, "receipts/{$user->id}/thumbs/{$name}.jpg"),
            'status' => ReceiptStatus::PendingReview,
        ]);

        $this->startParsing($receipt);

        return $receipt;
    }

    /**
     * Queue AI parsing. Without an API key the user fills in the form by hand.
     */
    public function startParsing(Receipt $receipt): bool
    {
        if (blank(config('ai.api_key')) || $receipt->isConfirmed()) {
            return false;
        }

        $receipt->update(['status' => ReceiptStatus::PendingParse]);
        ParseReceiptJob::dispatch($receipt);

        return true;
    }

    /**
     * Store the AI result, unless the user already handled the receipt.
     *
     * @param  array<string, mixed>  $data  Output of ReceiptDataNormalizer
     */
    public function applyParsedData(Receipt $receipt, array $data): bool
    {
        return DB::transaction(function () use ($receipt, $data): bool {
            $current = Receipt::whereKey($receipt->id)->lockForUpdate()->first();

            if (! $current?->isPendingParse()) {
                return false;
            }

            $current->update([
                ...Arr::only($data, ['store_name', 'price', 'purchase_date', 'confidence']),
                'raw_ai_response' => $data,
                'status' => ReceiptStatus::PendingReview,
            ]);
            $current->items()->delete();
            $current->items()->createMany($data['items']);

            return true;
        });
    }

    /**
     * Save the reviewed data and keep each item's warranty in step with it.
     *
     * @param  array{store_name: string, price: float|string, purchase_date: string, items: list<array<string, mixed>>}  $data
     */
    public function confirm(Receipt $receipt, array $data): Receipt
    {
        return DB::transaction(function () use ($receipt, $data): Receipt {
            $receipt = Receipt::whereKey($receipt->id)->lockForUpdate()->firstOrFail();

            $receipt->update([
                ...Arr::only($data, ['store_name', 'price', 'purchase_date']),
                'status' => ReceiptStatus::Confirmed,
            ]);

            $items = $data['items'];

            if (count($items) === 1) {
                $items[0]['price'] ??= $data['price'];
            }

            $this->removeItemsExcept($receipt, array_filter(array_column($items, 'id')));

            foreach ($items as $attributes) {
                $item = $receipt->items()->findOrNew($attributes['id'] ?? null);
                $item->fill(Arr::only($attributes, ['name', 'category', 'price', 'warranty_months']))->save();
                $this->syncWarranty($receipt, $item);
            }

            return $receipt->load('items.warranty');
        });
    }

    public function delete(Receipt $receipt): void
    {
        $files = ClaimDocument::whereHas('claim.warranty', fn ($query) => $query->where('receipt_id', $receipt->id))
            ->pluck('path')
            ->push($receipt->image_path, $receipt->thumbnail_path)
            ->filter()
            ->all();

        $receipt->delete();
        Storage::disk()->delete($files);
    }

    /**
     * @param  array<int, int|string>  $keep
     */
    private function removeItemsExcept(Receipt $receipt, array $keep): void
    {
        $removed = $receipt->items()->whereNotIn('id', $keep)->with('warranty.claims')->get();

        foreach ($removed as $item) {
            $this->ensureNoClaims($item);
            $item->delete();
        }
    }

    private function syncWarranty(Receipt $receipt, ReceiptItem $item): void
    {
        if ($item->warranty_months === 0) {
            $this->ensureNoClaims($item);
            $item->warranty()->delete();

            return;
        }

        $warranty = Warranty::firstOrNew(['receipt_item_id' => $item->id]);
        $warranty->fill([
            'receipt_id' => $receipt->id,
            'user_id' => $receipt->user_id,
            'starts_at' => $receipt->purchase_date,
            'expires_at' => $receipt->purchase_date->addMonthsNoOverflow($item->warranty_months),
        ]);

        // A corrected expiry date needs its own set of reminders.
        if ($warranty->isDirty('expires_at')) {
            $warranty->resetReminders();
        }

        $warranty->save();
    }

    /**
     * Deleting a warranty would silently delete its claim history.
     */
    private function ensureNoClaims(ReceiptItem $item): void
    {
        if ($item->warranty?->claims->isNotEmpty()) {
            throw ValidationException::withMessages([
                'items' => "\"{$item->name}\" has warranty claims. Delete those claims before removing its warranty.",
            ]);
        }
    }

    /**
     * Returns null for PDFs and unreadable images; the views show a placeholder.
     */
    private function createThumbnail(UploadedFile $file, string $path): ?string
    {
        if ($file->extension() === 'pdf') {
            return null;
        }

        try {
            Storage::disk()->put($path, Image::fromUpload($file)->orient()->scale(width: 400)->toJpg()->quality(60)->toBytes());

            return $path;
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }
}
