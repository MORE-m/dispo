<?php

namespace App\Support\E2E;

use App\Enums\SpotLengthIndexScheduleStatus;
use App\Enums\SpotLengthIndexScope;
use App\Models\SpotLengthIndexBand;
use App\Models\SpotLengthIndexSchedule;
use App\Services\Calculation\SpotLengthIndex;

/**
 * Isolierte E2E-Staffeln. Keine operativen Folgejahreswerte.
 */
final class E2ESpotLengthIndexFixture
{
    public static function ensureStandard(int $year): void
    {
        E2EIsolatedEnvironmentGuard::assertSafeForE2ESeeding();

        $existing = SpotLengthIndexSchedule::query()
            ->where('price_year', $year)
            ->where('scope_key', SpotLengthIndexSchedule::scopeKeyFor(null))
            ->where('status', SpotLengthIndexScheduleStatus::Active)
            ->first();

        if ($existing !== null) {
            return;
        }

        $bands = $year === 2026
            ? SpotLengthIndex::operational2026Bands()
            : [
                ['min_seconds' => 1, 'max_seconds' => 10, 'index_value' => '120.0000'],
                ['min_seconds' => 11, 'max_seconds' => 20, 'index_value' => '115.5000'],
                ['min_seconds' => 21, 'max_seconds' => 40, 'index_value' => '108.2500'],
                ['min_seconds' => 41, 'max_seconds' => null, 'index_value' => '90.0000'],
            ];

        $schedule = SpotLengthIndexSchedule::query()->create([
            'price_year' => $year,
            'scope' => SpotLengthIndexScope::Standard,
            'inventory_id' => null,
            'scope_key' => SpotLengthIndexSchedule::scopeKeyFor(null),
            'version_number' => 1,
            'status' => SpotLengthIndexScheduleStatus::Active,
            'lock_version' => 1,
            'active_scope_key' => SpotLengthIndexSchedule::activeScopeKey($year, null),
            'activated_at' => now(),
            'notes' => $year === 2026 ? 'E2E: operative Staffel 2026' : 'E2E: isolierte Teststaffel '.$year,
        ]);

        foreach ($bands as $sort => $band) {
            SpotLengthIndexBand::query()->create([
                'spot_length_index_schedule_id' => $schedule->id,
                'min_seconds' => $band['min_seconds'],
                'max_seconds' => $band['max_seconds'],
                'index_value' => $band['index_value'],
                'sort' => $sort,
            ]);
        }
    }
}
