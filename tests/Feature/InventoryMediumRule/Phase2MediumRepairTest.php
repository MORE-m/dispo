<?php

namespace Tests\Feature\InventoryMediumRule;

use App\Enums\CalculationKind;
use App\Enums\CalculationMethodMode;
use App\Enums\PriceListStatus;
use App\Enums\ProductionType;
use App\Enums\Role;
use App\Models\AdvertisingMedium;
use App\Models\AdvertisingMediumCalculationMethod;
use App\Models\CalculationMethod;
use App\Models\Inventory;
use App\Models\InventoryMediumRule;
use App\Models\PriceList;
use App\Models\PriceListItem;
use App\Models\ProductionPriceList;
use App\Models\User;
use App\Services\Calculation\CalculationWriter;
use App\Services\InventoryMediumRule\Catalog\BarterMediumMethodOverrideRepairer;
use App\Services\InventoryMediumRule\Catalog\FreePositionMediumRepairer;
use App\Services\InventoryMediumRule\Catalog\InitialCatalogBootstrapper;
use App\Support\Advertising\AdvertisingMediumLiveBookability;
use App\Support\Calculation\EngineProfileRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * P2-PO-03 / P2-PO-04: Off-Air Free Position + Barter Spot-Override.
 */
class Phase2MediumRepairTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function bootstrap_installs_off_air_free_position_and_barter_spot_overrides(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();

        $this->assertFreePositionState('off_air');
        $this->assertSpotOverrideState('barter');

        $native = AdvertisingMedium::query()->where('code', 'native_ad')->firstOrFail();
        $this->assertSame(CalculationKind::FreePosition, $native->kind);
        $this->assertSame(CalculationMethodMode::Override, $native->calculation_method_mode);
    }

    #[Test]
    public function free_position_repair_migrates_spot_classic_off_air_and_is_idempotent(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();
        $this->breakToSpotClassicInherit('off_air');

        $report = app(FreePositionMediumRepairer::class)->repair(dryRun: false);
        $this->assertSame('PASS', $report['status']);
        $this->assertContains('off_air', $report['changed']);
        $this->assertFreePositionState('off_air');

        $second = app(FreePositionMediumRepairer::class)->repair(dryRun: false);
        $this->assertSame('PASS', $second['status']);
        $this->assertEqualsCanonicalizing(FreePositionMediumRepairer::TARGET_CODES, $second['unchanged']);
        $this->assertSame([], $second['changed']);
    }

    #[Test]
    public function free_position_dry_run_does_not_write(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();
        $this->breakToSpotClassicInherit('off_air');
        $before = $this->mediumFingerprint('off_air');

        $report = app(FreePositionMediumRepairer::class)->repair(dryRun: true);

        $this->assertSame('PASS', $report['status']);
        $this->assertSame('dry-run', $report['mode']);
        $this->assertContains('off_air', $report['changed']);
        $this->assertSame($before, $this->mediumFingerprint('off_air'));
    }

    #[Test]
    public function barter_repair_installs_spot_overrides_from_inherit(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();
        $this->breakToInheritOnly('barter');

        $report = app(BarterMediumMethodOverrideRepairer::class)->repair(dryRun: false);
        $this->assertSame('PASS', $report['status']);
        $this->assertSame(['barter'], $report['changed']);
        $this->assertSpotOverrideState('barter');

        $second = app(BarterMediumMethodOverrideRepairer::class)->repair(dryRun: false);
        $this->assertSame(['barter'], $second['unchanged']);
    }

    #[Test]
    public function off_air_and_barter_are_live_bookable_after_bootstrap(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();
        $this->seedSpotPricesForEventAndBarterInventories();

        $offAir = AdvertisingMedium::query()->where('code', 'off_air')->firstOrFail();
        $barter = AdvertisingMedium::query()->where('code', 'barter')->firstOrFail();

        $offAirBookability = app(AdvertisingMediumLiveBookability::class)
            ->evaluate($offAir, 'free_position');
        $this->assertTrue(
            $offAirBookability->isBookableForNewPositions,
            (string) $offAirBookability->unbookableReason,
        );

        $barterAvg = app(AdvertisingMediumLiveBookability::class)
            ->evaluate($barter, 'average');
        $this->assertTrue(
            $barterAvg->isBookableForNewPositions,
            (string) $barterAvg->unbookableReason,
        );

        $barterCal = app(AdvertisingMediumLiveBookability::class)
            ->evaluate($barter, 'calendar');
        $this->assertTrue(
            $barterCal->isBookableForNewPositions,
            (string) $barterCal->unbookableReason,
        );
    }

    #[Test]
    public function off_air_free_position_calc_roundtrip_does_not_break_native_ad(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();
        $this->seedSpotPricesForEventAndBarterInventories();

        $user = User::factory()->role(Role::Sales)->create();
        $offAir = AdvertisingMedium::query()->where('code', 'off_air')->firstOrFail();
        $inventory = Inventory::query()
            ->where('code', 'inv_more_kombi_events_radio_hamburg')
            ->firstOrFail();

        InventoryMediumRule::factory()->create([
            'inventory_id' => $inventory->id,
            'advertising_medium_id' => $offAir->id,
            'is_active' => true,
            'booking_code' => 'P',
        ]);

        $payload = $this->withLiveSchemaFingerprint([
            'title' => 'Off-Air Free Position',
            'planning_mode' => 'manual',
            'price_list_year' => 2026,
            'order_discount_percent' => '0',
            'ae_enabled' => false,
            'positions' => [[
                'client_key' => (string) str()->uuid(),
                'inventory_id' => $inventory->id,
                'advertising_medium_id' => $offAir->id,
                'calculation_method_key' => 'free_position',
                'spot_method' => 'free_position',
                'price_year' => 2026,
                'free_price' => '1500.00',
                'position_discount_percent' => '0',
                'ae_percent' => '0',
            ]],
        ]);

        $writer = app(CalculationWriter::class);
        $preview = $writer->preview($payload, $user)->toArray();
        $calc = $writer->create($payload, $user);

        $this->assertSame('1500.00', $preview['nn_invest']);
        $this->assertSame('free_position', $calc->positions->firstOrFail()->calculation_method_key);

        $native = AdvertisingMedium::query()->where('code', 'native_ad')->firstOrFail();
        $this->assertSame(CalculationKind::FreePosition, $native->kind);
        $nativeMethods = AdvertisingMediumCalculationMethod::query()
            ->where('advertising_medium_id', $native->id)
            ->count();
        $this->assertSame(1, $nativeMethods);
    }

    #[Test]
    public function unknown_off_air_prestate_stops_without_write(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();
        $medium = AdvertisingMedium::query()->where('code', 'off_air')->firstOrFail();
        $medium->default_calculation_method_id = CalculationMethod::query()->where('key', 'average')->value('id');
        $medium->save();
        $before = $this->mediumFingerprint('off_air');

        $report = app(FreePositionMediumRepairer::class)->repair(dryRun: false);

        $this->assertSame('STOP', $report['status']);
        $this->assertSame($before, $this->mediumFingerprint('off_air'));
    }

    private function breakToSpotClassicInherit(string $code): void
    {
        $medium = AdvertisingMedium::query()->where('code', $code)->firstOrFail();
        AdvertisingMediumCalculationMethod::query()
            ->where('advertising_medium_id', $medium->id)
            ->delete();
        $medium->kind = CalculationKind::SpotClassic;
        $medium->calculation_method_mode = CalculationMethodMode::Inherit;
        $medium->default_calculation_method_id = null;
        $medium->save();
    }

    private function breakToInheritOnly(string $code): void
    {
        $medium = AdvertisingMedium::query()->where('code', $code)->firstOrFail();
        AdvertisingMediumCalculationMethod::query()
            ->where('advertising_medium_id', $medium->id)
            ->delete();
        $medium->calculation_method_mode = CalculationMethodMode::Inherit;
        $medium->default_calculation_method_id = null;
        $medium->save();
    }

    private function assertFreePositionState(string $code): void
    {
        $medium = AdvertisingMedium::query()->where('code', $code)->firstOrFail();
        $this->assertSame(CalculationKind::FreePosition, $medium->kind);
        $this->assertSame(CalculationMethodMode::Override, $medium->calculation_method_mode);
        $freeId = (int) CalculationMethod::query()->where('key', 'free_position')->value('id');
        $this->assertSame($freeId, (int) $medium->default_calculation_method_id);

        $assignments = AdvertisingMediumCalculationMethod::query()
            ->where('advertising_medium_id', $medium->id)
            ->with('calculationMethod')
            ->orderBy('sort')
            ->get();
        $this->assertCount(1, $assignments);
        $this->assertSame('free_position', $assignments[0]->calculationMethod->key);
        $this->assertSame(EngineProfileRegistry::PROFILE_FREE_POSITION, $assignments[0]->engine_profile_key);
        $this->assertTrue((bool) $assignments[0]->is_active);
        $this->assertSame(10, (int) $assignments[0]->sort);
    }

    private function assertSpotOverrideState(string $code): void
    {
        $medium = AdvertisingMedium::query()->where('code', $code)->firstOrFail();
        $this->assertSame(CalculationKind::SpotClassic, $medium->kind);
        $this->assertSame(CalculationMethodMode::Override, $medium->calculation_method_mode);
        $averageId = (int) CalculationMethod::query()->where('key', 'average')->value('id');
        $this->assertSame($averageId, (int) $medium->default_calculation_method_id);

        $assignments = AdvertisingMediumCalculationMethod::query()
            ->where('advertising_medium_id', $medium->id)
            ->with('calculationMethod')
            ->orderBy('sort')
            ->get();
        $this->assertCount(2, $assignments);
        $this->assertSame(['average', 'calendar'], $assignments->pluck('calculationMethod.key')->all());
        $this->assertSame(
            [EngineProfileRegistry::PROFILE_SPOT_CLASSIC, EngineProfileRegistry::PROFILE_SPOT_CLASSIC],
            $assignments->pluck('engine_profile_key')->all(),
        );
    }

    /**
     * @return array{id: int, kind: string|null, mode: string, default: int|null, methods: list<array<string, mixed>>}
     */
    private function mediumFingerprint(string $code): array
    {
        $medium = AdvertisingMedium::query()->where('code', $code)->firstOrFail();
        $methods = array_values(AdvertisingMediumCalculationMethod::query()
            ->where('advertising_medium_id', $medium->id)
            ->orderBy('sort')
            ->get(['calculation_method_id', 'engine_profile_key', 'is_active', 'sort'])
            ->map(fn (AdvertisingMediumCalculationMethod $row): array => [
                'calculation_method_id' => (int) $row->calculation_method_id,
                'engine_profile_key' => (string) $row->engine_profile_key,
                'is_active' => (bool) $row->is_active,
                'sort' => (int) $row->sort,
            ])
            ->all());

        return [
            'id' => (int) $medium->id,
            'kind' => $medium->kind?->value,
            'mode' => $medium->calculation_method_mode->value,
            'default' => $medium->default_calculation_method_id === null
                ? null
                : (int) $medium->default_calculation_method_id,
            'methods' => $methods,
        ];
    }

    private function seedSpotPricesForEventAndBarterInventories(): void
    {
        $codes = [
            'inv_more_kombi_events_radio_hamburg',
            'inv_radio_hamburg',
            'inv_more_kombi_podcast',
            'inv_caravan_fm',
        ];
        foreach ($codes as $code) {
            $inventory = Inventory::query()->where('code', $code)->first();
            if ($inventory === null) {
                continue;
            }
            foreach ([2026, 2027] as $year) {
                $list = PriceList::factory()->create([
                    'inventory_id' => $inventory->id,
                    'name' => "Import {$year} {$code}",
                    'year' => $year,
                    'revision_number' => 1,
                    'version' => '1',
                    'status' => PriceListStatus::Active,
                ]);
                PriceListItem::factory()->create([
                    'price_list_id' => $list->id,
                    'hour' => 8,
                    'day_group' => 'mo_fr',
                    'second_price' => '1.2500',
                ]);
            }
            ProductionPriceList::factory()->create([
                'inventory_id' => $inventory->id,
                'production_type' => ProductionType::SpotProduction,
                'year' => 2026,
                'revision_number' => 1,
                'version' => '1',
                'status' => PriceListStatus::Active,
                'unit_price' => '600.00',
            ]);
        }
    }
}
