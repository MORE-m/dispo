import { afterEach, describe, expect, it, vi } from 'vitest';
import { JsonPostError, jsonPost } from './json-post';

describe('jsonPost Validierungsfehler', () => {
    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('humanisiert technische Laravel-Top-Level-Meldung, behält Status und Feldfehler', async () => {
        vi.stubGlobal(
            'fetch',
            vi.fn().mockResolvedValue({
                ok: false,
                status: 422,
                text: async () =>
                    JSON.stringify({
                        message:
                            'Positions.0.inventory_id ist erforderlich. (and 1 more error)',
                        errors: {
                            'positions.0.inventory_id': [
                                'Positions.0.inventory_id ist erforderlich.',
                            ],
                            'positions.0.advertising_medium_id': [
                                'Positions.0.advertising_medium_id ist erforderlich.',
                            ],
                        },
                    }),
            }),
        );

        const caught = await jsonPost('/kalkulationen/vorschau', {}).catch(
            (error: unknown) => error,
        );

        expect(caught).toBeInstanceOf(JsonPostError);
        const error = caught as JsonPostError;
        expect(error.status).toBe(422);
        expect(error.message).not.toMatch(
            /positions\.|inventory_id|more error/i,
        );
        expect(error.message).toContain('Inventar');
        expect(Object.keys(error.fieldErrors)).toEqual([
            'positions.0.inventory_id',
            'positions.0.advertising_medium_id',
        ]);
    });
});
