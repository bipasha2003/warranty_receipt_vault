<?php

namespace App\Services;

use App\Enums\ItemCategory;
use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * Years the user has confirmed purchases in, newest first.
     *
     * @return Collection<int, int>
     */
    public function years(User $user): Collection
    {
        return $user->receipts()->confirmed()->whereNotNull('purchase_date')->pluck('purchase_date')
            ->map(fn ($date): int => $date->year)
            ->push(today()->year)
            ->unique()->sortDesc()->values();
    }

    /**
     * @return array{total: float, months: array<string, float>, categories: array<string, float>, stores: array<string, float>}
     */
    public function spending(User $user, int $year): array
    {
        $receipts = $user->receipts()->confirmed()->whereYear('purchase_date', $year)->get(['id', 'store_name', 'price', 'purchase_date']);
        $byMonth = $receipts->groupBy(fn (Receipt $receipt): int => $receipt->purchase_date->month);

        return [
            'total' => (float) $receipts->sum('price'),
            'months' => collect(range(1, 12))->mapWithKeys(fn (int $month): array => [
                CarbonImmutable::create($year, $month)->format('M') => (float) $byMonth->get($month)?->sum('price'),
            ])->all(),
            'categories' => $this->items($user, $year)->get()
                ->groupBy(fn (ReceiptItem $item): string => $item->category->label())
                ->map(fn (Collection $items): float => (float) $items->sum('price'))
                ->filter()->sortDesc()->all(),
            'stores' => $receipts->groupBy('store_name')
                ->map(fn (Collection $group): float => (float) $group->sum('price'))
                ->sortDesc()->take(8)->all(),
        ];
    }

    /**
     * Confirmed items with everything an insurer asks for.
     *
     * @return Builder<ReceiptItem>
     */
    public function items(User $user, ?int $year = null, ?ItemCategory $category = null): Builder
    {
        return ReceiptItem::query()
            ->with(['receipt', 'warranty'])
            ->whereHas('receipt', fn ($query) => $query->confirmed()
                ->where('user_id', $user->id)
                ->when($year, fn ($query) => $query->whereYear('purchase_date', $year)))
            ->when($category, fn ($query) => $query->where('category', $category))
            ->orderBy('id');
    }
}
