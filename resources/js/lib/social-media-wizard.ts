/**
 * WP-P2-03: Frontend-Helfer für Social Media (calculation_method_key = social_media).
 *
 * Detection allein über Methodenschlüssel. Server bleibt Source of Truth für Summen.
 */

import { emptyOaTkpDraftFields } from '@/lib/oa-tkp-wizard';
import { emptyFreePositionDraftFields } from '@/lib/free-position-wizard';
import type { ProductionLineDraft } from '@/lib/production-lines';

export const SOCIAL_MEDIA_METHOD_KEY = 'social_media';

export type SocialPriceSource = 'admin_list' | 'individual';

export type SocialLineBoosterDraft = {
    amount: string;
    starts_on: string;
    ends_on: string;
    planning_notes: string;
    price_source?: 'admin_list' | 'individual' | null;
    list_amount?: string | null;
};

export type SocialLineDraft = {
    client_key: string;
    social_group_client_key: string | null;
    social_service_type_id: number | null;
    service_type_code: string;
    service_type_name: string;
    description: string;
    quantity: string;
    unit: string;
    unit_price: string;
    list_unit_price: string | null;
    price_source: SocialPriceSource;
    planning_notes: string;
    /** SOCIAL-V2: Boosterbudget der Leistungszeile (Gesamtbetrag, keine × Menge). */
    booster: SocialLineBoosterDraft;
    sort: number;
};

export type SocialGroupDraft = {
    client_key: string;
    label: string;
    /** SOCIAL-V2: Stammdaten-Influencer; null = Legacy-Freitext / ohne Influencer. */
    influencer_id: number | null;
    influencer_display_name: string | null;
    sort: number;
};

export type SocialBoosterDraft = {
    amount: string;
    starts_on: string;
    ends_on: string;
    planning_notes: string;
    /** SOCIAL-CONFIG-02: nur Anzeige (Server setzt die Preisquelle selbst, wird nicht gesendet). */
    price_source?: 'admin_list' | 'individual' | null;
    list_amount?: string | null;
};

export type SocialBoosterModel = 'legacy' | 'per_line';

export type SocialMediaDraftFields = {
    social_groups: SocialGroupDraft[];
    social_lines: SocialLineDraft[];
    social_booster: SocialBoosterDraft;
    /** SOCIAL-V2 REV-03: legacy = positionsweit; per_line = Summe der Leistungszeilen. */
    social_booster_model: SocialBoosterModel;
    /** Zusatzkosten; teilt PositionDraft.production_lines (erweitert um Social-Felder). */
    production_lines: ProductionLineDraft[];
};

export function isSocialMedia(position: {
    calculation_method_key: string | null;
}): boolean {
    return position.calculation_method_key === SOCIAL_MEDIA_METHOD_KEY;
}

export function emptySocialBooster(): SocialBoosterDraft {
    return {
        amount: '',
        starts_on: '',
        ends_on: '',
        planning_notes: '',
    };
}

/** Nur Social-Kernfelder – überschreibt keine Spot-`production_lines`. */
export function emptySocialMediaCoreFields(): Pick<
    SocialMediaDraftFields,
    'social_groups' | 'social_lines' | 'social_booster' | 'social_booster_model'
> {
    return {
        social_groups: [],
        social_lines: [],
        social_booster: emptySocialBooster(),
        social_booster_model: 'per_line',
    };
}

export function emptySocialMediaDraftFields(): SocialMediaDraftFields {
    return {
        ...emptySocialMediaCoreFields(),
        production_lines: [],
    };
}

function newClientKey(prefix: string): string {
    return `${prefix}-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
}

/** Sichere Skalar→String-Konversion für Reload-Props (kein Object-toString). */
function scalarString(value: unknown, fallback = ''): string {
    if (value === null || value === undefined) {
        return fallback;
    }
    if (typeof value === 'string') {
        return value;
    }
    if (
        typeof value === 'number' ||
        typeof value === 'boolean' ||
        typeof value === 'bigint'
    ) {
        return String(value);
    }
    return fallback;
}

export function emptySocialLineBooster(): SocialLineBoosterDraft {
    return {
        amount: '',
        starts_on: '',
        ends_on: '',
        planning_notes: '',
    };
}

export function createEmptySocialLine(sort = 10): SocialLineDraft {
    return {
        client_key: newClientKey('line'),
        social_group_client_key: null,
        social_service_type_id: null,
        service_type_code: '',
        service_type_name: '',
        description: '',
        quantity: '1',
        unit: 'piece',
        unit_price: '',
        list_unit_price: null,
        price_source: 'individual',
        planning_notes: '',
        booster: emptySocialLineBooster(),
        sort,
    };
}

export function createEmptySocialGroup(sort = 10): SocialGroupDraft {
    return {
        client_key: newClientKey('group'),
        label: '',
        influencer_id: null,
        influencer_display_name: null,
        sort,
    };
}

function clearedForeignFieldsForSocial(priceYear: number) {
    return {
        ...emptyOaTkpDraftFields(priceYear),
        ...emptyFreePositionDraftFields(),
        time_ranges: [] as never[],
        planner_entries: [] as never[],
        total_spot_count: 0,
        components: [] as never[],
        component_calculation_strategy: null,
    };
}

type SocialDraftPatch = Partial<SocialMediaDraftFields> &
    Partial<ReturnType<typeof clearedForeignFieldsForSocial>>;

export function socialMediaDraftPatchAfterResolvedMethod(
    previous: { calculation_method_key: string | null },
    nextMethodKey: string | null | undefined,
    priceYear: number,
): SocialDraftPatch {
    const nextIsSocial = nextMethodKey === SOCIAL_MEDIA_METHOD_KEY;
    const previousIsSocial = isSocialMedia(previous);

    if (nextIsSocial) {
        return previousIsSocial
            ? {}
            : {
                  ...emptySocialMediaCoreFields(),
                  social_booster_model: 'per_line',
                  social_lines: [createEmptySocialLine()],
                  ...clearedForeignFieldsForSocial(priceYear),
              };
    }

    return previousIsSocial ? emptySocialMediaCoreFields() : {};
}

export function socialMediaDraftPatchOnMethodSelect(
    previous: { calculation_method_key: string | null },
    nextMethodKey: string | null | undefined,
    priceYear: number,
): SocialDraftPatch {
    return socialMediaDraftPatchAfterResolvedMethod(
        previous,
        nextMethodKey,
        priceYear,
    );
}

export function lineTotal(quantity: string, unitPrice: string): string | null {
    const q = Number(String(quantity).replace(',', '.'));
    const p = Number(String(unitPrice).replace(',', '.'));
    if (!Number.isFinite(q) || !Number.isFinite(p) || q <= 0 || p <= 0) {
        return null;
    }

    return (Math.round(q * p * 100) / 100).toFixed(2);
}

function isSocialMediaPreviewReady(
    position: Partial<SocialMediaDraftFields> & {
        calculation_method_key?: string | null;
        inventory_id?: number | null;
        advertising_medium_id?: number | null;
    },
): boolean {
    if (
        !isSocialMedia({
            calculation_method_key: position.calculation_method_key ?? null,
        })
    ) {
        return true;
    }
    if (!position.inventory_id || !position.advertising_medium_id) {
        return false;
    }
    const lines = position.social_lines ?? [];
    if (lines.length === 0) {
        return false;
    }

    return lines.every((line) => {
        if (!line.social_service_type_id && !line.service_type_code) {
            return false;
        }
        if (
            !line.quantity.trim() ||
            Number(line.quantity.replace(',', '.')) <= 0
        ) {
            return false;
        }
        if (
            !line.unit_price.trim() ||
            Number(line.unit_price.replace(',', '.')) <= 0
        ) {
            return false;
        }

        return true;
    });
}

export function draftBlocksSocialMediaPreview(
    positions: Array<
        Partial<SocialMediaDraftFields> & {
            calculation_method_key?: string | null;
            inventory_id?: number | null;
            advertising_medium_id?: number | null;
        }
    >,
): boolean {
    return positions.some((position) => !isSocialMediaPreviewReady(position));
}

export function buildSocialMediaPayload(position: {
    id?: number | null;
    client_key: string;
    inventory_id: number;
    advertising_medium_id: number;
    schema_fingerprint?: string | null;
    social_groups: SocialGroupDraft[];
    social_lines: SocialLineDraft[];
    social_booster: SocialBoosterDraft;
    social_booster_model?: SocialBoosterModel;
    production_lines: SocialMediaDraftFields['production_lines'];
    dynamic_field_values: Record<
        string,
        string | number | boolean | null | Record<string, string | null>
    >;
}) {
    const boosterModel = position.social_booster_model ?? 'per_line';
    const lineBoosterSum = position.social_lines.reduce((sum, line) => {
        const value = Number((line.booster.amount || '0').replace(',', '.'));
        return sum + (Number.isFinite(value) ? value : 0);
    }, 0);

    return {
        id: position.id ?? null,
        client_key: position.client_key,
        inventory_id: position.inventory_id,
        advertising_medium_id: position.advertising_medium_id,
        schema_fingerprint: position.schema_fingerprint ?? null,
        calculation_method_key: SOCIAL_MEDIA_METHOD_KEY,
        position_discount_percent: '0' as const,
        ae_percent: '0' as const,
        position_discounts: [] as never[],
        social_booster_model: boosterModel,
        social_groups: position.social_groups.map((g) => ({
            client_key: g.client_key,
            label: g.influencer_display_name || g.label,
            influencer_id: g.influencer_id,
            influencer_display_name: g.influencer_display_name,
            sort: g.sort,
        })),
        social_lines: position.social_lines.map((line) => ({
            client_key: line.client_key,
            social_group_client_key: line.social_group_client_key,
            social_service_type_id: line.social_service_type_id,
            service_type_code: line.service_type_code || undefined,
            description: line.description || null,
            quantity: line.quantity.replace(',', '.'),
            unit_price: line.unit_price.replace(',', '.'),
            price_source: line.price_source,
            planning_notes: line.planning_notes || null,
            booster_amount: (line.booster.amount || '0').replace(',', '.'),
            booster_starts_on: line.booster.starts_on || null,
            booster_ends_on: line.booster.ends_on || null,
            booster_planning_notes: line.booster.planning_notes || null,
            sort: line.sort,
        })),
        social_booster: {
            // per_line: abgeleitete Summe nur zur Anzeige/Persistenz; Engine nutzt Lines.
            // legacy: positionsweiter Betrag.
            amount: String(
                boosterModel === 'per_line'
                    ? lineBoosterSum
                    : Number(
                          (position.social_booster.amount || '0').replace(
                              ',',
                              '.',
                          ),
                      ) || 0,
            ),
            starts_on:
                boosterModel === 'per_line'
                    ? null
                    : position.social_booster.starts_on || null,
            ends_on:
                boosterModel === 'per_line'
                    ? null
                    : position.social_booster.ends_on || null,
            planning_notes:
                boosterModel === 'per_line'
                    ? null
                    : position.social_booster.planning_notes || null,
        },
        production_lines: position.production_lines
            .filter(
                (line) =>
                    (line.unit_price ?? '').trim() !== '' ||
                    line.label.trim() !== '',
            )
            .map((line, index) => ({
                client_key: line.client_key,
                production_type: line.production_type,
                label: line.label,
                quantity: (line.quantity || '1').replace(',', '.'),
                unit_price: (line.unit_price || '0').replace(',', '.'),
                remark: line.remark || null,
                sort: line.sort ?? (index + 1) * 10,
            })),
        dynamic_field_values: position.dynamic_field_values,
    };
}

export function hydrateSocialMediaFromSaved(position: {
    social_groups?: Array<Record<string, unknown>> | null;
    social_lines?: Array<Record<string, unknown>> | null;
    social_booster?: Record<string, unknown> | null;
    social_booster_model?: string | null;
    production_lines?: Array<Record<string, unknown>> | null;
}): SocialMediaDraftFields {
    const groups = (position.social_groups ?? []).map((g, index) => ({
        client_key: scalarString(g.client_key, `group-${index + 1}`),
        label: scalarString(g.label),
        influencer_id:
            typeof g.influencer_id === 'number' ? g.influencer_id : null,
        influencer_display_name:
            g.influencer_display_name === null ||
            g.influencer_display_name === undefined
                ? null
                : scalarString(g.influencer_display_name),
        sort: Number(g.sort ?? (index + 1) * 10),
    }));

    const groupById = new Map<number, string>();
    (position.social_groups ?? []).forEach((g, index) => {
        if (typeof g.id === 'number') {
            groupById.set(
                g.id,
                groups[index]?.client_key ?? `group-${index + 1}`,
            );
        }
    });

    const lines = (position.social_lines ?? []).map((line, index) => {
        const groupId =
            typeof line.social_group_id === 'number'
                ? line.social_group_id
                : null;
        return {
            client_key: scalarString(line.client_key, `line-${index + 1}`),
            social_group_client_key:
                groupId !== null ? (groupById.get(groupId) ?? null) : null,
            social_service_type_id:
                typeof line.social_service_type_id === 'number'
                    ? line.social_service_type_id
                    : null,
            service_type_code: scalarString(line.service_type_code),
            service_type_name: scalarString(line.service_type_name),
            description: scalarString(line.description),
            quantity: scalarString(line.quantity, '1'),
            unit: scalarString(line.unit, 'piece'),
            unit_price: scalarString(line.unit_price),
            list_unit_price:
                line.list_unit_price === null ||
                line.list_unit_price === undefined
                    ? null
                    : scalarString(line.list_unit_price),
            price_source:
                line.price_source === 'admin_list'
                    ? 'admin_list'
                    : 'individual',
            planning_notes: scalarString(line.planning_notes),
            booster: {
                amount: scalarString(line.booster_amount),
                starts_on: scalarString(line.booster_starts_on),
                ends_on: scalarString(line.booster_ends_on),
                planning_notes: scalarString(line.booster_planning_notes),
                price_source:
                    line.booster_price_source === 'admin_list' ||
                    line.booster_price_source === 'individual'
                        ? line.booster_price_source
                        : null,
                list_amount:
                    line.booster_list_amount === null ||
                    line.booster_list_amount === undefined
                        ? null
                        : scalarString(line.booster_list_amount),
            },
            sort: Number(line.sort ?? (index + 1) * 10),
        } satisfies SocialLineDraft;
    });

    const boosterModel: SocialBoosterModel =
        position.social_booster_model === 'legacy' ? 'legacy' : 'per_line';

    const boosterRaw = position.social_booster ?? {};
    // per_line: Aggregat nicht als editierbaren Legacy-Booster übernehmen (REV-03).
    const booster: SocialBoosterDraft =
        boosterModel === 'per_line'
            ? emptySocialBooster()
            : {
                  amount: scalarString(boosterRaw.amount),
                  starts_on: scalarString(boosterRaw.starts_on),
                  ends_on: scalarString(boosterRaw.ends_on),
                  planning_notes: scalarString(boosterRaw.planning_notes),
                  price_source:
                      boosterRaw.price_source === 'admin_list' ||
                      boosterRaw.price_source === 'individual'
                          ? boosterRaw.price_source
                          : null,
                  list_amount:
                      boosterRaw.list_amount === null ||
                      boosterRaw.list_amount === undefined
                          ? null
                          : scalarString(boosterRaw.list_amount),
              };

    const production = (position.production_lines ?? []).map((line, index) => ({
        client_key: scalarString(line.client_key, `prod-${index + 1}`),
        production_type: scalarString(
            line.production_type,
            'social_media_production',
        ),
        label: scalarString(line.label),
        quantity: scalarString(line.quantity, '1'),
        unit_price: scalarString(line.unit_price),
        remark: scalarString(line.remark),
        sort: Number(line.sort ?? (index + 1) * 10),
    }));

    return {
        social_groups: groups,
        social_lines: lines.length > 0 ? lines : [createEmptySocialLine()],
        social_booster: booster,
        social_booster_model: boosterModel,
        production_lines: production,
    };
}
