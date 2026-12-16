<?php

namespace App\Enums;

/**
 * SOCIAL-V2: Booster-Datenvertrag je Social-Position.
 */
enum SocialBoosterModel: string
{
    /** Historisch: ein positionsweiter Boosterbetrag. */
    case Legacy = 'legacy';

    /** Neu: Summe der leistungsbezogenen Boosterbudgets. */
    case PerLine = 'per_line';

    public static function tryFromMixed(mixed $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        return self::tryFrom(is_string($value) ? $value : '') ?? self::Legacy;
    }
}
