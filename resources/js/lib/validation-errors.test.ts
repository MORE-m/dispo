import { describe, expect, it } from 'vitest';
import {
    firstValidationMessage,
    humanizeValidationMessage,
    mapValidationErrors,
} from './validation-errors';

describe('validation-errors', () => {
    it('replaces known validation keys with German text', () => {
        expect(humanizeValidationMessage('validation.min.numeric')).toBe(
            'Der Wert muss den Mindestwert erfüllen.',
        );
        expect(humanizeValidationMessage('validation.required')).toBe(
            'Dieses Feld ist erforderlich.',
        );
    });

    it('keeps already translated messages', () => {
        const message =
            'Die Spotanzahl muss mindestens 1 betragen.';
        expect(humanizeValidationMessage(message)).toBe(message);
    });

    it('maps unknown validation keys to a generic hint', () => {
        expect(humanizeValidationMessage('validation.custom_rule')).toBe(
            'Bitte prüfe die markierten Felder.',
        );
    });

    it('maps error bags without validation keys', () => {
        const mapped = mapValidationErrors({
            'positions.0.time_ranges.0.spot_count': 'validation.min.numeric',
            target_budget_nn: 'Das Zielbudget muss größer als 0 sein.',
        });

        expect(mapped['positions.0.time_ranges.0.spot_count'][0]).not.toContain(
            'validation.',
        );
        expect(mapped.target_budget_nn[0]).toBe(
            'Das Zielbudget muss größer als 0 sein.',
        );
        expect(firstValidationMessage(mapped)).toBe(
            'Der Wert muss den Mindestwert erfüllen.',
        );
    });

    it('humanisiert Laravel-Sammelmeldung mit Feldpfad und "more error"', () => {
        const message = humanizeValidationMessage(
            'Positions.0.inventory_id ist erforderlich. (and 1 more error)',
        );

        expect(message).toBe(
            'Bitte wähle ein Inventar aus. Weitere Angaben fehlen noch.',
        );
        expect(message).not.toMatch(/positions\.|inventory_id|more error/i);
    });

    it('humanisiert englische Feldmeldung mit Pfad', () => {
        expect(
            humanizeValidationMessage(
                'The positions.2.advertising_medium_id field is required.',
            ),
        ).toBe('Bitte wähle ein Werbemittel aus.');
    });

    it('nutzt für unbekannte Feldpfade einen generischen Hinweis', () => {
        expect(
            humanizeValidationMessage(
                'The positions.1.time_ranges.0.spot_count field must be at least 1. (and 3 more errors)',
            ),
        ).toBe('Bitte prüfe die markierten Felder.');
    });

    it('übersetzt nur den "more errors"-Zusatz bei Meldungen ohne Feldpfad', () => {
        expect(
            humanizeValidationMessage(
                'Das Zielbudget muss größer als 0 sein. (and 2 more errors)',
            ),
        ).toBe('Das Zielbudget muss größer als 0 sein. (und 2 weitere Fehler)');
    });
});
