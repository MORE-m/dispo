<?php

namespace App\Support\Advertising;

use App\Enums\CalculationKind;
use Illuminate\Validation\ValidationException;

/**
 * ADV-001b / PO-ADV001b-8: fachlich-technische Kompatibilität kind ↔ Oberkategorie.
 *
 * Spot Classic ist laut CatalogResolver und ADV-001a-Bestandsmap an die Kategorie „spots“ gebunden.
 * BL-P5-01a: SwfTrailer ist an „special_advertising_formats“ gebunden.
 * PO-ALLONGE-1: SwfAllonge ebenso, nur das Medium allonge.
 * PO-SWF-PROMO-1: SwfPromo ebenso, nur das Medium promo_moderation.
 * PO-SWF-CONTEST-1: SwfContest ebenso, nur das Medium contest_payoff.
 * PO-CALC-TKP-1B: OaTkp an „online_audio“ (interne Persistenz; Bookability planned).
 * PO-OA-NATIVE-1: FreePosition an online_audio (+ events_promotion vorbereitet); Bookability OUT.
 * Weitere Kinds sind eigene spätere Fachslices.
 */
final class AdvertisingKindCategoryCompatibility
{
    /**
     * @return list<string>
     */
    public static function allowedCategoryKeysFor(CalculationKind $kind): array
    {
        return match ($kind) {
            CalculationKind::SpotClassic => [CanonicalAdvertisingCategories::SPOTS],
            CalculationKind::SwfTrailer => [CanonicalAdvertisingCategories::SPECIAL_ADVERTISING_FORMATS],
            CalculationKind::SwfAllonge => [CanonicalAdvertisingCategories::SPECIAL_ADVERTISING_FORMATS],
            CalculationKind::SwfPromo => [CanonicalAdvertisingCategories::SPECIAL_ADVERTISING_FORMATS],
            CalculationKind::SwfContest => [CanonicalAdvertisingCategories::SPECIAL_ADVERTISING_FORMATS],
            CalculationKind::OaTkp => [CanonicalAdvertisingCategories::ONLINE_AUDIO],
            CalculationKind::FreePosition => [
                CanonicalAdvertisingCategories::ONLINE_AUDIO,
                CanonicalAdvertisingCategories::EVENTS_PROMOTION,
            ],
            CalculationKind::SocialMedia => [
                CanonicalAdvertisingCategories::SOCIAL_ONLINE,
            ],
        };
    }

    public static function assertCompatible(CalculationKind $kind, string $categoryKey): void
    {
        $allowed = self::allowedCategoryKeysFor($kind);
        if (in_array($categoryKey, $allowed, true)) {
            return;
        }

        $allowedList = implode(', ', $allowed);
        throw ValidationException::withMessages([
            'category_id' => "Die Berechnungsart „{$kind->value}“ ist nur mit Oberkategorie-Key(s) {$allowedList} kompatibel (PO-ADV001b-8).",
            'kind' => "Die Berechnungsart „{$kind->value}“ ist nur mit Oberkategorie-Key(s) {$allowedList} kompatibel (PO-ADV001b-8).",
        ]);
    }

    public static function isCompatible(CalculationKind $kind, string $categoryKey): bool
    {
        return in_array($categoryKey, self::allowedCategoryKeysFor($kind), true);
    }
}
