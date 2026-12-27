<?php

namespace App\Http\Controllers;

use App\Models\Receipt;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams private receipt files to their owner. Files are never publicly
 * reachable, so every request goes through the receipt policy.
 */
class ReceiptFileController extends Controller
{
    public function original(Receipt $receipt): StreamedResponse
    {
        $this->authorize('view', $receipt);

        return $this->stream($receipt->image_path);
    }

    public function thumbnail(Receipt $receipt): StreamedResponse
    {
        $this->authorize('view', $receipt);

        return $this->stream($receipt->thumbnail_path);
    }

    private function stream(?string $path): StreamedResponse
    {
        abort_if($path === null || Storage::disk()->missing($path), 404);

        return Storage::disk()->response($path, headers: [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
