import { describe, expect, it } from 'vitest';
import {
    hydrateIndividualProductionPrices,
    normalizeQuantityForDisplay,
    productionLinesFromSaved,
    productionLinesPayload,
    productionSupported,
    type ProductionLineDraft,
} from './production-lines';

describe('production-lines', () => {
    it('sendet Spot ohne Preis, solange keine Überschreibung erfasst ist', () => {
        const lines: ProductionLineDraft[] = [
            {
                client_key: 'k1',
                production_type: 'spot_production',
                label: '  ',
                quantity: '',
                remark: '',
            },
        ];

        const [payload] = productionLinesPayload(lines);

        expect(Object.keys(payload).sort()).toEqual([
            'client_key',
            'label',
            'production_type',
            'quantity',
            'remark',
            'sort',
        ]);
        expect(payload.label).toBe('Spotproduktion');
        expect(payload.quantity).toBe('0');
        expect(payload.remark).toBeNull();
    });

    it('sendet Sonstiges mit freiem Preis und Spot-Überschreibung mit Begründung', () => {
        const [other] = productionLinesPayload([
            {
                client_key: 'k2',
                production_type: 'other',
                label: 'Sonstiges',
                quantity: '1',
                remark: '',
                unit_price: '42.5',
            },
        ]);
        expect(other.production_type).toBe('other');
        expect(other.unit_price).toBe('42.5');

        const [override] = productionLinesPayload([
            {
                client_key: 'k3',
                production_type: 'spot_production',
                label: 'Spotproduktion',
                quantity: '1',
                remark: '',
                unit_price: '120',
                override_reason: 'Kulanz',
            },
        ]);
        expect(override.unit_price).toBe('120');
        expect(override.override_reason).toBe('Kulanz');
    });

    it('stellt gespeicherte Überschreibung inklusive Begründung wieder her', () => {
        const [line] = productionLinesFromSaved([
            {
                client_key: 'k4',
                production_type: 'spot_production',
                label: 'Spotproduktion',
                quantity: '1.0000',
                remark: null,
                unit_price: '400.00',
                list_unit_price: '600.00',
                override_reason: 'Vereinbarter Produktionspreis 400 statt Liste 600',
            },
        ]);

        expect(line.unit_price).toBe('400.00');
        expect(line.override_reason).toBe(
            'Vereinbarter Produktionspreis 400 statt Liste 600',
        );
    });

    it('unterstützt Produktion für alle freigegebenen Profile inklusive Festpreis und Kalender', () => {
        const profiles = [
            {
                mediumKind: 'spot_classic',
                mediumCode: 'spot_classic',
                methodKey: 'average',
                settlementMode: 'normal',
            },
            {
                mediumKind: 'spot_classic',
                mediumCode: 'spot_classic',
                methodKey: 'average',
                settlementMode: 'fixed_price',
            },
            {
                mediumKind: 'spot_classic',
                mediumCode: 'spot_single',
                methodKey: 'average',
                settlementMode: 'normal',
            },
            {
                mediumKind: 'spot_classic',
                mediumCode: 'spot_first',
                methodKey: 'average',
                settlementMode: 'normal',
            },
            {
                mediumKind: 'swf_trailer',
                methodKey: 'average',
                settlementMode: 'normal',
            },
            {
                mediumKind: 'spot_classic',
                mediumCode: 'spot_classic',
                methodKey: 'calendar',
                settlementMode: 'normal',
            },
            {
                mediumKind: 'online_audio',
                mediumCode: 'pre_stream',
                methodKey: 'tkp',
                settlementMode: 'fixed_price',
            },
            {
                mediumKind: 'free_position',
                mediumCode: 'native_ad',
                methodKey: 'free_position',
                settlementMode: 'normal',
            },
        ];

        for (const profile of profiles) {
            expect(productionSupported(profile)).toBe(true);
        }
    });

    it('übernimmt den vereinbarten Individualpreis nach fehlender Liste in den Draft', () => {
        const lines: ProductionLineDraft[] = [
            {
                client_key: 'k5',
                production_type: 'spot_production',
                label: 'Spotproduktion',
                quantity: '2',
                remark: '',
            },
        ];

        const hydrated = hydrateIndividualProductionPrices(lines, [
            {
                price_source: 'individual',
                unit_price: '150.00',
            },
        ]);

        expect(hydrated[0]?.unit_price).toBe('150.00');
        expect(hydrateIndividualProductionPrices(hydrated, [
            {
                price_source: 'individual',
                unit_price: '150.00',
            },
        ])).toBe(hydrated);
    });

    it('normalisiert Server-Mengen für die Anzeige', () => {
        expect(normalizeQuantityForDisplay('2.0000')).toBe('2');
        expect(normalizeQuantityForDisplay('2.5000')).toBe('2.5');
        expect(normalizeQuantityForDisplay('0.0000')).toBe('0');
    });
});
