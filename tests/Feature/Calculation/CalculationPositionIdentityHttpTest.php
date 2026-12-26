<?php

namespace Tests\Feature\Calculation;

use App\Enums\OaTargetingCategory;
use App\Enums\PriceListStatus;
use App\Enums\Role;
use App\Enums\SocialServiceUnit;
use App\Models\AdvertisingMedium;
use App\Models\Calculation;
use App\Models\CalculationPosition;
use App\Models\DispoOrder;
use App\Models\DispoOrderPosition;
use App\Models\Inventory;
use App\Models\InventoryMediumRule;
use App\Models\OaPlatform;
use App\Models\OaTargetingDefinition;
use App\Models\OaTkpPriceList;
use App\Models\OaTkpPriceListItem;
use App\Models\PriceList;
use App\Models\PriceListItem;
use App\Models\SocialPriceList;
use App\Models\SocialServiceType;
use App\Models\User;
use App\Services\Calculation\CalculationWriter;
use App\Support\Calculation\EngineProfileRegistry;
use App\Support\Calculation\OaTkpWizardCapability;
use App\Support\PriceList\PriceListCalendar;
use Database\Seeders\InitialCatalogMatCoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesProductionPriceLists;
use Tests\Concerns\CreatesSocialMediaCatalog;
use Tests\Concerns\EnsuresCustomerConfirmationException;
use Tests\TestCase;

class CalculationPositionIdentityHttpTest extends TestCase
{
    use CreatesProductionPriceLists;
    use CreatesSocialMediaCatalog;
    use EnsuresCustomerConfirmationException;
    use RefreshDatabase;

    protected function tearDown(): void
    {
        EngineProfileRegistry::clearSocialMediaPairFakeForTests();
        OaTkpWizardCapability::clearHttpMutationFakeForTests();
        parent::tearDown();
    }

    /**
     * @return array<string, array{0: list<string>}>
     */
    public static function mixedOrders(): array
    {
        return [
            'radio_oa_social' => [['radio', 'oa', 'social']],
            'radio_social_oa' => [['radio', 'social', 'oa']],
            'oa_radio_social' => [['oa', 'radio', 'social']],
            'oa_social_radio' => [['oa', 'social', 'radio']],
            'social_radio_oa' => [['social', 'radio', 'oa']],
            'social_oa_radio' => [['social', 'oa', 'radio']],
        ];
    }

    #[Test]
    #[DataProvider('mixedOrders')]
    public function mixed_preview_store_and_reopen_keep_position_identity(array $order): void
    {
        $ctx = $this->seedMixedContext();
        $positions = $this->orderedPositions($ctx, $order, wizardLikeIds: true);
        $payload = $this->payload($positions);

        $preview = $this->actingAs($ctx['user'])
            ->postJson(route('calculations.preview'), $payload)
            ->assertOk();

        foreach ($positions as $index => $position) {
            $preview->assertJsonPath("totals.positions.{$index}.client_key", $position['client_key']);
            $this->assertSame(
                $this->expectedGross($position),
                $preview->json("totals.positions.{$index}.media_gross"),
            );
        }

        $this->actingAs($ctx['user'])
            ->post(route('calculations.store'), $payload)
            ->assertRedirect();

        $calculation = Calculation::query()->latest('id')->firstOrFail()->load('positions');
        $this->assertPersistedIdentity($calculation, $positions, $ctx);

        $reopened = app(CalculationWriter::class)->payloadFromCalculation($calculation->fresh());
        $this->assertSame(
            array_map(fn (CalculationPosition $position): int => (int) $position->advertising_medium_id, $calculation->positions->all()),
            array_map(fn (array $position): int => (int) $position['advertising_medium_id'], $reopened['positions']),
        );

        $update = $this->httpUpdatePayload($calculation);
        $update['positions'] = array_reverse($update['positions']);
        $this->actingAs($ctx['user'])
            ->put(route('calculations.update', $calculation), $update)
            ->assertRedirect();

        $reordered = $calculation->fresh()->load('positions');
        $this->assertSame(
            array_reverse($calculation->positions->pluck('client_key')->all()),
            $reordered->positions->pluck('client_key')->all(),
        );
        $this->assertPersistedIdentity($reordered, array_reverse($positions), $ctx);
    }

    #[Test]
    public function add_remove_and_mix_existing_with_new_positions_keep_amounts(): void
    {
        $ctx = $this->seedMixedContext();
        $initial = $this->orderedPositions($ctx, ['radio', 'oa'], wizardLikeIds: true);
        $this->actingAs($ctx['user'])->post(route('calculations.store'), $this->payload($initial))->assertRedirect();
        $calculation = Calculation::query()->firstOrFail();

        $update = $this->httpUpdatePayload($calculation);
        $keptRadio = $update['positions'][0];
        $newSocial = $this->socialPositionPayload($ctx, '2027-03-20', '2027-03-28');
        $update['positions'] = [$keptRadio, $newSocial];
        $update['positions'] = $this->withPositionSchemaFingerprints($calculation, $update['positions']);

        $this->actingAs($ctx['user'])
            ->put(route('calculations.update', $calculation), $update)
            ->assertRedirect();

        $fresh = $calculation->fresh()->load('positions');
        $this->assertCount(2, $fresh->positions);
        $this->assertSame((int) $ctx['radio_medium']->id, (int) $fresh->positions[0]->advertising_medium_id);
        $this->assertSame((int) $ctx['social']['medium']->id, (int) $fresh->positions[1]->advertising_medium_id);
        $this->assertSame('300.00', (string) $fresh->positions[0]->media_gross);
        $this->assertSame('500.00', (string) $fresh->positions[1]->media_gross);
        $this->assertNotNull($fresh->positions[0]->effective_configuration_snapshot_id);
        $this->assertNotNull($fresh->positions[1]->effective_configuration_snapshot_id);
    }

    #[Test]
    public function same_inventory_and_same_medium_keep_distinct_prices_and_periods(): void
    {
        $ctx = $this->seedMixedContext();
        $first = $this->radioPosition($ctx, '2027-03-01', '2027-03-10', spots: 10);
        $second = $this->radioPosition($ctx, '2027-04-01', '2027-04-10', spots: 4);
        $payload = $this->payload([$first, $second]);

        $preview = $this->actingAs($ctx['user'])->postJson(route('calculations.preview'), $payload)->assertOk();
        $this->assertSame('300.00', $preview->json('totals.positions.0.media_gross'));
        $this->assertSame('120.00', $preview->json('totals.positions.1.media_gross'));

        $this->actingAs($ctx['user'])->post(route('calculations.store'), $payload)->assertRedirect();
        $calculation = Calculation::query()->firstOrFail()->load('positions');
        $this->assertSame(10, (int) $calculation->positions[0]->total_spot_count);
        $this->assertSame(4, (int) $calculation->positions[1]->total_spot_count);
        $this->assertSame('300.00', (string) $calculation->positions[0]->media_gross);
        $this->assertSame('120.00', (string) $calculation->positions[1]->media_gross);
        $this->assertNotSame($calculation->positions[0]->client_key, $calculation->positions[1]->client_key);
    }

    #[Test]
    public function duplicate_keys_manipulated_fingerprints_and_stale_prices_are_rejected(): void
    {
        $ctx = $this->seedMixedContext();
        $positions = $this->orderedPositions($ctx, ['radio', 'oa', 'social'], wizardLikeIds: true);
        $payload = $this->payload($positions);

        $duplicate = $payload;
        $duplicate['positions'][1]['client_key'] = $duplicate['positions'][0]['client_key'];
        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $duplicate)
            ->assertStatus(422);
        $this->assertSame(0, Calculation::query()->count());

        $manipulated = $payload;
        $manipulated['positions'][0]['schema_fingerprint'] = str_repeat('a', 64);
        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $manipulated)
            ->assertStatus(409)
            ->assertJsonFragment(['message' => 'Die Feldkonfiguration hat sich geändert. Bitte neu laden und erneut speichern.']);
        $this->assertSame(0, Calculation::query()->count());

        $this->actingAs($ctx['user'])->post(route('calculations.store'), $payload)->assertRedirect();
        $calculation = Calculation::query()->firstOrFail();
        $nnBefore = (string) $calculation->nn_invest;

        $nextYear = PriceListCalendar::currentYear() + 1;
        $this->createActiveOaPriceList($nextYear, 1, (int) $ctx['oa_medium']->id, (int) $ctx['oa_inventory']->id, '14.0000', '9.0000');
        $stale = $this->httpUpdatePayload($calculation);
        foreach ($stale['positions'] as $index => $position) {
            if (($position['calculation_method_key'] ?? null) === 'tkp') {
                $stale['positions'][$index]['price_year'] = $nextYear;
                $stale['positions'][$index]['expected_oa_tkp_price_list_id'] = (int) $ctx['oa_list']->id;
            }
        }
        $this->actingAs($ctx['user'])
            ->putJson(route('calculations.update', $calculation), $stale)
            ->assertStatus(409);
        $this->assertSame($nnBefore, (string) $calculation->fresh()->nn_invest);
    }

    #[Test]
    public function calc_to_dispo_partial_adoption_and_revision_keep_frozen_values(): void
    {
        $ctx = $this->seedMixedContext();
        $this->createActiveProductionPriceList($ctx['radio_inventory'], '150.00');
        $radio = $this->radioPosition($ctx, '2027-03-01', '2027-03-14', spots: 10);
        $radio['production_lines'] = [[
            'client_key' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
            'production_type' => 'spot_production',
            'quantity' => '1',
            'unit_price' => '150.00',
        ]];
        $oa = $this->oaPositionPayload($ctx, '2027-03-08', '2027-03-21');
        $social = $this->socialPositionPayload($ctx, '2027-03-20', '2027-03-28');

        $this->actingAs($ctx['user'])
            ->post(route('calculations.store'), $this->payload([$radio, $oa, $social]))
            ->assertRedirect();
        $calculation = Calculation::query()->firstOrFail()->load('positions.productionLines');
        $this->assertSame('150.00', (string) $calculation->positions[0]->productionLines->firstOrFail()->unit_price);

        $partialIds = [(int) $calculation->positions[0]->id, (int) $calculation->positions[2]->id];
        $this->actingAs($ctx['user'])
            ->post(route('dispo-orders.store', $calculation), ['position_ids' => $partialIds])
            ->assertRedirect();
        $partial = DispoOrder::query()->latest('id')->firstOrFail()->load('positions');
        $this->assertCount(2, $partial->positions);
        $this->assertSame(
            ['300.00', '500.00'],
            $partial->positions->map(fn (DispoOrderPosition $position): string => (string) $position->media_gross)->all(),
        );

        $this->actingAs($ctx['user'])
            ->post(route('dispo-orders.store', $calculation), [
                'position_ids' => $calculation->positions()->pluck('id')->all(),
            ])
            ->assertRedirect();
        $full = DispoOrder::query()->latest('id')->firstOrFail()->load(['positions', 'productionLines']);
        $this->assertCount(3, $full->positions);
        $this->assertSame('1200.00', (string) $full->positions[1]->media_gross);
        $this->assertSame('150.00', (string) $full->productionLines->firstOrFail()->production_unit_price);

        $full = $this->seedCustomerConfirmationException($full, $ctx['user']);
        $this->actingAs($ctx['user'])->postJson(route('dispo-orders.submit', $full), [
            'lock_version' => $full->lock_version,
        ])->assertOk();
        $approver = User::factory()->role(Role::Sales)->create();
        $this->actingAs($approver)->postJson(route('dispo-orders.reject', $full->fresh()), [
            'lock_version' => $full->fresh()->lock_version,
            'reason' => 'Revision Identität',
        ])->assertOk();
        $this->actingAs($ctx['user'])
            ->post(route('dispo-orders.revise', $full->fresh()))
            ->assertRedirect();
        $this->actingAs($ctx['user'])
            ->post(route('dispo-orders.store', $calculation->fresh()), [
                'position_ids' => $calculation->fresh()->positions()->pluck('id')->all(),
                'predecessor_id' => $full->id,
            ])
            ->assertRedirect();

        $revision = DispoOrder::query()->latest('id')->firstOrFail()->load(['positions', 'productionLines']);
        $this->assertSame('150.00', (string) $revision->productionLines->firstOrFail()->production_unit_price);
        $this->assertSame('300.00', (string) $revision->positions[0]->media_gross);
        $this->assertSame('1200.00', (string) $revision->positions[1]->media_gross);
        $this->assertSame('500.00', (string) $revision->positions[2]->media_gross);
    }

    /**
     * @return array<string, mixed>
     */
    private function seedMixedContext(): array
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        OaTkpWizardCapability::fakeHttpMutationAllowedForTests(true);
        config(['dispo.oa_tkp_wizard_capability' => true]);

        $this->seed(InitialCatalogMatCoreSeeder::class);
        $user = User::factory()->role(Role::Sales)->create();

        $radioMedium = AdvertisingMedium::query()->where('code', 'spot_classic')->firstOrFail();
        $radioInventory = Inventory::factory()->create(['name' => 'Identity Radio', 'code' => 'IDRADIO']);
        InventoryMediumRule::factory()->create([
            'inventory_id' => $radioInventory->id,
            'advertising_medium_id' => $radioMedium->id,
        ]);
        $radioList = PriceList::factory()->create([
            'inventory_id' => $radioInventory->id,
            'status' => PriceListStatus::Active,
            'year' => PriceListCalendar::currentYear(),
            'version' => 'ID-RADIO',
            'valid_from' => now()->toDateString(),
        ]);
        foreach (range(0, 23) as $hour) {
            foreach (['mo_fr', 'sa', 'so'] as $group) {
                PriceListItem::factory()->create([
                    'price_list_id' => $radioList->id,
                    'hour' => $hour,
                    'day_group' => $group,
                    'second_price' => '1.0000',
                ]);
            }
        }

        $oaMedium = AdvertisingMedium::query()->where('code', 'pre_stream')->firstOrFail();
        $oaInventory = Inventory::query()->where('code', 'inv_more_kombi_online_audio')->firstOrFail();
        $oaList = $this->createActiveOaPriceList(
            PriceListCalendar::currentYear(),
            1,
            (int) $oaMedium->id,
            (int) $oaInventory->id,
            '12.0000',
            '8.0000',
        );
        $platform = OaPlatform::query()->create([
            'code' => 'identity_plat',
            'name' => 'Identity Platform',
            'is_active' => true,
            'sort' => 1,
            'is_adserver_relevant' => false,
        ]);
        OaTargetingDefinition::query()->create([
            'code' => 'identity_tgt',
            'name' => 'Identity Targeting',
            'category' => OaTargetingCategory::Technisch,
            'tkp_surcharge' => '2.0000',
            'revision_number' => 1,
            'is_active' => true,
        ]);

        $method = $this->ensureSocialCalculationMethod();
        $socialMedium = $this->createSocialMedium($method);
        $socialInventory = Inventory::factory()->create(['name' => 'Identity Social', 'code' => 'IDSOC']);
        InventoryMediumRule::factory()->create([
            'inventory_id' => $socialInventory->id,
            'advertising_medium_id' => $socialMedium->id,
            'booking_code' => 'US',
        ]);
        $serviceType = SocialServiceType::factory()->create([
            'code' => 'identity_post',
            'name' => 'Identity Post',
            'advertising_medium_id' => $socialMedium->id,
            'unit' => SocialServiceUnit::Piece,
            'is_active' => true,
        ]);
        $socialPrice = SocialPriceList::factory()->create([
            'inventory_id' => $socialInventory->id,
            'advertising_medium_id' => $socialMedium->id,
            'social_service_type_id' => $serviceType->id,
            'year' => PriceListCalendar::currentYear(),
            'status' => PriceListStatus::Active,
            'unit' => SocialServiceUnit::Piece,
            'unit_price' => '250.00',
            'revision_number' => 1,
            'version' => '1',
            'name' => 'Identity Socialpreis',
        ]);

        return [
            'user' => $user,
            'radio_medium' => $radioMedium,
            'radio_inventory' => $radioInventory,
            'radio_list' => $radioList,
            'oa_medium' => $oaMedium,
            'oa_inventory' => $oaInventory,
            'oa_list' => $oaList,
            'platform' => $platform,
            'social' => [
                'medium' => $socialMedium,
                'inventory' => $socialInventory,
                'serviceType' => $serviceType,
                'priceList' => $socialPrice,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $ctx
     * @param  list<string>  $order
     * @return list<array<string, mixed>>
     */
    private function orderedPositions(array $ctx, array $order, bool $wizardLikeIds): array
    {
        $map = [
            'radio' => $this->radioPosition($ctx, '2027-03-01', '2027-03-14', spots: 10),
            'oa' => $this->oaPositionPayload($ctx, '2027-03-08', '2027-03-21'),
            'social' => $this->socialPositionPayload($ctx, '2027-03-20', '2027-03-28'),
        ];
        $positions = [];
        foreach ($order as $index => $kind) {
            $position = $map[$kind];
            if ($wizardLikeIds && $kind === 'radio' && $index === 0) {
                unset($position['id']);
            }
            $positions[] = $position;
        }

        return $positions;
    }

    /**
     * @param  array<string, mixed>  $ctx
     * @return array<string, mixed>
     */
    private function radioPosition(array $ctx, string $start, string $end, int $spots): array
    {
        return [
            'id' => null,
            'client_key' => (string) str()->uuid(),
            'inventory_id' => (int) $ctx['radio_inventory']->id,
            'advertising_medium_id' => (int) $ctx['radio_medium']->id,
            'spot_method' => 'average',
            'calculation_method_key' => 'average',
            'length_seconds' => 30,
            'total_spot_count' => $spots,
            'position_discount_percent' => '0',
            'ae_percent' => '0',
            'plan_rows' => [['hour' => 8, 'day_group' => 'mo_fr']],
            'dynamic_field_values' => [
                'period_open' => false,
                'position_flight_period' => ['start' => $start, 'end' => $end],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $ctx
     * @return array<string, mixed>
     */
    private function oaPositionPayload(array $ctx, string $start, string $end): array
    {
        return [
            'id' => null,
            'client_key' => (string) str()->uuid(),
            'inventory_id' => (int) $ctx['oa_inventory']->id,
            'advertising_medium_id' => (int) $ctx['oa_medium']->id,
            'calculation_method_key' => 'tkp',
            'price_year' => PriceListCalendar::currentYear(),
            'expected_oa_tkp_price_list_id' => (int) $ctx['oa_list']->id,
            'impressions' => 100_000,
            'basis_tkp' => '12.0000',
            'oa_platform_allocations' => [
                ['oa_platform_id' => (int) $ctx['platform']->id, 'impressions' => 100_000],
            ],
            'oa_targeting_selections' => [],
            'position_discount_percent' => '0',
            'ae_percent' => '0',
            'dynamic_field_values' => [
                'period_open' => false,
                'position_flight_period' => ['start' => $start, 'end' => $end],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $ctx
     * @return array<string, mixed>
     */
    private function socialPositionPayload(array $ctx, string $start, string $end): array
    {
        $position = $this->socialPosition($ctx['social']);
        $position['id'] = null;
        $position['social_booster']['amount'] = '0';
        $position['production_lines'] = [];
        $position['social_lines'][0]['quantity'] = '2';
        $position['dynamic_field_values'] = [
            'period_open' => false,
            'position_flight_period' => ['start' => $start, 'end' => $end],
        ];

        return $position;
    }

    /**
     * @param  array<string, mixed>  $position
     */
    private function expectedGross(array $position): string
    {
        return match ($position['calculation_method_key'] ?? $position['spot_method'] ?? '') {
            'average' => ((int) $position['total_spot_count'] === 4) ? '120.00' : '300.00',
            'tkp' => '1200.00',
            'social_media' => '500.00',
            default => '0.00',
        };
    }

    /**
     * @param  list<array<string, mixed>>  $positions
     * @return array<string, mixed>
     */
    private function payload(array $positions): array
    {
        return $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'customer_name' => 'Identity Mix',
            'order_discount_percent' => '0',
            'ae_enabled' => false,
            'positions' => $positions,
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $expected
     * @param  array<string, mixed>  $ctx
     */
    private function assertPersistedIdentity(Calculation $calculation, array $expected, array $ctx): void
    {
        $this->assertCount(count($expected), $calculation->positions);
        foreach ($expected as $index => $position) {
            $stored = $calculation->positions[$index];
            $this->assertSame((int) $position['advertising_medium_id'], (int) $stored->advertising_medium_id);
            $this->assertSame((int) $position['inventory_id'], (int) $stored->inventory_id);
            $this->assertSame($this->expectedGross($position), (string) $stored->media_gross);
            $this->assertNotNull($stored->client_key);
            $this->assertNotNull($stored->effective_configuration_snapshot_id);
            $this->assertSame($index, (int) $stored->sort);
            if (($position['calculation_method_key'] ?? '') === 'tkp') {
                $this->assertSame((int) $ctx['oa_list']->id, (int) $stored->oa_tkp_price_list_id);
            }
            if (($position['spot_method'] ?? '') === 'average') {
                $this->assertSame((int) $ctx['radio_list']->id, (int) $stored->price_list_id);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function httpUpdatePayload(Calculation $calculation): array
    {
        $payload = app(CalculationWriter::class)->payloadFromCalculation($calculation->fresh());
        $payload['lock_version'] = $calculation->lock_version;
        foreach ($payload['positions'] as $index => $position) {
            unset(
                $payload['positions'][$index]['engine_profile_key'],
                $payload['positions'][$index]['calculation_method_name'],
                $payload['positions'][$index]['algorithm_version'],
                $payload['positions'][$index]['list_tkp_snapshot'],
                $payload['positions'][$index]['minimum_tkp_snapshot'],
                $payload['positions'][$index]['final_tkp'],
                $payload['positions'][$index]['targeting_surcharge_total'],
                $payload['positions'][$index]['below_minimum_tkp'],
                $payload['positions'][$index]['price_list_id'],
                $payload['positions'][$index]['price_list_version'],
                $payload['positions'][$index]['length_seconds'],
                $payload['positions'][$index]['total_spot_count'],
                $payload['positions'][$index]['plan_rows'],
                $payload['positions'][$index]['time_ranges'],
                $payload['positions'][$index]['planner_entries'],
            );
            if (($payload['positions'][$index]['spot_method'] ?? null) === 'average'
                || ($payload['positions'][$index]['calculation_method_key'] ?? null) === 'average'
            ) {
                $payload['positions'][$index]['length_seconds'] = 30;
                $payload['positions'][$index]['total_spot_count'] = (int) ($position['total_spot_count'] ?? 10);
                $payload['positions'][$index]['plan_rows'] = $position['plan_rows'] ?? [['hour' => 8, 'day_group' => 'mo_fr']];
            }
        }
        $payload['positions'] = $this->withPositionSchemaFingerprints($calculation, $payload['positions']);

        return $payload;
    }

    private function createActiveOaPriceList(
        int $year,
        int $revision,
        int $mediumId,
        int $inventoryId,
        string $listTkp,
        string $minimumTkp,
    ): OaTkpPriceList {
        $list = OaTkpPriceList::query()->create([
            'year' => $year,
            'name' => "Identity OA {$year}.{$revision}",
            'version' => "{$year}.{$revision}",
            'revision_number' => $revision,
            'lock_version' => 1,
            'status' => PriceListStatus::Active,
            'published_at' => now(),
        ]);
        OaTkpPriceListItem::query()->create([
            'oa_tkp_price_list_id' => $list->id,
            'advertising_medium_id' => $mediumId,
            'inventory_id' => $inventoryId,
            'list_tkp' => $listTkp,
            'minimum_tkp' => $minimumTkp,
        ]);

        return $list;
    }
}
