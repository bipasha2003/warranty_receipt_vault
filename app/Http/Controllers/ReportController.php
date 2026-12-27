<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Models\ReceiptItem;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
    ) {}

    public function index(ReportRequest $request): View
    {
        $year = $request->year() ?? today()->year;

        return view('reports.index', [
            'year' => $year,
            'years' => $this->reports->years($request->user()),
            'spending' => $this->reports->spending($request->user(), $year),
        ]);
    }

    public function csv(ReportRequest $request): StreamedResponse
    {
        $items = $this->reports->items($request->user(), $request->year(), $request->category());

        return response()->streamDownload(function () use ($items): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Item', 'Category', 'Store', 'Purchase date', 'Price', 'Warranty expires', 'Warranty status'], escape: '');

            $items->lazyById(200)->each(fn (ReceiptItem $item) => fputcsv($out, array_map($this->safeCell(...), [
                $item->name,
                $item->category->label(),
                $item->receipt->store_name,
                $item->receipt->purchase_date->toDateString(),
                $item->price,
                $item->warranty?->expires_at->toDateString(),
                $item->warranty?->state->label() ?? 'None',
            ]), escape: ''));

            fclose($out);
        }, 'receipt-vault-'.today()->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Home inventory for insurance claims.
     */
    public function pdf(ReportRequest $request): Response
    {
        $items = $this->reports->items($request->user(), $request->year(), $request->category())->get();

        return Pdf::loadView('reports.inventory', ['items' => $items, 'user' => $request->user()])
            ->download('home-inventory-'.today()->toDateString().'.pdf');
    }

    /**
     * Store and item names may come from a scanned receipt. A leading = + - or @
     * would run as a formula in Excel, so make those cells plain text.
     */
    private function safeCell(?string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value ?? '') ? "'{$value}" : (string) $value;
    }
}
