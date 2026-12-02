<?php

namespace Tests\Concerns;

use App\Enums\CalculationKind;
use App\Enums\CalculationMethodMode;
use App\Enums\DayGroup;
use App\Enums\PriceListStatus;
use App\Models\AdvertisingCategory;
use App\Models\AdvertisingMedium;
use App\Models\AdvertisingMediumCalculationMethod;
use App\Models\CalculationMethod;
use App\Models\Inventory;
use App\Models\InventoryMediumRule;
use App\Models\Organization;
use App\Models\PriceList;
use App\Models\PriceListItem;
use App\Support\Advertising\CanonicalAdvertisingCategories;
use App\Support\Calculation\EngineProfileRegistry;
use App\Support\PriceList\PriceListCalendar;

/**
 * WP-P2-05 / BAR-01…07: synthetischer Gegengeschäft-Katalog (Spot Average/Calendar).
 *
 * - Medium `barter`, Kategorie `barter`, Override average+calendar @ spot_classic
 * - Buchungskennzeichen `Gegengeschäft (B)`
 * - Spotpreis 1,00 €/s; Default 30 s; kein Aufschlag
 */
trait CreatesBarterSpotCatalog
{
    /**
     * @return array{
     *     organization: Organization,
     *     barter: AdvertisingMedium,
     *     classic: AdvertisingMedium,
     *     inventory: Inventory,
     *     rule: InventoryMediumRule,
     *     classicRule: InventoryMediumRule,
     *     list: PriceList
     * }
     */
    protected function createBarterSpotCatalog(): array
    {
        $organization = Organization::factory()->create();
        $average = CalculationMethod::query()->where('key', 'average')->firstOrFail();
        $calendar = CalculationMethod::query()->where('key', 'calendar')->firstOrFail();
        $barterCategoryId = (int) AdvertisingCategory::query()
            ->where('key', CanonicalAdvertisingCategories::BARTER)
            ->value('id');

        $barter = AdvertisingMedium::factory()->create([
            'category_id' => $barterCategoryId,
            'name' => 'Gegengeschäft',
            'code' => 'barter',
            'kind' => CalculationKind::SpotClassic,
            'calculation_method_mode' => CalculationMethodMode::Override,
            'default_calculation_method_id' => $average->id,
            'default_length_seconds' => 30,
            'is_discountable' => true,
            'is_ae_eligible' => true,
            'sort' => 90,
        ]);

        foreach (
            [
                ['method' => $average, 'sort' => 10],
                ['method' => $calendar, 'sort' => 20],
            ] as $row
        ) {
            $assignment = new AdvertisingMediumCalculationMethod;
            $assignment->advertising_medium_id = $barter->id;
            $assignment->calculation_method_id = $row['method']->id;
            $assignment->engine_profile_key = EngineProfileRegistry::PROFILE_SPOT_CLASSIC;
            $assignment->is_active = true;
            $assignment->sort = $row['sort'];
            $assignment->lock_version = 1;
            $assignment->save();
        }

        $classic = AdvertisingMedium::factory()->create([
            'name' => 'Werbespot',
            'code' => 'spot_classic_barter_probe',
            'kind' => CalculationKind::SpotClassic,
        ]);

        $inventory = Inventory::factory()->create([
            'organization_id' => $organization->id,
            'name' => 'Barter Testsender',
            'code' => 'BTS',
            'sort' => 1,
        ]);

        $rule = InventoryMediumRule::factory()->create([
            'inventory_id' => $inventory->id,
            'advertising_medium_id' => $barter->id,
            'booking_code' => 'Gegengeschäft (B)',
            'default_length_seconds' => 30,
            'surcharge_percent' => '0',
            'is_discountable' => true,
            'is_ae_eligible' => true,
            'is_active' => true,
        ]);

        $classicRule = InventoryMediumRule::factory()->create([
            'inventory_id' => $inventory->id,
            'advertising_medium_id' => $classic->id,
            'booking_code' => 'Spots (L)',
            'default_length_seconds' => 30,
            'surcharge_percent' => '0',
            'is_discountable' => true,
            'is_ae_eligible' => true,
            'is_active' => true,
        ]);

        return [
            'organization' => $organization,
            'barter' => $barter,
            'classic' => $classic,
            'inventory' => $inventory,
            'rule' => $rule,
            'classicRule' => $classicRule,
            'list' => $this->createBarterPriceList($inventory, '1.0000'),
        ];
    }

    protected function createBarterPriceList(Inventory $inventory, string $secondPrice, ?int $year = null): PriceList
    {
        $year ??= PriceListCalendar::currentYear();
        $list = PriceList::factory()->create([
            'inventory_id' => $inventory->id,
            'status' => PriceListStatus::Active,
            'year' => $year,
            'version' => 'barter-'.$inventory->code.'-'.$year,
            'valid_from' => now()->toDateString(),
        ]);

        foreach (range(0, 23) as $hour) {
            foreach ([DayGroup::MoFr, DayGroup::Sa, DayGroup::So] as $group) {
                PriceListItem::factory()->create([
                    'price_list_id' => $list->id,
                    'hour' => $hour,
                    'day_group' => $group,
                    'second_price' => $secondPrice,
                ]);
            }
        }

        return $list;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function barterAveragePosition(
        Inventory $inventory,
        AdvertisingMedium $barter,
        int $spots = 10,
        array $overrides = [],
    ): array {
        return array_merge([
            'inventory_id' => $inventory->id,
            'advertising_medium_id' => $barter->id,
            'spot_method' => 'average',
            'calculation_method_key' => 'average',
            'length_seconds' => 30,
            'position_discount_percent' => '0',
            'ae_percent' => '0',
            'time_ranges' => [[
                'start_hour' => 8,
                'end_hour_exclusive' => 9,
                'day_group' => 'mo_fr',
                'spot_count' => $spots,
                'sort' => 0,
            ]],
        ], $overrides);
    }

    /**
     * @param  list<array{date: string, hour: int, spot_count: int}>  $entries
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function barterCalendarPosition(
        Inventory $inventory,
        AdvertisingMedium $barter,
        array $entries,
        array $overrides = [],
    ): array {
        return array_merge([
            'inventory_id' => $inventory->id,
            'advertising_medium_id' => $barter->id,
            'spot_method' => 'calendar',
            'calculation_method_key' => 'calendar',
            'length_seconds' => 30,
            'position_discount_percent' => '0',
            'ae_percent' => '0',
            'planner_entries' => $entries,
        ], $overrides);
    }

    /**
     * @param  list<array<string, mixed>>  $positions
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function barterPayload(array $positions, array $overrides = []): array
    {
        return $this->withLiveSchemaFingerprint(array_merge([
            'title' => 'Barter Gegengeschäft',
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'ae_enabled' => false,
            'positions' => $positions,
        ], $overrides));
    }
}
