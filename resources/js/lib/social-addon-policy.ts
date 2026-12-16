/**
 * SOCIAL-CONFIG-01/02: Anzeigelogik für Social-Zusatzbereiche und Booster-Standardbetrag.
 *
 * Der Server (SocialAddonPolicyService / SocialBoosterPricingService) bleibt maßgeblich und
 * validiert erneut. Diese Helfer spiegeln nur dessen Merge-Regeln für die Live-Anzeige:
 *  - kein Konfigurationssatz  => "optional" (kompatibel zum bisherigen Verhalten)
 *  - mehrere Leistungsarten   => stärkster Zustand gewinnt (Pflicht > Optional > Ausgeblendet)
 *  - bereits Erfasstes wird nie ausgeblendet/verworfen, sondern mit Hinweis angezeigt.
 */

export const SOCIAL_ADDON_KEYS = [
    'booster',
    'influencer_groups',
    'social_media_production',
    'influencer_production',
    'external_costs',
    'other',
] as const;

export type SocialAddonKey = (typeof SOCIAL_ADDON_KEYS)[number];
export type SocialAddonState = 'hidden' | 'optional' | 'required';
export type SocialAddonPolicyMap = Record<SocialAddonKey, SocialAddonState>;

export const SOCIAL_PRODUCTION_ADDON_KEYS = [
    'social_media_production',
    'external_costs',
    'influencer_production',
    'other',
] as const satisfies readonly SocialAddonKey[];

export type SocialProductionAddonKey =
    (typeof SOCIAL_PRODUCTION_ADDON_KEYS)[number];

export const SOCIAL_ADDON_LABELS: Record<SocialAddonKey, string> = {
    booster: 'Booster',
    influencer_groups: 'Influencer-Unterpositionen',
    social_media_production: 'Social-Media-Produktion',
    influencer_production: 'Influencer-Kosten',
    external_costs: 'Fremdkosten',
    other: 'Sonstiges',
};

type PartialPolicy = Partial<Record<string, string>>;

export type SocialAddonPolicyMeta = {
    default?: PartialPolicy | null;
    by_service_type_id?: Record<string, PartialPolicy> | PartialPolicy[] | null;
};

const STRENGTH: Record<SocialAddonState, number> = {
    hidden: 0,
    optional: 1,
    required: 2,
};

function toState(value: string | undefined): SocialAddonState {
    return value === 'hidden' || value === 'required' ? value : 'optional';
}

export function defaultAddonPolicies(): SocialAddonPolicyMap {
    return Object.fromEntries(
        SOCIAL_ADDON_KEYS.map((key) => [key, 'optional']),
    ) as SocialAddonPolicyMap;
}

export function combineAddonPolicies(
    sets: PartialPolicy[],
): SocialAddonPolicyMap {
    const out = defaultAddonPolicies();
    if (sets.length === 0) {
        return out;
    }
    for (const key of SOCIAL_ADDON_KEYS) {
        let best: SocialAddonState | null = null;
        for (const set of sets) {
            const state = toState(set[key]);
            if (best === null || STRENGTH[state] > STRENGTH[best]) {
                best = state;
            }
        }
        out[key] = best ?? 'optional';
    }
    return out;
}

/** Effektive Zustände einer Position anhand der gewählten Leistungsarten. */
export function effectiveAddonPolicies(
    meta: SocialAddonPolicyMeta | null | undefined,
    serviceTypeIds: Array<number | null | undefined>,
): SocialAddonPolicyMap {
    if (!meta) {
        return defaultAddonPolicies();
    }
    const ids = Array.from(
        new Set(
            serviceTypeIds.filter(
                (id): id is number => typeof id === 'number' && id > 0,
            ),
        ),
    );
    const byType = (meta.by_service_type_id ?? {}) as Record<
        string,
        PartialPolicy | undefined
    >;
    const sets = ids.map((id) => byType[String(id)] ?? meta.default ?? {});

    return sets.length === 0
        ? combineAddonPolicies([meta.default ?? {}])
        : combineAddonPolicies(sets);
}

export type AddonUiMode =
    /** nicht anzeigen (ausgeblendet und nichts erfasst) */
    | 'hidden'
    /** anzeigen, optional */
    | 'optional'
    /** anzeigen, Pflicht */
    | 'required'
    /** ausgeblendet laut Konfiguration, aber bereits erfasst => sichtbar mit Hinweis */
    | 'captured_hidden';

export function addonUiMode(
    state: SocialAddonState,
    hasContent: boolean,
): AddonUiMode {
    if (state === 'hidden') {
        return hasContent ? 'captured_hidden' : 'hidden';
    }
    return state;
}

export const CAPTURED_HIDDEN_HINT =
    'Für diese Konfiguration nicht vorgesehen. In gespeicherten Positionen bleiben bereits erfasste Kosten erhalten; in neuen Positionen bitte entfernen, sonst wird das Speichern abgelehnt.';

/** Zusatzkostenarten, die in der Auswahl einer Zeile angeboten werden (ausgeblendete nur, wenn bereits gewählt). */
export function selectableProductionTypes(
    policies: SocialAddonPolicyMap,
    currentType?: string | null,
): SocialProductionAddonKey[] {
    return SOCIAL_PRODUCTION_ADDON_KEYS.filter(
        (key) => policies[key] !== 'hidden' || key === currentType,
    );
}

/** Pflicht-Zusatzkostenarten ohne Zeile. */
export function missingRequiredProductionTypes(
    policies: SocialAddonPolicyMap,
    lines: Array<{ production_type: string }>,
): SocialProductionAddonKey[] {
    const present = new Set(lines.map((line) => line.production_type));
    return SOCIAL_PRODUCTION_ADDON_KEYS.filter(
        (key) => policies[key] === 'required' && !present.has(key),
    );
}

export function productionBlockVisible(
    policies: SocialAddonPolicyMap,
    lines: Array<{ production_type: string }>,
): boolean {
    return (
        lines.length > 0 ||
        SOCIAL_PRODUCTION_ADDON_KEYS.some((key) => policies[key] !== 'hidden')
    );
}

export type BoosterPriceRow = {
    social_booster_price_list_id: number;
    amount: string;
    version: string;
    year: number;
    revision_number: number;
};

export type BoosterPriceMeta = {
    general?: BoosterPriceRow | null;
    by_service_type_id?:
        | Record<string, BoosterPriceRow>
        | BoosterPriceRow[]
        | null;
    by_influencer_id?: Record<
        string,
        {
            general?: BoosterPriceRow | null;
            by_service_type_id?: Record<string, BoosterPriceRow> | null;
        }
    > | null;
};

/** SOCIAL-V2: Booster-Policy genau für eine Leistungsart (ohne Mischregel über alle Lines). */
export function addonPolicyForServiceType(
    meta: SocialAddonPolicyMeta | null | undefined,
    serviceTypeId: number | null | undefined,
    key: SocialAddonKey,
): SocialAddonState {
    if (!meta) {
        return 'optional';
    }
    if (typeof serviceTypeId === 'number' && serviceTypeId > 0) {
        const byType = (meta.by_service_type_id ?? {}) as Record<
            string,
            PartialPolicy | undefined
        >;
        const specific = byType[String(serviceTypeId)];
        if (specific?.[key]) {
            return toState(specific[key]);
        }
    }
    return toState(meta.default?.[key]);
}

/** SOCIAL-V2: Standardbetrag je Leistungszeile (+ optional Influencer). */
export function pickBoosterForLine(
    meta: BoosterPriceMeta | null | undefined,
    serviceTypeId: number | null | undefined,
    influencerId: number | null | undefined,
): BoosterPriceRow | null {
    if (!meta) {
        return null;
    }
    if (typeof influencerId === 'number' && influencerId > 0) {
        const inf = meta.by_influencer_id?.[String(influencerId)];
        if (inf) {
            if (
                typeof serviceTypeId === 'number' &&
                serviceTypeId > 0 &&
                inf.by_service_type_id?.[String(serviceTypeId)]
            ) {
                return inf.by_service_type_id[String(serviceTypeId)] ?? null;
            }
            if (inf.general) {
                return inf.general;
            }
        }
    }
    return pickBoosterDefault(
        meta,
        typeof serviceTypeId === 'number' ? [serviceTypeId] : [],
    );
}

function amountNumber(value: string): number {
    return Number(String(value).replace(',', '.'));
}

/**
 * Booster-Standardbetrag: spezifischer Betrag der Leistungsart(en), sofern eindeutig;
 * sonst allgemeiner Betrag; sonst keiner (freie Eingabe). Spiegelt SocialBoosterPricingService::pick.
 */
export function pickBoosterDefault(
    meta: BoosterPriceMeta | null | undefined,
    serviceTypeIds: Array<number | null | undefined>,
): BoosterPriceRow | null {
    if (!meta) {
        return null;
    }
    const byType = (meta.by_service_type_id ?? {}) as Record<
        string,
        BoosterPriceRow | undefined
    >;
    const ids = Array.from(
        new Set(
            serviceTypeIds.filter(
                (id): id is number => typeof id === 'number' && id > 0,
            ),
        ),
    );
    const specific = ids
        .map((id) => byType[String(id)])
        .filter((row): row is BoosterPriceRow => row !== undefined);

    if (specific.length > 0) {
        const first = specific[0];
        const same = specific.every(
            (row) => amountNumber(row.amount) === amountNumber(first.amount),
        );
        if (same) {
            return first;
        }
    }

    return meta.general ?? null;
}

export type BoosterPriceBadge = 'standard' | 'individual' | 'free' | 'none';

/**
 * Kennzeichnung des erfassten Boosters:
 *  standard   = Betrag entspricht dem Standardbetrag
 *  individual = abweichend vom Standardbetrag (Override)
 *  free       = kein Standardbetrag definiert, freie Eingabe
 *  none       = noch kein Betrag
 */
export function boosterPriceBadge(
    amount: string,
    standard: BoosterPriceRow | null,
): BoosterPriceBadge {
    const value = amountNumber(amount || '0');
    if (!Number.isFinite(value) || value <= 0) {
        return 'none';
    }
    if (!standard) {
        return 'free';
    }
    return value === amountNumber(standard.amount) ? 'standard' : 'individual';
}

export function formatEuro(amount: string): string {
    const value = amountNumber(amount);
    if (!Number.isFinite(value)) {
        return amount;
    }
    return value.toLocaleString('de-DE', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}
