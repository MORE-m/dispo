import { describe, expect, it } from 'vitest';
import {
    buildOaTkpPositionPayload,
    draftBlocksOaTkpPreview,
    draftHasTkpPositions,
    draftTargetingSurchargeTotal,
    emptyOaTkpDraftFields,
    formatTkpDisplay,
    hasDuplicatePlatformIds,
    hasDuplicateTargetingCodes,
    hydrateOaTkpFromSaved,
    isActiveTargetingBlockedByHistorical,
    isOaTkpPreviewReady,
    isValidFixedPriceNnInput,
    oaTkpSettlementModeChangePatch,
    isOaTkpSaveBlocked,
    oaTkpActivePickersAllowed,
    isSelectableForCalculationWizardPosition,
    isTkpPosition,
    isValidBasisTkpInput,
    needsOaTkpRebind,
    oaTkpDraftPatchAfterResolvedMethod,
    oaTkpDraftPatchOnMethodSelect,
    parsePositiveIntegerInput,
    platformAllocationSum,
    resolveOaTkpDisplayMetrics,
    restoreOriginalOaTkpPin,
} from '@/lib/oa-tkp-wizard';

describe('oa-tkp-wizard helpers', () => {
    it('detects TKP only by method key', () => {
        expect(isTkpPosition({ calculation_method_key: 'tkp' })).toBe(true);
        expect(isTkpPosition({ calculation_method_key: 'average' })).toBe(
            false,
        );
        expect(isTkpPosition({ calculation_method_key: null })).toBe(false);
    });

    it('blocks OA save only via registry mutation signal (not capability alone)', () => {
        expect(
            isOaTkpSaveBlocked({
                hasTkpPositions: true,
                httpMutationAllowed: false,
                isStandardOffer: false,
            }),
        ).toBe(true);

        expect(
            isOaTkpSaveBlocked({
                hasTkpPositions: true,
                httpMutationAllowed: true,
                isStandardOffer: false,
            }),
        ).toBe(false);

        // Spot / method switch away from TKP: never method-blocked.
        expect(
            isOaTkpSaveBlocked({
                hasTkpPositions: false,
                httpMutationAllowed: false,
                isStandardOffer: false,
            }),
        ).toBe(false);

        // Standardangebote: UI-Blocker unverändert aus; Server rejectet TKP.
        expect(
            isOaTkpSaveBlocked({
                hasTkpPositions: true,
                httpMutationAllowed: true,
                isStandardOffer: true,
            }),
        ).toBe(false);
    });

    it('separates preview-surface pickers from soft-open capability and save gate', () => {
        // released + Capability=false: Pickers offen, Save nicht capability-blocked
        expect(oaTkpActivePickersAllowed(true, false)).toBe(true);
        expect(
            isOaTkpSaveBlocked({
                hasTkpPositions: true,
                httpMutationAllowed: true,
                isStandardOffer: false,
            }),
        ).toBe(false);

        // planned Soft-Open: Pickers offen, Save gesperrt
        expect(oaTkpActivePickersAllowed(true, false)).toBe(true);
        expect(
            isOaTkpSaveBlocked({
                hasTkpPositions: true,
                httpMutationAllowed: false,
                isStandardOffer: false,
            }),
        ).toBe(true);

        // planned + Capability=false: Pickers zu
        expect(oaTkpActivePickersAllowed(false, false)).toBe(false);

        // Standardangebote: keine aktiven OA-Picker
        expect(oaTkpActivePickersAllowed(true, true)).toBe(false);
    });

    it('soft-opens selection under capability when methods include tkp', () => {
        const medium = {
            is_active: true,
            is_bookable_for_new_positions: false,
            calculation_method_options: {
                medium_id: 1,
                source: 'category',
                default_calculation_method_key: 'tkp',
                methods: [
                    {
                        key: 'tkp',
                        name: 'TKP',
                        help_text: null,
                        is_default: true,
                    },
                ],
            },
        };

        expect(isSelectableForCalculationWizardPosition(medium, false)).toBe(
            false,
        );
        expect(isSelectableForCalculationWizardPosition(medium, true)).toBe(
            true,
        );
    });

    it('validates impressions and basis tkp', () => {
        expect(parsePositiveIntegerInput('100000')).toBe(100_000);
        expect(parsePositiveIntegerInput('')).toBeNull();
        expect(parsePositiveIntegerInput('10.5')).toBeNull();
        expect(isValidBasisTkpInput('10.0000')).toBe(true);
        expect(isValidBasisTkpInput('0')).toBe(false);
        expect(isValidBasisTkpInput('10.12345')).toBe(false);
        expect(isValidBasisTkpInput('1,5')).toBe(false);
    });

    it('validates platform sum and duplicates', () => {
        const rows = [
            {
                oa_platform_id: 1,
                platform_code: 'a',
                platform_name: 'A',
                impressions_input: '60000',
            },
            {
                oa_platform_id: 2,
                platform_code: 'b',
                platform_name: 'B',
                impressions_input: '40000',
            },
        ];
        expect(platformAllocationSum(rows)).toBe(100_000);
        expect(
            hasDuplicatePlatformIds([
                ...rows,
                {
                    oa_platform_id: 1,
                    platform_code: 'a',
                    platform_name: 'A',
                    impressions_input: '1',
                },
            ]),
        ).toBe(true);
        expect(
            hasDuplicateTargetingCodes([
                {
                    oa_targeting_definition_id: 1,
                    targeting_code: 'geo',
                    targeting_name: null,
                    targeting_category: null,
                    tkp_surcharge_snapshot: null,
                    targeting_revision_number: null,
                },
                {
                    oa_targeting_definition_id: 2,
                    targeting_code: 'geo',
                    targeting_name: null,
                    targeting_category: null,
                    tkp_surcharge_snapshot: null,
                    targeting_revision_number: null,
                },
            ]),
        ).toBe(true);
    });

    it('blocks active targeting when historical same code selected', () => {
        expect(
            isActiveTargetingBlockedByHistorical('geo', [
                {
                    oa_targeting_definition_id: 9,
                    targeting_code: 'geo',
                    targeting_name: 'Old',
                    targeting_category: null,
                    tkp_surcharge_snapshot: '1.0000',
                    targeting_revision_number: 1,
                    historical: true,
                },
            ]),
        ).toBe(true);
    });

    it('hydrates saved OA selections as historical', () => {
        const hydrated = hydrateOaTkpFromSaved({
            expected_oa_tkp_price_list_id: 10,
            impressions: 50_000,
            basis_tkp: '9.0000',
            list_tkp_snapshot: '12.0000',
            minimum_tkp_snapshot: '8.0000',
            price_year: 2026,
            oa_platform_allocations: [
                {
                    oa_platform_id: 3,
                    platform_code: 'legacy',
                    platform_name: 'Legacy',
                    impressions: 50_000,
                },
            ],
            oa_targeting_selections: [
                {
                    oa_targeting_definition_id: 4,
                    targeting_code: 'geo',
                    targeting_name: 'Geo',
                    targeting_revision_number: 1,
                },
            ],
        });

        expect(hydrated.oa_platform_allocations[0]?.historical).toBe(true);
        expect(hydrated.oa_targeting_selections[0]?.historical).toBe(true);
        expect(hydrated.original_oa_tkp_price_list_id).toBe(10);
        expect(hydrated.list_tkp_snapshot).toBe('12.0000');
    });

    it('detects rebind and restores original pin', () => {
        const base = {
            ...emptyOaTkpDraftFields(2026),
            calculation_method_key: 'tkp',
            id: 5,
            inventory_id: 1,
            advertising_medium_id: 2,
            price_year: 2026,
            saved_inventory_id: 1,
            saved_advertising_medium_id: 2,
            saved_price_year: 2026,
            expected_oa_tkp_price_list_id: 10,
            original_oa_tkp_price_list_id: 10,
            original_oa_list_tkp: '12.0000',
            original_oa_minimum_tkp: '8.0000',
            original_oa_price_year: 2026,
            list_tkp_snapshot: '15.0000',
            minimum_tkp_snapshot: '9.0000',
        };

        expect(needsOaTkpRebind(base)).toBe(false);
        expect(needsOaTkpRebind({ ...base, price_year: 2027 })).toBe(true);

        const restored = restoreOriginalOaTkpPin({
            ...base,
            expected_oa_tkp_price_list_id: 99,
        });
        expect(restored.expected_oa_tkp_price_list_id).toBe(10);
        expect(restored.list_tkp_snapshot).toBe('12.0000');
    });

    it('builds hygienic TKP payload without spot fields', () => {
        const payload = buildOaTkpPositionPayload({
            ...emptyOaTkpDraftFields(2026),
            calculation_method_key: 'tkp',
            client_key: 'c1',
            inventory_id: 1,
            advertising_medium_id: 2,
            price_year: 2026,
            saved_inventory_id: null,
            saved_advertising_medium_id: null,
            saved_price_year: null,
            expected_oa_tkp_price_list_id: 11,
            impressions_input: '100000',
            basis_tkp: '10.0000',
            oa_platform_allocations: [
                {
                    oa_platform_id: 3,
                    platform_code: 'p',
                    platform_name: 'P',
                    impressions_input: '100000',
                },
            ],
            oa_targeting_selections: [
                {
                    oa_targeting_definition_id: 4,
                    targeting_code: 'geo',
                    targeting_name: 'Geo',
                    targeting_category: 'Geo',
                    tkp_surcharge_snapshot: '2.0000',
                    targeting_revision_number: 1,
                },
            ],
            position_discounts: [],
            dynamic_field_values: { period_open: true },
        });

        expect(payload).toMatchObject({
            calculation_method_key: 'tkp',
            impressions: 100_000,
            basis_tkp: '10.0000',
            expected_oa_tkp_price_list_id: 11,
        });
        expect(payload).not.toHaveProperty('length_seconds');
        expect(payload).not.toHaveProperty('time_ranges');
        expect(payload).not.toHaveProperty('planner_entries');
        expect(payload).not.toHaveProperty('components');
        expect(payload).not.toHaveProperty('production_lines');
        expect(draftHasTkpPositions([{ calculation_method_key: 'tkp' }])).toBe(
            true,
        );
    });

    it('preview readiness allows empty allocations and still validates non-empty ones', () => {
        const withoutPlatforms = {
            ...emptyOaTkpDraftFields(2026),
            calculation_method_key: 'tkp',
            inventory_id: 1,
            advertising_medium_id: 2,
            price_year: 2026,
            saved_inventory_id: null,
            saved_advertising_medium_id: null,
            saved_price_year: null,
            expected_oa_tkp_price_list_id: 11,
            impressions_input: '100000',
            basis_tkp: '10.0000',
            oa_platform_allocations: [],
        };
        expect(isOaTkpPreviewReady(withoutPlatforms)).toBe(true);
        expect(draftBlocksOaTkpPreview([withoutPlatforms])).toBe(false);

        const incomplete = {
            ...withoutPlatforms,
            oa_platform_allocations: [
                {
                    oa_platform_id: 3,
                    platform_code: 'p',
                    platform_name: 'P',
                    impressions_input: '50000',
                },
            ],
        };
        expect(isOaTkpPreviewReady(incomplete)).toBe(false);
        expect(draftBlocksOaTkpPreview([incomplete])).toBe(true);

        incomplete.oa_platform_allocations[0]!.impressions_input = '100000';
        expect(isOaTkpPreviewReady(incomplete)).toBe(true);
        expect(draftBlocksOaTkpPreview([incomplete])).toBe(false);

        const missingBasis = {
            ...withoutPlatforms,
            basis_tkp: '',
        };
        expect(isOaTkpPreviewReady(missingBasis)).toBe(false);

        expect(
            draftBlocksOaTkpPreview([
                {
                    ...emptyOaTkpDraftFields(2026),
                    calculation_method_key: 'average',
                    inventory_id: 1,
                    advertising_medium_id: 2,
                    price_year: 2026,
                    saved_inventory_id: null,
                    saved_advertising_medium_id: null,
                    saved_price_year: null,
                },
            ]),
        ).toBe(false);
    });

    it('resolves OA draft patches on method transitions without inventing defaults', () => {
        const spot = {
            calculation_method_key: 'average' as string | null,
        };
        const tkp = { calculation_method_key: 'tkp' as string | null };

        const toTkp = oaTkpDraftPatchAfterResolvedMethod(spot, 'tkp', 2026);
        expect(toTkp.impressions_input).toBe('');
        expect(toTkp.basis_tkp).toBe('');
        expect(toTkp.oa_platform_allocations).toEqual([]);

        expect(oaTkpDraftPatchAfterResolvedMethod(tkp, 'tkp', 2026)).toEqual(
            {},
        );

        const leave = oaTkpDraftPatchAfterResolvedMethod(tkp, 'average', 2026);
        expect(leave.impressions_input).toBe('');
        expect(leave.expected_oa_tkp_price_list_id).toBeNull();

        expect(
            oaTkpDraftPatchOnMethodSelect('tkp', 2026).impressions_input,
        ).toBe('');
        expect(oaTkpDraftPatchOnMethodSelect('average', 2026)).toEqual({});
    });

    it('does not touch spot settlement when leaving a non-TKP method', () => {
        const spot = { calculation_method_key: 'average' as string | null };
        const patch = oaTkpDraftPatchAfterResolvedMethod(
            spot,
            'calendar',
            2026,
        );
        expect(patch).not.toHaveProperty('pricing_settlement_mode');
        expect(patch).not.toHaveProperty('fixed_price_nn_input');

        const fromTkp = oaTkpDraftPatchAfterResolvedMethod(
            { calculation_method_key: 'tkp' },
            'average',
            2026,
        );
        expect(fromTkp.pricing_settlement_mode).toBe('normal');
        expect(fromTkp.fixed_price_nn_input).toBe('');
    });
});

describe('oa-tkp-wizard fixed price settlement (OA003-3)', () => {
    const base = {
        ...emptyOaTkpDraftFields(2026),
        calculation_method_key: 'tkp',
        inventory_id: 1,
        advertising_medium_id: 2,
        price_year: 2026,
        saved_inventory_id: null,
        saved_advertising_medium_id: null,
        saved_price_year: null,
        expected_oa_tkp_price_list_id: 11,
        impressions_input: '100000',
        basis_tkp: '10.0000',
    };

    const payloadExtras = {
        client_key: 'c1',
        position_discounts: [
            { type: 'agency', custom_label: null, percent: '5' },
        ],
        dynamic_field_values: { period_open: true },
    };

    it('UI-01 default draft is normal', () => {
        const draft = emptyOaTkpDraftFields(2026);
        expect(draft.pricing_settlement_mode).toBe('normal');
        expect(draft.fixed_price_nn_input).toBe('');
    });

    it('UI-02 normal needs basis TKP', () => {
        expect(isOaTkpPreviewReady(base)).toBe(true);
        expect(isOaTkpPreviewReady({ ...base, basis_tkp: '' })).toBe(false);
    });

    it('UI-03 fixed is ready without basis TKP', () => {
        expect(
            isOaTkpPreviewReady({
                ...base,
                basis_tkp: '',
                pricing_settlement_mode: 'fixed_price',
                fixed_price_nn_input: '1.500,00',
            }),
        ).toBe(true);
    });

    it('UI-04 fixed without N/N is not ready', () => {
        expect(
            isOaTkpPreviewReady({
                ...base,
                pricing_settlement_mode: 'fixed_price',
                fixed_price_nn_input: '',
            }),
        ).toBe(false);
    });

    it('UI-05 fixed with valid N/N is ready', () => {
        expect(
            isOaTkpPreviewReady({
                ...base,
                pricing_settlement_mode: 'fixed_price',
                fixed_price_nn_input: '2500,50',
            }),
        ).toBe(true);
    });

    it('UI-06 fixed with more than 2 decimals is invalid', () => {
        expect(isValidFixedPriceNnInput('100,555')).toBe(false);
        expect(isValidFixedPriceNnInput('')).toBe(false);
        expect(isValidFixedPriceNnInput('0')).toBe(false);
        expect(isValidFixedPriceNnInput('abc')).toBe(false);
        expect(isValidFixedPriceNnInput('1.500,00')).toBe(true);
        expect(isValidFixedPriceNnInput('100.5')).toBe(true);
        expect(
            isOaTkpPreviewReady({
                ...base,
                pricing_settlement_mode: 'fixed_price',
                fixed_price_nn_input: '100,555',
            }),
        ).toBe(false);
    });

    it('UI-07 normal payload keeps basis and discounts', () => {
        const payload = buildOaTkpPositionPayload({
            ...base,
            ...payloadExtras,
        });
        expect(payload.pricing_settlement_mode).toBe('normal');
        expect(payload.fixed_price_nn).toBeNull();
        expect(payload.basis_tkp).toBe('10.0000');
        expect(payload.position_discounts).toHaveLength(1);
    });

    it('UI-08 fixed payload sends N/N and no basis authority', () => {
        const payload = buildOaTkpPositionPayload({
            ...base,
            ...payloadExtras,
            pricing_settlement_mode: 'fixed_price',
            fixed_price_nn_input: '1.500,5',
        });
        expect(payload.pricing_settlement_mode).toBe('fixed_price');
        expect(payload.fixed_price_nn).toBe('1500.50');
        expect(payload).not.toHaveProperty('basis_tkp');
        expect(payload.position_discounts).toEqual([]);
        expect(payload.position_discount_percent).toBe('0');
    });

    it('UI-09 hydrate keeps fixed mode and N/N', () => {
        const hydrated = hydrateOaTkpFromSaved({
            expected_oa_tkp_price_list_id: 10,
            impressions: 50_000,
            price_year: 2026,
            pricing_settlement_mode: 'fixed_price',
            fixed_price_nn: '1500.50',
        });
        expect(hydrated.pricing_settlement_mode).toBe('fixed_price');
        expect(hydrated.fixed_price_nn_input).toBe('1.500,5');

        const normal = hydrateOaTkpFromSaved({ price_year: 2026 });
        expect(normal.pricing_settlement_mode).toBe('normal');
        expect(normal.fixed_price_nn_input).toBe('');
    });

    it('UI-10 mode change clears the opposite side', () => {
        expect(oaTkpSettlementModeChangePatch('fixed_price')).toEqual({
            pricing_settlement_mode: 'fixed_price',
            fixed_price_nn_input: '',
        });
        expect(oaTkpSettlementModeChangePatch('normal')).toEqual({
            pricing_settlement_mode: 'normal',
            fixed_price_nn_input: '',
            basis_tkp: '',
        });
    });
});

describe('OA display helpers (PRE-UAT-01)', () => {
    it('formatTkpDisplay uses two German decimals without currency', () => {
        expect(formatTkpDisplay('25.0000')).toBe('25,00');
        expect(formatTkpDisplay('11.2500')).toBe('11,25');
        expect(formatTkpDisplay(null)).toBe('–');
        expect(formatTkpDisplay('')).toBe('–');
    });

    it('draftTargetingSurchargeTotal sums selection snapshots', () => {
        expect(draftTargetingSurchargeTotal([])).toBe('0');
        expect(
            draftTargetingSurchargeTotal([
                {
                    oa_targeting_definition_id: 1,
                    targeting_code: 'dmp',
                    targeting_name: 'DMP',
                    targeting_category: 'DMP',
                    tkp_surcharge_snapshot: '25.0000',
                    targeting_revision_number: 1,
                },
                {
                    oa_targeting_definition_id: 2,
                    targeting_code: 'geo',
                    targeting_name: 'Geo',
                    targeting_category: 'Geo',
                    tkp_surcharge_snapshot: '15.0000',
                    targeting_revision_number: 1,
                },
            ]),
        ).toBe('40.0000');
    });

    it('resolveOaTkpDisplayMetrics prefers preview and avoids stale saved totals', () => {
        const position = {
            basis_tkp: '56.0000',
            list_tkp_snapshot: '56.0000',
            minimum_tkp_snapshot: '14.0000',
            targeting_surcharge_total: '0.0000',
            final_tkp: '56.0000',
            pricing_settlement_mode: 'normal' as const,
            oa_targeting_selections: [
                {
                    oa_targeting_definition_id: 1,
                    targeting_code: 'dmp',
                    targeting_name: 'DMP',
                    targeting_category: 'DMP',
                    tkp_surcharge_snapshot: '25.0000',
                    targeting_revision_number: 1,
                },
            ],
        };

        const withoutPreview = resolveOaTkpDisplayMetrics({
            methodResult: null,
            position,
        });
        expect(withoutPreview.fromPreview).toBe(false);
        expect(withoutPreview.surcharge).toBe('25.0000');
        expect(withoutPreview.finalTkp).toBe('81.0000');

        const withPreview = resolveOaTkpDisplayMetrics({
            methodResult: {
                basis_tkp: '56.0000',
                list_tkp: '56.0000',
                minimum_tkp: '19.0000',
                targeting_surcharge_total: '25.0000',
                final_tkp: '81.0000',
                below_minimum_tkp: false,
            },
            position,
        });
        expect(withPreview.fromPreview).toBe(true);
        expect(withPreview.surcharge).toBe('25.0000');
        expect(withPreview.finalTkp).toBe('81.0000');

        // Veraltete Preview (Σ 25) gegen neue Auswahl (Σ 0 nach Entfernen) → Draft.
        const staleAfterRemove = resolveOaTkpDisplayMetrics({
            methodResult: {
                basis_tkp: '56.0000',
                list_tkp: '56.0000',
                minimum_tkp: '14.0000',
                targeting_surcharge_total: '25.0000',
                final_tkp: '81.0000',
                below_minimum_tkp: false,
            },
            position: {
                ...position,
                oa_targeting_selections: [],
            },
        });
        expect(staleAfterRemove.fromPreview).toBe(false);
        expect(staleAfterRemove.surcharge).toBe('0');
        expect(staleAfterRemove.finalTkp).toBe('56.0000');
    });
});
