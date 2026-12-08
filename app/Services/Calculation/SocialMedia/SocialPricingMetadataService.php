<?php

namespace App\Services\Calculation\SocialMedia;

use App\Enums\PriceListStatus;
use App\Models\SocialPriceList;
use App\Models\SocialServiceType;
use App\Services\Calculation\Decimal;

/**
 * WP-P2-03: aktive Leistungsarten und Standardpreise für Wizard-Auswahl.
 */
final class SocialPricingMetadataService
{
    public function __construct(
        private readonly SocialAddonPolicyService $addonPolicies = new SocialAddonPolicyService,
        private readonly SocialBoosterPricingService $boosterPricing = new SocialBoosterPricingService,
    ) {}

    /**
     * @return array{
     *     service_types: list<array{
     *         id: int,
     *         code: string,
     *         name: string,
     *         description: string|null,
     *         unit: string,
     *         unit_label: string,
     *         sort: int
     *     }>,
     *     prices_by_service_type_id: array<int, array{
     *         social_price_list_id: int,
     *         unit_price: string,
     *         unit: string,
     *         version: string,
     *         year: int,
     *         revision_number: int
     *     }>,
     *     addon_policies: array{
     *         default: array<string, string>,
     *         by_service_type_id: array<int, array<string, string>>
     *     },
     *     booster_prices: array{
     *         general: array<string, mixed>|null,
     *         by_service_type_id: array<int, array<string, mixed>>
     *     }
     * }
     */
    public function resolve(int $inventoryId, int $advertisingMediumId, int $year): array
    {
        $types = SocialServiceType::query()
            ->where('advertising_medium_id', $advertisingMediumId)
            ->where('is_active', true)
            ->orderBy('sort')
            ->orderBy('name')
            ->get();

        $prices = SocialPriceList::query()
            ->where('inventory_id', $inventoryId)
            ->where('advertising_medium_id', $advertisingMediumId)
            ->where('year', $year)
            ->where('status', PriceListStatus::Active->value)
            ->orderByDesc('revision_number')
            ->get()
            ->unique('social_service_type_id');

        $byType = [];
        foreach ($prices as $price) {
            $byType[(int) $price->social_service_type_id] = [
                'social_price_list_id' => (int) $price->id,
                'unit_price' => Decimal::roundMoney((string) $price->unit_price),
                'unit' => $price->unit->value,
                'version' => (string) $price->version,
                'year' => (int) $price->year,
                'revision_number' => (int) $price->revision_number,
            ];
        }

        return [
            'service_types' => array_values($types->map(fn (SocialServiceType $type): array => [
                'id' => (int) $type->id,
                'code' => (string) $type->code,
                'name' => (string) $type->name,
                'description' => $type->description,
                'unit' => $type->unit->value,
                'unit_label' => $type->unit->label(),
                'sort' => (int) $type->sort,
            ])->all()),
            'prices_by_service_type_id' => $byType,
            // SOCIAL-CONFIG-01: Zustand je Zusatzbereich (Default + je Leistungsart, bereits aufgelöst).
            'addon_policies' => [
                'default' => $this->addonPolicies->resolveDefault($advertisingMediumId, $inventoryId),
                'by_service_type_id' => $this->addonPolicies->resolveByServiceType(
                    $advertisingMediumId,
                    $inventoryId,
                    array_values($types->pluck('id')->map(static fn ($id): int => (int) $id)->all()),
                ),
            ],
            // SOCIAL-CONFIG-02: Booster-Standardbeträge (leer, solange Admin nichts aktiviert hat).
            'booster_prices' => $this->boosterPricing->metadata($inventoryId, $advertisingMediumId, $year),
        ];
    }
}
