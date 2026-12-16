<?php

namespace App\Services\Calculation\SocialMedia;

use App\Enums\PriceListStatus;
use App\Models\Influencer;
use App\Models\SocialPriceList;
use App\Models\SocialServiceType;
use App\Services\Calculation\Decimal;

/**
 * WP-P2-03 / SOCIAL-V2: aktive Leistungsarten, Preise, Influencer und Booster-Standards.
 */
final class SocialPricingMetadataService
{
    public function __construct(
        private readonly SocialAddonPolicyService $addonPolicies = new SocialAddonPolicyService,
        private readonly SocialBoosterPricingService $boosterPricing = new SocialBoosterPricingService,
    ) {}

    /**
     * @return array<string, mixed>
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
            ->unique(fn (SocialPriceList $list): string => sprintf(
                '%d:%d',
                (int) $list->social_service_type_id,
                SocialPriceList::influencerScopeId(
                    $list->influencer_id !== null ? (int) $list->influencer_id : null,
                ),
            ));

        $byType = [];
        $byInfluencer = [];
        foreach ($prices as $price) {
            $row = [
                'social_price_list_id' => (int) $price->id,
                'unit_price' => Decimal::roundMoney((string) $price->unit_price),
                'unit' => $price->unit->value,
                'version' => (string) $price->version,
                'year' => (int) $price->year,
                'revision_number' => (int) $price->revision_number,
            ];
            $typeId = (int) $price->social_service_type_id;
            if ($price->influencer_id !== null) {
                $infId = (int) $price->influencer_id;
                $byInfluencer[$infId] ??= [];
                $byInfluencer[$infId][$typeId] = $row;
            } else {
                $byType[$typeId] = $row;
            }
        }

        $influencers = Influencer::query()
            ->where('is_active', true)
            ->whereHas('inventories', fn ($q) => $q->whereKey($inventoryId))
            ->whereHas('advertisingMedia', fn ($q) => $q->whereKey($advertisingMediumId))
            ->orderBy('display_name')
            ->get(['id', 'display_name', 'lock_version'])
            ->map(fn (Influencer $influencer): array => [
                'id' => (int) $influencer->id,
                'display_name' => (string) $influencer->display_name,
            ])
            ->values()
            ->all();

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
            'prices_by_influencer_id' => $byInfluencer,
            'influencers' => $influencers,
            'addon_policies' => [
                'default' => $this->addonPolicies->resolveDefault($advertisingMediumId, $inventoryId),
                'by_service_type_id' => $this->addonPolicies->resolveByServiceType(
                    $advertisingMediumId,
                    $inventoryId,
                    array_values($types->pluck('id')->map(static fn ($id): int => (int) $id)->all()),
                ),
            ],
            'booster_prices' => $this->boosterPricing->metadata($inventoryId, $advertisingMediumId, $year),
        ];
    }
}
