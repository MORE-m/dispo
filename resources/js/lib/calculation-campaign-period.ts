/**
 * CALC-01: Ableitung des Kampagnengesamtzeitraums aus Positionsdaten.
 *
 * Priorität je Position:
 * 1. Einsatzplan / eindeutig ableitbarer Leistungszeitraum (Planner-Daten)
 * 2. Vorhandener positionsbezogener Zeitraum (Flight / starts_on–ends_on)
 * 3. Sonst unresolved (manuelle Eingabe als Fallback im UI)
 */

export type CampaignPeriodStatus = 'open' | 'partial' | 'complete';

export type PositionCampaignPeriodInput = {
    calculation_method_key?: string | null;
    planner_entries?: Array<{
        date?: string | null;
        spot_count?: number | '' | null;
    }>;
    period_open?: boolean;
    period_unknown_exception?: boolean;
    flight_period_start?: string;
    flight_period_end?: string;
    starts_on?: string | null;
    ends_on?: string | null;
};

export type DerivedCampaignPeriod = {
    start: string | null;
    end: string | null;
    status: CampaignPeriodStatus;
    contributing_count: number;
    unresolved_count: number;
    position_count: number;
};

function normalizeDate(raw: string | null | undefined): string | null {
    if (raw == null) {
        return null;
    }
    const value = String(raw).trim().slice(0, 10);
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) {
        return null;
    }
    const [y, m, d] = value.split('-').map(Number);
    const date = new Date(y, m - 1, d);
    if (
        date.getFullYear() !== y ||
        date.getMonth() !== m - 1 ||
        date.getDate() !== d
    ) {
        return null;
    }
    return value;
}

function isCalendarMethod(key: string | null | undefined): boolean {
    return key === 'calendar';
}

function usableSpotCount(raw: number | '' | null | undefined): boolean {
    if (raw === '' || raw == null) {
        return false;
    }
    return Number.isInteger(Number(raw)) && Number(raw) >= 1;
}

export function derivePositionCampaignPeriod(
    position: PositionCampaignPeriodInput,
): { start: string | null; end: string | null } | null {
    if (isCalendarMethod(position.calculation_method_key)) {
        const dates = (position.planner_entries ?? [])
            .filter((entry) => usableSpotCount(entry.spot_count ?? null))
            .map((entry) => normalizeDate(entry.date ?? null))
            .filter((date): date is string => date !== null)
            .sort();
        if (dates.length === 0) {
            return null;
        }
        return { start: dates[0], end: dates[dates.length - 1] };
    }

    const startOn = normalizeDate(position.starts_on);
    const endOn = normalizeDate(position.ends_on);
    if (startOn && endOn && endOn >= startOn) {
        return { start: startOn, end: endOn };
    }

    // PO-PRE-UAT-UX-03: ausgeblendete Flugdaten bei Ausnahme zählen nicht als festgelegter Zeitraum.
    if (position.period_unknown_exception === true) {
        return null;
    }

    const flightStart = normalizeDate(position.flight_period_start);
    const flightEnd = normalizeDate(position.flight_period_end);
    if (flightStart && flightEnd && flightEnd >= flightStart) {
        // REV-03: konkreter Flight zählt auch bei internem period_open=true.
        return { start: flightStart, end: flightEnd };
    }

    return null;
}

export function deriveCampaignPeriod(
    positions: PositionCampaignPeriodInput[],
): DerivedCampaignPeriod {
    const starts: string[] = [];
    const ends: string[] = [];
    let unresolved = 0;

    for (const position of positions) {
        const period = derivePositionCampaignPeriod(position);
        if (period == null) {
            unresolved += 1;
            continue;
        }
        starts.push(period.start!);
        ends.push(period.end!);
    }

    const contributing = starts.length;
    const positionCount = positions.length;

    if (positionCount === 0 || contributing === 0) {
        return {
            start: null,
            end: null,
            status: 'open',
            contributing_count: 0,
            unresolved_count: unresolved,
            position_count: positionCount,
        };
    }

    starts.sort();
    ends.sort();

    return {
        start: starts[0],
        end: ends[ends.length - 1],
        status: unresolved === 0 ? 'complete' : 'partial',
        contributing_count: contributing,
        unresolved_count: unresolved,
        position_count: positionCount,
    };
}

export function formatCampaignPeriodLabel(
    period: DerivedCampaignPeriod,
): string {
    if (period.start == null || period.end == null) {
        return 'Noch kein Zeitraum ableitbar';
    }
    const range = `${period.start} – ${period.end}`;
    if (period.status === 'partial') {
        return `${range} (unvollständig)`;
    }
    return range;
}
