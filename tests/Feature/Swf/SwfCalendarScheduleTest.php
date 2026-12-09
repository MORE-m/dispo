<?php

namespace Tests\Feature\Swf;

use App\Enums\DayGroup;
use App\Enums\Role;
use App\Models\PriceListItem;
use App\Models\SwfSchedule;
use App\Models\User;
use App\Support\PriceList\PriceListCalendar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesTrailerAverageCatalog;
use Tests\TestCase;

/**
 * SWF-01 Option A: Calendar plant Datum + Zeitschiene + Anzahl mit Ø-Sekundenpreis.
 *
 * Referenz Trailer: Mo 08–10, Preise 2/4 EUR → Ø3, Länge 20, +30 %, Anzahl 10 → 780,00 EUR.
 */
class SwfCalendarScheduleTest extends TestCase
{
    use CreatesTrailerAverageCatalog;
    use RefreshDatabase;

    #[Test]
    public function trailer_calendar_schedule_reference_yields_780(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $year = PriceListCalendar::currentYear();

        // Ungleiche Stundenpreise: 08=2,00 · 09=4,00 → Ø 3,00
        PriceListItem::query()
            ->where('price_list_id', $catalog['listA']->id)
            ->where('day_group', DayGroup::MoFr)
            ->where('hour', 8)
            ->update(['second_price' => '2.0000']);
        PriceListItem::query()
            ->where('price_list_id', $catalog['listA']->id)
            ->where('day_group', DayGroup::MoFr)
            ->where('hour', 9)
            ->update(['second_price' => '4.0000']);

        $schedule = SwfSchedule::factory()->create([
            'advertising_medium_id' => $catalog['trailer']->id,
            'name' => 'Trailer 08-10',
            'start_hour' => 8,
            'end_hour_exclusive' => 10,
            'day_group' => DayGroup::MoFr,
        ]);

        // Erster Montag im Preisjahr (mo_fr).
        $monday = (new \DateTimeImmutable(sprintf('%04d-01-01', $year)))
            ->modify('monday this week');
        if ((int) $monday->format('Y') < $year) {
            $monday = $monday->modify('+1 week');
        }
        while ((int) $monday->format('Y') === $year && (int) $monday->format('N') !== 1) {
            $monday = $monday->modify('+1 day');
        }
        if ((int) $monday->format('Y') !== $year) {
            $monday = (new \DateTimeImmutable(sprintf('%04d-01-07', $year)))->modify('monday this week');
        }
        $date = $monday->format('Y-m-d');

        $payload = $this->trailerPayload([[
            'inventory_id' => $catalog['a']->id,
            'advertising_medium_id' => $catalog['trailer']->id,
            'spot_method' => 'calendar',
            'calculation_method_key' => 'calendar',
            'length_seconds' => 20,
            'position_discount_percent' => '0',
            'ae_percent' => '0',
            'planner_entries' => [[
                'date' => $date,
                'swf_schedule_id' => $schedule->id,
                'spot_count' => 10,
            ]],
        ]]);

        $preview = $this->actingAs($user)
            ->postJson(route('calculations.preview'), $payload)
            ->assertOk();

        $this->assertSame('780.00', $preview->json('totals.media_gross'));
        $this->assertSame('3.0000', $preview->json('totals.positions.0.average_second_price'));
        $this->assertSame(10, $preview->json('totals.positions.0.spot_count'));
    }

    #[Test]
    public function calendar_schedule_fail_closed_when_hour_price_missing(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $year = PriceListCalendar::currentYear();

        PriceListItem::query()
            ->where('price_list_id', $catalog['listA']->id)
            ->where('day_group', DayGroup::MoFr)
            ->where('hour', 9)
            ->delete();

        $schedule = SwfSchedule::factory()->create([
            'advertising_medium_id' => $catalog['trailer']->id,
            'start_hour' => 8,
            'end_hour_exclusive' => 10,
            'day_group' => DayGroup::MoFr,
        ]);

        $monday = (new \DateTimeImmutable(sprintf('%04d-01-07', $year)))->modify('monday this week');
        $date = $monday->format('Y-m-d');

        $this->actingAs($user)->postJson(route('calculations.preview'), $this->trailerPayload([[
            'inventory_id' => $catalog['a']->id,
            'advertising_medium_id' => $catalog['trailer']->id,
            'spot_method' => 'calendar',
            'calculation_method_key' => 'calendar',
            'length_seconds' => 20,
            'position_discount_percent' => '0',
            'ae_percent' => '0',
            'planner_entries' => [[
                'date' => $date,
                'swf_schedule_id' => $schedule->id,
                'spot_count' => 10,
            ]],
        ]]))->assertStatus(422);
    }

    #[Test]
    public function hour_based_calendar_entries_remain_unchanged(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $year = PriceListCalendar::currentYear();
        $date = sprintf('%04d-09-14', $year);

        $preview = $this->actingAs($user)->postJson(route('calculations.preview'), $this->trailerPayload([[
            'inventory_id' => $catalog['a']->id,
            'advertising_medium_id' => $catalog['trailer']->id,
            'spot_method' => 'calendar',
            'calculation_method_key' => 'calendar',
            'length_seconds' => 20,
            'position_discount_percent' => '0',
            'ae_percent' => '0',
            'planner_entries' => [
                ['date' => $date, 'hour' => 8, 'spot_count' => 5],
                ['date' => $date, 'hour' => 9, 'spot_count' => 5],
            ],
        ]]))->assertOk();

        // 5×2×20×1.3 + 5×2×20×1.3 = 260+260 = 520 (einheitlicher Katalogpreis 2,00)
        $this->assertSame('520.00', $preview->json('totals.media_gross'));
    }
}
