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
use App\Services\InventoryMediumRule\Catalog\FreePositionMediumRepairer;
use App\Services\InventoryMediumRule\Catalog\InitialCatalogBootstrapper;
use App\Services\InventoryMediumRule\Catalog\SwfMediumMethodOverrideRepairer;
use App\Support\Advertising\AdvertisingMediumLiveBookability;
use App\Support\Calculation\EngineProfileRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * WP-P2-06: Individuelle SWF-Zuordnungen (17 freigegebene Werbemittel).
 * special_broadcast bleibt PO-DETAIL-OPEN. Social/Barter/Native/Off-Air geschützt.
 */
class WpP206IndividualSwfAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private string $tmp = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = storage_path('app/testing/wp-p2-06-'.uniqid('', true));
        File::ensureDirectoryExists($this->tmp);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);
        parent::tearDown();
    }

    /**
     * @return list<array{0: string, 1: CalculationKind, 2: string}>
     */
    public static function trailerFamilyProvider(): array
    {
        $out = [];
        foreach (SwfMediumMethodOverrideRepairer::TRAILER_FAMILY_CODES as $code) {
            $out[] = [$code, CalculationKind::SwfTrailer, EngineProfileRegistry::PROFILE_SWF_TRAILER];
        }

        return $out;
    }

    /**
     * @return list<array{0: string}>
     */
    public static function spotClassicAndSingleProvider(): array
    {
        $codes = [
            ...SwfMediumMethodOverrideRepairer::SPOT_CLASSIC_CODES,
            ...SwfMediumMethodOverrideRepairer::SINGLE_CODES,
        ];

        return array_map(static fn (string $code): array => [$code], $codes);
    }

    /**
     * @return list<array{0: string}>
     */
    public static function onlineFreePositionProvider(): array
    {
        return [
            ['online_ad_container'],
            ['online_gws'],
            ['online_special_broadcast'],
        ];
    }

    #[Test]
    public function bootstrap_installs_all_seventeen_assignments_and_excludes_special_broadcast(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();

        foreach (SwfMediumMethodOverrideRepairer::TRAILER_FAMILY_CODES as $code) {
            $this->assertAverageCalendarOverride($code, CalculationKind::SwfTrailer, EngineProfileRegistry::PROFILE_SWF_TRAILER);
        }
        foreach ([
            ...SwfMediumMethodOverrideRepairer::SPOT_CLASSIC_CODES,
            ...SwfMediumMethodOverrideRepairer::SINGLE_CODES,
        ] as $code) {
            $this->assertAverageCalendarOverride($code, CalculationKind::SpotClassic, EngineProfileRegistry::PROFILE_SPOT_CLASSIC);
        }
        foreach (['online_ad_container', 'online_gws', 'online_special_broadcast'] as $code) {
            $this->assertFreePositionOverride($code);
        }

        $special = AdvertisingMedium::query()->where('code', 'special_broadcast')->firstOrFail();
        $this->assertSame(CalculationMethodMode::Inherit, $special->calculation_method_mode);
        $this->assertSame(0, AdvertisingMediumCalculationMethod::query()
            ->where('advertising_medium_id', $special->id)
            ->count());

        $trailerVoice = AdvertisingMedium::query()->where('code', 'trailer_station_voice')->firstOrFail();
        $this->assertSame(CalculationKind::SwfTrailer, $trailerVoice->kind);
        $this->assertSame(CalculationMethodMode::Inherit, $trailerVoice->calculation_method_mode);

        $native = AdvertisingMedium::query()->where('code', 'native_ad')->firstOrFail();
        $this->assertFreePositionOverride('native_ad');
        $this->assertSame(CalculationKind::FreePosition, $native->kind);
    }

    #[Test]
    public function repair_migrates_spot_classic_inherit_prestate_for_trailer_and_spot_groups(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();
        $this->breakToSpotClassicInherit([
            ...SwfMediumMethodOverrideRepairer::TRAILER_FAMILY_CODES,
            ...SwfMediumMethodOverrideRepairer::SPOT_CLASSIC_CODES,
            ...SwfMediumMethodOverrideRepairer::SINGLE_CODES,
        ]);

        $report = app(SwfMediumMethodOverrideRepairer::class)->repair(dryRun: false);
        $this->assertSame('PASS', $report['status']);

        foreach (SwfMediumMethodOverrideRepairer::TRAILER_FAMILY_CODES as $code) {
            $this->assertContains($code, $report['changed']);
            $this->assertAverageCalendarOverride($code, CalculationKind::SwfTrailer, EngineProfileRegistry::PROFILE_SWF_TRAILER);
        }
        foreach ([
            ...SwfMediumMethodOverrideRepairer::SPOT_CLASSIC_CODES,
            ...SwfMediumMethodOverrideRepairer::SINGLE_CODES,
        ] as $code) {
            $this->assertContains($code, $report['changed']);
            $this->assertAverageCalendarOverride($code, CalculationKind::SpotClassic, EngineProfileRegistry::PROFILE_SPOT_CLASSIC);
        }

        $second = app(SwfMediumMethodOverrideRepairer::class)->repair(dryRun: false);
        $this->assertSame('PASS', $second['status']);
        $this->assertSame([], $second['changed']);
    }

    #[Test]
    public function free_position_repair_migrates_online_swf_and_protects_native_and_off_air(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();
        $this->breakToSpotClassicInherit(['online_ad_container', 'online_gws', 'online_special_broadcast']);
        $nativeBefore = $this->mediumFingerprint('native_ad');
        $offAirBefore = $this->mediumFingerprint('off_air');

        $report = app(FreePositionMediumRepairer::class)->repair(dryRun: false);
        $this->assertSame('PASS', $report['status']);
        $this->assertEqualsCanonicalizing(
            ['online_ad_container', 'online_gws', 'online_special_broadcast'],
            $report['changed'],
        );
        $this->assertSame($nativeBefore, $this->mediumFingerprint('native_ad'));
        $this->assertSame($offAirBefore, $this->mediumFingerprint('off_air'));

        foreach (['online_ad_container', 'online_gws', 'online_special_broadcast'] as $code) {
            $this->assertFreePositionOverride($code);
        }
    }

    #[Test]
    public function dry_run_is_write_free_for_both_repairers(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();
        $this->breakToSpotClassicInherit(['abbinder', 'influencer_spot', 'online_gws']);

        $beforeAbbinder = $this->mediumFingerprint('abbinder');
        $beforeInfluencer = $this->mediumFingerprint('influencer_spot');
        $beforeOnline = $this->mediumFingerprint('online_gws');
        $mmBefore = AdvertisingMediumCalculationMethod::query()->count();

        $swf = app(SwfMediumMethodOverrideRepairer::class)->repair(dryRun: true);
        $fp = app(FreePositionMediumRepairer::class)->repair(dryRun: true);

        $this->assertSame('PASS', $swf['status']);
        $this->assertSame('PASS', $fp['status']);
        $this->assertSame($beforeAbbinder, $this->mediumFingerprint('abbinder'));
        $this->assertSame($beforeInfluencer, $this->mediumFingerprint('influencer_spot'));
        $this->assertSame($beforeOnline, $this->mediumFingerprint('online_gws'));
        $this->assertSame($mmBefore, AdvertisingMediumCalculationMethod::query()->count());
    }

    #[Test]
    public function special_broadcast_is_never_a_repair_target(): void
    {
        $this->assertNotContains('special_broadcast', SwfMediumMethodOverrideRepairer::TARGET_CODES);
        $this->assertNotContains('special_broadcast', FreePositionMediumRepairer::TARGET_CODES);
    }

    #[Test]
    #[DataProvider('trailerFamilyProvider')]
    public function trailer_family_is_live_bookable_average_and_calendar(
        string $code,
        CalculationKind $kind,
        string $profile,
    ): void {
        app(InitialCatalogBootstrapper::class)->bootstrap();
        $this->seedSpotPrices(['inv_radio_hamburg', 'inv_rock_antenne_hamburg']);

        $medium = AdvertisingMedium::query()->where('code', $code)->firstOrFail();
        $this->assertSame($kind, $medium->kind);

        $avg = app(AdvertisingMediumLiveBookability::class)->evaluate($medium, 'average');
        $cal = app(AdvertisingMediumLiveBookability::class)->evaluate($medium, 'calendar');

        $this->assertTrue($avg->isBookableForNewPositions, (string) $avg->unbookableReason);
        $this->assertSame($profile, $avg->engineProfileKey);
        $this->assertTrue($cal->isBookableForNewPositions, (string) $cal->unbookableReason);
        $this->assertSame($profile, $cal->engineProfileKey);
    }

    #[Test]
    #[DataProvider('spotClassicAndSingleProvider')]
    public function spot_classic_and_single_are_live_bookable(string $code): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();
        $this->seedSpotPrices(['inv_radio_hamburg', 'inv_rock_antenne_hamburg']);

        $medium = AdvertisingMedium::query()->where('code', $code)->firstOrFail();
        $this->assertSame(CalculationKind::SpotClassic, $medium->kind);

        $avg = app(AdvertisingMediumLiveBookability::class)->evaluate($medium, 'average');
        $cal = app(AdvertisingMediumLiveBookability::class)->evaluate($medium, 'calendar');

        $this->assertTrue($avg->isBookableForNewPositions, (string) $avg->unbookableReason);
        $this->assertSame(EngineProfileRegistry::PROFILE_SPOT_CLASSIC, $avg->engineProfileKey);
        $this->assertTrue($cal->isBookableForNewPositions, (string) $cal->unbookableReason);
        $this->assertSame(EngineProfileRegistry::PROFILE_SPOT_CLASSIC, $cal->engineProfileKey);
    }

    #[Test]
    #[DataProvider('onlineFreePositionProvider')]
    public function online_free_position_is_live_bookable(string $code): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();

        $medium = AdvertisingMedium::query()->where('code', $code)->firstOrFail();
        $eval = app(AdvertisingMediumLiveBookability::class)->evaluate($medium, 'free_position');

        $this->assertTrue($eval->isBookableForNewPositions, (string) $eval->unbookableReason);
        $this->assertSame(EngineProfileRegistry::PROFILE_FREE_POSITION, $eval->engineProfileKey);
    }

    #[Test]
    public function trailer_family_calc_uses_trailer_profile_without_length_index(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();
        $this->seedSpotPrices(['inv_radio_hamburg']);

        $user = User::factory()->role(Role::Sales)->create();
        $medium = AdvertisingMedium::query()->where('code', 'abbinder')->firstOrFail();
        $inventory = Inventory::query()->where('code', 'inv_radio_hamburg')->firstOrFail();

        $rule = InventoryMediumRule::query()
            ->where('inventory_id', $inventory->id)
            ->where('advertising_medium_id', $medium->id)
            ->first();
        if ($rule === null) {
            InventoryMediumRule::factory()->create([
                'inventory_id' => $inventory->id,
                'advertising_medium_id' => $medium->id,
                'is_active' => true,
                'default_length_seconds' => 30,
                'surcharge_percent' => '0',
                'booking_code' => 'SWF (K)',
            ]);
        }

        $payload = $this->withLiveSchemaFingerprint([
            'title' => 'Abbinder Trailer Average',
            'planning_mode' => 'manual',
            'price_list_year' => 2026,
            'order_discount_percent' => '0',
            'ae_enabled' => false,
            'positions' => [[
                'client_key' => (string) str()->uuid(),
                'inventory_id' => $inventory->id,
                'advertising_medium_id' => $medium->id,
                'calculation_method_key' => 'average',
                'spot_method' => 'average',
                'length_seconds' => 20,
                'spot_count' => 10,
                'position_discount_percent' => '0',
                'ae_percent' => '0',
            ]],
        ]);

        $calc = app(CalculationWriter::class)->create($payload, $user);
        $position = $calc->positions()->firstOrFail();

        $this->assertSame(EngineProfileRegistry::PROFILE_SWF_TRAILER, $position->engine_profile_key);
        $this->assertSame(100, (int) $position->length_index);
        $this->assertSame('abbinder', $medium->code);
        $this->assertNotSame('trailer_station_voice', $medium->code);
    }

    #[Test]
    public function influencer_spot_calc_uses_spot_classic_with_length_index(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();
        $this->seedSpotPrices(['inv_radio_hamburg']);

        $user = User::factory()->role(Role::Sales)->create();
        $medium = AdvertisingMedium::query()->where('code', 'influencer_spot')->firstOrFail();
        $inventory = Inventory::query()->where('code', 'inv_radio_hamburg')->firstOrFail();

        if (! InventoryMediumRule::query()
            ->where('inventory_id', $inventory->id)
            ->where('advertising_medium_id', $medium->id)
            ->exists()) {
            InventoryMediumRule::factory()->create([
                'inventory_id' => $inventory->id,
                'advertising_medium_id' => $medium->id,
                'is_active' => true,
                'default_length_seconds' => 30,
                'surcharge_percent' => '0',
                'booking_code' => 'SWF (K)',
            ]);
        }

        $payload = $this->withLiveSchemaFingerprint([
            'title' => 'Influencer Spot Classic',
            'planning_mode' => 'manual',
            'price_list_year' => 2026,
            'order_discount_percent' => '0',
            'ae_enabled' => false,
            'positions' => [[
                'client_key' => (string) str()->uuid(),
                'inventory_id' => $inventory->id,
                'advertising_medium_id' => $medium->id,
                'calculation_method_key' => 'average',
                'spot_method' => 'average',
                'length_seconds' => 20,
                'spot_count' => 10,
                'position_discount_percent' => '0',
                'ae_percent' => '0',
            ]],
        ]);

        $calc = app(CalculationWriter::class)->create($payload, $user);
        $position = $calc->positions()->firstOrFail();

        $this->assertSame(EngineProfileRegistry::PROFILE_SPOT_CLASSIC, $position->engine_profile_key);
        $this->assertSame(105, (int) $position->length_index);
    }

    #[Test]
    public function online_free_position_calc_roundtrip_keeps_medium_identity(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();

        $user = User::factory()->role(Role::Sales)->create();
        $medium = AdvertisingMedium::query()->where('code', 'online_ad_container')->firstOrFail();
        $inventory = Inventory::query()->where('code', 'inv_radio_hamburg')->firstOrFail();

        if (! InventoryMediumRule::query()
            ->where('inventory_id', $inventory->id)
            ->where('advertising_medium_id', $medium->id)
            ->exists()) {
            InventoryMediumRule::factory()->create([
                'inventory_id' => $inventory->id,
                'advertising_medium_id' => $medium->id,
                'is_active' => true,
                'booking_code' => 'U (Online SWF)',
            ]);
        }

        $payload = $this->withLiveSchemaFingerprint([
            'title' => 'Online Anzeigencontainer FP',
            'planning_mode' => 'manual',
            'price_list_year' => 2026,
            'order_discount_percent' => '0',
            'ae_enabled' => false,
            'positions' => [[
                'client_key' => (string) str()->uuid(),
                'inventory_id' => $inventory->id,
                'advertising_medium_id' => $medium->id,
                'calculation_method_key' => 'free_position',
                'spot_method' => 'free_position',
                'free_price' => '1250.00',
                'position_discount_percent' => '0',
                'ae_percent' => '0',
            ]],
        ]);

        $calc = app(CalculationWriter::class)->create($payload, $user);
        $position = $calc->positions()->firstOrFail();

        $this->assertSame(EngineProfileRegistry::PROFILE_FREE_POSITION, $position->engine_profile_key);
        $this->assertSame((int) $medium->id, (int) $position->advertising_medium_id);
        $this->assertSame('online_ad_container', $medium->fresh()->code);
    }

    #[Test]
    public function artisan_dry_run_against_confirm_gate_persists_report(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();
        $db = (string) config('database.connections.'.config('database.default').'.database');

        $exit = Artisan::call('dispo:repair-swf-method-overrides', [
            '--dry-run' => true,
            '--confirm-database' => $db,
            '--report-dir' => $this->tmp,
        ]);
        $this->assertSame(0, $exit);
        $this->assertNotEmpty(glob($this->tmp.'/swf-method-override-repair-*.json'));

        $exitFp = Artisan::call('dispo:repair-free-position-media', [
            '--dry-run' => true,
            '--confirm-database' => $db,
            '--report-dir' => $this->tmp,
        ]);
        $this->assertSame(0, $exitFp);
        $this->assertNotEmpty(glob($this->tmp.'/free-position-media-repair-*.json'));
    }

    #[Test]
    public function single_media_keep_existing_zero_surcharge_without_forcing_spot_single_50(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();

        foreach (SwfMediumMethodOverrideRepairer::SINGLE_CODES as $code) {
            $medium = AdvertisingMedium::query()->where('code', $code)->firstOrFail();
            $rules = InventoryMediumRule::query()
                ->where('advertising_medium_id', $medium->id)
                ->where('is_active', true)
                ->get();
            foreach ($rules as $rule) {
                $this->assertSame(
                    '0.0000',
                    number_format((float) $rule->surcharge_percent, 4, '.', ''),
                    "WP-P2-06: {$code} darf keinen erfundenen Single-Aufschlag erhalten",
                );
            }
        }

        $spotSingle = AdvertisingMedium::query()->where('code', 'spot_single')->firstOrFail();
        $singleRules = InventoryMediumRule::query()
            ->where('advertising_medium_id', $spotSingle->id)
            ->where('is_active', true)
            ->get();
        // spot_single bleibt unberührt (kein Repair-Target); Aufschlag nur falls Regeln existieren.
        $this->assertNotContains('spot_single', SwfMediumMethodOverrideRepairer::TARGET_CODES);
        unset($singleRules);
    }

    /**
     * @param  list<string>  $codes
     */
    private function breakToSpotClassicInherit(array $codes): void
    {
        foreach ($codes as $code) {
            $medium = AdvertisingMedium::query()->where('code', $code)->firstOrFail();
            AdvertisingMediumCalculationMethod::query()
                ->where('advertising_medium_id', $medium->id)
                ->delete();
            $medium->kind = CalculationKind::SpotClassic;
            $medium->calculation_method_mode = CalculationMethodMode::Inherit;
            $medium->default_calculation_method_id = null;
            $medium->save();
        }
    }

    private function assertAverageCalendarOverride(string $code, CalculationKind $kind, string $profile): void
    {
        $medium = AdvertisingMedium::query()->where('code', $code)->firstOrFail();
        $this->assertSame($kind, $medium->kind);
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
        $this->assertSame([$profile, $profile], $assignments->pluck('engine_profile_key')->all());
    }

    private function assertFreePositionOverride(string $code): void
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
    }

    /**
     * @param  list<string>  $codes
     */
    private function seedSpotPrices(array $codes): void
    {
        foreach ($codes as $code) {
            $inventory = Inventory::query()->where('code', $code)->firstOrFail();
            foreach ([2026, 2027] as $year) {
                $list = PriceList::factory()->create([
                    'inventory_id' => $inventory->id,
                    'name' => "WP-P2-06 {$year} {$code}",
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
}
