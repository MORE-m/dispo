import { describe, expect, it } from 'vitest';
import {
    formatDispoAdoptionPositionDetail,
    isFreePositionAdoptionPosition,
    isInconsistentAdoptionPosition,
    isOaTkpAdoptionPosition,
} from '@/lib/dispo-order-adoption-display';
import { METHOD_INCONSISTENCY_MESSAGE } from '@/lib/dispo-position-method-classification';

describe('dispo-order-adoption-display', () => {
    it('detects OA-TKP adoption positions with AND only', () => {
        expect(
            isOaTkpAdoptionPosition({
                calculation_method_key: 'tkp',
                engine_profile_key: 'oa_tkp',
            }),
        ).toBe(true);
        expect(
            isOaTkpAdoptionPosition({
                calculation_method_key: 'average',
                engine_profile_key: 'spot_classic',
            }),
        ).toBe(false);
        expect(
            isOaTkpAdoptionPosition({
                calculation_method_key: 'tkp',
                engine_profile_key: 'spot_classic',
            }),
        ).toBe(false);
        expect(
            isOaTkpAdoptionPosition({
                calculation_method_key: 'average',
                engine_profile_key: 'oa_tkp',
            }),
        ).toBe(false);
    });

    it('formats spot detail with length and timing', () => {
        expect(
            formatDispoAdoptionPositionDetail({
                calculation_method_key: 'average',
                engine_profile_key: 'spot_classic',
                length_seconds: 30,
                total_spot_count: 10,
                time_ranges: [
                    {
                        start_hour: 8,
                        end_hour_exclusive: 10,
                        spot_count: 10,
                    },
                ],
            }),
        ).toContain('10 Spots');
        expect(
            formatDispoAdoptionPositionDetail({
                calculation_method_key: 'average',
                engine_profile_key: 'spot_classic',
                length_seconds: 30,
                total_spot_count: 10,
                time_ranges: [
                    {
                        start_hour: 8,
                        end_hour_exclusive: 10,
                        spot_count: 10,
                    },
                ],
            }),
        ).toContain('30s');
    });

    it('formats OA detail with impressions and final TKP without spot length', () => {
        const detail = formatDispoAdoptionPositionDetail({
            calculation_method_key: 'tkp',
            engine_profile_key: 'oa_tkp',
            impressions: 250_000,
            final_tkp: '12.5000',
            length_seconds: 0,
            total_spot_count: 0,
            time_ranges: [],
        });

        expect(detail).toContain('250.000 Impressions');
        expect(detail).toContain('TKP');
        expect(detail).toContain('12,5000 €');
        expect(detail).not.toContain('Spots');
        expect(detail).not.toContain('0s');
        expect(detail).not.toMatch(/\b0\s*Spots\b/);
    });

    it('formats inconsistent pairs without fake spot counts', () => {
        expect(
            isInconsistentAdoptionPosition({
                calculation_method_key: 'tkp',
                engine_profile_key: 'spot_classic',
            }),
        ).toBe(true);

        const detail = formatDispoAdoptionPositionDetail({
            calculation_method_key: 'tkp',
            engine_profile_key: 'spot_classic',
            length_seconds: 0,
            total_spot_count: 0,
            time_ranges: [],
        });

        expect(detail).toBe(METHOD_INCONSISTENCY_MESSAGE);
        expect(detail).not.toMatch(/\b0\s*Spots\b/);
        expect(detail).not.toContain('0s');
    });

    it('formats Free Position as Freie Preisposition without spot/length values', () => {
        const free = {
            calculation_method_key: 'free_position',
            engine_profile_key: 'free_position',
            length_seconds: 0,
            total_spot_count: 0,
            time_ranges: [],
        };

        expect(isFreePositionAdoptionPosition(free)).toBe(true);
        expect(isOaTkpAdoptionPosition(free)).toBe(false);
        expect(isInconsistentAdoptionPosition(free)).toBe(false);

        const plain = formatDispoAdoptionPositionDetail(free);
        expect(plain).toBe('Freie Preisposition');
        expect(plain).not.toContain('Spots');
        expect(plain).not.toContain('0s');

        const withGross = formatDispoAdoptionPositionDetail({
            ...free,
            media_gross: '5000.00',
        });
        expect(withGross).toContain('Freie Preisposition');
        expect(withGross).toContain('5.000,00');
        expect(withGross).not.toContain('Spots');
        expect(withGross).not.toMatch(/\b0s\b/);
    });

    it('treats wrong Free Position pairs as inconsistent', () => {
        const detail = formatDispoAdoptionPositionDetail({
            calculation_method_key: 'free_position',
            engine_profile_key: 'spot_classic',
            length_seconds: 0,
            total_spot_count: 0,
            time_ranges: [],
        });

        expect(detail).toBe(METHOD_INCONSISTENCY_MESSAGE);
    });

    it('formats Social Media without spot timing and accepts AND pair', () => {
        const social = {
            calculation_method_key: 'social_media',
            engine_profile_key: 'social_media',
            method_classification: 'social_media' as const,
            adoptable: true,
            media_gross: '750.00',
            length_seconds: 0,
            total_spot_count: 0,
            time_ranges: [],
        };

        expect(isInconsistentAdoptionPosition(social)).toBe(false);
        const detail = formatDispoAdoptionPositionDetail(social);
        expect(detail).toContain('Social Media');
        expect(detail).toContain('750,00');
        expect(detail).not.toContain('Spots');
    });
});
