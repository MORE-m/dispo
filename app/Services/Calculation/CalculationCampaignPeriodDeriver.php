<?php

namespace App\Services\Calculation;

use App\Enums\SpotCalculationMethod;
use App\Models\Calculation;
use App\Models\CalculationPosition;
use Illuminate\Support\Collection;

/**
 * FINAL-03: serverseitige Ableitung des Kalkulations-Gesamtzeitraums
 * aus den gespeicherten Positionen. Keine unabhängige Header-Wahrheit.
 *
 * Priorität je Position analog zur Wizard-Anzeige:
 * 1. Einsatzplan / Kalenderdaten
 * 2. Social-Booster-Leistungszeitraum
 * 3. Positions-Flight
 */
final class CalculationCampaignPeriodDeriver
{
    /**
     * @return array{start: string|null, end: string|null, status: 'open'|'partial'|'complete'}
     */
    public function derive(Calculation $calculation): array
    {
        $calculation->loadMissing([
            'positions' => fn ($q) => $q->orderBy('sort')->orderBy('id'),
            'positions.plannerEntries',
            'positions.fieldValues.snapshotFieldDefinition',
            'positions.socialBooster',
        ]);

        return $this->deriveFromPositions($calculation->positions);
    }

    /**
     * @param  Collection<int, CalculationPosition>  $positions
     * @return array{start: string|null, end: string|null, status: 'open'|'partial'|'complete'}
     */
    public function deriveFromPositions(Collection $positions): array
    {
        $starts = [];
        $ends = [];
        $unresolved = 0;

        foreach ($positions as $position) {
            $period = $this->derivePosition($position);
            if ($period === null) {
                $unresolved++;

                continue;
            }
            $starts[] = $period['start'];
            $ends[] = $period['end'];
        }

        $contributing = count($starts);
        $positionCount = $positions->count();

        if ($positionCount === 0 || $contributing === 0) {
            return ['start' => null, 'end' => null, 'status' => 'open'];
        }

        sort($starts);
        sort($ends);

        return [
            'start' => $starts[0],
            'end' => $ends[count($ends) - 1],
            'status' => $unresolved === 0 ? 'complete' : 'partial',
        ];
    }

    /**
     * @return array{start: string, end: string}|null
     */
    private function derivePosition(CalculationPosition $position): ?array
    {
        if ($this->isCalendar($position)) {
            $dates = [];
            foreach ($position->plannerEntries as $entry) {
                if ((int) $entry->spot_count < 1) {
                    continue;
                }
                $date = $this->normalizeDate($entry->date);
                if ($date === null) {
                    return null;
                }
                $dates[] = $date;
            }
            if ($dates === []) {
                return null;
            }
            sort($dates);

            return ['start' => $dates[0], 'end' => $dates[count($dates) - 1]];
        }

        $boosterStart = $this->normalizeDate($position->socialBooster?->starts_on);
        $boosterEnd = $this->normalizeDate($position->socialBooster?->ends_on);
        if ($boosterStart !== null && $boosterEnd !== null && $boosterEnd >= $boosterStart) {
            return ['start' => $boosterStart, 'end' => $boosterEnd];
        }

        $start = null;
        $end = null;
        foreach ($position->fieldValues as $value) {
            if ($value->snapshotFieldDefinition?->key === 'position_flight_period') {
                $start = $this->normalizeDate($value->value_period_start);
                $end = $this->normalizeDate($value->value_period_end);
            }
        }

        if ($start !== null && $end !== null && $end >= $start) {
            return ['start' => $start, 'end' => $end];
        }

        return null;
    }

    private function isCalendar(CalculationPosition $position): bool
    {
        if ($position->calculation_method_key === 'calendar') {
            return true;
        }

        return $position->spot_method === SpotCalculationMethod::Calendar;
    }

    private function normalizeDate(mixed $raw): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if ($raw instanceof \DateTimeInterface) {
            return $raw->format('Y-m-d');
        }

        $string = substr(trim((string) $raw), 0, 10);
        if ($string === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $string)) {
            return null;
        }

        $parts = explode('-', $string);
        if (! checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0])) {
            return null;
        }

        return $string;
    }
}
