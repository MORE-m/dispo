<?php

namespace Tests\Feature\Calculation;

use App\Enums\BudgetStrategy;
use App\Enums\ComponentCalculationStrategy;
use App\Enums\DayGroup;
use App\Enums\InventoryType;
use App\Enums\PlanningMode;
use App\Enums\Role;
use App\Enums\SpotLengthIndexScheduleStatus;
use App\Models\Inventory;
use App\Models\InventoryMediumRule;
use App\Models\PriceList;
use App\Models\PriceListItem;
use App\Models\SpotLengthIndexSchedule;
use App\Models\User;
use App\Services\Calculation\BudgetSpotProposalService;
use App\Services\Calculation\CalculationWriter;
use App\Services\DispoOrder\DispoOrderWriter;
use App\Services\DynamicField\ConfigurationSnapshotFreezeService;
use App\Support\Calculation\EngineProfileRegistry;
use App\Support\PriceList\PriceListCalendar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesAllongeAverageCatalog;
use Tests\Concerns\CreatesBarterSpotCatalog;
use Tests\Concerns\CreatesContestAverageCatalog;
use Tests\Concerns\CreatesFreePositionCatalog;
use Tests\Concerns\CreatesPromoAverageCatalog;
use Tests\Concerns\CreatesSavedCalculation;
use Tests\Concerns\CreatesSocialMediaCatalog;
use Tests\Concerns\CreatesSpotClassicCatalog;
use Tests\Concerns\CreatesSpotLengthIndexSchedules;
use Tests\Concerns\CreatesTrailerAverageCatalog;
use Tests\TestCase;

class PoSpotIndex1CalculationTest extends TestCase
{
    use CreatesAllongeAverageCatalog;
    use CreatesBarterSpotCatalog;
    use CreatesContestAverageCatalog;
    use CreatesFreePositionCatalog;
    use CreatesPromoAverageCatalog;
    use CreatesSavedCalculation;
    use CreatesSocialMediaCatalog;
    use CreatesSpotClassicCatalog;
    use CreatesSpotLengthIndexSchedules;
    use CreatesTrailerAverageCatalog;
    use RefreshDatabase;

    public function test_2026_spot_uses_migrated_staffel_and_pins_schedule(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $calculation = $this->createSavedCalculation($catalog, [[
            'inventory_id' => $catalog['hamburg']->id,
            'length_seconds' => 20,
            'total_spot_count' => 10,
        ]], $user);

        $position = $calculation->positions()->firstOrFail();
        $this->assertSame(105, $position->length_index);
        $this->assertNotNull($position->spot_length_index_schedule_id);
        $this->assertSame(2026, $position->spot_length_index_year);
        $this->assertSame('standard', $position->spot_length_index_scope);
        // 10 × 1,00 × 20 × 1,05 = 210,00
        $this->assertSame('210.00', (string) $position->media_gross);
    }

    public function test_synthetic_2027_uses_distinct_staffel_not_hardcoded_2026(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $nextYear = PriceListCalendar::currentYear() + 1;
        $nextList = $this->createActivePriceListForYear($catalog['hamburg']->id, $nextYear);

        $payload = $this->spotPayload($catalog, [
            'length_seconds' => 20,
            'price_year' => $nextYear,
            'expected_price_list_id' => $nextList->id,
        ]);

        $preview = app(CalculationWriter::class)->preview($payload, $user)->toArray();
        $this->assertEquals(115.5, $preview['positions'][0]['length_index']);
        $this->assertNotSame(105, $preview['positions'][0]['length_index']);
        // 10 × 1,00 × 20 × 1,155 = 231,00
        $this->assertSame('231.00', $preview['positions'][0]['media_gross']);
    }

    public function test_individual_sender_staffel_overrides_standard(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $this->createSpotLengthIndexSchedule(2026, $this->individualSenderBands(), $catalog['hamburg']->id);

        $payload = $this->spotPayload($catalog, ['length_seconds' => 20]);
        $writer = app(CalculationWriter::class);
        $preview = $writer->preview($payload, $user)->toArray();
        $preview['positions'] = $writer->attachSpotLengthIndexMeta($preview['positions']);

        $this->assertSame(130, $preview['positions'][0]['length_index']);
        // 10 × 1 × 20 × 1,30 = 260,00
        $this->assertSame('260.00', $preview['positions'][0]['media_gross']);
        $this->assertTrue($preview['positions'][0]['length_index_meta']['spot_length_index_individual'] ?? false);
    }

    public function test_kombi_uses_own_individual_staffel_not_member_average(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $kombi = Inventory::factory()->create([
            'organization_id' => $catalog['organization']->id,
            'name' => 'Kombi HH',
            'code' => 'KHH',
            'type' => InventoryType::Kombi,
        ]);
        InventoryMediumRule::factory()->create([
            'inventory_id' => $kombi->id,
            'advertising_medium_id' => $catalog['medium']->id,
        ]);
        $this->createActivePriceListForYear($kombi->id, PriceListCalendar::currentYear(), '1.0000');
        $this->createSpotLengthIndexSchedule(2026, $this->individualSenderBands(), $catalog['hamburg']->id);
        $kombiSchedule = $this->createSpotLengthIndexSchedule(2026, [
            ['min_seconds' => 1, 'max_seconds' => null, 'index_value' => '101.2500'],
        ], $kombi->id);

        $payload = $this->spotPayload($catalog, [
            'inventory_id' => $kombi->id,
            'length_seconds' => 20,
        ]);
        $writer = app(CalculationWriter::class);
        $preview = $writer->preview($payload, $user)->toArray();
        $preview['positions'] = $writer->attachSpotLengthIndexMeta($preview['positions']);

        $this->assertSame('101.25', (string) $preview['positions'][0]['length_index']);
        $this->assertSame($kombiSchedule->id, $preview['positions'][0]['length_index_meta']['spot_length_index_schedule_id']);
        $this->assertNotSame(130, $preview['positions'][0]['length_index']);
    }

    public function test_missing_staffel_blocks_spot_but_not_when_swf_profile(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $year = PriceListCalendar::currentYear();

        SpotLengthIndexSchedule::query()->where('price_year', $year)->update([
            'status' => SpotLengthIndexScheduleStatus::Archived,
            'active_scope_key' => null,
        ]);

        $this->expectException(ValidationException::class);
        app(CalculationWriter::class)->preview($this->spotPayload($catalog, ['length_seconds' => 30]), $user);
    }

    public function test_missing_staffel_does_not_block_swf_trailer(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        SpotLengthIndexSchedule::query()->update([
            'status' => SpotLengthIndexScheduleStatus::Archived,
            'active_scope_key' => null,
        ]);

        $preview = app(CalculationWriter::class)->preview($this->trailerPayload([
            $this->trailerPosition($catalog['a'], $catalog['trailer'], 10),
        ]), $user)->toArray();

        $this->assertSame('520.00', $preview['positions'][0]['media_gross']);
        $this->assertSame(100, $preview['positions'][0]['length_index']);
    }

    public function test_year_change_rebinds_to_selected_year_staffel(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $calculation = $this->createSavedCalculation($catalog, [[
            'inventory_id' => $catalog['hamburg']->id,
            'length_seconds' => 20,
            'total_spot_count' => 10,
        ]], $user);
        $nextYear = PriceListCalendar::currentYear() + 1;
        $nextList = $this->createActivePriceListForYear($catalog['hamburg']->id, $nextYear);

        $payload = app(CalculationWriter::class)->payloadFromCalculation($calculation->fresh());
        $payload['lock_version'] = $calculation->fresh()->lock_version;
        $payload['positions'][0]['price_year'] = $nextYear;
        $payload['positions'][0]['expected_price_list_id'] = $nextList->id;
        unset($payload['positions'][0]['expected_spot_length_index_schedule_id']);

        app(CalculationWriter::class)->update($calculation, $payload, $user);
        $position = $calculation->positions()->firstOrFail()->fresh();

        $this->assertSame($nextYear, (int) $position->spot_length_index_year);
        $this->assertEquals(115.5, $position->length_index);
        // 10 × 1,00 × 20 × 1,155 = 231,00
        $this->assertSame('231.00', (string) $position->media_gross);
    }

    public function test_inventory_change_rebinds_to_target_inventory_staffel(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $this->createSpotLengthIndexSchedule(2026, $this->individualSenderBands(), $catalog['hamburg']->id);
        $calculation = $this->createSavedCalculation($catalog, [[
            'inventory_id' => $catalog['hamburg']->id,
            'length_seconds' => 20,
            'total_spot_count' => 10,
        ]], $user);
        $this->assertSame(130, $calculation->positions()->firstOrFail()->length_index);

        $payload = app(CalculationWriter::class)->payloadFromCalculation($calculation->fresh());
        $payload['lock_version'] = $calculation->fresh()->lock_version;
        $payload['positions'][0]['inventory_id'] = $catalog['rock']->id;
        unset(
            $payload['positions'][0]['expected_spot_length_index_schedule_id'],
            $payload['positions'][0]['expected_price_list_id'],
        );

        app(CalculationWriter::class)->update($calculation, $payload, $user);
        $position = $calculation->positions()->firstOrFail()->fresh();

        $this->assertSame($catalog['rock']->id, (int) $position->inventory_id);
        $this->assertSame(105, $position->length_index);
    }

    public function test_historical_unpinned_position_keeps_stored_index_when_staffel_missing(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $calculation = $this->createSavedCalculation($catalog, [[
            'inventory_id' => $catalog['hamburg']->id,
            'length_seconds' => 20,
            'total_spot_count' => 10,
        ]], $user);
        $position = $calculation->positions()->firstOrFail();
        DB::table('calculation_positions')->where('id', $position->id)->update([
            'spot_length_index_schedule_id' => null,
            'spot_length_index_year' => null,
            'spot_length_index_scope' => null,
            'spot_length_index_version' => null,
        ]);
        SpotLengthIndexSchedule::query()->update([
            'status' => SpotLengthIndexScheduleStatus::Archived,
            'active_scope_key' => null,
        ]);

        $reopened = app(CalculationWriter::class)->preview(
            app(CalculationWriter::class)->payloadFromCalculation($calculation->fresh(['positions.priceList', 'positions.components'])),
            $user,
            $calculation->fresh(['positions.priceList', 'positions.components']),
        )->toArray();

        $this->assertSame(105, $reopened['positions'][0]['length_index']);
        $this->assertSame('210.00', $reopened['positions'][0]['media_gross']);

        $payload = app(CalculationWriter::class)->payloadFromCalculation($calculation->fresh(['positions.priceList', 'positions.components']));
        $payload['lock_version'] = $calculation->fresh()->lock_version;
        $payload['positions'][0]['length_seconds'] = 30;

        try {
            app(CalculationWriter::class)->update($calculation->fresh(), $payload, $user);
            $this->fail('Längenänderung ohne eindeutige Staffel muss abgelehnt werden.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString(
                'keine historische Staffel eindeutig zugeordnet',
                (string) collect($exception->errors())->flatten()->first(),
            );
        }

        $position->refresh();
        $this->assertSame(20, $position->length_seconds);
        $this->assertSame(105, $position->length_index);
        $this->assertSame('210.00', (string) $position->media_gross);
        $this->assertNull($position->spot_length_index_schedule_id);
    }

    public function test_unpinned_dispo_snapshot_reopens_without_repricing(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $calculation = $this->createSavedCalculation($catalog, [[
            'inventory_id' => $catalog['hamburg']->id,
            'length_seconds' => 30,
            'total_spot_count' => 10,
        ]], $user);
        $position = $calculation->positions()->firstOrFail();
        $order = app(DispoOrderWriter::class)->createFromCalculation($calculation, [$position->id], $user)->order;
        $dispoPosition = $order->positions()->firstOrFail();
        $gross = (string) $dispoPosition->media_gross;
        $index = $dispoPosition->length_index;

        DB::table('dispo_order_positions')->where('id', $dispoPosition->id)->update([
            'spot_length_index_schedule_id' => null,
            'spot_length_index_year' => null,
            'spot_length_index_scope' => null,
            'spot_length_index_version' => null,
        ]);
        SpotLengthIndexSchedule::query()->update([
            'status' => SpotLengthIndexScheduleStatus::Archived,
            'active_scope_key' => null,
        ]);

        $this->actingAs($user)
            ->get(route('dispo-orders.show', $order))
            ->assertOk();

        $dispoPosition->refresh();
        $this->assertSame($gross, (string) $dispoPosition->media_gross);
        $this->assertSame($index, $dispoPosition->length_index);
        $this->assertNull($dispoPosition->spot_length_index_schedule_id);
        $this->assertSame($gross, (string) $calculation->fresh()->positions()->firstOrFail()->media_gross);
    }

    public function test_calendar_and_fixed_price_use_same_year_staffel(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $nextYear = PriceListCalendar::currentYear() + 1;
        $nextList = $this->createActivePriceListForYear($catalog['hamburg']->id, $nextYear);

        $calendar = $this->spotPayload($catalog, [
            'length_seconds' => 20,
            'price_year' => $nextYear,
            'expected_price_list_id' => $nextList->id,
            'spot_method' => 'calendar',
            'calculation_method_key' => 'calendar',
            'planner_entries' => [
                ['date' => $nextYear.'-09-14', 'hour' => 10, 'spot_count' => 4],
            ],
        ]);
        unset($calendar['positions'][0]['plan_rows'], $calendar['positions'][0]['total_spot_count']);

        $calendarPreview = app(CalculationWriter::class)->preview($calendar, $user)->toArray();
        $this->assertEquals(115.5, $calendarPreview['positions'][0]['length_index']);
        // 4 × 1,00 × 20 × 1,155 = 92,40
        $this->assertSame('92.40', $calendarPreview['positions'][0]['media_gross']);

        $fixed = $this->spotPayload($catalog, [
            'length_seconds' => 20,
            'price_year' => $nextYear,
            'expected_price_list_id' => $nextList->id,
            'pricing_settlement_mode' => 'fixed_price',
            'fixed_price_nn' => '250.00',
        ]);
        $fixedPreview = app(CalculationWriter::class)->preview($fixed, $user)->toArray();
        $this->assertEquals(115.5, $fixedPreview['positions'][0]['length_index']);
        $this->assertSame('231.00', $fixedPreview['positions'][0]['media_gross']);
        $this->assertSame('fixed_price', $fixedPreview['positions'][0]['pricing_settlement_mode']);
    }

    public function test_budget_proposal_uses_year_staffel_not_hardcoded_2026(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $nextYear = PriceListCalendar::currentYear() + 1;
        $this->createActivePriceListForYear($catalog['hamburg']->id, $nextYear);

        $proposal = app(BudgetSpotProposalService::class)->propose([
            'planning_mode' => PlanningMode::Budget->value,
            'target_budget_nn' => '500.00',
            'price_year' => $nextYear,
            'expected_price_list_ids' => [$catalog['hamburg']->id => PriceList::query()->where('inventory_id', $catalog['hamburg']->id)->where('year', $nextYear)->value('id')],
            'budget_strategy' => BudgetStrategy::EqualSpotCount->value,
            'budget_wish_inventory_ids' => [$catalog['hamburg']->id],
            'budget_spot_length_seconds' => 20,
            'budget_distribution_ranges' => [[
                'start_hour' => 6,
                'end_hour_exclusive' => 18,
                'day_group' => DayGroup::MoFr->value,
            ]],
            'order_discount_percent' => '0',
            'ae_enabled' => false,
            'positions' => [],
        ]);

        $this->assertNotEmpty($proposal['positions']);
        $spots = (int) $proposal['spots_per_sender'];
        $this->assertGreaterThan(0, $spots);
        // Unabhängige Erwartung: 2027-Index 115,5 statt 105. Mit 1,00 €/s und 20 s
        // kostet ein Spot 23,10 N/N. used_nn = spots × 23,10.
        $expected = number_format($spots * 23.10, 2, '.', '');
        $this->assertSame($expected, $proposal['used_nn']);
        $this->assertNotSame(number_format($spots * 21.00, 2, '.', ''), $proposal['used_nn']);
    }

    public function test_barter_spot_uses_resolved_staffel(): void
    {
        $catalog = $this->createBarterSpotCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $preview = app(CalculationWriter::class)->preview($this->barterPayload([
            $this->barterAveragePosition($catalog['inventory'], $catalog['barter'], 10),
        ]), $user)->toArray();

        $this->assertSame(100, $preview['positions'][0]['length_index']);
        $this->assertSame('300.00', $preview['positions'][0]['media_gross']);
    }

    public function test_activating_new_version_does_not_change_saved_snapshot(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $calculation = $this->createSavedCalculation($catalog, [[
            'inventory_id' => $catalog['hamburg']->id,
            'length_seconds' => 20,
            'total_spot_count' => 10,
        ]], $user);
        $position = $calculation->positions()->firstOrFail();
        $originalGross = (string) $position->media_gross;
        $originalIndex = $position->length_index;
        $originalSchedule = $position->spot_length_index_schedule_id;

        $admin = User::factory()->role(Role::Admin)->create();
        $draft = $this->createSpotLengthIndexSchedule(
            2026,
            [
                ['min_seconds' => 1, 'max_seconds' => null, 'index_value' => '150.0000'],
            ],
            status: SpotLengthIndexScheduleStatus::Draft,
            version: 2,
            actor: $admin,
        );
        $this->actingAs($admin)->post(route('administration.spot-length-indexes.activate', $draft), [
            'lock_version' => $draft->lock_version,
        ]);

        $position->refresh();
        $this->assertSame($originalGross, (string) $position->media_gross);
        $this->assertSame($originalIndex, $position->length_index);
        $this->assertSame($originalSchedule, $position->spot_length_index_schedule_id);

        $reopened = app(CalculationWriter::class)->preview(
            app(CalculationWriter::class)->payloadFromCalculation($calculation->fresh()),
            $user,
            $calculation->fresh(),
        )->toArray();
        $this->assertSame($originalGross, $reopened['positions'][0]['media_gross']);
        $this->assertSame(105, $reopened['positions'][0]['length_index']);
    }

    public function test_length_change_reindexes_from_pinned_schedule(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $calculation = $this->createSavedCalculation($catalog, [[
            'inventory_id' => $catalog['hamburg']->id,
            'length_seconds' => 20,
            'total_spot_count' => 10,
        ]], $user);
        $position = $calculation->positions()->firstOrFail();

        $payload = app(CalculationWriter::class)->payloadFromCalculation($calculation->fresh());
        $payload['lock_version'] = $calculation->fresh()->lock_version;
        $payload['positions'][0]['length_seconds'] = 30;

        app(CalculationWriter::class)->update($calculation, $payload, $user);
        $position->refresh();

        $this->assertSame(30, $position->length_seconds);
        $this->assertSame(100, $position->length_index);
        // 10 × 1 × 30 × 1,00 = 300,00
        $this->assertSame('300.00', (string) $position->media_gross);
    }

    public function test_preview_save_conflict_when_expected_schedule_changed(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $payload = $this->spotPayload($catalog, [
            'length_seconds' => 20,
            'expected_spot_length_index_schedule_id' => 999999,
        ]);

        $this->actingAs($user)
            ->postJson(route('calculations.preview'), $payload)
            ->assertStatus(409);
    }

    public function test_component_calculation_uses_selected_year_staffel(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $nextYear = PriceListCalendar::currentYear() + 1;
        $nextList = $this->createActivePriceListForYear($catalog['hamburg']->id, $nextYear);
        InventoryMediumRule::query()
            ->where('inventory_id', $catalog['hamburg']->id)
            ->where('advertising_medium_id', $catalog['medium']->id)
            ->update(['component_calculation_strategy' => ComponentCalculationStrategy::Individual->value]);

        $payload = $this->spotPayload($catalog, [
            'length_seconds' => 30,
            'price_year' => $nextYear,
            'expected_price_list_id' => $nextList->id,
            'component_calculation_strategy' => ComponentCalculationStrategy::Individual->value,
            'components' => [
                ['role' => 'main_spot', 'label' => 'Hauptspot', 'length_seconds' => 20, 'sort' => 0],
                ['role' => 'allonge', 'label' => 'Allonge', 'length_seconds' => 10, 'sort' => 1],
            ],
        ]);

        $preview = app(CalculationWriter::class)->preview($payload, $user)->toArray();
        $this->assertEquals(115.5, $preview['positions'][0]['components'][0]['length_index']);
        $this->assertEquals(120, $preview['positions'][0]['components'][1]['length_index']);
        // 10 × 1,00 × (20 × 1,155 + 10 × 1,20) = 351,00
        $this->assertSame('351.00', $preview['positions'][0]['media_gross']);
        $this->assertNotSame('315.00', $preview['positions'][0]['media_gross']);
    }

    public function test_missing_staffel_does_not_block_promo(): void
    {
        SpotLengthIndexSchedule::query()->update([
            'status' => SpotLengthIndexScheduleStatus::Archived,
            'active_scope_key' => null,
        ]);

        $promo = $this->createPromoAverageCatalog();
        $promoUser = User::factory()->role(Role::Sales)->create();
        $promoPreview = app(CalculationWriter::class)->preview($this->promoPayload([
            $this->promoPosition($promo['a'], $promo['promo'], 10),
        ]), $promoUser)->toArray();
        $this->assertSame('600.00', $promoPreview['positions'][0]['media_gross']);
        $this->assertSame(100, $promoPreview['positions'][0]['length_index']);
    }

    public function test_missing_staffel_does_not_block_allonge(): void
    {
        SpotLengthIndexSchedule::query()->update([
            'status' => SpotLengthIndexScheduleStatus::Archived,
            'active_scope_key' => null,
        ]);

        $allonge = $this->createAllongeAverageCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $preview = app(CalculationWriter::class)->preview($this->allongePayload([
            $this->allongePosition($allonge['a'], $allonge['allonge'], 10, ['length_seconds' => 15]),
        ]), $user)->toArray();
        $this->assertSame('390.00', $preview['positions'][0]['media_gross']);
        $this->assertSame(100, $preview['positions'][0]['length_index']);
    }

    public function test_missing_staffel_does_not_block_contest(): void
    {
        SpotLengthIndexSchedule::query()->update([
            'status' => SpotLengthIndexScheduleStatus::Archived,
            'active_scope_key' => null,
        ]);

        $contest = $this->createContestAverageCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $preview = app(CalculationWriter::class)->preview($this->contestPayload([
            $this->contestPosition($contest['a'], $contest['contest'], 10),
        ]), $user)->toArray();
        $this->assertSame('750.00', $preview['positions'][0]['media_gross']);
        $this->assertSame(100, $preview['positions'][0]['length_index']);
    }

    public function test_missing_staffel_does_not_block_social_or_free_position(): void
    {
        SpotLengthIndexSchedule::query()->update([
            'status' => SpotLengthIndexScheduleStatus::Archived,
            'active_scope_key' => null,
        ]);

        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $social = $this->seedSocialContext();
        $socialPreview = app(CalculationWriter::class)->preview($this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'ae_enabled' => false,
            'positions' => [$this->socialPosition($social)],
        ]), $social['user'])->toArray();
        $this->assertSame('500.00', $socialPreview['positions'][0]['media_gross']);
        EngineProfileRegistry::clearSocialMediaPairFakeForTests();

        $free = $this->seedFreeContext();
        $freePreview = app(CalculationWriter::class)->preview($this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'positions' => [$this->freePosition($free)],
        ]), $free['user'])->toArray();
        $this->assertSame('5000.00', $freePreview['positions'][0]['media_gross']);
    }

    public function test_dispo_adoption_copies_schedule_snapshot(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $calculation = $this->createSavedCalculation($catalog, [[
            'inventory_id' => $catalog['hamburg']->id,
            'length_seconds' => 20,
            'total_spot_count' => 10,
        ]], $user);
        $position = $calculation->positions()->firstOrFail();

        $order = app(DispoOrderWriter::class)->createFromCalculation($calculation, [$position->id], $user)->order;
        $dispoPosition = $order->positions()->firstOrFail();

        $this->assertSame($position->spot_length_index_schedule_id, $dispoPosition->spot_length_index_schedule_id);
        $this->assertSame($position->length_index, $dispoPosition->length_index);
        $this->assertSame($position->spot_length_index_version, $dispoPosition->spot_length_index_version);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function spotPayload(array $catalog, array $overrides = []): array
    {
        $fingerprint = app(ConfigurationSnapshotFreezeService::class)
            ->resolveLiveSchemaForCalculationV3()['schema_fingerprint'];
        $mediumId = (int) ($overrides['advertising_medium_id'] ?? $catalog['medium']->id);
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

    private function createActivePriceListForYear(int $inventoryId, int $year, string $secondPrice = '1.0000'): PriceList
    {
        $list = PriceList::factory()->create([
            'inventory_id' => $inventoryId,
            'status' => 'active',
            'year' => $year,
            'version' => $year.'-'.$inventoryId,
            'valid_from' => now()->toDateString(),
        ]);

        foreach (range(0, 23) as $hour) {
            foreach (['mo_fr', 'sa', 'so'] as $group) {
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
}
