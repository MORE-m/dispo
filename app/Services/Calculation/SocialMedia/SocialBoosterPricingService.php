<?php

namespace App\Services\Calculation\SocialMedia;

use App\Enums\PriceListStatus;
use App\Models\SocialBoosterPriceList;
use App\Services\Calculation\Decimal;

/**
 * SOCIAL-CONFIG-02: Booster-Standardbetrag (einmaliger Gesamtbetrag je Position, nicht je Tag/Einheit).
 *
 * Auflösung (SOC-03, keine Addition): aktive Liste je Inventar × Medium × Jahr.
 *  1. Leistungsart-spezifischer Betrag, wenn alle in der Position vorkommenden Leistungsarten mit
 *     spezifischem Betrag denselben Betrag haben;
 *  2. sonst (kein spezifischer Betrag oder Konflikt unterschiedlicher Beträge) der allgemeine
 *     Betrag ohne Leistungsart;
 *  3. sonst kein Standard (Individualpreis / freie Eingabe).
 *
 * Die gewählte Ebene wird als `scope` (service_type|general) mitgeliefert und am Booster gespeichert.
 * Es werden niemals Beträge erfunden; ohne aktive Liste gibt es keinen Vorschlag.
 */
final class SocialBoosterPricingService
{
    public const SCOPE_SERVICE_TYPE = 'service_type';

    public const SCOPE_GENERAL = 'general';

    /**
     * Metadaten für den Kalkulator.
     *
     * @return array{
     *     general: array{social_booster_price_list_id: int, amount: string, version: string, year: int, revision_number: int, scope: string}|null,
     *     by_service_type_id: array<int, array{social_booster_price_list_id: int, amount: string, version: string, year: int, revision_number: int, scope: string}>
     * }
     */
    public function metadata(int $inventoryId, int $mediumId, int $year): array
    {
        $lists = SocialBoosterPriceList::query()
            ->where('inventory_id', $inventoryId)
            ->where('advertising_medium_id', $mediumId)
            ->where('year', $year)
            ->where('status', PriceListStatus::Active->value)
            ->orderByDesc('revision_number')
            ->get()
            ->unique('scope_key');

        $general = null;
        $byType = [];
        foreach ($lists as $list) {
            $row = [
                'social_booster_price_list_id' => (int) $list->id,
                'amount' => Decimal::roundMoney((string) $list->amount),
                'version' => (string) $list->version,
                'year' => (int) $list->year,
                'revision_number' => (int) $list->revision_number,
            ];
            if ($list->social_service_type_id === null) {
                $general = $row + ['scope' => self::SCOPE_GENERAL];
            } else {
                $byType[(int) $list->social_service_type_id] = $row + ['scope' => self::SCOPE_SERVICE_TYPE];
            }
        }

        return ['general' => $general, 'by_service_type_id' => $byType];
    }

    /**
     * @param  list<int>  $serviceTypeIds
     * @return array{social_booster_price_list_id: int, amount: string, version: string, year: int, revision_number: int, scope: string}|null
     */
    public function resolveDefault(int $inventoryId, int $mediumId, int $year, array $serviceTypeIds): ?array
    {
        return self::pick($this->metadata($inventoryId, $mediumId, $year), $serviceTypeIds);
    }

    /**
     * @param  array{general: array<string, mixed>|null, by_service_type_id: array<int, array<string, mixed>>}  $metadata
     * @param  list<int>  $serviceTypeIds
     * @return array{social_booster_price_list_id: int, amount: string, version: string, year: int, revision_number: int, scope: string}|null
     */
    public static function pick(array $metadata, array $serviceTypeIds): ?array
    {
        $specific = [];
        foreach (array_values(array_unique($serviceTypeIds)) as $typeId) {
            if (isset($metadata['by_service_type_id'][$typeId])) {
                $specific[] = $metadata['by_service_type_id'][$typeId];
            }
        }

        if ($specific !== []) {
            $first = $specific[0];
            $same = true;
            foreach ($specific as $row) {
                if (Decimal::cmp((string) $row['amount'], (string) $first['amount']) !== 0) {
                    $same = false;
                    break;
                }
            }
            if ($same) {
                /** @var array{social_booster_price_list_id: int, amount: string, version: string, year: int, revision_number: int, scope: string} $first */
                return $first;
            }
        }

        /** @var array{social_booster_price_list_id: int, amount: string, version: string, year: int, revision_number: int, scope: string}|null $general */
        $general = $metadata['general'];

        return $general;
    }
}
