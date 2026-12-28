<?php

namespace Tests\Unit\Calculation;

use App\Enums\SpotLengthIndexScheduleStatus;
use App\Models\Inventory;
use App\Models\SpotLengthIndexBand;
use App\Services\Calculation\SpotLengthIndex;
use App\Services\Calculation\SpotLengthIndexResolver;
use App\Services\SpotLengthIndex\SpotLengthIndexScheduleValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesSpotLengthIndexSchedules;
use Tests\TestCase;

class SpotLengthIndexResolverTest extends TestCase
{
    use CreatesSpotLengthIndexSchedules;
    use RefreshDatabase;

    public function test_operational_2026_bands_match_historical_staffel(): void
    {
        $this->assertSame('110.0000', SpotLengthIndex::forSeconds(1, SpotLengthIndex::operational2026Bands()));
        $this->assertSame('110.0000', SpotLengthIndex::forSeconds(15, SpotLengthIndex::operational2026Bands()));
        $this->assertSame('105.0000', SpotLengthIndex::forSeconds(16, SpotLengthIndex::operational2026Bands()));
        $this->assertSame('105.0000', SpotLengthIndex::forSeconds(24, SpotLengthIndex::operational2026Bands()));
        $this->assertSame('100.0000', SpotLengthIndex::forSeconds(25, SpotLengthIndex::operational2026Bands()));
        $this->assertSame('100.0000', SpotLengthIndex::forSeconds(34, SpotLengthIndex::operational2026Bands()));
        $this->assertSame('95.0000', SpotLengthIndex::forSeconds(35, SpotLengthIndex::operational2026Bands()));
        $this->assertSame('95.0000', SpotLengthIndex::forSeconds(100, SpotLengthIndex::operational2026Bands()));
        $this->assertSame('95.0000', SpotLengthIndex::forSeconds(180, SpotLengthIndex::operational2026Bands()));
    }

    public function test_resolver_prefers_individual_then_standard_of_same_year(): void
    {
        $inventory = Inventory::factory()->create(['name' => 'Radio Hamburg']);
        $this->createSpotLengthIndexSchedule(2027, $this->synthetic2027Bands());
        $individual = $this->createSpotLengthIndexSchedule(2027, $this->individualSenderBands(), $inventory->id);

        $resolver = new SpotLengthIndexResolver;
        $resolved = $resolver->resolveActive(2027, $inventory->id, $inventory->name);

        $this->assertSame($individual->id, $resolved->scheduleId);
        $this->assertSame('130.0000', $resolved->indexForSeconds(20));
        $this->assertSame('80.5000', $resolved->indexForSeconds(21));
    }

    public function test_resolver_falls_back_to_standard_of_same_year_only(): void
    {
        $inventory = Inventory::factory()->create(['name' => 'Radio Hamburg']);
        $standard = $this->createSpotLengthIndexSchedule(2027, $this->synthetic2027Bands());

        $resolved = (new SpotLengthIndexResolver)->resolveActive(2027, $inventory->id, $inventory->name);

        $this->assertSame($standard->id, $resolved->scheduleId);
        $this->assertSame('115.5000', $resolved->indexForSeconds(20));
        $this->assertNotSame('105.0000', $resolved->indexForSeconds(20));
    }

    public function test_missing_year_staffel_fails_closed_without_2026_or_index_100(): void
    {
        $inventory = Inventory::factory()->create(['name' => 'Radio Hamburg']);

        $this->expectException(ValidationException::class);
        (new SpotLengthIndexResolver)->resolveActive(2028, $inventory->id, $inventory->name);
    }

    public function test_draft_staffel_is_not_used(): void
    {
        $inventory = Inventory::factory()->create(['name' => 'Radio Hamburg']);
        $this->createSpotLengthIndexSchedule(
            2027,
            $this->synthetic2027Bands(),
            status: SpotLengthIndexScheduleStatus::Draft,
        );

        $this->expectException(ValidationException::class);
        (new SpotLengthIndexResolver)->resolveActive(2027, $inventory->id, $inventory->name);
    }

    public function test_archived_staffel_remains_resolvable_by_pin(): void
    {
        $schedule = $this->createSpotLengthIndexSchedule(
            2027,
            $this->synthetic2027Bands(),
            status: SpotLengthIndexScheduleStatus::Archived,
        );

        $resolved = (new SpotLengthIndexResolver)->resolvePinned($schedule->id);
        $this->assertSame('108.2500', $resolved->indexForSeconds(30));
    }

    public function test_validator_rejects_gaps_overlaps_and_missing_open_end(): void
    {
        $validator = new SpotLengthIndexScheduleValidator;

        try {
            $validator->normalize([
                ['min_seconds' => 1, 'max_seconds' => 10, 'index_value' => '110'],
                ['min_seconds' => 12, 'max_seconds' => null, 'index_value' => '100'],
            ], true);
            $this->fail('Lücke muss abgelehnt werden.');
        } catch (ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }

        try {
            $validator->normalize([
                ['min_seconds' => 1, 'max_seconds' => 15, 'index_value' => '110'],
                ['min_seconds' => 15, 'max_seconds' => null, 'index_value' => '100'],
            ], true);
            $this->fail('Überlappung muss abgelehnt werden.');
        } catch (ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }

        try {
            $validator->normalize([
                ['min_seconds' => 1, 'max_seconds' => 15, 'index_value' => '110'],
                ['min_seconds' => 16, 'max_seconds' => 40, 'index_value' => '100'],
            ], true);
            $this->fail('Fehlender unbegrenzter Endbereich muss abgelehnt werden.');
        } catch (ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }

        try {
            $validator->normalize([
                ['min_seconds' => 1, 'max_seconds' => null, 'index_value' => '0'],
            ], true);
            $this->fail('Ungültiger Index muss abgelehnt werden.');
        } catch (ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }
    }

    public function test_migration_seeds_only_active_2026_standard(): void
    {
        $this->assertDatabaseHas('spot_length_index_schedules', [
            'price_year' => 2026,
            'scope' => 'standard',
            'status' => 'active',
            'version_number' => 1,
        ]);
        $this->assertDatabaseMissing('spot_length_index_schedules', [
            'price_year' => 2027,
            'status' => 'active',
        ]);
        $this->assertSame(4, SpotLengthIndexBand::query()->count());
    }
}
