import { describe, expect, it } from 'vitest';
import {
    deriveCampaignPeriod,
    formatCampaignPeriodLabel,
} from '@/lib/calculation-campaign-period';

describe('calculation-campaign-period', () => {
    it('derives overall period from mixed positions (CALC-01 Referenz)', () => {
        const period = deriveCampaignPeriod([
            {
                calculation_method_key: 'average',
                period_open: false,
                flight_period_start: '2026-03-01',
                flight_period_end: '2026-03-14',
            },
            {
                calculation_method_key: 'social_media',
                period_open: false,
                flight_period_start: '2026-03-08',
                flight_period_end: '2026-03-18',
            },
            {
                calculation_method_key: 'oa_tkp',
                period_open: false,
                flight_period_start: '2026-03-05',
                flight_period_end: '2026-03-28',
            },
            {
                calculation_method_key: 'calendar',
                planner_entries: [
                    { date: '2026-03-15', spot_count: 10 },
                    { date: '2026-03-28', spot_count: 5 },
                ],
            },
        ]);

        expect(period).toEqual({
            start: '2026-03-01',
            end: '2026-03-28',
            status: 'complete',
            contributing_count: 4,
            unresolved_count: 0,
            position_count: 4,
        });
        expect(formatCampaignPeriodLabel(period)).toBe(
            '2026-03-01 – 2026-03-28',
        );
    });

    it('PO-09 UAT-17 Referenz 2027: Spot/Social/OA/Trailer → 01.03.–28.03.2027', () => {
        const period = deriveCampaignPeriod([
            {
                calculation_method_key: 'average',
                period_open: false,
                flight_period_start: '2027-03-01',
                flight_period_end: '2027-03-14',
            },
            {
                calculation_method_key: 'social_media',
                period_open: false,
                flight_period_start: '2027-03-08',
                flight_period_end: '2027-03-18',
            },
            {
                calculation_method_key: 'oa_tkp',
                period_open: false,
                flight_period_start: '2027-03-05',
                flight_period_end: '2027-03-28',
            },
            {
                calculation_method_key: 'calendar',
                planner_entries: [
                    { date: '2027-03-15', spot_count: 10 },
                    { date: '2027-03-28', spot_count: 5 },
                ],
            },
        ]);

        expect(period).toEqual({
            start: '2027-03-01',
            end: '2027-03-28',
            status: 'complete',
            contributing_count: 4,
            unresolved_count: 0,
            position_count: 4,
        });
        expect(formatCampaignPeriodLabel(period)).toBe(
            '2027-03-01 – 2027-03-28',
        );
    });

    it('counts a concrete flight even if period_open is still true', () => {
        const period = deriveCampaignPeriod([
            {
                calculation_method_key: 'average',
                period_open: true,
                flight_period_start: '2027-03-01',
                flight_period_end: '2027-03-14',
            },
            {
                calculation_method_key: 'average',
                period_open: true,
                flight_period_start: '2027-03-20',
                flight_period_end: '2027-03-28',
            },
        ]);

        expect(period).toMatchObject({
            start: '2027-03-01',
            end: '2027-03-28',
            status: 'complete',
        });
    });

    it('marks partial when some positions lack a period', () => {
        const period = deriveCampaignPeriod([
            {
                calculation_method_key: 'average',
                period_open: false,
                flight_period_start: '2026-03-01',
                flight_period_end: '2026-03-14',
            },
            {
                calculation_method_key: 'average',
                period_open: true,
                flight_period_start: '',
                flight_period_end: '',
            },
        ]);

        expect(period.status).toBe('partial');
        expect(period.start).toBe('2026-03-01');
        expect(period.end).toBe('2026-03-14');
        expect(formatCampaignPeriodLabel(period)).toContain('unvollständig');
    });

    it('recomputes after removing earliest/latest position', () => {
        const base = [
            {
                calculation_method_key: 'average',
                period_open: false,
                flight_period_start: '2026-03-01',
                flight_period_end: '2026-03-14',
            },
            {
                calculation_method_key: 'average',
                period_open: false,
                flight_period_start: '2026-03-08',
                flight_period_end: '2026-03-18',
            },
            {
                calculation_method_key: 'average',
                period_open: false,
                flight_period_start: '2026-03-05',
                flight_period_end: '2026-03-28',
            },
        ];

        expect(deriveCampaignPeriod(base.slice(1))).toMatchObject({
            start: '2026-03-05',
            end: '2026-03-28',
        });
        expect(deriveCampaignPeriod(base.slice(0, 2))).toMatchObject({
            start: '2026-03-01',
            end: '2026-03-18',
        });
    });

    it('ignoriert ausgeblendete Flugdaten bei Zeitraum-Ausnahme', () => {
        const period = deriveCampaignPeriod([
            {
                calculation_method_key: 'average',
                period_unknown_exception: true,
                flight_period_start: '2026-03-01',
                flight_period_end: '2026-03-14',
            },
            {
                calculation_method_key: 'average',
                flight_period_start: '2026-03-08',
                flight_period_end: '2026-03-18',
            },
        ]);

        expect(period).toMatchObject({
            start: '2026-03-08',
            end: '2026-03-18',
            status: 'partial',
        });
    });
});
