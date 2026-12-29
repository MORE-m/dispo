<?php

namespace Tests\Feature\Calculation;

use App\Models\SpotLengthIndexBand;
use App\Models\SpotLengthIndexSchedule;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PoSpotIndex1MigrationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_migration_seeds_only_2026_and_rollback_is_repeatable(): void
    {
        $this->assertTrue(Schema::hasTable('spot_length_index_schedules'));
        $this->assertSame(1, SpotLengthIndexSchedule::query()->where('price_year', 2026)->where('status', 'active')->count());
        $this->assertSame(0, SpotLengthIndexSchedule::query()->where('price_year', 2027)->count());
        $this->assertSame(4, SpotLengthIndexBand::query()->count());

        $guard = 0;
        while (Schema::hasTable('spot_length_index_schedules') && $guard < 5) {
            Artisan::call('migrate:rollback', ['--step' => 1, '--force' => true]);
            $guard++;
        }
        $this->assertFalse(Schema::hasTable('spot_length_index_schedules'));
        $this->assertFalse(Schema::hasColumn('calculation_positions', 'spot_length_index_schedule_id'));

        Artisan::call('migrate', ['--force' => true]);
        $this->assertTrue(Schema::hasTable('spot_length_index_schedules'));
        $this->assertSame(1, SpotLengthIndexSchedule::query()->where('price_year', 2026)->where('status', 'active')->count());
        $this->assertSame(0, SpotLengthIndexSchedule::query()->where('price_year', 2027)->count());
    }
}
