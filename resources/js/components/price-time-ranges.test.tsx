import { cleanup, fireEvent, render } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { PriceTimeRanges } from '@/components/price-time-ranges';
import {
    deviatesFromSchedule,
    payloadTimeRanges,
    schedulesForPosition,
    type SwfScheduleOption,
    type TimeRangeDraft,
} from '@/lib/pricing-time';

afterEach(() => {
    cleanup();
});

const dayGroups = [
    { value: 'mo_fr', label: 'Mo–Fr' },
    { value: 'sa', label: 'Sa' },
];

const schedule: SwfScheduleOption = {
    id: 7,
    name: 'Trailer Morgen',
    advertising_medium_id: 3,
    inventory_id: null,
    start_hour: 8,
    end_hour_exclusive: 10,
    day_group: 'mo_fr',
};

function baseRange(patch: Partial<TimeRangeDraft> = {}): TimeRangeDraft {
    return {
        start_hour: 8,
        end_hour_exclusive: 10,
        day_group: 'mo_fr',
        spot_count: 10,
        ...patch,
    };
}

describe('SWF-SCHEDULE-01 helpers', () => {
    it('filters schedules by medium and optional inventory', () => {
        const other = { ...schedule, id: 8, inventory_id: 5 };
        const otherMedium = { ...schedule, id: 9, advertising_medium_id: 4 };
        const all = [schedule, other, otherMedium];

        expect(schedulesForPosition(all, 3, 1).map((s) => s.id)).toEqual([7]);
        expect(schedulesForPosition(all, 3, 5).map((s) => s.id)).toEqual([
            7, 8,
        ]);
        expect(schedulesForPosition(all, 99, 1)).toEqual([]);
    });

    it('detects manual deviation in hours or day group', () => {
        expect(deviatesFromSchedule(baseRange(), schedule)).toBe(false);
        expect(
            deviatesFromSchedule(
                baseRange({ end_hour_exclusive: 9 }),
                schedule,
            ),
        ).toBe(true);
        expect(
            deviatesFromSchedule(baseRange({ day_group: 'sa' }), schedule),
        ).toBe(true);
        // Spotanzahl ist kein Abweichungskriterium (gilt für die ganze Zeitschiene).
        expect(
            deviatesFromSchedule(baseRange({ spot_count: 3 }), schedule),
        ).toBe(false);
    });

    it('sends swf_schedule_id only when a schedule is selected', () => {
        expect(payloadTimeRanges([baseRange()])).toEqual([
            {
                start_hour: 8,
                end_hour_exclusive: 10,
                day_group: 'mo_fr',
                spot_count: 10,
            },
        ]);
        expect(
            payloadTimeRanges([baseRange({ swf_schedule_id: 7 })])[0],
        ).toMatchObject({ swf_schedule_id: 7, spot_count: 10 });
    });
});

describe('PriceTimeRanges schedule selection', () => {
    function renderRanges(
        ranges: TimeRangeDraft[],
        onChange = vi.fn(),
        schedules: SwfScheduleOption[] = [schedule],
    ) {
        render(
            <PriceTimeRanges
                positionIndex={0}
                ranges={ranges}
                dayGroups={dayGroups}
                canEdit
                fieldErrors={{}}
                schedules={schedules}
                onChange={onChange}
            />,
        );

        return onChange;
    }

    it('offers no schedule select for positions without schedules', () => {
        renderRanges([baseRange()], vi.fn(), []);

        expect(
            document.querySelector('[data-test="range-schedule-0-0"]'),
        ).toBeNull();
    });

    it('fills start, end and day group from the selected schedule and keeps the count', () => {
        const onChange = renderRanges([
            baseRange({
                start_hour: 14,
                end_hour_exclusive: 18,
                day_group: 'sa',
                spot_count: 4,
            }),
        ]);

        const select = document.querySelector(
            '[data-test="range-schedule-0-0"]',
        ) as HTMLSelectElement;
        fireEvent.change(select, { target: { value: '7' } });

        expect(onChange).toHaveBeenCalledWith([
            expect.objectContaining({
                swf_schedule_id: 7,
                swf_schedule_name: 'Trailer Morgen',
                start_hour: 8,
                end_hour_exclusive: 10,
                day_group: 'mo_fr',
                spot_count: 4,
            }),
        ]);
    });

    it('marks a manual deviation but not an unchanged schedule range', () => {
        renderRanges([baseRange({ swf_schedule_id: 7 })]);
        expect(
            document.querySelector('[data-test="range-schedule-deviates-0-0"]'),
        ).toBeNull();
        cleanup();

        renderRanges([
            baseRange({ swf_schedule_id: 7, end_hour_exclusive: 9 }),
        ]);
        const marker = document.querySelector(
            '[data-test="range-schedule-deviates-0-0"]',
        );
        expect(marker?.textContent).toContain('Manuell abweichend');
        expect(marker?.textContent).toContain('Trailer Morgen');
    });
});
