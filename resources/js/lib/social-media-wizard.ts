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
    sort: number;
};

export type SocialGroupDraft = {
    client_key: string;
    label: string;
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

export type SocialMediaDraftFields = {
    social_groups: SocialGroupDraft[];
    social_lines: SocialLineDraft[];
    social_booster: SocialBoosterDraft;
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
    'social_groups' | 'social_lines' | 'social_booster'
> {
    return {
        social_groups: [],
        social_lines: [],
        social_booster: emptySocialBooster(),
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
        sort,
    };
}

export function createEmptySocialGroup(sort = 10): SocialGroupDraft {
    return {
        client_key: newClientKey('group'),
        label: '',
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
                  ...emptySocialMediaDraftFields(),
                  social_lines: [createEmptySocialLine()],
                  ...clearedForeignFieldsForSocial(priceYear),
              };
    }

    return previousIsSocial ? emptySocialMediaDraftFields() : {};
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
    production_lines: SocialMediaDraftFields['production_lines'];
    dynamic_field_values: Record<
        string,
        string | number | boolean | null | Record<string, string | null>
    >;
}) {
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
        social_groups: position.social_groups.map((g) => ({
            client_key: g.client_key,
            label: g.label,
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
            sort: line.sort,
        })),
        social_booster: {
            amount: (position.social_booster.amount || '0').replace(',', '.'),
            starts_on: position.social_booster.starts_on || null,
            ends_on: position.social_booster.ends_on || null,
            planning_notes: position.social_booster.planning_notes || null,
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
    production_lines?: Array<Record<string, unknown>> | null;
}): SocialMediaDraftFields {
    const groups = (position.social_groups ?? []).map((g, index) => ({
        client_key: scalarString(g.client_key, `group-${index + 1}`),
        label: scalarString(g.label),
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
            sort: Number(line.sort ?? (index + 1) * 10),
        } satisfies SocialLineDraft;
    });

    const boosterRaw = position.social_booster ?? {};
    const booster: SocialBoosterDraft = {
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
        production_lines: production,
    };
}
