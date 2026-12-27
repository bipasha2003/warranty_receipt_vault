<?php

use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReceiptFileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect('/dashboard')
        : view('welcome');
});

// ── Authenticated routes ──────────────────────────────────────
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    // Receipts
    Route::resource('receipts', ReceiptController::class);
    Route::get('receipts/{receipt}/file', [ReceiptFileController::class, 'original'])->name('receipts.file');
    Route::get('receipts/{receipt}/thumbnail', [ReceiptFileController::class, 'thumbnail'])->name('receipts.thumbnail');
});
