import { isFreePosition } from '@/lib/free-position-wizard';
import { isTkpPosition } from '@/lib/oa-tkp-wizard';

/**
 * Spot-/SWF-Preisjahr inkl. „keine aktive Liste“-Hinweis.
 * Nicht für OA-TKP (eigenes OA-Preislistenjahr).
 * Free Position zeigt ein eigenes Preisjahr für Produktionslisten.
 */
export function shouldShowSpotPriceYearControls(position: {
    calculation_method_key: string | null;
}): boolean {
    return !isTkpPosition(position);
}

export function shouldShowFreePriceYearControls(position: {
    calculation_method_key: string | null;
}): boolean {
    return isFreePosition(position);
}
