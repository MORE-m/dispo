/**
 * SPT-010: Single-Spots über 45 Sekunden bleiben plan- und kalkulierbar.
 * Der Wizard zeigt nur einen Hinweis, keine Sperre und keinen Validierungsfehler.
 * PO-SPOT-SINGLE-1: `spot_single`; WP-P2-06: SWF-Singles auf demselben Spot-Classic-Pfad.
 */
export const SPT_010_LONG_SPOT_HINT =
    'Hinweis: Single-Spots über 45 Sekunden bleiben plan- und kalkulierbar (SPT-010).';

const SPT_010_MEDIUM_CODES = new Set([
    'spot_single',
    'influencer_single_spot',
    'visual_single_spot',
]);

export function spotLengthSpt010Hint(
    lengthSeconds: number,
    mediumCode?: string | null,
): string | undefined {
    if (!mediumCode || !SPT_010_MEDIUM_CODES.has(mediumCode)) {
        return undefined;
    }

    return lengthSeconds > 45 ? SPT_010_LONG_SPOT_HINT : undefined;
}
