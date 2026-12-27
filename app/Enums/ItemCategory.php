<?php

namespace App\Enums;

enum ItemCategory: string
{
    case Electronics = 'electronics';
    case Appliances = 'appliances';
    case Furniture = 'furniture';
    case Clothing = 'clothing';
    case Tools = 'tools';
    case Vehicles = 'vehicles';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Electronics => 'Electronics',
            self::Appliances => 'Appliances',
            self::Furniture => 'Furniture',
            self::Clothing => 'Clothing',
            self::Tools => 'Tools',
            self::Vehicles => 'Vehicles',
            self::Other => 'Other',
        };
    }
}
