<?php

namespace App\Enums;

enum ClaimStatus: string
{
    case Open = 'open';
    case Submitted = 'submitted';
    case InRepair = 'in_repair';
    case Resolved = 'resolved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Submitted => 'Submitted',
            self::InRepair => 'In repair',
            self::Resolved => 'Resolved',
            self::Rejected => 'Rejected',
        };
    }

    /** Badge colour used by the x-badge component. */
    public function tone(): string
    {
        return match ($this) {
            self::Open => 'blue',
            self::Submitted, self::InRepair => 'yellow',
            self::Resolved => 'green',
            self::Rejected => 'red',
        };
    }

    public function isClosed(): bool
    {
        return in_array($this, [self::Resolved, self::Rejected], true);
    }
}
