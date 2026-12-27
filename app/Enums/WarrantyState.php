<?php

namespace App\Enums;

enum WarrantyState: string
{
    case Active = 'active';
    case ExpiringSoon = 'expiring_soon';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::ExpiringSoon => 'Expiring soon',
            self::Expired => 'Expired',
        };
    }

    /** Badge colour used by the x-badge component. */
    public function tone(): string
    {
        return match ($this) {
            self::Active => 'green',
            self::ExpiringSoon => 'yellow',
            self::Expired => 'gray',
        };
    }
}
