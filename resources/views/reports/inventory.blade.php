<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Home inventory</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #18181b; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        p { color: #52525b; margin: 0 0 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 6px 4px; border-bottom: 1px solid #e4e4e7; }
        .number { text-align: right; }
    </style>
</head>
<body>
    <h1>Home inventory</h1>
    <p>{{ $user->name }} · {{ today()->format('F j, Y') }} · {{ $items->count() }} {{ Str::plural('item', $items->count()) }}</p>
    <table>
        <thead><tr><th>Item</th><th>Category</th><th>Store</th><th>Purchased</th><th>Warranty until</th><th class="number">Price</th></tr></thead>
        <tbody>
            @foreach ($items as $item)
                <tr>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->category->label() }}</td>
                    <td>{{ $item->receipt->store_name }}</td>
                    <td>{{ $item->receipt->purchase_date->format('M j, Y') }}</td>
                    <td>{{ $item->warranty?->expires_at->format('M j, Y') ?? '—' }}</td>
                    <td class="number">{{ \App\Support\Money::format($item->price) }}</td>
                </tr>
            @endforeach
            <tr><td colspan="5"><strong>Total</strong></td><td class="number"><strong>{{ \App\Support\Money::format($items->sum('price')) }}</strong></td></tr>
        </tbody>
    </table>
</body>
</html>
