<?php

namespace Tests\Feature\Overview;

use App\Enums\CalculationKind;
use App\Enums\ConfigurationSnapshotSource;
use App\Enums\DispoOrderApprovalKind;
use App\Enums\DispoOrderStatus;
use App\Enums\FieldSetVersionStatus;
use App\Enums\Role;
use App\Enums\SpotCalculationMethod;
use App\Models\AdvertisingMedium;
use App\Models\Calculation;
use App\Models\CalculationPosition;
use App\Models\ConfigurationSnapshot;
use App\Models\DispoOrder;
use App\Models\DispoOrderPosition;
use App\Models\FieldSet;
use App\Models\FieldSetVersion;
use App\Models\Inventory;
use App\Models\User;
use App\Support\Barter\GegengeschaeftContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * BAR-07: Gegengeschäft-Filter und Positions-Summen in Calc-/Dispo-Übersichten.
 */
class Bar07TradeTypeOverviewTest extends TestCase
{
    use RefreshDatabase;

    private Inventory $inventory;

    private AdvertisingMedium $medium;

    protected function setUp(): void
    {
        parent::setUp();

        $this->inventory = Inventory::factory()->create([
            'name' => 'BAR-07 Sender',
            'code' => 'B07',
        ]);
        $this->medium = AdvertisingMedium::factory()->create([
            'name' => 'BAR-07 Medium',
            'code' => 'bar07_probe_'.uniqid(),
        ]);
    }

    public function test_calculations_index_filters_barter_regular_and_mixed_without_double_counting(): void
    {
        $user = User::factory()->role(Role::Sales)->create();

        $barterOnly = $this->makeCalculation('Barter only', [
            $this->barterPosition('100.00', '90.00', '80.00'),
        ]);
        $regularOnly = $this->makeCalculation('Regular only', [
            $this->regularPosition('200.00', '180.00', '160.00'),
        ]);
        $mixed = $this->makeCalculation('Mixed calc', [
            $this->barterPosition('50.00', '40.00', '30.00'),
            $this->regularPosition('70.00', '60.00', '50.00'),
        ]);

        $all = $this->actingAs($user)->get(route('calculations.index'));
        $all->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('calculations/index')
            ->where('filters.trade_type', 'all')
            ->where('filtered_totals.media_gross', '420.00')
            ->where('filtered_totals.media_net', '370.00')
            ->where('filtered_totals.nn_invest', '320.00')
            ->where('filtered_totals.positions_count', 4)
            ->where('filtered_totals.value_kind', 'werbewert')
            ->where('barter_totals.media_gross', '150.00')
            ->where('barter_totals.media_net', '130.00')
            ->where('barter_totals.nn_invest', '110.00')
            ->where('barter_totals.positions_count', 2)
            ->has('calculations', 3)
            ->where('pagination.total', 3));

        $barter = $this->actingAs($user)->get(route('calculations.index', [
            'trade_type' => 'barter',
        ]));
        $barter->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('calculations/index')
            ->where('filters.trade_type', 'barter')
            ->has('calculations', 2)
            ->where('calculations', fn ($rows) => collect($rows)->pluck('id')->sort()->values()->all()
                === collect([$barterOnly->id, $mixed->id])->sort()->values()->all())
            // Gemischt: nur B-Positionen in der Gegengeschäftssumme.
            ->where('filtered_totals.media_gross', '150.00')
            ->where('filtered_totals.nn_invest', '110.00')
            ->where('filtered_totals.positions_count', 2)
            ->where('barter_totals.media_gross', '150.00'));

        $regular = $this->actingAs($user)->get(route('calculations.index', [
            'trade_type' => 'regular',
        ]));
        $regular->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('calculations/index')
            ->where('filters.trade_type', 'regular')
            ->has('calculations', 1)
            ->where('calculations.0.id', $regularOnly->id)
            ->where('filtered_totals.media_gross', '200.00')
            ->where('filtered_totals.nn_invest', '160.00')
            ->where('barter_totals.media_gross', '0.00')
            ->where('barter_totals.positions_count', 0));
    }

    public function test_calculations_index_combines_search_with_trade_type_and_paginates_totals_across_pages(): void
    {
        $user = User::factory()->role(Role::Sales)->create();

        for ($i = 1; $i <= 51; $i++) {
            $this->makeCalculation(sprintf('Barter page %02d', $i), [
                $this->barterPosition('10.00', '10.00', '10.00'),
            ]);
        }
        $this->makeCalculation('Needle barter', [
            $this->barterPosition('25.00', '25.00', '25.00'),
        ]);
        $this->makeCalculation('Needle regular', [
            $this->regularPosition('99.00', '99.00', '99.00'),
        ]);

        $page1 = $this->actingAs($user)->get(route('calculations.index', [
            'trade_type' => 'barter',
        ]));
        $page1->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('pagination.current_page', 1)
            ->where('pagination.per_page', 50)
            ->where('pagination.total', 52)
            ->has('calculations', 50)
            // Summe über alle Treffer, nicht nur Seite 1 (51×10 + 25).
            ->where('filtered_totals.media_gross', '535.00')
            ->where('filtered_totals.positions_count', 52));

        $page2 = $this->actingAs($user)->get(route('calculations.index', [
            'trade_type' => 'barter',
            'page' => 2,
        ]));
        $page2->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('pagination.current_page', 2)
            ->has('calculations', 2)
            ->where('filtered_totals.media_gross', '535.00'));

        $combined = $this->actingAs($user)->get(route('calculations.index', [
            'trade_type' => 'barter',
            'q' => 'Needle',
        ]));
        $combined->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('calculations', 1)
            ->where('calculations.0.campaign', 'Needle barter')
            ->where('filtered_totals.media_gross', '25.00')
            ->where('barter_totals.media_gross', '25.00'));
    }

    public function test_dispo_orders_index_filters_and_sums_barter_positions_only(): void
    {
        $user = User::factory()->role(Role::Sales)->create();

        $barterOrder = $this->makeDispoOrder($user, 'Barter DA', [
            $this->barterDispoPosition('100.00', '90.00', '80.00'),
        ]);
        $regularOrder = $this->makeDispoOrder($user, 'Regular DA', [
            $this->regularDispoPosition('200.00', '180.00', '160.00'),
        ]);
        $mixedOrder = $this->makeDispoOrder($user, 'Mixed DA', [
            $this->barterDispoPosition('40.00', '30.00', '20.00'),
            $this->regularDispoPosition('60.00', '50.00', '40.00'),
        ]);

        $this->actingAs($user)->get(route('dispo-orders.index', [
            'trade_type' => 'barter',
        ]))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('dispo-orders/index')
            ->has('orders', 2)
            ->where('orders', fn ($rows) => collect($rows)->pluck('id')->sort()->values()->all()
                === collect([$barterOrder->id, $mixedOrder->id])->sort()->values()->all())
            ->where('filtered_totals.media_gross', '140.00')
            ->where('filtered_totals.media_net', '120.00')
            ->where('filtered_totals.nn_invest', '100.00')
            ->where('filtered_totals.positions_count', 2)
            ->where('filtered_totals.value_kind', 'werbewert'));

        $this->actingAs($user)->get(route('dispo-orders.index', [
            'trade_type' => 'regular',
        ]))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('orders', 1)
            ->where('orders.0.id', $regularOrder->id)
            ->where('filtered_totals.media_gross', '200.00')
            ->where('barter_totals.media_gross', '0.00'));
    }

    public function test_roles_without_access_remain_forbidden(): void
    {
        $pm = User::factory()->role(Role::ProductManagement)->create([
            'can_view_dispo_orders' => false,
        ]);

        $this->actingAs($pm)->get(route('calculations.index'))->assertForbidden();
        $this->actingAs($pm)->get(route('dispo-orders.index'))->assertForbidden();

        $pm->forceFill(['can_view_dispo_orders' => true])->save();
        $this->actingAs($pm)->get(route('calculations.index'))->assertForbidden();
        $this->actingAs($pm)->get(route('dispo-orders.index'))->assertOk();
    }

    public function test_invalid_trade_type_falls_back_to_all(): void
    {
        $user = User::factory()->role(Role::Sales)->create();
        $this->makeCalculation('Any', [
            $this->regularPosition('10.00', '10.00', '10.00'),
        ]);

        $this->actingAs($user)->get(route('calculations.index', [
            'trade_type' => 'not-a-filter',
        ]))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('filters.trade_type', GegengeschaeftContract::FILTER_ALL)
            ->has('calculations', 1));
    }

    public function test_dispo_orders_index_keeps_existing_status_visibility_without_extra_exclusions(): void
    {
        $user = User::factory()->role(Role::Sales)->create();

        $draft = $this->makeDispoOrder($user, 'Draft B', [
            $this->barterDispoPosition('10.00', '10.00', '10.00'),
        ], DispoOrderStatus::Draft);
        $rejected = $this->makeDispoOrder($user, 'Rejected B', [
            $this->barterDispoPosition('20.00', '20.00', '20.00'),
        ], DispoOrderStatus::ApprovalRejected);
        $cancelled = $this->makeDispoOrder($user, 'Cancelled B', [
            $this->barterDispoPosition('30.00', '30.00', '30.00'),
        ], DispoOrderStatus::Cancelled);
        $disposed = $this->makeDispoOrder($user, 'Disposed B', [
            $this->barterDispoPosition('40.00', '40.00', '40.00'),
        ], DispoOrderStatus::Disposed);

        $this->actingAs($user)->get(route('dispo-orders.index', [
            'trade_type' => 'barter',
        ]))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('orders', 4)
            ->where('orders', fn ($rows) => collect($rows)->pluck('id')->sort()->values()->all()
                === collect([$draft->id, $rejected->id, $cancelled->id, $disposed->id])->sort()->values()->all())
            // Bestehender Sichtbarkeitsvertrag: keine zusätzlichen Status-Ausschlüsse.
            ->where('filtered_totals.media_gross', '100.00')
            ->where('filtered_totals.nn_invest', '100.00')
            ->where('filtered_totals.positions_count', 4)
            ->where('filtered_totals.value_kind', 'werbewert')
            ->where('barter_totals.media_gross', '100.00'));
    }

    /**
     * @param  list<array<string, mixed>>  $positions
     */
    private function makeCalculation(string $campaign, array $positions): Calculation
    {
        $calculation = Calculation::factory()->create([
            'campaign' => $campaign,
            'media_gross' => '0.00',
            'nn_invest' => '0.00',
        ]);

        foreach ($positions as $index => $position) {
            CalculationPosition::query()->create([
                ...$position,
                'calculation_id' => $calculation->id,
                'sort' => $index,
                'inventory_id' => $this->inventory->id,
                'inventory_name' => $this->inventory->name,
                'advertising_medium_id' => $this->medium->id,
                'advertising_medium_name' => $this->medium->name,
                'kind' => CalculationKind::SpotClassic,
                'spot_method' => SpotCalculationMethod::Average,
                'length_seconds' => 30,
                'total_spot_count' => 1,
                'needs_spot_redistribution' => false,
                'surcharge_percent' => '0',
                'position_discount_percent' => '0',
                'ae_percent' => '0',
                'is_discountable' => true,
                'is_ae_eligible' => true,
            ]);
        }

        return $calculation->fresh();
    }

    /**
     * @param  list<array<string, mixed>>  $positions
     */
    private function makeDispoOrder(
        User $user,
        string $campaign,
        array $positions,
        DispoOrderStatus $status = DispoOrderStatus::Draft,
    ): DispoOrder {
        $snapshotId = $this->minimalSnapshotId();
        $calculation = Calculation::factory()->create([
            'advisor_id' => $user->id,
            'campaign' => $campaign,
            'configuration_snapshot_id' => $snapshotId,
        ]);

        $order = DispoOrder::query()->create([
            'calculation_id' => $calculation->id,
            'configuration_snapshot_id' => $snapshotId,
            'number' => 'DA-2026-'.str_pad((string) fake()->unique()->numberBetween(1, 99999), 5, '0', STR_PAD_LEFT).'-01',
            'number_year' => 2026,
            'number_org_seq' => fake()->unique()->numberBetween(1, 99999),
            'number_calc_seq' => 1,
            'status' => $status,
            'created_by_id' => $user->id,
            'source_calculation_number' => $calculation->number,
            'customer_name' => 'BAR-07 Kunde',
            'campaign' => $campaign,
            'approval_kind' => DispoOrderApprovalKind::Regular,
            'requires_special_approval' => false,
            'media_gross' => '0.00',
            'position_discount_total' => '0.00',
            'order_discount_total' => '0.00',
            'ae_total' => '0.00',
            'nn_invest' => '0.00',
            'order_discount_percent' => '0',
            'ae_enabled' => false,
            'lock_version' => 1,
        ]);

        foreach ($positions as $index => $position) {
            DispoOrderPosition::query()->create([
                ...$position,
                'dispo_order_id' => $order->id,
                'sort' => $index,
                'inventory_id' => $this->inventory->id,
                'inventory_name' => $this->inventory->name,
                'advertising_medium_id' => $this->medium->id,
                'advertising_medium_name' => $this->medium->name,
                'kind' => CalculationKind::SpotClassic,
                'spot_method' => SpotCalculationMethod::Average,
                'length_seconds' => 30,
                'total_spot_count' => 1,
                'position_discount_percent' => '0',
                'ae_percent' => '0',
                'is_discountable' => true,
                'is_ae_eligible' => true,
                'surcharge_percent' => '0',
            ]);
        }

        return $order->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    private function barterPosition(string $gross, string $net, string $nn): array
    {
        return [
            'booking_code' => GegengeschaeftContract::BOOKING_CODE,
            'media_gross' => $gross,
            'position_discount_amount' => $this->discountFromGrossNet($gross, $net),
            'order_discount_amount' => '0.00',
            'ae_amount' => '0.00',
            'nn_invest' => $nn,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function regularPosition(string $gross, string $net, string $nn): array
    {
        return [
            'booking_code' => 'Spots (L)',
            'media_gross' => $gross,
            'position_discount_amount' => $this->discountFromGrossNet($gross, $net),
            'order_discount_amount' => '0.00',
            'ae_amount' => '0.00',
            'nn_invest' => $nn,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function barterDispoPosition(string $gross, string $net, string $nn): array
    {
        return $this->barterPosition($gross, $net, $nn);
    }

    /**
     * @return array<string, mixed>
     */
    private function regularDispoPosition(string $gross, string $net, string $nn): array
    {
        return $this->regularPosition($gross, $net, $nn);
    }

    private function discountFromGrossNet(string $gross, string $net): string
    {
        return number_format((float) $gross - (float) $net, 2, '.', '');
    }

    private function minimalSnapshotId(): int
    {
        $fieldSet = FieldSet::query()->orderBy('id')->firstOrFail();
        $version = FieldSetVersion::query()
            ->where('field_set_id', $fieldSet->id)
            ->where('status', FieldSetVersionStatus::Active)
            ->orderBy('id')
            ->first()
            ?? FieldSetVersion::query()->where('field_set_id', $fieldSet->id)->orderBy('id')->firstOrFail();

        return (int) ConfigurationSnapshot::query()->create([
            'field_set_id' => $fieldSet->id,
            'field_set_version_id' => $version->id,
            'source' => ConfigurationSnapshotSource::SeedActive,
            'format_version' => ConfigurationSnapshot::FORMAT_VERSION_LEGACY,
            'created_at' => now(),
        ])->id;
    }
}
