<?php

namespace Tests\Feature\Calculation;

use App\Enums\Role;
use App\Models\Calculation;
use App\Models\DispoOrderPosition;
use App\Models\User;
use App\Services\Calculation\CalculationWriter;
use App\Services\DispoOrder\DispoOrderWriter;
use App\Services\DynamicField\CalculationDynamicFieldWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesProductionPriceLists;
use Tests\Concerns\CreatesTrailerAverageCatalog;
use Tests\TestCase;

/**
 * PO-PRE-UAT-UX-03: Produktion in der Live-Kalkulation, Festpreis mit Produktion,
 * Zeitraum-Ausnahme ohne versteckte Flugdaten.
 */
class PoPreUatUx03Test extends TestCase
{
    use CreatesProductionPriceLists;
    use CreatesTrailerAverageCatalog;
    use RefreshDatabase;

    private function sales(): User
    {
        return User::factory()->role(Role::Sales)->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function line(string $key, string $quantity, ?string $label = null): array
    {
        $line = [
            'client_key' => $key,
            'production_type' => 'spot_production',
            'quantity' => $quantity,
        ];
        if ($label !== null) {
            $line['label'] = $label;
        }

        return $line;
    }

    public function test_preview_exposes_media_and_production_separately_without_double_counting(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $this->createActiveProductionPriceList($catalog['a'], '150.00');
        $user = $this->sales();
        $payload = $this->trailerPayload([
            $this->spotPosition($catalog['a'], $catalog['spot'], 10, [
                $this->line('11111111-1111-4111-8111-111111111111', '2', 'Spotproduktion A'),
                $this->line('11111111-1111-4111-8111-111111111112', '1', 'Spotproduktion Variante'),
            ]),
        ]);

        $preview = $this->actingAs($user)->postJson(route('calculations.preview'), $payload);
        $preview->assertOk();

        $this->assertSame('600.00', $preview->json('totals.media_gross'));
        $this->assertSame('450.00', $preview->json('totals.positions.0.production_gross'));
        $this->assertSame('450.00', $preview->json('totals.positions.0.production_nn_invest'));
        $this->assertSame('600.00', $preview->json('totals.positions.0.media_nn_invest'));
        $this->assertSame('1050.00', $preview->json('totals.positions.0.nn_invest'));
        $this->assertSame('1050.00', $preview->json('totals.nn_invest'));
        $this->assertSame('Spotproduktion A', $preview->json('totals.positions.0.production_lines.0.label'));
        $this->assertSame('2.0000', $preview->json('totals.positions.0.production_lines.0.quantity'));
        $this->assertSame('300.00', $preview->json('totals.positions.0.production_lines.0.nn_invest'));
        $this->assertCount(2, $preview->json('totals.positions.0.production_lines'));
    }

    public function test_fixed_price_keeps_media_nn_and_adds_production_separately(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $this->createActiveProductionPriceList($catalog['a'], '600.00');
        $user = $this->sales();
        $payload = $this->trailerPayload([
            $this->spotPosition($catalog['a'], $catalog['spot'], 10, [
                $this->line('22222222-2222-4222-8222-222222222222', '1', 'Spotproduktion'),
            ], [
                'pricing_settlement_mode' => 'fixed_price',
                'fixed_price_nn' => '5000.00',
            ]),
        ]);

        $preview = $this->actingAs($user)->postJson(route('calculations.preview'), $payload);
        $preview->assertOk();
        $this->assertSame('600.00', $preview->json('totals.positions.0.media_gross'));
        $this->assertSame('5000.00', $preview->json('totals.positions.0.fixed_price_nn'));
        $this->assertSame('5000.00', $preview->json('totals.positions.0.media_nn_invest'));
        $this->assertSame('600.00', $preview->json('totals.positions.0.production_nn_invest'));
        $this->assertSame('5600.00', $preview->json('totals.positions.0.nn_invest'));
        $this->assertSame('5600.00', $preview->json('totals.nn_invest'));

        $this->actingAs($user)->post(route('calculations.store'), $payload)->assertRedirect();
        $calculation = Calculation::query()->firstOrFail()->load('positions.productionLines');
        $this->assertSame('5000.00', (string) $calculation->positions[0]->fixed_price_nn);
        $this->assertSame('600.00', (string) $calculation->positions[0]->production_nn_invest);
        $this->assertSame('5600.00', (string) $calculation->nn_invest);

        $reload = $this->actingAs($user)->postJson(route('calculations.preview'), array_merge(
            app(CalculationWriter::class)->payloadFromCalculation($calculation),
            ['calculation_id' => $calculation->id],
        ));
        $reload->assertOk();
        $this->assertSame('5600.00', $reload->json('totals.nn_invest'));
        $this->assertSame('5000.00', $reload->json('totals.positions.0.media_nn_invest'));

        $order = app(DispoOrderWriter::class)->createFromCalculation(
            $calculation,
            $calculation->positions->pluck('id')->all(),
            $user,
        )->order->fresh(['positions', 'productionLines']);

        $carrier = $order->positions->first();
        $production = $order->productionLines->first();
        $this->assertSame('5000.00', (string) $carrier->nn_invest);
        $this->assertSame(DispoOrderPosition::LINE_ROLE_PRODUCTION, $production->line_role);
        $this->assertSame('600.00', (string) $production->nn_invest);
        $this->assertSame('5600.00', (string) $order->nn_invest);
    }

    public function test_fixed_price_without_production_stays_media_only(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $user = $this->sales();
        $payload = $this->trailerPayload([
            $this->spotPosition($catalog['a'], $catalog['spot'], 10, null, [
                'pricing_settlement_mode' => 'fixed_price',
                'fixed_price_nn' => '5000.00',
            ]),
        ]);

        $preview = $this->actingAs($user)->postJson(route('calculations.preview'), $payload);
        $preview->assertOk();
        $this->assertSame('5000.00', $preview->json('totals.nn_invest'));
        $this->assertSame('0.00', $preview->json('totals.positions.0.production_nn_invest'));
        $this->assertSame('5000.00', $preview->json('totals.positions.0.media_nn_invest'));
    }

    public function test_discountable_and_ae_eligible_production_uses_order_conditions(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $this->createActiveProductionPriceList($catalog['a'], '200.00', discountable: true, aeEligible: true);
        $user = $this->sales();
        $payload = $this->trailerPayload(
            [
                $this->spotPosition($catalog['a'], $catalog['spot'], 10, [
                    $this->line('33333333-3333-4333-8333-333333333333', '1'),
                ]),
            ],
            [
                'ae_enabled' => true,
                'order_discounts' => [['type' => 'quantity', 'percent' => '10']],
            ],
        );

        $preview = $this->actingAs($user)->postJson(route('calculations.preview'), $payload);
        $preview->assertOk();
        $this->assertTrue($preview->json('totals.positions.0.production_lines.0.is_discountable'));
        $this->assertTrue($preview->json('totals.positions.0.production_lines.0.is_ae_eligible'));
        $this->assertSame('200.00', $preview->json('totals.positions.0.production_gross'));
        $this->assertNotSame('200.00', $preview->json('totals.positions.0.production_nn_invest'));
    }

    public function test_non_discountable_production_ignores_order_discount_and_ae(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $this->createActiveProductionPriceList($catalog['a'], '200.00');
        $user = $this->sales();
        $preview = $this->actingAs($user)->postJson(route('calculations.preview'), $this->trailerPayload(
            [
                $this->spotPosition($catalog['a'], $catalog['spot'], 10, [
                    $this->line('33333333-3333-4333-8333-333333333334', '1'),
                ]),
            ],
            [
                'ae_enabled' => true,
                'order_discounts' => [['type' => 'quantity', 'percent' => '10']],
            ],
        ));
        $preview->assertOk();
        $this->assertFalse($preview->json('totals.positions.0.production_lines.0.is_discountable'));
        $this->assertFalse($preview->json('totals.positions.0.production_lines.0.is_ae_eligible'));
        $this->assertSame('200.00', $preview->json('totals.positions.0.production_nn_invest'));
    }

    public function test_period_unknown_exception_ignores_hidden_flight_dates_and_incomplete_ranges(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $user = $this->sales();
        $payload = $this->trailerPayload([
            $this->spotPosition($catalog['a'], $catalog['spot'], 10, null, [
                'period_unknown_exception' => true,
                'period_unknown_reason' => 'Kunde liefert Flight nach',
                'dynamic_field_values' => [
                    'period_open' => false,
                    'position_flight_period' => [
                        'start' => '2027-03-01',
                        'end' => null,
                    ],
                ],
            ]),
        ]);

        $this->actingAs($user)->post(route('calculations.store'), $payload)->assertRedirect();
        $calculation = Calculation::query()->firstOrFail()->load('positions');
        $position = $calculation->positions[0];
        $this->assertTrue((bool) $position->period_unknown_exception);
        $this->assertSame('Kunde liefert Flight nach', $position->period_unknown_reason);

        $calculation = $calculation->fresh(['positions', 'configurationSnapshot']);
        $values = app(CalculationDynamicFieldWriter::class)->positionValuesForPayload(
            $calculation->positions[0],
            $calculation->configurationSnapshot,
        );
        $this->assertTrue((bool) ($values['period_open'] ?? false));
        $flight = $values['position_flight_period'] ?? null;
        $this->assertTrue($flight === null || $flight === [] || (($flight['start'] ?? null) === null && ($flight['end'] ?? null) === null));

        $reopen = $this->actingAs($user)->get(route('calculations.edit', $calculation));
        $reopen->assertOk();
        $reopen->assertInertia(fn ($page) => $page
            ->where('calculation.positions.0.period_unknown_exception', true)
            ->where('calculation.positions.0.period_unknown_reason', 'Kunde liefert Flight nach'));
    }

    public function test_incomplete_flight_without_exception_still_fails_validation(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $user = $this->sales();
        $payload = $this->trailerPayload([
            $this->spotPosition($catalog['a'], $catalog['spot'], 10, null, [
                'period_unknown_exception' => false,
                'dynamic_field_values' => [
                    'period_open' => true,
                    'position_flight_period' => [
                        'start' => '2027-03-01',
                        'end' => null,
                    ],
                ],
            ]),
        ]);

        $this->actingAs($user)->post(route('calculations.store'), $payload)
            ->assertSessionHasErrors('positions.0.dynamic_field_values.position_flight_period');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @param  list<array<string, mixed>>|null  $lines
     * @return array<string, mixed>
     */
    private function spotPosition($inventory, $spot, int $spots, ?array $lines = null, array $overrides = []): array
    {
        $position = array_merge([
            'inventory_id' => $inventory->id,
            'advertising_medium_id' => $spot->id,
            'spot_method' => 'average',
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

        if ($lines !== null) {
            $position['production_lines'] = $lines;
        }

        return $position;
    }
}
