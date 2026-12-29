<?php

namespace App\Services\Calculation;

use App\Enums\SpotLengthIndexScope;
use App\Models\SpotLengthIndexSchedule;

final readonly class SpotLengthIndexResolution
{
    /**
     * @param  list<array{min_seconds: int, max_seconds: int|null, index_value: string}>  $bands
     */
    public function __construct(
        public ?int $scheduleId,
        public int $priceYear,
        public SpotLengthIndexScope $scope,
        public ?int $inventoryId,
        public int $versionNumber,
        public array $bands,
        public bool $historicalWithoutSchedule = false,
    ) {}

    public static function fromSchedule(SpotLengthIndexSchedule $schedule): self
    {
        $schedule->loadMissing('bands');
        $bands = [];
        foreach ($schedule->bands as $band) {
            $bands[] = [
                'min_seconds' => (int) $band->min_seconds,
                'max_seconds' => $band->max_seconds === null ? null : (int) $band->max_seconds,
                'index_value' => LengthIndexValue::normalize($band->index_value ?? '0'),
            ];
        }

        return new self(
            scheduleId: (int) $schedule->id,
            priceYear: (int) $schedule->price_year,
            scope: $schedule->scope,
            inventoryId: $schedule->inventory_id === null ? null : (int) $schedule->inventory_id,
            versionNumber: (int) $schedule->version_number,
            bands: $bands,
        );
    }

    public function indexForSeconds(int $seconds): string
    {
        return SpotLengthIndex::forSeconds($seconds, $this->bands);
    }

    /**
     * @return array<string, mixed>
     */
    public function snapshotMeta(): array
    {
        return [
            'spot_length_index_schedule_id' => $this->scheduleId,
            'spot_length_index_year' => $this->priceYear,
            'spot_length_index_scope' => $this->scope->value,
            'spot_length_index_version' => $this->versionNumber,
            'spot_length_index_inventory_id' => $this->inventoryId,
            'spot_length_index_historical_without_schedule' => $this->historicalWithoutSchedule,
            'spot_length_index_scope_label' => $this->scope->label(),
            'spot_length_index_individual' => $this->scope === SpotLengthIndexScope::Inventory,
        ];
    }
}
