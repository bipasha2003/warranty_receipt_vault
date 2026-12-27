<?php

use App\Http\Controllers\ClaimController;
use App\Http\Controllers\ClaimDocumentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReceiptFileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\WarrantyController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : view('welcome'));

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Receipts
    Route::post('receipts', [ReceiptController::class, 'store'])->middleware('throttle:uploads')->name('receipts.store');
    Route::resource('receipts', ReceiptController::class)->except('store');
    Route::get('receipts/{receipt}/status', [ReceiptController::class, 'status'])->name('receipts.status');
    Route::post('receipts/{receipt}/parse', [ReceiptController::class, 'parse'])->middleware('throttle:uploads')->name('receipts.parse');
    Route::get('receipts/{receipt}/file', [ReceiptFileController::class, 'original'])->name('receipts.file');
    Route::get('receipts/{receipt}/thumbnail', [ReceiptFileController::class, 'thumbnail'])->name('receipts.thumbnail');

    // Warranties and claims
    Route::resource('warranties', WarrantyController::class)->only(['index', 'show']);
    Route::resource('warranties.claims', ClaimController::class)->shallow()->only(['store', 'show', 'update', 'destroy']);
    Route::resource('claims.documents', ClaimDocumentController::class)->scoped()->only(['store', 'show', 'destroy']);

    // Reports
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export.csv', [ReportController::class, 'csv'])->name('reports.csv');
    Route::get('reports/inventory.pdf', [ReportController::class, 'pdf'])->name('reports.pdf');

    // Account
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::get('settings', [SettingsController::class, 'show'])->name('settings');
    Route::redirect('settings/unlock', '/settings')->middleware('password.confirm')->name('settings.unlock');
    Route::post('settings/tokens', [SettingsController::class, 'storeToken'])->name('settings.tokens.store');
    Route::delete('settings/tokens/{token}', [SettingsController::class, 'destroyToken'])->name('settings.tokens.destroy');
});
