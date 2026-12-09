import {
    cleanup,
    fireEvent,
    render,
    screen,
    waitFor,
} from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import SocialMediaEditor from '@/components/social-media-editor';
import {
    createEmptySocialLine,
    emptySocialMediaDraftFields,
    type SocialMediaDraftFields,
} from '@/lib/social-media-wizard';

const POSITION = 0;

function metadata(overrides: Record<string, unknown> = {}) {
    return {
        service_types: [
            {
                id: 1,
                code: 'story',
                name: 'Story',
                unit: 'piece',
                unit_label: 'Stück',
            },
            {
                id: 2,
                code: 'reel',
                name: 'Reel',
                unit: 'piece',
                unit_label: 'Stück',
            },
        ],
        prices_by_service_type_id: {},
        addon_policies: { default: {}, by_service_type_id: [] },
        booster_prices: { general: null, by_service_type_id: [] },
        ...overrides,
    };
}

function mockMetadata(body: unknown) {
    vi.stubGlobal(
        'fetch',
        vi.fn().mockResolvedValue({ ok: true, json: async () => body }),
    );
}

function draft(
    patch: Partial<SocialMediaDraftFields> = {},
): SocialMediaDraftFields {
    return {
        ...emptySocialMediaDraftFields(),
        social_lines: [
            { ...createEmptySocialLine(), social_service_type_id: 1 },
        ],
        ...patch,
    };
}

function renderEditor(
    position: SocialMediaDraftFields,
    onChange = vi.fn(),
    fieldErrors: Record<string, string> = {},
) {
    render(
        <SocialMediaEditor
            positionIndex={POSITION}
            inventoryId={5}
            advertisingMediumId={9}
            priceYear={2027}
            position={position}
            fieldErrors={fieldErrors}
            canEdit
            onChange={onChange}
        />,
    );
    return onChange;
}

describe('SocialMediaEditor Zusatzbereiche (SOCIAL-CONFIG-01/02)', () => {
    beforeEach(() => vi.unstubAllGlobals());
    afterEach(() => cleanup());

    it('zeigt ohne Konfiguration alle Zusatzbereiche wie bisher (Booster, Zusatzkosten, Influencer)', async () => {
        mockMetadata(metadata());
        renderEditor(draft());
        await waitFor(() => expect(fetch).toHaveBeenCalled());

        expect(screen.getByTestId('social-booster-0')).toBeInTheDocument();
        expect(
            screen.getByTestId('social-add-production-0'),
        ).toBeInTheDocument();
        expect(
            screen.getByText(/Influencer-Unterpositionen/),
        ).toBeInTheDocument();
        expect(screen.queryByText('Pflicht')).not.toBeInTheDocument();
    });

    it('blendet ausgeblendeten Booster, Influencer und Zusatzkosten für neue Positionen aus', async () => {
        mockMetadata(
            metadata({
                addon_policies: {
                    default: {
                        booster: 'hidden',
                        influencer_groups: 'hidden',
                        social_media_production: 'hidden',
                        influencer_production: 'hidden',
                        external_costs: 'hidden',
                        other: 'hidden',
                    },
                    by_service_type_id: {},
                },
            }),
        );
        renderEditor(draft());

        await waitFor(() =>
            expect(
                screen.queryByTestId('social-booster-0'),
            ).not.toBeInTheDocument(),
        );
        expect(
            screen.queryByTestId('social-add-production-0'),
        ).not.toBeInTheDocument();
        expect(
            screen.queryByText(/Influencer-Unterpositionen/),
        ).not.toBeInTheDocument();
    });

    it('markiert Pflicht-Booster und meldet fehlende Pflicht-Zusatzkosten', async () => {
        mockMetadata(
            metadata({
                addon_policies: {
                    default: {
                        booster: 'required',
                        external_costs: 'required',
                    },
                    by_service_type_id: {},
                },
            }),
        );
        renderEditor(draft());

        await waitFor(() =>
            expect(screen.getByTestId('social-booster-0')).toHaveAttribute(
                'data-addon-state',
                'required',
            ),
        );
        expect(screen.getAllByText('Pflicht').length).toBeGreaterThan(0);
        expect(
            screen.getByTestId('social-production-required-0'),
        ).toHaveTextContent('Fremdkosten ist Pflicht');
    });

    it('reagiert auf Leistungsart-Wechsel und zeigt bereits erfassten Booster mit Hinweis statt ihn zu verwerfen', async () => {
        mockMetadata(
            metadata({
                addon_policies: {
                    default: {},
                    by_service_type_id: {
                        '1': { booster: 'optional' },
                        '2': { booster: 'hidden' },
                    },
                },
            }),
        );
        const withBooster = draft({
            social_lines: [
                { ...createEmptySocialLine(), social_service_type_id: 2 },
            ],
            social_booster: {
                amount: '100',
                starts_on: '',
                ends_on: '',
                planning_notes: '',
            },
        });
        const onChange = renderEditor(withBooster);

        await waitFor(() =>
            expect(
                screen.getByTestId('social-booster-captured-hint-0'),
            ).toBeInTheDocument(),
        );
        // Betrag bleibt im Entwurf stehen (kein onChange durch die Konfigurationsänderung).
        expect(screen.getByTestId('social-booster-amount-0')).toHaveValue(
            '100',
        );
        expect(onChange).not.toHaveBeenCalled();

        fireEvent.click(screen.getByTestId('social-booster-remove-0'));
        expect(onChange).toHaveBeenCalledWith({
            social_booster: expect.objectContaining({ amount: '' }),
        });
    });

    it('füllt beim bewussten Hinzufügen den Booster-Standardbetrag vor', async () => {
        mockMetadata(
            metadata({
                booster_prices: {
                    general: {
                        social_booster_price_list_id: 3,
                        amount: '150.00',
                        version: '2',
                        year: 2027,
                        revision_number: 2,
                    },
                    by_service_type_id: [],
                },
            }),
        );
        const onChange = renderEditor(draft());

        const add = await screen.findByTestId('social-booster-add-0');
        expect(add).toHaveTextContent('150,00');
        fireEvent.click(add);
        expect(onChange).toHaveBeenCalledWith({
            social_booster: expect.objectContaining({ amount: '150.00' }),
        });
    });

    it('kennzeichnet Standardbetrag, Abweichung und freie Eingabe ohne Standard', async () => {
        mockMetadata(
            metadata({
                booster_prices: {
                    general: {
                        social_booster_price_list_id: 3,
                        amount: '150.00',
                        version: '1',
                        year: 2027,
                        revision_number: 1,
                    },
                    by_service_type_id: [],
                },
            }),
        );
        const booster = (amount: string) =>
            draft({
                social_booster: {
                    amount,
                    starts_on: '',
                    ends_on: '',
                    planning_notes: '',
                },
            });

        renderEditor(booster('150.00'));
        await waitFor(() =>
            expect(
                screen.getByTestId('social-booster-price-badge-0'),
            ).toHaveAttribute('data-badge', 'standard'),
        );
        cleanup();

        renderEditor(booster('175.00'));
        await waitFor(() =>
            expect(
                screen.getByTestId('social-booster-price-badge-0'),
            ).toHaveAttribute('data-badge', 'individual'),
        );
        cleanup();

        mockMetadata(metadata());
        renderEditor(booster('120.00'));
        await waitFor(() =>
            expect(
                screen.getByTestId('social-booster-price-badge-0'),
            ).toHaveAttribute('data-badge', 'free'),
        );
        // freie Eingabe möglich: kein Standard-Button
        expect(
            screen.queryByTestId('social-booster-apply-standard-0'),
        ).not.toBeInTheDocument();
    });

    it('zeigt Serverfehler zum Booster an', async () => {
        mockMetadata(
            metadata({
                addon_policies: {
                    default: { booster: 'required' },
                    by_service_type_id: [],
                },
            }),
        );
        renderEditor(draft(), vi.fn(), {
            'positions.0.social_booster.amount':
                'Booster ist für diese Social-Konfiguration Pflicht (Betrag größer 0 erforderlich).',
        });
        expect(
            await screen.findByTestId('social-booster-error-0'),
        ).toHaveTextContent('Pflicht');
    });
});
