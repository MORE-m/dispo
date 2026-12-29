<?php

namespace App\Services\Calculation;

use App\Enums\SpotLengthIndexScope;
use App\Exceptions\SpotLengthIndexConflictException;
use App\Models\CalculationPosition;
use App\Support\Calculation\EngineProfileRegistry;
use Illuminate\Validation\ValidationException;

/**
 * Bindet Preview/Save an eine Staffel: Snapshot, Pin bei Längenänderung,
 * Live-Rebind bei Jahr-/Inventar-/Werbemittelwechsel.
 */
final class SpotLengthIndexBinding
{
    public function __construct(
        private readonly SpotLengthIndexResolver $resolver,
    ) {}

    /**
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $payloadPosition
     * @return array{
     *     length_index: string|null,
     *     component_indexes: array<int, string|null>,
     *     resolution: SpotLengthIndexResolution|null
     * }
     */
    public function bind(
        array $item,
        array $payloadPosition,
        ?CalculationPosition $existing,
        int $index,
    ): array {
        $profile = (string) ($item['freeze']->engineProfileKey ?? '');
        if (EngineProfileRegistry::usesLengthWithoutIndex($profile)) {
            return [
                'length_index' => LengthIndexValue::NO_INDEX,
                'component_indexes' => [],
                'resolution' => null,
            ];
        }

        $existing?->loadMissing(['priceList', 'components']);

        $priceYear = (int) $item['priceList']->year;
        $inventoryId = (int) $item['inventory']->id;
        $inventoryName = (string) $item['inventory']->name;
        $lengthSeconds = (int) $item['length_seconds'];
        $field = "positions.{$index}.length_seconds";

        $liveBind = $this->requiresLiveBind($item, $existing);
        $resolution = null;
        $lengthIndex = null;
        $componentIndexes = [];

        if (! $liveBind && $existing !== null) {
            $resolution = $this->pinnedOrHistorical($existing, $priceYear, $inventoryId, $inventoryName, $field);
            $lengthChanged = $lengthSeconds !== (int) $existing->length_seconds;
            if (! $lengthChanged && $existing->length_index !== null) {
                $lengthIndex = LengthIndexValue::normalize($existing->length_index);
            } elseif ($resolution->historicalWithoutSchedule) {
                throw ValidationException::withMessages([
                    $field => 'Die Spotlänge kann nicht neu indexiert werden, weil keine historische Staffel eindeutig zugeordnet ist. Bitte Preisjahr oder Inventar bewusst neu binden.',
                ]);
            } else {
                $lengthIndex = $resolution->indexForSeconds($lengthSeconds);
            }

            $componentIndexes = $this->componentIndexes($item, $existing, $resolution, $lengthChanged);
        } else {
            $resolution = $this->resolver->resolveActive($priceYear, $inventoryId, $inventoryName, $field);
            $this->assertExpectedSchedule($payloadPosition, $resolution, $index);
            $lengthIndex = $resolution->indexForSeconds($lengthSeconds);
            $componentIndexes = $this->componentIndexes($item, $existing, $resolution, true);
        }

        return [
            'length_index' => $lengthIndex,
            'component_indexes' => $componentIndexes,
            'resolution' => $resolution,
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function requiresLiveBind(array $item, ?CalculationPosition $existing): bool
    {
        if ($existing === null) {
            return true;
        }

        if ((int) $existing->inventory_id !== (int) $item['inventory']->id) {
            return true;
        }

        if ((int) $existing->advertising_medium_id !== (int) $item['medium']->id) {
            return true;
        }

        $existingYear = $existing->priceList?->year;
        if ($existingYear === null && $existing->price_list_id !== null) {
            $existing->loadMissing('priceList');
            $existingYear = $existing->priceList?->year;
        }

        return $existingYear === null || (int) $existingYear !== (int) $item['priceList']->year;
    }

    private function pinnedOrHistorical(
        CalculationPosition $existing,
        int $priceYear,
        int $inventoryId,
        string $inventoryName,
        string $field,
    ): SpotLengthIndexResolution {
        if ($existing->spot_length_index_schedule_id !== null) {
            return $this->resolver->resolvePinned((int) $existing->spot_length_index_schedule_id);
        }

        // Historische Positionen ohne Staffelreferenz: gespeicherten Index belassen,
        // keine nachträgliche Live-Bindung an die aktuelle Jahresstaffel.
        return new SpotLengthIndexResolution(
            scheduleId: null,
            priceYear: $priceYear,
            scope: SpotLengthIndexScope::Standard,
            inventoryId: null,
            versionNumber: 0,
            bands: [],
            historicalWithoutSchedule: true,
        );
    }

    /**
     * @param  array<string, mixed>  $payloadPosition
     */
    private function assertExpectedSchedule(array $payloadPosition, SpotLengthIndexResolution $resolution, int $index): void
    {
        if (! array_key_exists('expected_spot_length_index_schedule_id', $payloadPosition)) {
            return;
        }

        $expected = $payloadPosition['expected_spot_length_index_schedule_id'];
        if ($expected === null || $expected === '') {
            return;
        }

        if ((int) $expected !== (int) $resolution->scheduleId) {
            throw new SpotLengthIndexConflictException(
                'Die Spotlängenindex-Staffel hat sich seit der letzten Vorschau geändert. Bitte neu laden.',
            );
        }
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<int, string|null>
     */
    private function componentIndexes(
        array $item,
        ?CalculationPosition $existing,
        SpotLengthIndexResolution $resolution,
        bool $recompute,
    ): array {
        $components = is_array($item['components'] ?? null) ? $item['components'] : [];
        if ($components === []) {
            return [];
        }

        $existingComponents = $existing?->components?->values() ?? collect();
        $indexes = [];
        foreach ($components as $offset => $component) {
            $seconds = (int) $component['length_seconds'];
            $stored = $existingComponents->get($offset);
            if (! $recompute && $stored !== null && (int) $stored->length_seconds === $seconds && $stored->length_index !== null) {
                $indexes[$offset] = LengthIndexValue::normalize($stored->length_index);

                continue;
            }
            if ($resolution->historicalWithoutSchedule) {
                throw ValidationException::withMessages([
                    'positions' => 'Eine Komponentenlänge kann nicht neu indexiert werden, weil keine historische Staffel eindeutig zugeordnet ist.',
                ]);
            }
            $indexes[$offset] = $resolution->indexForSeconds($seconds);
        }

        return $indexes;
    }
}
