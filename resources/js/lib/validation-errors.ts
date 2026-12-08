const VALIDATION_KEY_FALLBACKS: Record<string, string> = {
    'validation.min.numeric': 'Der Wert muss den Mindestwert erfüllen.',
    'validation.min.integer': 'Der Wert muss den Mindestwert erfüllen.',
    'validation.required': 'Dieses Feld ist erforderlich.',
    'validation.numeric': 'Bitte eine gültige Zahl eingeben.',
    'validation.integer': 'Bitte eine ganze Zahl eingeben.',
};

const FIELD_PATH_PATTERN =
    /\b[A-Za-z][A-Za-z0-9_]*(?:\.[A-Za-z0-9_]+)*\.\d+(?:\.[A-Za-z0-9_]+)*\b/;
const MORE_ERRORS_PATTERN =
    /\s*\(\s*(?:and|und)\s+(\d+)\s+(?:more\s+errors?|weitere[rn]?\s+Fehler)\s*\)\s*$/i;

const FIELD_PATH_MESSAGES: Record<string, string> = {
    inventory_id: 'Bitte wähle ein Inventar aus.',
    advertising_medium_id: 'Bitte wähle ein Werbemittel aus.',
};

function moreErrorsSuffix(count: number): string {
    return count === 1
        ? '(und 1 weiterer Fehler)'
        : `(und ${count} weitere Fehler)`;
}

/**
 * Laravel-Sammelmeldungen ("Positions.0.inventory_id ist erforderlich. (and 1 more error)")
 * in nutzerfreundliches Deutsch überführen. Server-Validierung bleibt unberührt.
 */
function humanizeTechnicalMessage(message: string): string {
    const moreMatch = message.match(MORE_ERRORS_PATTERN);
    const more = moreMatch ? Number(moreMatch[1]) : 0;
    const base = moreMatch ? message.replace(MORE_ERRORS_PATTERN, '') : message;
    const pathMatch = base.match(FIELD_PATH_PATTERN);

    if (!pathMatch) {
        return moreMatch ? `${base} ${moreErrorsSuffix(more)}` : message;
    }

    const lastSegment = pathMatch[0].split('.').pop() ?? '';
    const friendly =
        FIELD_PATH_MESSAGES[lastSegment] ??
        'Bitte prüfe die markierten Felder.';

    return more > 0 && FIELD_PATH_MESSAGES[lastSegment]
        ? `${friendly} Weitere Angaben fehlen noch.`
        : friendly;
}

export function humanizeValidationMessage(message: string): string {
    const trimmed = message.trim();
    if (trimmed === '') {
        return trimmed;
    }

    if (VALIDATION_KEY_FALLBACKS[trimmed]) {
        return VALIDATION_KEY_FALLBACKS[trimmed];
    }

    if (trimmed.startsWith('validation.')) {
        return 'Bitte prüfe die markierten Felder.';
    }

    return humanizeTechnicalMessage(trimmed);
}

export function mapValidationErrors(
    errors: Record<string, string | string[]>,
): Record<string, string[]> {
    const mapped: Record<string, string[]> = {};

    for (const [key, value] of Object.entries(errors)) {
        const messages = Array.isArray(value) ? value : [String(value)];
        mapped[key] = messages.map(humanizeValidationMessage);
    }

    return mapped;
}

export function firstValidationMessage(
    errors: Record<string, string[]>,
): string | null {
    for (const messages of Object.values(errors)) {
        if (messages.length > 0) {
            return humanizeValidationMessage(messages[0]);
        }
    }

    return null;
}
