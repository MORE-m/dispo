import { describe, expect, it } from 'vitest';
import {
    addonUiMode,
    boosterPriceBadge,
    combineAddonPolicies,
    defaultAddonPolicies,
    effectiveAddonPolicies,
    missingRequiredProductionTypes,
    pickBoosterDefault,
    productionBlockVisible,
    selectableProductionTypes,
    type BoosterPriceRow,
} from '@/lib/social-addon-policy';

const row = (id: number, amount: string): BoosterPriceRow => ({
    social_booster_price_list_id: id,
    amount,
    version: '1',
    year: 2027,
    revision_number: 1,
});

describe('social-addon-policy (SOCIAL-CONFIG-01)', () => {
    it('ohne Konfiguration ist alles optional (kompatibler Default)', () => {
        const policies = effectiveAddonPolicies(null, [1, 2]);
        expect(policies).toEqual(defaultAddonPolicies());
        expect(Object.values(policies).every((s) => s === 'optional')).toBe(
            true,
        );
    });

    it('nutzt Default ohne Leistungsart und Leistungsart-Zustand mit Leistungsart', () => {
        const meta = {
            default: { booster: 'hidden' },
            by_service_type_id: { '7': { booster: 'required' } },
        };
        expect(effectiveAddonPolicies(meta, []).booster).toBe('hidden');
        expect(effectiveAddonPolicies(meta, [null]).booster).toBe('hidden');
        expect(effectiveAddonPolicies(meta, [7]).booster).toBe('required');
        // unbekannte Leistungsart (z. B. inaktiv) erbt Default
        expect(effectiveAddonPolicies(meta, [99]).booster).toBe('hidden');
        // PHP liefert leere Maps als []
        expect(
            effectiveAddonPolicies(
                { default: { booster: 'required' }, by_service_type_id: [] },
                [5],
            ).booster,
        ).toBe('required');
    });

    it('stärkster Zustand gewinnt bei mehreren Leistungsarten', () => {
        const merged = combineAddonPolicies([
            { booster: 'hidden', external_costs: 'hidden' },
            { booster: 'optional', external_costs: 'hidden' },
        ]);
        expect(merged.booster).toBe('optional');
        expect(merged.external_costs).toBe('hidden');
        expect(
            combineAddonPolicies([{ other: 'required' }, { other: 'hidden' }])
                .other,
        ).toBe('required');
    });

    it('blendet Ausgeblendetes aus, zeigt Erfasstes aber mit Hinweis statt es zu verwerfen', () => {
        expect(addonUiMode('hidden', false)).toBe('hidden');
        expect(addonUiMode('hidden', true)).toBe('captured_hidden');
        expect(addonUiMode('optional', false)).toBe('optional');
        expect(addonUiMode('required', false)).toBe('required');
    });

    it('bietet ausgeblendete Zusatzkostenarten nur an, wenn die Zeile sie bereits hat', () => {
        const policies = {
            ...defaultAddonPolicies(),
            external_costs: 'hidden' as const,
        };
        expect(selectableProductionTypes(policies)).toEqual([
            'social_media_production',
            'influencer_production',
            'other',
        ]);
        expect(selectableProductionTypes(policies, 'external_costs')).toContain(
            'external_costs',
        );
    });

    it('meldet fehlende Pflicht-Zusatzkosten und steuert Sichtbarkeit des Blocks', () => {
        const policies = {
            ...defaultAddonPolicies(),
            external_costs: 'required' as const,
        };
        expect(missingRequiredProductionTypes(policies, [])).toEqual([
            'external_costs',
        ]);
        expect(
            missingRequiredProductionTypes(policies, [
                { production_type: 'external_costs' },
            ]),
        ).toEqual([]);

        const allHidden = Object.fromEntries(
            Object.keys(defaultAddonPolicies()).map((key) => [key, 'hidden']),
        ) as ReturnType<typeof defaultAddonPolicies>;
        expect(productionBlockVisible(allHidden, [])).toBe(false);
        expect(
            productionBlockVisible(allHidden, [{ production_type: 'other' }]),
        ).toBe(true);
    });
});

describe('social-addon-policy Booster-Standardbetrag (SOCIAL-CONFIG-02)', () => {
    it('liefert ohne Standard nichts (freie Eingabe, nichts erfunden)', () => {
        expect(pickBoosterDefault(null, [1])).toBeNull();
        expect(
            pickBoosterDefault({ general: null, by_service_type_id: [] }, [1]),
        ).toBeNull();
    });

    it('bevorzugt Leistungsart-Betrag, fällt bei Konflikt auf allgemeinen Betrag zurück', () => {
        const meta = {
            general: row(1, '100.00'),
            by_service_type_id: {
                '10': row(2, '200.00'),
                '11': row(3, '200.00'),
                '12': row(4, '300.00'),
            },
        };
        expect(pickBoosterDefault(meta, [10])?.amount).toBe('200.00');
        expect(pickBoosterDefault(meta, [10, 11])?.amount).toBe('200.00');
        expect(pickBoosterDefault(meta, [10, 12])?.amount).toBe('100.00');
        expect(pickBoosterDefault(meta, [99])?.amount).toBe('100.00');
        expect(pickBoosterDefault(meta, [])?.amount).toBe('100.00');
    });

    it('kennzeichnet Standard, Override, freie Eingabe und leer', () => {
        const standard = row(1, '150.00');
        expect(boosterPriceBadge('150', standard)).toBe('standard');
        expect(boosterPriceBadge('150,00', standard)).toBe('standard');
        expect(boosterPriceBadge('175', standard)).toBe('individual');
        expect(boosterPriceBadge('120', null)).toBe('free');
        expect(boosterPriceBadge('', standard)).toBe('none');
        expect(boosterPriceBadge('0', null)).toBe('none');
    });
});
