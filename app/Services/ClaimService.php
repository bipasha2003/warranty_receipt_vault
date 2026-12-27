<?php

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Models\ClaimDocument;
use App\Models\Warranty;
use App\Models\WarrantyClaim;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ClaimService
{
    /**
     * @param  array{title: string, description: string, reference_number?: ?string}  $data
     */
    public function open(Warranty $warranty, array $data): WarrantyClaim
    {
        return DB::transaction(function () use ($warranty, $data): WarrantyClaim {
            $claim = $warranty->claims()->create([
                ...$data,
                'user_id' => $warranty->user_id,
                'status' => ClaimStatus::Open,
            ]);
            $claim->events()->create(['to_status' => ClaimStatus::Open, 'note' => 'Claim opened.']);

            return $claim;
        });
    }

    /**
     * Change the status and/or add a note. Both end up on the timeline.
     *
     * @param  array{status: string, note?: ?string, reference_number?: ?string}  $data
     */
    public function update(WarrantyClaim $claim, array $data): WarrantyClaim
    {
        return DB::transaction(function () use ($claim, $data): WarrantyClaim {
            $from = $claim->status;
            $to = ClaimStatus::from($data['status']);
            $note = $data['note'] ?? null;

            $claim->fill(['status' => $to]);

            if (array_key_exists('reference_number', $data)) {
                $claim->reference_number = $data['reference_number'];
            }

            if ($from !== $to) {
                $claim->closed_at = $to->isClosed() ? now() : null;
            }

            $claim->save();

            if ($from !== $to || filled($note)) {
                $claim->events()->create([
                    'from_status' => $from === $to ? null : $from,
                    'to_status' => $from === $to ? null : $to,
                    'note' => $note,
                ]);
            }

            return $claim;
        });
    }

    public function attach(WarrantyClaim $claim, UploadedFile $file): ClaimDocument
    {
        return $claim->documents()->create([
            'path' => $file->store("claims/{$claim->user_id}"),
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime_type' => (string) $file->getMimeType(),
            'size' => $file->getSize(),
        ]);
    }

    public function removeDocument(ClaimDocument $document): void
    {
        $document->delete();
        Storage::disk()->delete($document->path);
    }

    public function delete(WarrantyClaim $claim): void
    {
        $files = $claim->documents()->pluck('path')->all();

        $claim->delete();
        Storage::disk()->delete($files);
    }
}
