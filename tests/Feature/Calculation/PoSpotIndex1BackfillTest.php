<?php

namespace Tests\Feature\Calculation;

use App\Enums\ComponentCalculationStrategy;
use App\Enums\Role;
use App\Models\CalculationPosition;
use App\Models\CalculationPositionComponent;
use App\Models\InventoryMediumRule;
use App\Models\SpotLengthIndexSchedule;
use App\Models\User;
use App\Services\Calculation\CalculationWriter;
use App\Services\DispoOrder\DispoOrderWriter;
use App\Services\DynamicField\ConfigurationSnapshotFreezeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use ReflectionMethod;
use Tests\Concerns\CreatesTrailerAverageCatalog;
use Tests\TestCase;

class PoSpotIndex1BackfillTest extends TestCase
{
    use CreatesTrailerAverageCatalog;
    use RefreshDatabase;

    public function test_backfill_pins_only_index_required_spot_classic_positions(): void
    {
        $trailerCatalog = $this->createTrailerAverageCatalog();
        $spotCatalog = [
            'hamburg' => $trailerCatalog['a'],
            'medium' => $trailerCatalog['spot'],
        ];
        $user = User::factory()->role(Role::Sales)->create();

        $spot = app(CalculationWriter::class)->create($this->spotPayload($spotCatalog, [
            'length_seconds' => 30,
            'total_spot_count' => 10,
        ]), $user);
        $spotPosition = $spot->positions()->firstOrFail();
        $this->assertSame('spot_classic', $spotPosition->engine_profile_key);
        $this->assertSame(100, $spotPosition->length_index);

        $trailer = app(CalculationWriter::class)->create($this->trailerPayload([
            $this->trailerPosition($trailerCatalog['a'], $trailerCatalog['trailer'], 10, ['length_seconds' => 30]),
        ]), $user);
        $trailerPosition = $trailer->positions()->firstOrFail();
        $this->assertSame('swf_trailer', $trailerPosition->engine_profile_key);
        $this->assertSame(100, $trailerPosition->length_index);

        $order = app(DispoOrderWriter::class)->createFromCalculation($spot, [$spotPosition->id], $user)->order;
        $dispoSpot = $order->positions()->firstOrFail();
        $trailerOrder = app(DispoOrderWriter::class)->createFromCalculation($trailer, [$trailerPosition->id], $user)->order;
        $dispoTrailer = $trailerOrder->positions()->firstOrFail();

        $unknown = CalculationPosition::factory()->create([
            'calculation_id' => $spot->id,
            'inventory_id' => $spotCatalog['hamburg']->id,
            'advertising_medium_id' => $spotCatalog['medium']->id,
            'price_list_id' => $spotPosition->price_list_id,
            'length_seconds' => 30,
            'length_index' => 100,
            'media_gross' => '300.00',
            'engine_profile_key' => null,
            'calculation_method_key' => null,
            'calculation_method_name' => null,
            'algorithm_version' => null,
        ]);

        $nonIndexIds = [];
        foreach (['swf_promo', 'swf_allonge', 'swf_contest', 'oa_tkp', 'social_media', 'free_position'] as $profile) {
            $nonIndexIds[$profile] = CalculationPosition::factory()->create([
                'calculation_id' => $spot->id,
                'inventory_id' => $spotCatalog['hamburg']->id,
                'advertising_medium_id' => $spotCatalog['medium']->id,
                'price_list_id' => $spotPosition->price_list_id,
                'length_seconds' => 30,
                'length_index' => 100,
                'media_gross' => '300.00',
                'engine_profile_key' => $profile,
                'calculation_method_key' => 'average',
                'calculation_method_name' => 'Durchschnitt',
                'algorithm_version' => 'v1',
            ])->id;
            DB::table('dispo_order_positions')->insert($this->dispoClone((int) $dispoTrailer->id, $profile));
        }

        InventoryMediumRule::query()
            ->where('inventory_id', $spotCatalog['hamburg']->id)
            ->where('advertising_medium_id', $spotCatalog['medium']->id)
            ->update(['component_calculation_strategy' => ComponentCalculationStrategy::Individual->value]);

        $componentParent = app(CalculationWriter::class)->create($this->spotPayload($spotCatalog, [
            'inventory_id' => $spotCatalog['hamburg']->id,
            'length_seconds' => 30,
            'total_spot_count' => 10,
            'component_calculation_strategy' => ComponentCalculationStrategy::Individual->value,
            'components' => [
                ['role' => 'main_spot', 'label' => 'Hauptspot', 'length_seconds' => 20, 'sort' => 0],
                ['role' => 'allonge', 'label' => 'Allonge', 'length_seconds' => 10, 'sort' => 1],
            ],
        ]), $user);
        $componentPosition = $componentParent->positions()->firstOrFail();
        $componentIndexes = $componentPosition->components()->orderBy('sort')->pluck('length_index')->all();

        $spotGross = (string) $spotPosition->media_gross;
        $trailerGross = (string) $trailerPosition->media_gross;
        $dispoSpotGross = (string) $dispoSpot->media_gross;
        $dispoTrailerGross = (string) $dispoTrailer->media_gross;
        $componentGross = (string) $componentPosition->media_gross;

        $this->clearPins();
        $this->runHistoricalBackfill();

        $spotPosition->refresh();
        $trailerPosition->refresh();
        $unknown->refresh();
        $dispoSpot->refresh();
        $dispoTrailer->refresh();
        $componentPosition->refresh();

        $this->assertNotNull($spotPosition->spot_length_index_schedule_id);
        $this->assertSame(2026, $spotPosition->spot_length_index_year);
        $this->assertSame(100, $spotPosition->length_index);
        $this->assertSame($spotGross, (string) $spotPosition->media_gross);

        $this->assertNull($trailerPosition->spot_length_index_schedule_id);
        $this->assertSame(100, $trailerPosition->length_index);
        $this->assertSame($trailerGross, (string) $trailerPosition->media_gross);

        $this->assertNull($unknown->spot_length_index_schedule_id);
        $this->assertSame(100, $unknown->length_index);
        $this->assertSame('300.00', number_format((float) $unknown->media_gross, 2, '.', ''));

        foreach ($nonIndexIds as $profile => $id) {
            $row = DB::table('calculation_positions')->where('id', $id)->first();
            $this->assertNull($row->spot_length_index_schedule_id, $profile);
            $this->assertSame('100.0000', number_format((float) $row->length_index, 4, '.', ''));
            $this->assertSame('300.00', number_format((float) $row->media_gross, 2, '.', ''));
        }

        $this->assertNotNull($dispoSpot->spot_length_index_schedule_id);
        $this->assertSame($dispoSpotGross, (string) $dispoSpot->media_gross);
        $this->assertSame(100, $dispoSpot->length_index);

        $this->assertNull($dispoTrailer->spot_length_index_schedule_id);
        $this->assertSame($dispoTrailerGross, (string) $dispoTrailer->media_gross);
        $this->assertSame(100, $dispoTrailer->length_index);
        $this->assertSame(
            0,
            DB::table('dispo_order_positions')
                ->where('engine_profile_key', '<>', 'spot_classic')
                ->whereNotNull('spot_length_index_schedule_id')
                ->count(),
        );

        $this->assertNotNull($componentPosition->spot_length_index_schedule_id);
        $this->assertSame($componentGross, (string) $componentPosition->media_gross);
        $this->assertSame(
            $componentIndexes,
            CalculationPositionComponent::query()
                ->where('calculation_position_id', $componentPosition->id)
                ->orderBy('sort')
                ->pluck('length_index')
                ->all(),
        );
    }

    public function test_corrective_migration_unpins_non_index_profiles_without_changing_prices(): void
    {
        $trailerCatalog = $this->createTrailerAverageCatalog();
        $spotCatalog = [
            'hamburg' => $trailerCatalog['a'],
            'medium' => $trailerCatalog['spot'],
        ];
        $user = User::factory()->role(Role::Sales)->create();

        $trailer = app(CalculationWriter::class)->create($this->trailerPayload([
            $this->trailerPosition($trailerCatalog['a'], $trailerCatalog['trailer'], 10, ['length_seconds' => 30]),
        ]), $user);
        $trailerPosition = $trailer->positions()->firstOrFail();
        $gross = (string) $trailerPosition->media_gross;
        $scheduleId = (int) SpotLengthIndexSchedule::query()->where('price_year', 2026)->where('status', 'active')->value('id');

        DB::table('calculation_positions')->where('id', $trailerPosition->id)->update([
            'spot_length_index_schedule_id' => $scheduleId,
            'spot_length_index_year' => 2026,
            'spot_length_index_scope' => 'standard',
            'spot_length_index_version' => 1,
        ]);

        $migration = require database_path('migrations/2026_12_29_100000_po_spot_index_1_unpin_non_index_profiles.php');
        $migration->up();

        $trailerPosition->refresh();
        $this->assertNull($trailerPosition->spot_length_index_schedule_id);
        $this->assertSame(100, $trailerPosition->length_index);
        $this->assertSame($gross, (string) $trailerPosition->media_gross);

        $spot = app(CalculationWriter::class)->create($this->spotPayload($spotCatalog, [
            'length_seconds' => 30,
        ]), $user);
        $this->assertNotNull($spot->positions()->firstOrFail()->spot_length_index_schedule_id);
    }

    private function runHistoricalBackfill(): void
    {
        $migration = require database_path('migrations/2026_12_28_120000_po_spot_index_1_schedules.php');
        $method = new ReflectionMethod($migration, 'backfillUnambiguous2026Pins');
        $method->invoke($migration);
    }

    private function clearPins(): void
    {
        foreach (['calculation_positions', 'dispo_order_positions'] as $table) {
            DB::table($table)->update([
                'spot_length_index_schedule_id' => null,
                'spot_length_index_year' => null,
                'spot_length_index_scope' => null,
                'spot_length_index_version' => null,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function dispoClone(int $sourceId, string $profile): array
    {
        $row = (array) DB::table('dispo_order_positions')->where('id', $sourceId)->first();
        unset($row['id']);
        $row['engine_profile_key'] = $profile;
        $row['effective_configuration_snapshot_id'] = null;
        $row['calculation_position_id'] = null;
        $row['spot_length_index_schedule_id'] = null;
        $row['spot_length_index_year'] = null;
        $row['spot_length_index_scope'] = null;
        $row['spot_length_index_version'] = null;

        return $row;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function spotPayload(array $catalog, array $overrides = []): array
    {
        $fingerprint = app(ConfigurationSnapshotFreezeService::class)
            ->resolveLiveSchemaForCalculationV3()['schema_fingerprint'];
        $mediumId = (int) $catalog['medium']->id;
        $positionFingerprint = app(ConfigurationSnapshotFreezeService::class)
            ->resolveLivePositionSchema($mediumId)['schema_fingerprint'];

        $position = array_merge([
            'inventory_id' => $catalog['hamburg']->id,
            'advertising_medium_id' => $mediumId,
            'schema_fingerprint' => $positionFingerprint,
            'spot_method' => 'average',
            'length_seconds' => 30,
            'total_spot_count' => 10,
            'position_discount_percent' => '0',
            'ae_percent' => '0',
            'plan_rows' => [['hour' => 8, 'day_group' => 'mo_fr']],
        ], $overrides);

        return [
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'schema_fingerprint' => $fingerprint,
            'positions' => [$position],
        ];
    }
}
