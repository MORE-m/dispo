<?php

namespace Tests\Feature\InventoryMediumRule;

use App\Enums\CalculationKind;
use App\Enums\CalculationMethodMode;
use App\Enums\Role;
use App\Models\AdvertisingMedium;
use App\Models\AdvertisingMediumCalculationMethod;
use App\Models\CalculationMethod;
use App\Models\Inventory;
use App\Models\InventoryMediumRule;
use App\Models\User;
use App\Services\Calculation\CalculationWriter;
use App\Services\DispoOrder\DispoOrderWriter;
use App\Services\InventoryMediumRule\Catalog\FreePositionMediumRepairer;
use App\Services\InventoryMediumRule\Catalog\InitialCatalogBootstrapper;
use App\Support\Advertising\AdvertisingMediumLiveBookability;
use App\Support\Calculation\EngineProfileRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * PO-GO-WP-P2-06 (04.12.2026) Variante C: special_broadcast → free_position.
 *
 * Leistungsumfang 4×90 bleibt fachlich im Produktnamen und Planungshinweisen;
 * Preis = individueller Gesamtpreis, keine Vierfachberechnung, kein Sekundenindex.
 */
class WpP206SpecialBroadcastFreePositionTest extends TestCase
{
    use RefreshDatabase;

    private const INVENTORY_CODES = [
        'inv_radio_hamburg',
        'inv_rock_antenne_hamburg',
        'inv_80er_90er_oldie_antenne_hamburg',
        'inv_caravan_fm',
    ];

    private const BOOKING_BY_INVENTORY = [
        'inv_radio_hamburg' => 'SWF (K)',
        'inv_rock_antenne_hamburg' => 'SWF (K)',
        'inv_80er_90er_oldie_antenne_hamburg' => 'SWF (K)',
        'inv_caravan_fm' => 'UC',
    ];

    private string $tmp = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = storage_path('app/testing/wp-p2-06-sb-'.uniqid('', true));
        File::ensureDirectoryExists($this->tmp);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);
        parent::tearDown();
    }

    /**
     * @return list<array{0: string}>
     */
    public static function inventoryProvider(): array
    {
        return array_map(static fn (string $code): array => [$code], self::INVENTORY_CODES);
    }

    #[Test]
    public function bootstrap_and_repair_install_special_broadcast_free_position_idempotently(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();
        $this->assertFreePositionState();

        $protected = [];
        foreach (['native_ad', 'off_air', 'online_ad_container', 'online_gws', 'online_special_broadcast'] as $code) {
            $protected[$code] = $this->mediumFingerprint($code);
        }

        $this->breakToSpotClassicInherit('special_broadcast');
        $report = app(FreePositionMediumRepairer::class)->repair(dryRun: false);
        $this->assertSame('PASS', $report['status']);
        $this->assertContains('special_broadcast', $report['changed']);
        $this->assertFreePositionState();

        foreach ($protected as $code => $before) {
            $this->assertSame($before, $this->mediumFingerprint($code), $code);
        }

        $second = app(FreePositionMediumRepairer::class)->repair(dryRun: false);
        $this->assertSame('PASS', $second['status']);
        $this->assertContains('special_broadcast', $second['unchanged']);
        $this->assertNotContains('special_broadcast', $second['changed']);
    }

    #[Test]
    public function dry_run_is_write_free_and_artisan_gate_persists_report(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();
        $this->breakToSpotClassicInherit('special_broadcast');
        $before = $this->mediumFingerprint('special_broadcast');

        $report = app(FreePositionMediumRepairer::class)->repair(dryRun: true);
        $this->assertSame('PASS', $report['status']);
        $this->assertSame('dry-run', $report['mode']);
        $this->assertContains('special_broadcast', $report['changed']);
        $this->assertSame($before, $this->mediumFingerprint('special_broadcast'));

        $db = (string) config('database.connections.'.config('database.default').'.database');
        $exit = Artisan::call('dispo:repair-free-position-media', [
            '--dry-run' => true,
            '--confirm-database' => $db,
            '--report-dir' => $this->tmp,
        ]);
        $this->assertSame(0, $exit);
        $this->assertNotEmpty(glob($this->tmp.'/free-position-media-repair-*.json'));
        $this->assertSame($before, $this->mediumFingerprint('special_broadcast'));
    }

    #[Test]
    #[DataProvider('inventoryProvider')]
    public function special_broadcast_is_live_bookable_free_position_on_all_four_inventories(string $inventoryCode): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();
        $this->ensureRule($inventoryCode);

        $medium = AdvertisingMedium::query()->where('code', 'special_broadcast')->firstOrFail();
        $eval = app(AdvertisingMediumLiveBookability::class)->evaluate($medium, 'free_position');

        $this->assertTrue($eval->isBookableForNewPositions, (string) $eval->unbookableReason);
        $this->assertSame(EngineProfileRegistry::PROFILE_FREE_POSITION, $eval->engineProfileKey);

        $avg = app(AdvertisingMediumLiveBookability::class)->evaluate($medium, 'average');
        $cal = app(AdvertisingMediumLiveBookability::class)->evaluate($medium, 'calendar');
        $this->assertFalse($avg->isBookableForNewPositions);
        $this->assertFalse($cal->isBookableForNewPositions);
    }

    #[Test]
    public function free_price_is_not_multiplied_by_four_and_ignores_default_length_30(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();
        $this->ensureRule('inv_radio_hamburg');

        $user = User::factory()->role(Role::Sales)->create();
        $medium = AdvertisingMedium::query()->where('code', 'special_broadcast')->firstOrFail();
        $inventory = Inventory::query()->where('code', 'inv_radio_hamburg')->firstOrFail();

        $this->assertSame(30, (int) $medium->default_length_seconds);
        $this->assertSame('Sondersendung (4x90Sek)', $medium->name);

        $writer = app(CalculationWriter::class);
        $payload = $this->withLiveSchemaFingerprint([
            'title' => 'Sondersendung Gesamtpreis',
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
                'price_year' => 2026,
                'free_price' => '3600.00',
                'position_discount_percent' => '0',
                'ae_percent' => '0',
            ]],
        ]);

        $preview = $writer->preview($payload, $user)->toArray();
        $calc = $writer->create($payload, $user);
        $position = $calc->positions->firstOrFail();

        $this->assertSame('3600.00', $preview['nn_invest']);
        $this->assertSame('3600.00', (string) $calc->nn_invest);
        $this->assertSame('3600.00', (string) $position->media_gross);
        $this->assertNotSame('14400.00', (string) $position->media_gross);
        $this->assertSame(0, (int) $position->length_seconds);
        $this->assertSame(0, (int) $position->total_spot_count);
        $this->assertSame(EngineProfileRegistry::PROFILE_FREE_POSITION, $position->engine_profile_key);
        $this->assertNull($position->price_list_id);
        $this->assertSame('SWF (K)', $position->booking_code);
    }

    #[Test]
    public function save_reopen_edit_and_dispo_adoption_preserve_identity_and_hints(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();
        $this->ensureRule('inv_radio_hamburg');

        $user = User::factory()->role(Role::Sales)->create();
        $medium = AdvertisingMedium::query()->where('code', 'special_broadcast')->firstOrFail();
        $inventory = Inventory::query()->where('code', 'inv_radio_hamburg')->firstOrFail();
        $writer = app(CalculationWriter::class);

        $payload = $this->withLiveSchemaFingerprint([
            'title' => 'Sondersendung Workflow',
            'planning_mode' => 'manual',
            'price_list_year' => 2026,
            'order_discount_percent' => '0',
            'ae_enabled' => false,
            'campaign' => '4 × 90 Sekunden – Ausstrahlung laut Planungshinweis',
            'positions' => [[
                'client_key' => (string) str()->uuid(),
                'inventory_id' => $inventory->id,
                'advertising_medium_id' => $medium->id,
                'calculation_method_key' => 'free_position',
                'spot_method' => 'free_position',
                'price_year' => 2026,
                'free_price' => '4800.00',
                'position_discount_percent' => '0',
                'ae_percent' => '0',
            ]],
        ]);

        $calc = $writer->create($payload, $user);
        $reload = $writer->payloadFromCalculation($calc->fresh());
        $this->assertSame('4800.00', (string) ($reload['positions'][0]['free_price'] ?? ''));
        $this->assertSame('special_broadcast', $medium->fresh()->code);
        $this->assertStringContainsString('4x90', (string) $medium->name);
        $this->assertSame('4 × 90 Sekunden – Ausstrahlung laut Planungshinweis', $calc->campaign);

        $reload['lock_version'] = $calc->lock_version;
        $reload['positions'][0]['free_price'] = '5100.00';
        $reload['campaign'] = '4 × 90 Sekunden – Zeiten aktualisiert';
        $updated = $writer->update($calc->fresh(), $reload, $user);
        $this->assertSame('5100.00', (string) $updated->positions->firstOrFail()->media_gross);
        $this->assertSame('5100.00', (string) $updated->nn_invest);
        $this->assertSame('4 × 90 Sekunden – Zeiten aktualisiert', $updated->campaign);

        $order = app(DispoOrderWriter::class)
            ->createFromCalculation($updated, [(int) $updated->positions->firstOrFail()->id], $user)
            ->order;
        $snap = $order->positions()->firstOrFail();

        $this->assertSame('free_position', $snap->engine_profile_key);
        $this->assertSame('free_position', $snap->calculation_method_key);
        $this->assertSame('5100.00', (string) $snap->media_gross);
        $this->assertSame(0, (int) $snap->length_seconds);
        $this->assertSame(0, (int) $snap->total_spot_count);
        $this->assertSame('SWF (K)', $snap->booking_code);
        $this->assertSame((int) $medium->id, (int) $snap->advertising_medium_id);
    }

    #[Test]
    public function caravan_booking_code_uc_is_preserved(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();
        $this->ensureRule('inv_caravan_fm');

        $user = User::factory()->role(Role::Sales)->create();
        $medium = AdvertisingMedium::query()->where('code', 'special_broadcast')->firstOrFail();
        $inventory = Inventory::query()->where('code', 'inv_caravan_fm')->firstOrFail();

        $calc = app(CalculationWriter::class)->create($this->withLiveSchemaFingerprint([
            'title' => 'Sondersendung CARAVAN',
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
                'price_year' => 2026,
                'free_price' => '2000.00',
                'position_discount_percent' => '0',
                'ae_percent' => '0',
            ]],
        ]), $user);

        $this->assertSame('UC', $calc->positions->firstOrFail()->booking_code);
    }

    #[Test]
    public function only_free_position_method_assignment_exists(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();
        $medium = AdvertisingMedium::query()->where('code', 'special_broadcast')->firstOrFail();
        $keys = AdvertisingMediumCalculationMethod::query()
            ->where('advertising_medium_id', $medium->id)
            ->with('calculationMethod')
            ->get()
            ->pluck('calculationMethod.key')
            ->all();

        $this->assertSame(['free_position'], $keys);
        $this->assertNotContains('average', $keys);
        $this->assertNotContains('calendar', $keys);
    }

    private function assertFreePositionState(): void
    {
        $medium = AdvertisingMedium::query()->where('code', 'special_broadcast')->firstOrFail();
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

    private function ensureRule(string $inventoryCode): void
    {
        $medium = AdvertisingMedium::query()->where('code', 'special_broadcast')->firstOrFail();
        $inventory = Inventory::query()->where('code', $inventoryCode)->firstOrFail();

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
                'booking_code' => self::BOOKING_BY_INVENTORY[$inventoryCode],
                'is_discountable' => true,
                'is_ae_eligible' => true,
            ]);

            return;
        }

        $rule->update([
            'is_active' => true,
            'booking_code' => self::BOOKING_BY_INVENTORY[$inventoryCode],
            'default_length_seconds' => 30,
        ]);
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
