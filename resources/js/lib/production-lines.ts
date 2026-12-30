/**
 * BL-P5-02a / PRO-005: Spotproduktion und Sonstiges als Zusatzzeile.
 *
 * Spot: Listenpreis kommt vom Server. Abweichender vereinbarter Preis braucht Begründung.
 * Sonstiges: freier Einzelpreis ohne erfundenen Listenpreis.
 */
export type ProductionLineDraft = {
    client_key: string;
    /**
     * Spot: `spot_production` oder `other`.
     * Social (WP-P2-03): u. a. `social_media_production` / `external_costs` / `influencer_production`.
     */
    production_type: string;
    label: string;
    /** Eingabe als Text (Komma oder Punkt), Standard 0. */
    quantity: string;
    remark: string;
    /** Sonstiges und Spot-Überschreibung: vereinbarter Einzelpreis. */
    unit_price?: string;
    override_reason?: string;
    sort?: number;
    requires_adoption_confirmation?: boolean;
    adoption_confirmed?: boolean;
};

/** Server-Ergebnis je Zeile (read-only, außer vereinbartem Preis). */
export type ProductionLineResult = {
    client_key?: string | null;
    production_type?: string;
    label?: string;
    quantity?: string;
    unit_price?: string;
    list_unit_price?: string | null;
    override_reason?: string | null;
    line_gross?: string;
    nn_invest?: string;
    is_discountable?: boolean;
    is_ae_eligible?: boolean;
    production_price_list_id?: number | null;
    production_price_list_version?: string | null;
    price_source?: string | null;
    requires_adoption_confirmation?: boolean;
};

export type SavedProductionLine = {
    client_key: string | null;
    production_type?: string;
    label: string;
    quantity: string;
    remark: string | null;
    unit_price?: string;
    list_unit_price?: string | null;
    override_reason?: string | null;
    line_gross?: string;
    price_source?: string | null;
    requires_adoption_confirmation?: boolean;
};

export const DEFAULT_PRODUCTION_LABEL = 'Spotproduktion';
export const DEFAULT_OTHER_LABEL = 'Sonstiges';

export function newProductionLine(
    clientKey: string = crypto.randomUUID(),
    productionType: 'spot_production' | 'other' = 'spot_production',
): ProductionLineDraft {
    return {
        client_key: clientKey,
        production_type: productionType,
        label:
            productionType === 'other'
                ? DEFAULT_OTHER_LABEL
                : DEFAULT_PRODUCTION_LABEL,
        quantity: '0',
        remark: '',
        unit_price: productionType === 'other' ? '' : undefined,
        override_reason: '',
    };
}

export function productionLinesFromSaved(
    lines: SavedProductionLine[] | null | undefined,
): ProductionLineDraft[] {
    return (lines ?? []).map((line) => ({
        client_key: line.client_key ?? crypto.randomUUID(),
        production_type: line.production_type ?? 'spot_production',
        label: line.label,
        quantity: normalizeQuantityForDisplay(line.quantity),
        remark: line.remark ?? '',
        unit_price: line.unit_price,
        override_reason: line.override_reason ?? '',
        requires_adoption_confirmation:
            line.requires_adoption_confirmation ?? false,
        adoption_confirmed: !(line.requires_adoption_confirmation ?? false),
    }));
}

/** "2.0000" → "2", "2.5000" → "2.5". */
export function normalizeQuantityForDisplay(raw: string): string {
    if (!raw.includes('.')) {
        return raw;
    }

    return raw.replace(/0+$/, '').replace(/\.$/, '');
}

/** Payload: Spot sendet Preis nur bei Überschreibung; Sonstiges sendet den freien Preis. */
export function productionLinesPayload(
    lines: ProductionLineDraft[] | undefined,
): Array<{
    client_key: string;
    production_type: string;
    label: string;
    quantity: string;
    remark: string | null;
    sort: number;
    unit_price?: string;
    override_reason?: string | null;
    adoption_confirmed?: boolean;
}> {
    return (lines ?? []).map((line, sort) => {
        const type = line.production_type || 'spot_production';
        const payload: {
            client_key: string;
            production_type: string;
            label: string;
            quantity: string;
            remark: string | null;
            sort: number;
            unit_price?: string;
            override_reason?: string | null;
            adoption_confirmed?: boolean;
        } = {
            client_key: line.client_key,
            production_type: type,
            label:
                line.label.trim() === ''
                    ? type === 'other'
                        ? DEFAULT_OTHER_LABEL
                        : DEFAULT_PRODUCTION_LABEL
                    : line.label,
            quantity: line.quantity.trim() === '' ? '0' : line.quantity.trim(),
            remark: line.remark.trim() === '' ? null : line.remark,
            sort,
        };

        if (type === 'other' || (line.unit_price ?? '').trim() !== '') {
            payload.unit_price = (line.unit_price ?? '').trim();
        }
        if (type !== 'other' && (line.unit_price ?? '').trim() !== '') {
            payload.override_reason =
                (line.override_reason ?? '').trim() === ''
                    ? null
                    : (line.override_reason ?? '').trim();
        }
        if (line.requires_adoption_confirmation) {
            payload.adoption_confirmed = Boolean(line.adoption_confirmed);
        }

        return payload;
    });
}

/**
 * Nach Inventar- oder Jahreswechsel ohne Liste den zuletzt vereinbarten
 * Serverpreis in den Draft übernehmen, damit die individuelle Eingabe sichtbar
 * und speicherbar bleibt.
 */
export function hydrateIndividualProductionPrices(
    lines: ProductionLineDraft[],
    results?: ProductionLineResult[] | null,
): ProductionLineDraft[] {
    if (results == null || results.length === 0) {
        return lines;
    }

    let changed = false;
    const next = lines.map((line, index) => {
        const result = results[index];
        if (
            result == null ||
            result.price_source !== 'individual' ||
            (line.production_type || 'spot_production') === 'other' ||
            (line.unit_price ?? '').trim() !== ''
        ) {
            return line;
        }

        const price = (result.unit_price ?? '').trim();
        if (price === '') {
            return line;
        }

        changed = true;

        return {
            ...line,
            unit_price: price,
        };
    });

    return changed ? next : lines;
}

export function productionPriceSourceLabel(
    source: string | null | undefined,
): string {
    if (source === 'list') {
        return 'Listenpreis';
    }
    if (source === 'list_override') {
        return 'Abweichung vom Listenpreis';
    }
    if (source === 'individual') {
        return 'Individuell vereinbart';
    }

    return 'Noch nicht aufgelöst';
}

/**
 * PO-PRE-UAT-UX-03 Ergänzung: Produktion ist bei allen freigegebenen
 * Werbemitteln und Kalkulationsprofilen optional verfügbar.
 * Noch nicht freigegebene Medien werden dadurch nicht buchbar.
 */
export function productionSupported(input: {
    mediumKind: string | null | undefined;
    mediumCode?: string | null | undefined;
    methodKey: string | null | undefined;
    settlementMode: string | null | undefined;
}): boolean {
    void input;

    return true;
}
