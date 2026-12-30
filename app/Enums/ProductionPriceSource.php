<?php

namespace App\Enums;

/**
 * PO-PRE-UAT-UX-03 / PRO-01: nachvollziehbare Preisquelle einer Produktionszeile.
 */
enum ProductionPriceSource: string
{
    case List = 'list';

    case ListOverride = 'list_override';

    case Individual = 'individual';

    public function label(): string
    {
        return match ($this) {
            self::List => 'Listenpreis',
            self::ListOverride => 'Abweichung vom Listenpreis',
            self::Individual => 'Individuell vereinbart',
        };
    }
}
