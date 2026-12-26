<?php

namespace Tests\Feature\Calculation;

use App\Enums\Role;
use App\Enums\SpecialApprovalReasonCode;
use App\Models\Calculation;
use App\Models\CalculationPositionProductionLine;
use App\Models\User;
use App\Services\DispoOrder\DispoOrderWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesProductionPriceLists;
use Tests\Concerns\CreatesTrailerAverageCatalog;
use Tests\TestCase;

class SpotProductionPro005Test extends TestCase
{
    use CreatesProductionPriceLists;
    use CreatesTrailerAverageCatalog;
    use RefreshDatabase;

    public function test_other_uses_free_price_without_inventing_a_list_price(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $this->createActiveProductionPriceList($catalog['a'], '150.00');
        $user = User::factory()->role(Role::Sales)->create();

        $payload = $this->trailerPayload([
            $this->spotPosition($catalog, [[
                'client_key' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
                'production_type' => 'other',
                'label' => 'Sonstiges',
                'quantity' => '2',
                'unit_price' => '42.50',
            ]]),
        ]);

        $this->actingAs($user)->postJson(route('calculations.preview'), $payload)
            ->assertOk()
            ->assertJsonPath('totals.positions.0.production_lines.0.unit_price', '42.50')
            ->assertJsonPath('totals.positions.0.production_lines.0.list_unit_price', null)
            ->assertJsonPath('totals.positions.0.production_gross', '85.00')
            ->assertJsonPath('totals.requires_special_approval', false);

        $this->actingAs($user)->post(route('calculations.store'), $payload)->assertRedirect();

        $line = CalculationPositionProductionLine::query()->firstOrFail();
        $this->assertSame('other', $line->production_type);
        $this->assertSame('42.50', (string) $line->unit_price);
        $this->assertNull($line->list_unit_price);
        $this->assertNull($line->production_price_list_id);
        $this->assertSame('', (string) $line->production_price_list_version);
    }

    public function test_spot_override_requires_reason_and_special_approval(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $list = $this->createActiveProductionPriceList($catalog['a'], '150.00');
        $user = User::factory()->role(Role::Sales)->create();

        $withoutReason = $this->trailerPayload([
            $this->spotPosition($catalog, [[
                'client_key' => 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb',
                'production_type' => 'spot_production',
                'quantity' => '1',
                'unit_price' => '120.00',
            ]]),
        ]);
        $this->actingAs($user)->postJson(route('calculations.preview'), $withoutReason)->assertStatus(422);

        $payload = $this->trailerPayload([
            $this->spotPosition($catalog, [[
                'client_key' => 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb',
                'production_type' => 'spot_production',
                'quantity' => '1',
                'unit_price' => '120.00',
                'override_reason' => 'Kulanz gegenüber Bestandskunde',
            ]]),
        ]);

        $this->actingAs($user)->postJson(route('calculations.preview'), $payload)
            ->assertOk()
            ->assertJsonPath('totals.positions.0.production_lines.0.unit_price', '120.00')
            ->assertJsonPath('totals.positions.0.production_lines.0.list_unit_price', '150.00')
            ->assertJsonPath('totals.requires_special_approval', true)
            ->assertJsonPath('totals.special_approval_reasons.0.code', SpecialApprovalReasonCode::ProductionPriceOverride->value);

        $this->actingAs($user)->post(route('calculations.store'), $payload)->assertRedirect();

        $calculation = Calculation::query()->firstOrFail();
        $line = CalculationPositionProductionLine::query()->firstOrFail();
        $this->assertSame('120.00', (string) $line->unit_price);
        $this->assertSame('150.00', (string) $line->list_unit_price);
        $this->assertSame('Kulanz gegenüber Bestandskunde', $line->override_reason);
        $this->assertSame($list->id, $line->production_price_list_id);
        $this->assertTrue((bool) $calculation->requires_special_approval);

        $list->update(['unit_price' => '777.00']);
        $line->refresh();
        $this->assertSame('120.00', (string) $line->unit_price);
        $this->assertSame('150.00', (string) $line->list_unit_price);

        $order = app(DispoOrderWriter::class)->createFromCalculation(
            $calculation->fresh(['positions']),
            $calculation->positions()->pluck('id')->all(),
            $user,
        )->order->fresh(['productionLines']);

        $production = $order->productionLines->firstOrFail();
        $this->assertSame('120.00', (string) $production->production_unit_price);
        $this->assertSame('150.00', (string) $production->production_list_unit_price);
        $this->assertSame('Kulanz gegenüber Bestandskunde', $production->production_override_reason);
    }

    public function test_edit_payload_restores_override_reason_and_list_price(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $this->createActiveProductionPriceList($catalog['a'], '150.00');
        $user = User::factory()->role(Role::Sales)->create();

        $payload = $this->trailerPayload([
            $this->spotPosition($catalog, [[
                'client_key' => 'cccccccc-cccc-4ccc-8ccc-cccccccccccc',
                'production_type' => 'spot_production',
                'quantity' => '1',
                'unit_price' => '120.00',
                'override_reason' => 'Kulanz gegenüber Bestandskunde',
            ]]),
        ]);

        $this->actingAs($user)->post(route('calculations.store'), $payload)->assertRedirect();

        $calculation = Calculation::query()->firstOrFail();

        $this->actingAs($user)
            ->get(route('calculations.edit', $calculation))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('calculations/wizard')
                ->where('calculation.positions.0.production_lines.0.unit_price', '120.00')
                ->where('calculation.positions.0.production_lines.0.list_unit_price', '150.00')
                ->where('calculation.positions.0.production_lines.0.override_reason', 'Kulanz gegenüber Bestandskunde')
                ->etc());
    }

    /**
     * @param  array<string, mixed>  $catalog
     * @param  list<array<string, mixed>>  $lines
     * @return array<string, mixed>
     */
    private function spotPosition(array $catalog, array $lines): array
    {
        return [
            'inventory_id' => $catalog['a']->id,
            'advertising_medium_id' => $catalog['spot']->id,
            'spot_method' => 'average',
            'length_seconds' => 30,
            'position_discount_percent' => '0',
            'ae_percent' => '0',
            'time_ranges' => [[
                'start_hour' => 8,
                'end_hour_exclusive' => 9,
                'day_group' => 'mo_fr',
                'spot_count' => 10,
                'sort' => 0,
            ]],
            'production_lines' => $lines,
        ];
    }
}
