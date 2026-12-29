<?php

namespace App\Exceptions;

use Illuminate\Validation\ValidationException;

final class SpotLengthIndexMissingException extends ValidationException
{
    public static function forYearAndInventory(int $priceYear, string $inventoryName, string $field = 'positions'): self
    {
        return self::withMessages([
            $field => 'Für '.$inventoryName.' und das Preisjahr '.$priceYear.' ist keine gültige Spotlängenindex-Staffel hinterlegt. Eine neue Spotposition ist erst nach Pflege und Aktivierung einer Standard- oder Inventarstaffel kalkulierbar.',
        ]);
    }
}
