<?php

namespace App\Services\DispoOrder;

use App\Enums\DerivedCampaignPeriodStatus;
use App\Enums\SpotCalculationMethod;
use App\Models\DispoOrder;
use App\Models\DispoOrderPosition;
use App\Support\DispoOrder\DerivedCampaignPeriodContract;
use App\Support\DispoOrder\OperationalFlightContract;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Leitet den globalen Kampagnenzeitraum ausschließlich aus Frozen Dispo-Positionen ab.
 *
 * Priorität je Position (REV-03):
 * 1. Konkrete Planerdaten (Calendar / SWF-Calendar-Snapshots)
 * 2. Nachträglich erfasster operativer Positionszeitraum
 * 3. Geschlossener Calc-Origin-Flight (`position_flight_period`)
 *
 * Keine Live-Calc-/Katalog-/Preislisten-Daten. Keine Umdeutung von {@see campaign_period}.
 */
final class DispoOrderCampaignPeriodDeriver
{
    public function deriveAndPersist(DispoOrder $order): DerivedCampaignPeriodResult
    {
        $order->loadMissing([
            'positions' => fn ($q) => $q->orderBy('sort')->orderBy('id'),
            'positions.fieldValues.snapshotFieldDefinition',
        ]);

        $result = $this->deriveFromPositions($order->positions);
        $this->persist($order, $result);

        return $result;
    }

    /**
     * @param  Collection<int, DispoOrderPosition>  $positions
     */
    public function deriveFromPositions(Collection $positions): DerivedCampaignPeriodResult
    {
        $sorted = $positions
            ->sortBy([
                ['sort', 'asc'],
                ['id', 'asc'],
            ])
            ->values();

        $entries = [];
        $contributingStarts = [];
        $contributingEnds = [];

        foreach ($sorted as $position) {
            // PERIOD-01/T24: Produktions-/Zusatzkostenzeilen ohne eigenen Einsatzzeitraum
            // lösen keine Zeitraum-Pflicht aus und tragen nicht zur Gesamtberechnung bei.
            if ($position->isProductionLine()) {
                continue;
            }

            $entry = $this->resolvePosition($position);
            $entries[] = $entry;

            if ($entry['result'] === DerivedCampaignPeriodContract::RESULT_CONTRIBUTING) {
                $contributingStarts[] = (string) $entry['start'];
                $contributingEnds[] = (string) $entry['end'];
            }
        }

        $contributingCount = count($contributingStarts);
        $unresolvedCount = count($entries) - $contributingCount;
        $positionCount = count($entries);

        if ($positionCount === 0 || $contributingCount === 0) {
            $status = DerivedCampaignPeriodStatus::Open;
            $start = null;
            $end = null;
        } elseif ($unresolvedCount === 0) {
            $status = DerivedCampaignPeriodStatus::Complete;
            sort($contributingStarts);
            sort($contributingEnds);
            $start = $contributingStarts[0];
            $end = $contributingEnds[count($contributingEnds) - 1];
        } else {
            $status = DerivedCampaignPeriodStatus::Partial;
            sort($contributingStarts);
            sort($contributingEnds);
            $start = $contributingStarts[0];
            $end = $contributingEnds[count($contributingEnds) - 1];
        }

        return new DerivedCampaignPeriodResult(
            start: $start,
            end: $end,
            status: $status,
            derivedAt: Carbon::now(),
            provenance: [
                'contract_version' => DerivedCampaignPeriodContract::CONTRACT_VERSION,
                'position_count' => $positionCount,
                'contributing_count' => $contributingCount,
                'unresolved_count' => $unresolvedCount,
                'positions' => $entries,
            ],
        );
    }

    public function persist(DispoOrder $order, DerivedCampaignPeriodResult $result): void
    {
        if ($result->status === DerivedCampaignPeriodStatus::Legacy) {
            throw new RuntimeException('Deriver darf Status legacy nicht schreiben.');
        }

        $order->derived_campaign_period_start = $result->start;
        $order->derived_campaign_period_end = $result->end;
        $order->derived_campaign_period_status = $result->status;
        $order->derived_campaign_period_at = $result->derivedAt;
        $order->derived_campaign_period_snapshot = $result->provenance;
        $order->save();
    }

    /**
     * @return array{
     *     dispo_order_position_id: int,
     *     sort: int,
     *     label: string,
     *     spot_method: string,
     *     result: string,
     *     source: string|null,
     *     start: string|null,
     *     end: string|null,
     *     unresolved_reason: string|null
     * }
     */
    private function resolvePosition(DispoOrderPosition $position): array
    {
        $base = [
            'dispo_order_position_id' => (int) $position->id,
            'sort' => (int) $position->sort,
            'label' => $this->positionLabel($position),
            'spot_method' => $position->spot_method->value,
            'result' => DerivedCampaignPeriodContract::RESULT_UNRESOLVED,
            'source' => null,
            'start' => null,
            'end' => null,
            'unresolved_reason' => null,
        ];

        if ($position->spot_method === SpotCalculationMethod::Calendar) {
            $calendar = $this->resolveCalendar($position);
            if ($calendar['result'] === DerivedCampaignPeriodContract::RESULT_CONTRIBUTING) {
                return array_merge($base, $calendar);
            }

            // Keine verwendbaren Planerdaten → Fallback auf operativen/Flight-Zeitraum.
            // Corrupt Snapshot bleibt hart unresolved (kein widersprüchlicher Ersatz).
            if (
                ($calendar['unresolved_reason'] ?? null)
                === DerivedCampaignPeriodContract::REASON_CORRUPT_SNAPSHOT
            ) {
                return array_merge($base, $calendar);
            }
        }

        $operational = $this->resolveOperationalFlight($position);
        if ($operational !== null) {
            return array_merge($base, $operational);
        }

        return array_merge($base, $this->resolveFlightPeriod($position));
    }

    /**
     * Effektiver Positionszeitraum nach demselben Vertrag wie die Kampagnenableitung.
     *
     * @return array{
     *     dispo_order_position_id: int,
     *     sort: int,
     *     label: string,
     *     spot_method: string,
     *     result: string,
     *     source: string|null,
     *     start: string|null,
     *     end: string|null,
     *     unresolved_reason: string|null
     * }
     */
    public function effectivePeriodForPosition(DispoOrderPosition $position): array
    {
        $position->loadMissing(['fieldValues.snapshotFieldDefinition']);

        return $this->resolvePosition($position);
    }

    public function positionHasConcreteEffectivePeriod(DispoOrderPosition $position): bool
    {
        if ($position->isProductionLine()) {
            return false;
        }

        return $this->effectivePeriodForPosition($position)['result']
            === DerivedCampaignPeriodContract::RESULT_CONTRIBUTING;
    }

    public function positionHasBindingPlannerPeriod(DispoOrderPosition $position): bool
    {
        if ($position->spot_method !== SpotCalculationMethod::Calendar) {
            return false;
        }

        $calendar = $this->resolveCalendar($position);

        return $calendar['result'] === DerivedCampaignPeriodContract::RESULT_CONTRIBUTING;
    }

    /**
     * @return array{
     *     result: string,
     *     source: string|null,
     *     start: string|null,
     *     end: string|null,
     *     unresolved_reason: string|null
     * }
     */
    private function resolveCalendar(DispoOrderPosition $position): array
    {
        $entries = $position->getAttribute('planner_entries_snapshot');

        if (! is_array($entries)) {
            return $this->unresolved(DerivedCampaignPeriodContract::REASON_CORRUPT_SNAPSHOT);
        }

        $dates = [];
        foreach ($entries as $entry) {
            if (! is_array($entry)) {
                return $this->unresolved(DerivedCampaignPeriodContract::REASON_CORRUPT_SNAPSHOT);
            }

            $spotCount = $entry['spot_count'] ?? null;
            $usable = false;
            if (is_int($spotCount) && $spotCount >= 1) {
                $usable = true;
            } elseif (is_numeric($spotCount) && (int) $spotCount >= 1) {
                $usable = true;
            }

            if (! $usable) {
                continue;
            }

            $date = $this->normalizeDateIso($entry['date'] ?? null);
            if ($date === null) {
                return $this->unresolved(DerivedCampaignPeriodContract::REASON_CORRUPT_SNAPSHOT);
            }

            $dates[] = $date;
        }

        if ($dates === []) {
            return $this->unresolved(DerivedCampaignPeriodContract::REASON_NO_USABLE_PLANNER);
        }

        sort($dates);

        return [
            'result' => DerivedCampaignPeriodContract::RESULT_CONTRIBUTING,
            'source' => DerivedCampaignPeriodContract::SOURCE_PLANNER,
            'start' => $dates[0],
            'end' => $dates[count($dates) - 1],
            'unresolved_reason' => null,
        ];
    }

    /**
     * @return array{
     *     result: string,
     *     source: string,
     *     start: string,
     *     end: string,
     *     unresolved_reason: null
     * }|null
     */
    private function resolveOperationalFlight(DispoOrderPosition $position): ?array
    {
        $start = OperationalFlightContract::dateToIso($position->operational_flight_start);
        $end = OperationalFlightContract::dateToIso($position->operational_flight_end);

        if (! OperationalFlightContract::isValidPair($start, $end)) {
            return null;
        }

        return [
            'result' => DerivedCampaignPeriodContract::RESULT_CONTRIBUTING,
            'source' => DerivedCampaignPeriodContract::SOURCE_OPERATIONAL_FLIGHT,
            'start' => $start,
            'end' => $end,
            'unresolved_reason' => null,
        ];
    }

    /**
     * Average und sonstige Nicht-Calendar-Methoden: geschlossener Flight-Period.
     * Konkrete gültige Daten zählen auch ohne erfasstes `period_open=false` (REV-03).
     *
     * @return array{
     *     result: string,
     *     source: string|null,
     *     start: string|null,
     *     end: string|null,
     *     unresolved_reason: string|null
     * }
     */
    private function resolveFlightPeriod(DispoOrderPosition $position): array
    {
        $position->loadMissing(['fieldValues.snapshotFieldDefinition']);

        $periodOpen = null;
        $startRaw = null;
        $endRaw = null;
        $hasFlightRow = false;

        foreach ($position->fieldValues as $value) {
            $key = $value->snapshotFieldDefinition?->key;
            if ($key === 'period_open') {
                $periodOpen = $value->value_boolean;
            }
            if ($key === 'position_flight_period') {
                $hasFlightRow = true;
                $startRaw = $value->value_period_start;
                $endRaw = $value->value_period_end;
            }
        }

        $start = $this->normalizeDateIso($startRaw);
        $end = $this->normalizeDateIso($endRaw);

        if ($start !== null && $end !== null && $end >= $start) {
            return [
                'result' => DerivedCampaignPeriodContract::RESULT_CONTRIBUTING,
                'source' => DerivedCampaignPeriodContract::SOURCE_FLIGHT,
                'start' => $start,
                'end' => $end,
                'unresolved_reason' => null,
            ];
        }

        if ($start !== null && $end !== null && $end < $start) {
            return $this->unresolved(DerivedCampaignPeriodContract::REASON_FLIGHT_INVALID);
        }

        if (($start === null) !== ($end === null)) {
            return $this->unresolved(DerivedCampaignPeriodContract::REASON_FLIGHT_INCOMPLETE);
        }

        if ($periodOpen === true) {
            return $this->unresolved(DerivedCampaignPeriodContract::REASON_PERIOD_OPEN);
        }

        if (! $hasFlightRow || ($start === null && $end === null)) {
            return $this->unresolved(DerivedCampaignPeriodContract::REASON_FLIGHT_MISSING);
        }

        return $this->unresolved(DerivedCampaignPeriodContract::REASON_FLIGHT_MISSING);
    }

    /**
     * @return array{
     *     result: string,
     *     source: null,
     *     start: null,
     *     end: null,
     *     unresolved_reason: string
     * }
     */
    private function unresolved(string $reason): array
    {
        return [
            'result' => DerivedCampaignPeriodContract::RESULT_UNRESOLVED,
            'source' => null,
            'start' => null,
            'end' => null,
            'unresolved_reason' => $reason,
        ];
    }

    private function normalizeDateIso(mixed $raw): ?string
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

    private function positionLabel(DispoOrderPosition $position): string
    {
        $inventory = trim((string) $position->inventory_name);
        $medium = trim((string) $position->advertising_medium_name);

        if ($inventory !== '' && $medium !== '') {
            return $inventory.' · '.$medium;
        }

        if ($inventory !== '') {
            return $inventory;
        }

        if ($medium !== '') {
            return $medium;
        }

        return 'Position #'.(int) $position->id;
    }
}
