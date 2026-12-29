<?php

namespace Tests\Concerns;

use App\Enums\SpotLengthIndexScheduleStatus;
use App\Enums\SpotLengthIndexScope;
use App\Models\SpotLengthIndexBand;
use App\Models\SpotLengthIndexSchedule;
use App\Models\User;

trait CreatesSpotLengthIndexSchedules
{
    /**
     * @param  list<array{min_seconds: int, max_seconds: int|null, index_value: string}>  $bands
     */
    protected function createSpotLengthIndexSchedule(
        int $year,
        array $bands,
        ?int $inventoryId = null,
        SpotLengthIndexScheduleStatus $status = SpotLengthIndexScheduleStatus::Active,
        int $version = 1,
        ?User $actor = null,
    ): SpotLengthIndexSchedule {
        $scope = $inventoryId === null ? SpotLengthIndexScope::Standard : SpotLengthIndexScope::Inventory;
        $scopeKey = SpotLengthIndexSchedule::scopeKeyFor($inventoryId);

        $schedule = SpotLengthIndexSchedule::query()->create([
            'price_year' => $year,
            'scope' => $scope,
            'inventory_id' => $inventoryId,
            'scope_key' => $scopeKey,
            'version_number' => $version,
            'status' => $status,
            'lock_version' => 1,
            'active_scope_key' => $status === SpotLengthIndexScheduleStatus::Active
                ? SpotLengthIndexSchedule::activeScopeKey($year, $inventoryId)
                : null,
            'created_by_user_id' => $actor?->id,
            'activated_by_user_id' => $status === SpotLengthIndexScheduleStatus::Active ? $actor?->id : null,
            'activated_at' => $status === SpotLengthIndexScheduleStatus::Active ? now() : null,
            'notes' => 'Isolierte Teststaffel',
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

        return $schedule->fresh(['bands']) ?? $schedule;
    }

    /**
     * @return list<array{min_seconds: int, max_seconds: int|null, index_value: string}>
     */
    protected function synthetic2027Bands(): array
    {
        return [
            ['min_seconds' => 1, 'max_seconds' => 10, 'index_value' => '120.0000'],
            ['min_seconds' => 11, 'max_seconds' => 20, 'index_value' => '115.5000'],
            ['min_seconds' => 21, 'max_seconds' => 40, 'index_value' => '108.2500'],
            ['min_seconds' => 41, 'max_seconds' => null, 'index_value' => '90.0000'],
        ];
    }

    /**
     * @return list<array{min_seconds: int, max_seconds: int|null, index_value: string}>
     */
    protected function individualSenderBands(): array
    {
        return [
            ['min_seconds' => 1, 'max_seconds' => 20, 'index_value' => '130.0000'],
            ['min_seconds' => 21, 'max_seconds' => null, 'index_value' => '80.5000'],
        ];
    }
}
