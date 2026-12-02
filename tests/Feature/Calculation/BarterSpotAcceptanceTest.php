<?php

namespace Tests\Feature\Calculation;

use App\Enums\CalculationKind;
use App\Enums\Role;
use App\Models\Calculation;
use App\Models\CalculationPosition;
use App\Models\DispoOrderPosition;
use App\Models\User;
use App\Services\DispoOrder\DispoOrderWriter;
use App\Support\Calculation\EngineProfileRegistry;
use App\Support\PriceList\PriceListCalendar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBarterSpotCatalog;
use Tests\TestCase;

/**
 * WP-P2-05 / BAR-01…07 (BAR-04 = Variante A): Gegengeschäft über reguläre Spot-Average/Calendar-Pfade.
 * Keine Auto-Null-Euro-Fakturierung; Kennzeichen B steuert keinen Rechnungsbetrag.
 */
class BarterSpotAcceptanceTest extends TestCase
{
    use CreatesBarterSpotCatalog;
    use RefreshDatabase;

    public function test_average_preview_save_reload_dispo_keeps_booking_code_b(): void
    {
        $catalog = $this->createBarterSpotCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $payload = $this->barterPayload([
            $this->barterAveragePosition($catalog['inventory'], $catalog['barter'], 10),
        ]);

        // 10 × 1,00 × 30 × 1,00 = 300,00
        $preview = $this->actingAs($user)->postJson(route('calculations.preview'), $payload);
        $preview->assertOk();
        $this->assertSame('300.00', $preview->json('totals.media_gross'));
        $this->assertSame('300.00', $preview->json('totals.nn_invest'));

        $this->actingAs($user)->post(route('calculations.store'), $payload)->assertRedirect();
        $calculation = Calculation::query()->firstOrFail()->load('positions');
        $position = $calculation->positions->firstOrFail();

        $this->assertSame('300.00', (string) $calculation->media_gross);
        $this->assertSame(CalculationKind::SpotClassic, $position->kind);
        $this->assertSame(EngineProfileRegistry::PROFILE_SPOT_CLASSIC, $position->engine_profile_key);
        $this->assertSame('average', $position->calculation_method_key);
        $this->assertSame(30, $position->length_seconds);
        $this->assertSame('Gegengeschäft (B)', $position->booking_code);
        $this->assertSame($catalog['barter']->id, (int) $position->advertising_medium_id);

        $this->actingAs($user)->get(route('calculations.edit', $calculation))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('calculation.positions.0.length_seconds', 30)
                ->where('calculation.positions.0.advertising_medium_id', $catalog['barter']->id));

        $result = app(DispoOrderWriter::class)->createFromCalculation(
            $calculation,
            [$position->id],
            $user,
        );
        $dispo = $result->order->positions()->first();
        $this->assertInstanceOf(DispoOrderPosition::class, $dispo);
        $this->assertSame('300.00', (string) $dispo->media_gross);
        $this->assertSame('Gegengeschäft (B)', $dispo->booking_code);
        $this->assertSame(CalculationKind::SpotClassic, $dispo->kind);
        $this->assertSame('average', $dispo->calculation_method_key);
    }

    public function test_calendar_preview_save_and_dispo_keeps_booking_code_b(): void
    {
        $catalog = $this->createBarterSpotCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $year = PriceListCalendar::currentYear();
        $payload = $this->barterPayload([
            $this->barterCalendarPosition($catalog['inventory'], $catalog['barter'], [
                ['date' => sprintf('%04d-09-14', $year), 'hour' => 8, 'spot_count' => 10],
            ]),
        ]);

        $preview = $this->actingAs($user)->postJson(route('calculations.preview'), $payload);
        $preview->assertOk();
        $this->assertSame('300.00', $preview->json('totals.media_gross'));

        $this->actingAs($user)->post(route('calculations.store'), $payload)->assertRedirect();
        $calculation = Calculation::query()->firstOrFail()->load('positions');
        $position = $calculation->positions->firstOrFail();
        $this->assertSame('calendar', $position->calculation_method_key);
        $this->assertSame('Gegengeschäft (B)', $position->booking_code);

        $result = app(DispoOrderWriter::class)->createFromCalculation(
            $calculation,
            [$position->id],
            $user,
        );
        $dispo = $result->order->positions()->firstOrFail();
        $this->assertSame('calendar', $dispo->calculation_method_key);
        $this->assertSame('Gegengeschäft (B)', $dispo->booking_code);
        $this->assertSame('300.00', (string) $dispo->media_gross);
    }

    public function test_regular_discount_and_ae_apply_without_auto_zero_invoice(): void
    {
        $catalog = $this->createBarterSpotCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $payload = $this->barterPayload([
            $this->barterAveragePosition($catalog['inventory'], $catalog['barter'], 10, [
                'position_discount_percent' => '10',
                'ae_percent' => '15',
            ]),
        ], ['order_discount_percent' => '5', 'ae_enabled' => true]);

        // 300,00 → −10 % = 270,00 → −5 % = 256,50 → AE 15 % = 38,48 → N/N 218,03
        $preview = $this->actingAs($user)->postJson(route('calculations.preview'), $payload);
        $preview->assertOk();
        $this->assertSame('300.00', $preview->json('totals.media_gross'));
        $this->assertSame('256.50', $preview->json('totals.positions.0.after_order_discount'));
        $this->assertSame('38.48', $preview->json('totals.positions.0.ae_amount'));
        $this->assertSame('218.03', $preview->json('totals.positions.0.nn_invest'));
        $this->assertSame('218.03', $preview->json('totals.nn_invest'));
        $this->assertNotSame('0.00', $preview->json('totals.nn_invest'));
    }

    public function test_special_approval_limits_remain_effective_for_barter(): void
    {
        $catalog = $this->createBarterSpotCatalog();
        $user = User::factory()->role(Role::Sales)->create([
            'discount_limit_percent' => '10',
        ]);
        $payload = $this->barterPayload([
            $this->barterAveragePosition($catalog['inventory'], $catalog['barter'], 10, [
                'position_discount_percent' => '15',
            ]),
        ]);

        $preview = $this->actingAs($user)->postJson(route('calculations.preview'), $payload);
        $preview->assertOk();
        $this->assertTrue((bool) $preview->json('totals.requires_special_approval'));
        $codes = collect($preview->json('totals.special_approval_reasons'))->pluck('code')->all();
        $this->assertContains('position_discount_exceeds_personal_limit', $codes);
    }

    public function test_barter_positions_are_filterable_and_summable_separately(): void
    {
        $catalog = $this->createBarterSpotCatalog();
        $user = User::factory()->role(Role::Sales)->create();

        $this->actingAs($user)->post(route('calculations.store'), $this->barterPayload([
            $this->barterAveragePosition($catalog['inventory'], $catalog['barter'], 10),
        ]))->assertRedirect();

        $this->actingAs($user)->post(route('calculations.store'), $this->barterPayload([
            $this->barterAveragePosition($catalog['inventory'], $catalog['classic'], 10),
        ], ['title' => 'Klassischer Spot']))->assertRedirect();

        $barterSum = (float) CalculationPosition::query()
            ->where('advertising_medium_id', $catalog['barter']->id)
            ->where('booking_code', 'Gegengeschäft (B)')
            ->sum('media_gross');
        $classicSum = (float) CalculationPosition::query()
            ->where('advertising_medium_id', $catalog['classic']->id)
            ->sum('media_gross');

        $this->assertEqualsWithDelta(300.0, $barterSum, 0.001);
        $this->assertEqualsWithDelta(300.0, $classicSum, 0.001);
        $this->assertSame(
            1,
            CalculationPosition::query()->where('booking_code', 'Gegengeschäft (B)')->count(),
        );
    }

    public function test_no_automatic_100_percent_discount_or_ae_disable(): void
    {
        $catalog = $this->createBarterSpotCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $payload = $this->barterPayload([
            $this->barterAveragePosition($catalog['inventory'], $catalog['barter'], 10),
        ]);

        $preview = $this->actingAs($user)->postJson(route('calculations.preview'), $payload);
        $preview->assertOk();
        $this->assertSame('300.00', $preview->json('totals.media_gross'));
        $this->assertSame('300.00', $preview->json('totals.nn_invest'));
        $this->assertTrue((bool) $catalog['barter']->fresh()->is_discountable);
        $this->assertTrue((bool) $catalog['barter']->fresh()->is_ae_eligible);
        $this->assertTrue((bool) $catalog['rule']->fresh()->is_discountable);
        $this->assertTrue((bool) $catalog['rule']->fresh()->is_ae_eligible);
    }
}
