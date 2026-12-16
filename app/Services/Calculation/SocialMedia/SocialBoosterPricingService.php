<?php

namespace App\Services\Calculation\SocialMedia;

use App\Enums\PriceListStatus;
use App\Models\SocialBoosterPriceList;
use App\Services\Calculation\Decimal;

/**
 * SOCIAL-CONFIG-02 / SOCIAL-V2: Booster-Standardbetrag je Leistungszeile (Gesamtbetrag, nicht × Menge).
 *
 * Auflösung (keine Addition mehrerer Standards in einer Zeile):
 *  1. Influencer + Leistungsart
 *  2. Leistungsart (ohne Influencer)
 *  3. allgemeiner Betrag (ohne Leistungsart/Influencer)
 *  4. sonst kein Standard (Individualpreis)
 *
 * Legacy SOC-03 (gemeinsamer Booster mehrerer Leistungsarten) gilt nur noch für
 * positionsweite Legacy-Eingaben über {@see pick()}.
 */
final class SocialBoosterPricingService
{
    public const SCOPE_SERVICE_TYPE = 'service_type';

    public const SCOPE_GENERAL = 'general';

    public const SCOPE_INFLUENCER_SERVICE_TYPE = 'influencer_service_type';

    /**
     * @return array{
     *     general: array{social_booster_price_list_id: int, amount: string, version: string, year: int, revision_number: int, scope: string}|null,
     *     by_service_type_id: array<int, array{social_booster_price_list_id: int, amount: string, version: string, year: int, revision_number: int, scope: string}>,
     *     by_influencer_id: array<int, array{
     *         general: array{social_booster_price_list_id: int, amount: string, version: string, year: int, revision_number: int, scope: string}|null,
     *         by_service_type_id: array<int, array{social_booster_price_list_id: int, amount: string, version: string, year: int, revision_number: int, scope: string}>
     *     }>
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
        $byInfluencer = [];

        foreach ($lists as $list) {
            $row = [
                'social_booster_price_list_id' => (int) $list->id,
                'amount' => Decimal::roundMoney((string) $list->amount),
                'version' => (string) $list->version,
                'year' => (int) $list->year,
                'revision_number' => (int) $list->revision_number,
            ];
            $influencerId = $list->influencer_id !== null ? (int) $list->influencer_id : null;

            if ($influencerId !== null) {
                $byInfluencer[$influencerId] ??= [
                    'general' => null,
                    'by_service_type_id' => [],
                ];
                if ($list->social_service_type_id === null) {
                    $byInfluencer[$influencerId]['general'] = $row + ['scope' => self::SCOPE_GENERAL];
                } else {
                    $byInfluencer[$influencerId]['by_service_type_id'][(int) $list->social_service_type_id] =
                        $row + ['scope' => self::SCOPE_INFLUENCER_SERVICE_TYPE];
                }

                continue;
            }

            if ($list->social_service_type_id === null) {
                $general = $row + ['scope' => self::SCOPE_GENERAL];
            } else {
                $byType[(int) $list->social_service_type_id] = $row + ['scope' => self::SCOPE_SERVICE_TYPE];
            }
        }

        return [
            'general' => $general,
            'by_service_type_id' => $byType,
            'by_influencer_id' => $byInfluencer,
        ];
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
     * SOCIAL-V2: Standardbetrag für genau eine Leistungszeile (+ optional Influencer).
     *
     * @return array{social_booster_price_list_id: int, amount: string, version: string, year: int, revision_number: int, scope: string}|null
     */
    public function resolveForLine(
        int $inventoryId,
        int $mediumId,
        int $year,
        ?int $serviceTypeId,
        ?int $influencerId = null,
    ): ?array {
        return self::pickForLine(
            $this->metadata($inventoryId, $mediumId, $year),
            $serviceTypeId,
            $influencerId,
        );
    }

    /**
     * Legacy: gemeinsamer Booster für mehrere Leistungsarten (SOC-03).
     *
     * @param  array{general: array<string, mixed>|null, by_service_type_id: array<int, array<string, mixed>>, by_influencer_id?: array<int, array<string, mixed>>}  $metadata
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

    /**
     * @param  array{general: array<string, mixed>|null, by_service_type_id: array<int, array<string, mixed>>, by_influencer_id?: array<int, array{general: ?array<string, mixed>, by_service_type_id: array<int, array<string, mixed>>}>}  $metadata
     * @return array{social_booster_price_list_id: int, amount: string, version: string, year: int, revision_number: int, scope: string}|null
     */
    public static function pickForLine(array $metadata, ?int $serviceTypeId, ?int $influencerId = null): ?array
    {
        if ($influencerId !== null && isset($metadata['by_influencer_id'][$influencerId])) {
            $inf = $metadata['by_influencer_id'][$influencerId];
            if ($serviceTypeId !== null && isset($inf['by_service_type_id'][$serviceTypeId])) {
                /** @var array{social_booster_price_list_id: int, amount: string, version: string, year: int, revision_number: int, scope: string} $row */
                $row = $inf['by_service_type_id'][$serviceTypeId];

                return $row;
            }
            if ($inf['general'] !== null) {
                /** @var array{social_booster_price_list_id: int, amount: string, version: string, year: int, revision_number: int, scope: string} $row */
                $row = $inf['general'];

                return $row;
            }
        }

        if ($serviceTypeId !== null && isset($metadata['by_service_type_id'][$serviceTypeId])) {
            /** @var array{social_booster_price_list_id: int, amount: string, version: string, year: int, revision_number: int, scope: string} $row */
            $row = $metadata['by_service_type_id'][$serviceTypeId];

            return $row;
        }

        /** @var array{social_booster_price_list_id: int, amount: string, version: string, year: int, revision_number: int, scope: string}|null $general */
        $general = $metadata['general'];

        return $general;
    }
}
