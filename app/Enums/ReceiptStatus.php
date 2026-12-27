<?php

namespace App\Enums;

enum ReceiptStatus: string
{
    case PendingParse = 'pending_parse';
    case PendingReview = 'pending_review';
    case Confirmed = 'confirmed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::PendingParse => 'Processing',
            self::PendingReview => 'Needs review',
            self::Confirmed => 'Confirmed',
            self::Failed => 'Could not read',
        };
    }

    /** Badge colour used by the x-badge component. */
    public function tone(): string
    {
        return match ($this) {
            self::PendingParse => 'yellow',
            self::PendingReview => 'blue',
            self::Confirmed => 'green',
            self::Failed => 'red',
        };
    }
}
