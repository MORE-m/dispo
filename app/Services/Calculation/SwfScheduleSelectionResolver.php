<?php

namespace App\Services\Calculation;

use App\Models\AdvertisingMedium;
use App\Models\CalculationPosition;
use App\Models\Inventory;
use App\Models\SwfSchedule;
use App\Support\Calculation\EngineProfileRegistry;
use Illuminate\Validation\ValidationException;

/**
 * SWF-SCHEDULE-01 / SWF-008: prüft die optionale Auswahl einer festen Zeitschiene je Preiszeitraum
 * und markiert manuelle Abweichungen.
 *
 * Die Zeitschiene ist nur eine Vorlage für Beginn/Ende/Tagesgruppe des Average-Preiszeitraums.
 * Die Berechnung (Ø-Sekundenpreis der Stunden × Länge × Aufschlag × Anzahl) bleibt unverändert;
 * hier werden weder Preise noch Stundenverteilungen oder Anzahlen verändert. Fehlende Preiszellen
 * (nicht buchbare Stunden) sind weiterhin fail-closed (`CatalogResolver::hydrateTimeRanges`).
 */
final class SwfScheduleSelectionResolver
{
    /**
     * @param  list<TimeRangeInput>  $ranges
     * @return list<TimeRangeInput>
     */
    public function annotate(
        array $ranges,
        AdvertisingMedium $medium,
        Inventory $inventory,
        string $engineProfileKey,
        ?CalculationPosition $existing,
        int $positionIndex,
    ): array {
        $annotated = [];

        foreach ($ranges as $rangeIndex => $range) {
            if ($range->swfScheduleId === null) {
                $annotated[] = $range;

                continue;
            }

            $field = "positions.{$positionIndex}.time_ranges.{$rangeIndex}.swf_schedule_id";

            // Spot Classic (und alle Nicht-SWF-Profile) bleiben unverändert: keine Zeitschienen.
            if (! EngineProfileRegistry::usesLengthWithoutIndex($engineProfileKey)) {
                throw ValidationException::withMessages([
                    $field => 'Feste Zeitschienen sind nur für SWF-Positionen (z. B. Trailer, Promo, Pay-Off) verfügbar.',
                ]);
            }

            $schedule = SwfSchedule::query()->find($range->swfScheduleId);
            if ($schedule === null) {
                throw ValidationException::withMessages([
                    $field => 'Die gewählte Zeitschiene existiert nicht.',
                ]);
            }

            if ((int) $schedule->advertising_medium_id !== (int) $medium->id) {
                throw ValidationException::withMessages([
                    $field => 'Die gewählte Zeitschiene gehört zu einem anderen Werbemittel.',
                ]);
            }

            if ($schedule->inventory_id !== null && (int) $schedule->inventory_id !== (int) $inventory->id) {
                throw ValidationException::withMessages([
                    $field => 'Die gewählte Zeitschiene gilt nicht für dieses Inventar.',
                ]);
            }

            // Inaktive Zeitschienen dürfen nicht neu gewählt werden; eine bereits an der Position
            // gespeicherte Auswahl bleibt bei erneutem Speichern gültig (historische Stabilität).
            if (! $schedule->is_active && ! $this->alreadyReferenced($existing, $schedule)) {
                throw ValidationException::withMessages([
                    $field => 'Die gewählte Zeitschiene ist nicht mehr aktiv.',
                ]);
            }

            $deviates = $range->startHour !== $schedule->start_hour
                || $range->endHourExclusive !== $schedule->end_hour_exclusive
                || $range->dayGroup !== $schedule->day_group;

            $annotated[] = new TimeRangeInput(
                startHour: $range->startHour,
                endHourExclusive: $range->endHourExclusive,
                dayGroup: $range->dayGroup,
                spotCount: $range->spotCount,
                hours: $range->hours,
                sort: $range->sort,
                swfScheduleId: (int) $schedule->id,
                swfScheduleName: $schedule->name,
                swfScheduleDeviates: $deviates,
            );
        }

        return $annotated;
    }

    private function alreadyReferenced(?CalculationPosition $existing, SwfSchedule $schedule): bool
    {
        if ($existing === null) {
            return false;
        }

        return $existing->timeRanges()->where('swf_schedule_id', $schedule->id)->exists();
    }
}
