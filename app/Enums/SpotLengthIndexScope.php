<?php

namespace App\Enums;

enum SpotLengthIndexScope: string
{
    case Standard = 'standard';
    case Inventory = 'inventory';

    public function label(): string
    {
        return match ($this) {
            self::Standard => 'Standardstaffel',
            self::Inventory => 'Individuelle Staffel',
        };
    }
}
