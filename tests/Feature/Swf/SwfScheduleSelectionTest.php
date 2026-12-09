<?php

namespace Tests\Feature\Swf;

use App\Enums\DayGroup;
use App\Enums\Role;
use App\Models\Calculation;
use App\Models\CalculationPositionTimeRange;
use App\Models\PriceListItem;
use App\Models\SwfSchedule;
use App\Models\User;
use App\Services\Calculation\CalculationWriter;
use App\Services\DispoOrder\DispoOrderWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesContestAverageCatalog;
use Tests\Concerns\CreatesPromoAverageCatalog;
use Tests\Concerns\CreatesTrailerAverageCatalog;
use Tests\TestCase;

/**
 * SWF-SCHEDULE-01 / SWF-008: feste Zeitschienen als Vorlage für SWF-Average-Preiszeiträume.
 *
 * Verbindlich: die Berechnung ändert sich NICHT. Eine Zeitschiene liefert nur Beginn/Ende/Tagesgruppe;
 * die Anzahl gilt für die ganze Zeitschiene (keine Multiplikation mit der Stundenzahl).
 *
 * Zahlenbeispiele (Ø-Sekundenpreis 2,00 €, 10 Einheiten in der Zeitschiene 08:00–10:00):
 *  - Trailer  (20 s, +30 %): 10 × 2,00 × 20 × 1,30 = 520,00
 *  - Promo    (20 s, +50 %): 10 × 2,00 × 20 × 1,50 = 600,00
 *  - Pay-Off  (25 s, +50 %): 10 × 2,00 × 25 × 1,50 = 750,00
 */
class SwfScheduleSelectionTest extends TestCase
{
    use CreatesContestAverageCatalog;
    use CreatesPromoAverageCatalog;
    use CreatesTrailerAverageCatalog;
    use RefreshDatabase;

    private function sales(): User
    {
        return User::factory()->role(Role::Sales)->create();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function preview(User $user, array $payload): TestResponse
    {
        return $this->actingAs($user)->postJson(route('calculations.preview'), $payload);
    }

    /**
     * @return array<string, mixed>
     */
    private function range(int $start, int $end, int $spots, ?int $scheduleId, string $dayGroup = 'mo_fr'): array
    {
        return array_filter([
            'start_hour' => $start,
            'end_hour_exclusive' => $end,
            'day_group' => $dayGroup,
            'spot_count' => $spots,
            'sort' => 0,
            'swf_schedule_id' => $scheduleId,
        ], static fn ($value): bool => $value !== null);
    }

    #[Test]
    public function trailer_schedule_selection_calculates_exactly_like_manual_range_and_is_stored(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $user = $this->sales();
        $schedule = SwfSchedule::factory()->create([
            'advertising_medium_id' => $catalog['trailer']->id,
            'name' => 'Trailer Morgen',
            'start_hour' => 8,
            'end_hour_exclusive' => 10,
        ]);

        $manual = $this->trailerPayload([
            $this->trailerPosition($catalog['a'], $catalog['trailer'], 10, ['time_ranges' => [$this->range(8, 10, 10, null)]]),
        ]);
        $withSchedule = $this->trailerPayload([
            $this->trailerPosition($catalog['a'], $catalog['trailer'], 10, ['time_ranges' => [$this->range(8, 10, 10, $schedule->id)]]),
        ]);

        $manualPreview = $this->preview($user, $manual)->assertOk();
        $schedulePreview = $this->preview($user, $withSchedule)->assertOk();

        // Anzahl gilt für die GANZE Zeitschiene (2 Stunden): nicht 2 × 520,00.
        $this->assertSame('520.00', $manualPreview->json('totals.media_gross'));
        foreach (['media_gross', 'nn_invest', 'positions.0.media_gross', 'positions.0.average_second_price', 'positions.0.spot_count'] as $key) {
            $this->assertSame($manualPreview->json('totals.'.$key), $schedulePreview->json('totals.'.$key), $key);
        }
        $this->assertSame(100, $schedulePreview->json('totals.positions.0.length_index'));

        $this->actingAs($user)->post(route('calculations.store'), $withSchedule)->assertRedirect();
        $calculation = Calculation::query()->firstOrFail();
        $range = $calculation->positions()->firstOrFail()->timeRanges()->firstOrFail();

        $this->assertSame($schedule->id, $range->swf_schedule_id);
        $this->assertSame('Trailer Morgen', $range->swf_schedule_name);
        $this->assertFalse($range->swf_schedule_deviates);
        $this->assertSame('520.00', (string) $calculation->media_gross);
    }

    #[Test]
    public function promo_uses_its_own_profile_values_with_schedule(): void
    {
        $user = $this->sales();

        $promo = $this->createPromoAverageCatalog();
        $promoSchedule = SwfSchedule::factory()->create(['advertising_medium_id' => $promo['promo']->id]);
        $promoPreview = $this->preview($user, $this->promoPayload([
            $this->promoPosition($promo['a'], $promo['promo'], 10, ['time_ranges' => [$this->range(8, 10, 10, $promoSchedule->id)]]),
        ]))->assertOk();
        $this->assertSame('600.00', $promoPreview->json('totals.media_gross'));
    }

    #[Test]
    public function contest_payoff_keeps_prior_po_values_with_schedule(): void
    {
        $user = $this->sales();
        $contest = $this->createContestAverageCatalog();
        $schedule = SwfSchedule::factory()->create(['advertising_medium_id' => $contest['contest']->id]);

        $preview = $this->preview($user, $this->contestPayload([
            $this->contestPosition($contest['a'], $contest['contest'], 10, ['time_ranges' => [$this->range(8, 10, 10, $schedule->id)]]),
        ]))->assertOk();

        $this->assertSame('750.00', $preview->json('totals.media_gross'));

        $this->actingAs($user)->post(route('calculations.store'), $this->contestPayload([
            $this->contestPosition($contest['a'], $contest['contest'], 10, ['time_ranges' => [$this->range(8, 10, 10, $schedule->id)]]),
        ]))->assertRedirect();
        $this->assertSame('swf_contest', Calculation::query()->firstOrFail()->positions()->firstOrFail()->engine_profile_key);
    }

    #[Test]
    public function manual_deviation_is_possible_marked_and_follows_the_manual_range(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $user = $this->sales();
        PriceListItem::query()
            ->where('price_list_id', $catalog['listA']->id)
            ->where('hour', 9)
            ->where('day_group', DayGroup::MoFr)
            ->update(['second_price' => '4.0000']);
        $schedule = SwfSchedule::factory()->create([
            'advertising_medium_id' => $catalog['trailer']->id,
            'start_hour' => 8,
            'end_hour_exclusive' => 10,
        ]);

        // Zeitschiene 08–10 (Ø 3,00) gewählt, manuell auf 08–09 (2,00) verkürzt → Berechnung folgt der manuellen Eingabe.
        $payload = $this->trailerPayload([
            $this->trailerPosition($catalog['a'], $catalog['trailer'], 10, ['time_ranges' => [$this->range(8, 9, 10, $schedule->id)]]),
        ]);
        $this->assertSame('520.00', $this->preview($user, $payload)->assertOk()->json('totals.media_gross'));

        $this->actingAs($user)->post(route('calculations.store'), $payload)->assertRedirect();
        $range = CalculationPositionTimeRange::query()->firstOrFail();
        $this->assertSame($schedule->id, $range->swf_schedule_id);
        $this->assertTrue($range->swf_schedule_deviates);

        // Abweichende Tagesgruppe wird ebenfalls markiert.
        $this->actingAs($user)->post(route('calculations.store'), $this->trailerPayload([
            $this->trailerPosition($catalog['a'], $catalog['trailer'], 10, ['time_ranges' => [$this->range(8, 10, 10, $schedule->id, 'sa')]]),
        ]))->assertRedirect();
        $this->assertTrue(CalculationPositionTimeRange::query()->latest('id')->firstOrFail()->swf_schedule_deviates);
    }

    #[Test]
    public function time_ranges_without_schedule_stay_unmarked(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $user = $this->sales();

        $this->actingAs($user)->post(route('calculations.store'), $this->trailerPayload([
            $this->trailerPosition($catalog['a'], $catalog['trailer'], 10),
        ]))->assertRedirect();

        $range = CalculationPositionTimeRange::query()->firstOrFail();
        $this->assertNull($range->swf_schedule_id);
        $this->assertNull($range->swf_schedule_name);
        $this->assertFalse($range->swf_schedule_deviates);
    }

    #[Test]
    public function schedule_of_other_medium_or_inventory_or_unknown_is_rejected(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $user = $this->sales();
        // Anderes SWF-Medium (Preseller, kind=null): Zeitschiene gehört nicht zum Trailer.
        $otherMedium = SwfSchedule::factory()->create(['advertising_medium_id' => $catalog['otherSwf']->id]);
        $otherInventory = SwfSchedule::factory()->create([
            'advertising_medium_id' => $catalog['trailer']->id,
            'inventory_id' => $catalog['b']->id,
        ]);

        $field = 'positions.0.time_ranges.0.swf_schedule_id';

        foreach ([$otherMedium->id, $otherInventory->id, 999999] as $id) {
            $response = $this->preview($user, $this->trailerPayload([
                $this->trailerPosition($catalog['a'], $catalog['trailer'], 10, ['time_ranges' => [$this->range(8, 10, 10, $id)]]),
            ]));
            $response->assertStatus(422)->assertJsonValidationErrors($field);
        }

        // Inventar-gebundene Zeitschiene gilt für ihr eigenes Inventar.
        $this->preview($user, $this->trailerPayload([
            $this->trailerPosition($catalog['b'], $catalog['trailer'], 10, ['time_ranges' => [$this->range(8, 10, 10, $otherInventory->id)]]),
        ]))->assertOk();
    }

    #[Test]
    public function spot_classic_positions_cannot_use_schedules_and_stay_unchanged(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $user = $this->sales();
        $schedule = SwfSchedule::factory()->create(['advertising_medium_id' => $catalog['spot']->id]);

        $spotPosition = [
            'inventory_id' => $catalog['a']->id,
            'advertising_medium_id' => $catalog['spot']->id,
            'spot_method' => 'average',
            'length_seconds' => 20,
            'position_discount_percent' => '0',
            'ae_percent' => '0',
            'time_ranges' => [$this->range(8, 9, 10, $schedule->id)],
        ];
        $this->preview($user, $this->trailerPayload([$spotPosition]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('positions.0.time_ranges.0.swf_schedule_id');

        // Ohne Zeitschiene: Spot Classic unverändert (Längenindex 105 → 420,00).
        $spotPosition['time_ranges'] = [$this->range(8, 9, 10, null)];
        $preview = $this->preview($user, $this->trailerPayload([$spotPosition]))->assertOk();
        $this->assertSame('420.00', $preview->json('totals.media_gross'));
        $this->assertSame(105, $preview->json('totals.positions.0.length_index'));
    }

    #[Test]
    public function inactive_schedule_cannot_be_newly_selected_but_saved_reference_survives_resave(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $user = $this->sales();
        $schedule = SwfSchedule::factory()->create(['advertising_medium_id' => $catalog['trailer']->id]);
        $payload = $this->trailerPayload([
            $this->trailerPosition($catalog['a'], $catalog['trailer'], 10, ['time_ranges' => [$this->range(8, 10, 10, $schedule->id)]]),
        ]);
        $this->actingAs($user)->post(route('calculations.store'), $payload)->assertRedirect();
        $calculation = Calculation::query()->firstOrFail();

        $schedule->update(['is_active' => false]);

        // Neue Auswahl der inaktiven Zeitschiene in neuer Kalkulation: abgelehnt.
        $this->preview($user, $payload)->assertStatus(422)->assertJsonValidationErrors('positions.0.time_ranges.0.swf_schedule_id');

        // Erneutes Speichern der bestehenden Kalkulation (Verweis bleibt) ist weiterhin möglich.
        $writerPayload = app(CalculationWriter::class)->payloadFromCalculation(
            $calculation->fresh(['positions.planRows', 'positions.timeRanges', 'positions.discounts', 'orderDiscounts', 'configurationSnapshot', 'fieldValues']),
        );
        $writerPayload['lock_version'] = $calculation->lock_version;
        $this->assertSame($schedule->id, $writerPayload['positions'][0]['time_ranges'][0]['swf_schedule_id']);
        $this->actingAs($user)->put(route('calculations.update', $calculation), $writerPayload)->assertRedirect();

        $this->assertSame($schedule->id, CalculationPositionTimeRange::query()->firstOrFail()->swf_schedule_id);
    }

    #[Test]
    public function non_bookable_hours_stay_protected_even_inside_a_schedule(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $user = $this->sales();
        $schedule = SwfSchedule::factory()->create([
            'advertising_medium_id' => $catalog['trailer']->id,
            'start_hour' => 8,
            'end_hour_exclusive' => 10,
        ]);
        // Stunde 09:00 Mo–Fr ist nicht buchbar (keine Preiszelle) – darf nicht still als 0 € durchgehen.
        PriceListItem::query()
            ->where('price_list_id', $catalog['listA']->id)
            ->where('hour', 9)
            ->where('day_group', DayGroup::MoFr)
            ->delete();

        $this->preview($user, $this->trailerPayload([
            $this->trailerPosition($catalog['a'], $catalog['trailer'], 10, ['time_ranges' => [$this->range(8, 10, 10, $schedule->id)]]),
        ]))->assertStatus(422)->assertJsonValidationErrors('positions');
    }

    #[Test]
    public function schedule_changes_do_not_alter_saved_ranges_and_dispo_snapshot_keeps_the_reference(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $user = $this->sales();
        $schedule = SwfSchedule::factory()->create([
            'advertising_medium_id' => $catalog['trailer']->id,
            'name' => 'Trailer Morgen',
            'start_hour' => 8,
            'end_hour_exclusive' => 10,
        ]);
        $this->actingAs($user)->post(route('calculations.store'), $this->trailerPayload([
            $this->trailerPosition($catalog['a'], $catalog['trailer'], 10, ['time_ranges' => [$this->range(8, 10, 10, $schedule->id)]]),
        ]))->assertRedirect();
        $calculation = Calculation::query()->firstOrFail()->load('positions');

        // Admin ändert die Zeitschiene nachträglich: gespeicherter Zeitraum und Brutto bleiben unverändert.
        $schedule->update(['start_hour' => 12, 'end_hour_exclusive' => 14, 'name' => 'Trailer Mittag']);
        $range = CalculationPositionTimeRange::query()->firstOrFail();
        $this->assertSame(8, $range->start_hour);
        $this->assertSame(10, $range->end_hour_exclusive);
        $this->assertSame('Trailer Morgen', $range->swf_schedule_name);
        $this->assertSame('520.00', (string) $calculation->fresh()->media_gross);

        $result = app(DispoOrderWriter::class)->createFromCalculation($calculation, [$calculation->positions[0]->id], $user);
        $snapshot = $result->order->positions()->firstOrFail()->time_ranges_snapshot[0];
        $this->assertSame($schedule->id, $snapshot['swf_schedule_id']);
        $this->assertSame('Trailer Morgen', $snapshot['swf_schedule_name']);
        $this->assertFalse($snapshot['swf_schedule_deviates']);
        $this->assertSame(8, $snapshot['start_hour']);
    }

    #[Test]
    public function edit_page_delivers_schedules_and_stored_range_marker_to_the_wizard(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $user = $this->sales();
        $schedule = SwfSchedule::factory()->create(['advertising_medium_id' => $catalog['trailer']->id, 'name' => 'Trailer Morgen']);
        SwfSchedule::factory()->inactive()->create(['advertising_medium_id' => $catalog['trailer']->id, 'name' => 'Alt']);
        $this->actingAs($user)->post(route('calculations.store'), $this->trailerPayload([
            $this->trailerPosition($catalog['a'], $catalog['trailer'], 10, ['time_ranges' => [$this->range(8, 10, 10, $schedule->id)]]),
        ]))->assertRedirect();
        $calculation = Calculation::query()->firstOrFail();

        $this->actingAs($user)->get(route('calculations.edit', $calculation))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('swfSchedules', 1)
                ->where('swfSchedules.0.name', 'Trailer Morgen')
                ->where('calculation.positions.0.time_ranges.0.swf_schedule_id', $schedule->id)
                ->where('calculation.positions.0.time_ranges.0.swf_schedule_deviates', false));
    }
}
