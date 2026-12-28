<?php

namespace App\Services\Calculation;

use App\Enums\SpotLengthIndexScheduleStatus;
use App\Enums\SpotLengthIndexScope;
use App\Models\SpotLengthIndexSchedule;
use Illuminate\Validation\ValidationException;

/**
 * PO-SPOT-INDEX-1: zentrale Auflösung. Kein Jahres-Fallback, kein Index 100,
 * keine Entwürfe, keine Schätzung.
 */
final class SpotLengthIndexResolver
{
    public function resolveActive(int $priceYear, int $inventoryId, string $inventoryName, string $field = 'positions'): SpotLengthIndexResolution
    {
        $individual = $this->activeSchedule($priceYear, $inventoryId);
        if ($individual !== null) {
            return SpotLengthIndexResolution::fromSchedule($individual);
        }

        $standard = $this->activeSchedule($priceYear, null);
        if ($standard !== null) {
            return SpotLengthIndexResolution::fromSchedule($standard);
        }

        throw ValidationException::withMessages([
            $field => 'Für '.$inventoryName.' und das Preisjahr '.$priceYear.' ist keine gültige Spotlängenindex-Staffel hinterlegt. Eine neue Spotposition ist erst nach Pflege und Aktivierung einer Standard- oder Inventarstaffel kalkulierbar.',
        ]);
    }

    public function resolvePinned(int $scheduleId): SpotLengthIndexResolution
    {
        $schedule = SpotLengthIndexSchedule::query()->with('bands')->find($scheduleId);
        if ($schedule === null) {
            throw ValidationException::withMessages([
                'positions' => 'Die gespeicherte Spotlängenindex-Staffel ist nicht mehr auflösbar.',
            ]);
        }

        if ($schedule->status === SpotLengthIndexScheduleStatus::Draft) {
            throw ValidationException::withMessages([
                'positions' => 'Eine Entwurfsstaffel darf nicht für die Berechnung verwendet werden.',
            ]);
        }

        return SpotLengthIndexResolution::fromSchedule($schedule);
    }

    public function lockYear(int $priceYear): void
    {
        SpotLengthIndexSchedule::query()
            ->where('price_year', $priceYear)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    /**
     * @param  list<int>  $priceYears
     */
    public function lockYears(array $priceYears): void
    {
        $years = array_values(array_unique($priceYears));
        sort($years);
        foreach ($years as $year) {
            $this->lockYear($year);
        }
    }

    private function activeSchedule(int $priceYear, ?int $inventoryId): ?SpotLengthIndexSchedule
    {
        $query = SpotLengthIndexSchedule::query()
            ->with('bands')
            ->where('price_year', $priceYear)
            ->where('status', SpotLengthIndexScheduleStatus::Active);

        if ($inventoryId === null) {
            $query->where('scope', SpotLengthIndexScope::Standard)->whereNull('inventory_id');
        } else {
            $query->where('scope', SpotLengthIndexScope::Inventory)->where('inventory_id', $inventoryId);
        }

        return $query->first();
    }
}
