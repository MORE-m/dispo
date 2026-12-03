<?php

namespace App\Enums;

/**
 * WP-P2-03 / P2-PO-02: Preisquelle einer Social-Leistungszeile.
 */
enum SocialPriceSource: string
{
    case AdminList = 'admin_list';
    case Individual = 'individual';

    public function label(): string
    {
        return match ($this) {
            self::AdminList => 'Admin-Standardpreis',
            self::Individual => 'Individuelle Vereinbarung',
        };
    }
}
