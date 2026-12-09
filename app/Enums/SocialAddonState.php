<?php

namespace App\Enums;

/**
 * SOCIAL-CONFIG-01: Zustand eines Social-Zusatzbereichs im Kalkulator.
 *
 * "Erben" ist kein gespeicherter Zustand: Fehlt ein Konfigurationssatz, greift die
 * nächstallgemeinere Ebene bzw. der kompatible Default (optional = Verhalten wie bisher).
 */
enum SocialAddonState: string
{
    case Hidden = 'hidden';
    case Optional = 'optional';
    case Required = 'required';

    public function label(): string
    {
        return match ($this) {
            self::Hidden => 'Ausgeblendet',
            self::Optional => 'Optional',
            self::Required => 'Pflicht',
        };
    }

    /** Kompatibler Default ohne Konfiguration: alles wird angeboten wie bisher. */
    public static function default(): self
    {
        return self::Optional;
    }

    /** Stärke für das Zusammenführen mehrerer Leistungsarten (Pflicht > Optional > Ausgeblendet). */
    public function strength(): int
    {
        return match ($this) {
            self::Hidden => 0,
            self::Optional => 1,
            self::Required => 2,
        };
    }
}
