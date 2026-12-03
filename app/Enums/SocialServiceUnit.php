<?php

namespace App\Enums;

/**
 * WP-P2-03 / S02: Einheiten für Social-Leistungsarten (Admin-Stammdaten).
 * Keine abschließende fachliche Angebotsliste – nur technische Einheitsschlüssel.
 */
enum SocialServiceUnit: string
{
    case Piece = 'piece';
    case Package = 'package';
    case Hour = 'hour';
    case Day = 'day';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Piece => 'Stück',
            self::Package => 'Paket',
            self::Hour => 'Stunde',
            self::Day => 'Tag',
            self::Other => 'Sonstiges',
        };
    }
}
