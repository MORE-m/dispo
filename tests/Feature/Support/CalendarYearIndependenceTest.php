<?php

namespace Tests\Feature\Support;

use App\Enums\Role;
use App\Models\PriceList;
use App\Models\SpotLengthIndexSchedule;
use App\Models\User;
use App\Services\Calculation\CalculationNumberSequencer;
use App\Services\Calculation\SpotLengthIndexResolver;
use App\Services\StandardOffer\StandardOfferNumberSequencer;
use App\Support\PriceList\PriceListCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesSavedCalculation;
use Tests\Concerns\CreatesSpotClassicCatalog;
use Tests\Support\TestClock;
use Tests\TestCase;

/**
 * CI-2027: Die Testuhr entkoppelt die Suite vom realen Kalenderjahr.
 * Das Produkt selbst folgt weiterhin dem tatsächlichen Jahr.
 */
class CalendarYearIndependenceTest extends TestCase
{
    use CreatesSavedCalculation;
    use CreatesSpotClassicCatalog;
    use RefreshDatabase;

    /**
     * @return array<string, array{string, int}>
     */
    public static function clockDates(): array
    {
        return [
            'Jahresende 2026' => ['2026-12-31 12:00:00', 2026],
            'Jahreswechsel Berlin' => ['2027-01-01 00:30:00', 2027],
            'Jahresbeginn 2027' => ['2027-01-02 12:00:00', 2027],
            'Zukunftsjahr 2028' => ['2028-03-15 12:00:00', 2028],
            'Zukunftsjahr 2031' => ['2031-07-01 12:00:00', 2031],
        ];
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function futureDates(): array
    {
        return array_filter(self::clockDates(), static fn (array $case): bool => $case[1] > 2026);
    }

    public function test_suite_runs_on_the_controlled_reference_date(): void
    {
        $this->assertSame(TestClock::referenceDate(), now()->utc()->toDateString());
    }

    #[DataProvider('clockDates')]
    public function test_clock_offset_maps_any_system_date_to_the_reference_date(string $date, int $year): void
    {
        $this->assertStringStartsWith((string) $year, $date);
        $system = CarbonImmutable::parse($date, 'UTC')->getTimestamp();
        $mapped = CarbonImmutable::createFromTimestampUTC($system + TestClock::offsetSeconds($system));

        $this->assertSame(TestClock::referenceDate(), $mapped->toDateString());
        $this->assertSame(CarbonImmutable::createFromTimestampUTC($system)->format('H:i:s'), $mapped->format('H:i:s'));
    }

    #[DataProvider('clockDates')]
    public function test_current_year_and_number_sequences_follow_the_clock(string $date, int $year): void
    {
        $this->travelToBerlin($date);

        $this->assertSame($year, PriceListCalendar::currentYear());
        $this->assertSame($year + 1, PriceListCalendar::nextYear());
        $this->assertSame($year, app(CalculationNumberSequencer::class)->next()[0]);
        $this->assertSame($year, app(StandardOfferNumberSequencer::class)->next()[0]);

        $admin = User::factory()->role(Role::Admin)->create();
        $this->actingAs($admin)
            ->get(route('administration.oa-tkp.price-lists.create'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('currentYear', now()->year));
    }

    #[DataProvider('clockDates')]
    public function test_calculation_works_in_any_year_with_matching_fixtures(string $date, int $year): void
    {
        $this->travelToBerlin($date);
        $catalog = $this->createSpotClassicCatalog();

        $calculation = $this->createSavedCalculation($catalog, [[
            'inventory_id' => $catalog['hamburg']->id,
            'length_seconds' => 20,
            'total_spot_count' => 10,
        ]], null, ['flight_start' => $year.'-03-01', 'flight_end' => $year.'-03-14']);

        $position = $calculation->positions()->firstOrFail();
        $this->assertSame($year, (int) $calculation->number_year);
        $this->assertSame($year, (int) PriceList::query()->findOrFail($position->price_list_id)->year);
        $this->assertSame($year, (int) $position->spot_length_index_year);
        $this->assertSame($year === 2026 ? '210.00' : '231.00', (string) $position->media_gross);
    }

    #[DataProvider('futureDates')]
    public function test_missing_year_schedule_stays_fail_closed(string $date, int $year): void
    {
        $this->travelToBerlin($date);

        try {
            app(SpotLengthIndexResolver::class)->resolveActive($year, 1, 'Radio Hamburg');
            $this->fail('Ohne Jahresstaffel muss die Auflösung scheitern.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString((string) $year, $exception->getMessage());
        }

        $this->assertFalse(SpotLengthIndexSchedule::query()->where('price_year', $year)->exists());
    }

    public function test_e2e_clock_is_not_rendered_outside_isolated_servers(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('TestDate', false);
    }

    public function test_product_code_reads_the_current_year_through_the_application_clock(): void
    {
        $offenders = [];

        foreach (['app', 'routes', 'database/seeders', 'database/factories'] as $directory) {
            foreach (File::allFiles(base_path($directory)) as $file) {
                if (preg_match('/(?<![\w>:$])g?m?date\(\s*[\'"]Y/', $file->getContents()) === 1) {
                    $offenders[] = $file->getRelativePathname();
                }
            }
        }

        $this->assertSame([], $offenders, 'now() statt date() verwenden, damit die Testuhr greift.');
    }

    private function travelToBerlin(string $date): void
    {
        $this->travelTo(CarbonImmutable::parse($date, 'Europe/Berlin')->utc());
    }
}
