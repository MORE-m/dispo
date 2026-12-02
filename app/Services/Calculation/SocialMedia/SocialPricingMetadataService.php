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
    /**
     * @return array{
     *     service_types: list<array<string, mixed>>,
     *     prices_by_service_type_id: array<string, array<string, mixed>>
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
            $byType[(string) $price->social_service_type_id] = [
                'social_price_list_id' => $price->id,
                'unit_price' => Decimal::roundMoney((string) $price->unit_price),
                'unit' => $price->unit->value,
                'version' => (string) $price->version,
                'year' => (int) $price->year,
                'revision_number' => (int) $price->revision_number,
            ];
        }

        return [
            'service_types' => $types->map(fn (SocialServiceType $type): array => [
                'id' => $type->id,
                'code' => $type->code,
                'name' => $type->name,
                'description' => $type->description,
                'unit' => $type->unit->value,
                'unit_label' => $type->unit->label(),
                'sort' => $type->sort,
            ])->values()->all(),
            'prices_by_service_type_id' => $byType,
        ];
    }
}
