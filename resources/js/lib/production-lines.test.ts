import { describe, expect, it } from 'vitest';
import {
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

    it('unterstützt Produktion für Medium-Code spot_classic × Durchschnitt inklusive Festpreis', () => {
        expect(
            productionSupported({
                mediumKind: 'spot_classic',
                mediumCode: 'spot_classic',
                methodKey: 'average',
                settlementMode: 'normal',
            }),
        ).toBe(true);
        expect(
            productionSupported({
                mediumKind: 'spot_classic',
                mediumCode: 'spot_classic',
                methodKey: 'average',
                settlementMode: 'fixed_price',
            }),
        ).toBe(true);
        expect(
            productionSupported({
                mediumKind: 'spot_classic',
                mediumCode: 'spot_single',
                methodKey: 'average',
                settlementMode: 'normal',
            }),
        ).toBe(false);
        expect(
            productionSupported({
                mediumKind: 'spot_classic',
                mediumCode: 'spot_first',
                methodKey: 'average',
                settlementMode: 'normal',
            }),
        ).toBe(false);
        expect(
            productionSupported({
                mediumKind: 'swf_trailer',
                methodKey: 'average',
                settlementMode: 'normal',
            }),
        ).toBe(false);
        expect(
            productionSupported({
                mediumKind: 'spot_classic',
                mediumCode: 'spot_classic',
                methodKey: 'calendar',
                settlementMode: 'normal',
            }),
        ).toBe(false);
        expect(
            productionSupported({
                mediumKind: 'spot_classic',
                mediumCode: 'spot_classic',
                methodKey: 'calendar',
                settlementMode: 'fixed_price',
            }),
        ).toBe(false);
    });

    it('normalisiert Server-Mengen für die Anzeige', () => {
        expect(normalizeQuantityForDisplay('2.0000')).toBe('2');
        expect(normalizeQuantityForDisplay('2.5000')).toBe('2.5');
        expect(normalizeQuantityForDisplay('0.0000')).toBe('0');
    });
});
