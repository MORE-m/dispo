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
        influencers: [],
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

describe('SocialMediaEditor Line-Booster (REV-01/02, SOCIAL-CONFIG-01/02)', () => {
    beforeEach(() => vi.unstubAllGlobals());
    afterEach(() => cleanup());

    it('zeigt Line-Booster und Zusatzkosten; kein positionsweiter Legacy-Booster bei per_line', async () => {
        mockMetadata(metadata());
        renderEditor(draft());
        await waitFor(() => expect(fetch).toHaveBeenCalled());

        expect(
            screen.getByTestId('social-line-booster-0-0'),
        ).toBeInTheDocument();
        expect(
            screen.queryByTestId('social-booster-0'),
        ).not.toBeInTheDocument();
        expect(
            screen.getByTestId('social-add-production-0'),
        ).toBeInTheDocument();
        expect(screen.queryByText('Pflicht')).not.toBeInTheDocument();
    });

    it('blendet ausgeblendeten Line-Booster und Zusatzkosten für neue Positionen aus', async () => {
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
                screen.queryByTestId('social-line-booster-0-0'),
            ).not.toBeInTheDocument(),
        );
        expect(
            screen.queryByTestId('social-add-production-0'),
        ).not.toBeInTheDocument();
        expect(screen.queryByTestId('social-booster-0')).not.toBeInTheDocument();
    });

    it('markiert Pflicht-Line-Booster und meldet fehlende Pflicht-Zusatzkosten', async () => {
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
            expect(screen.getByTestId('social-line-booster-0-0')).toHaveAttribute(
                'data-addon-state',
                'required',
            ),
        );
        expect(screen.getAllByText('Pflicht').length).toBeGreaterThan(0);
        expect(
            screen.getByTestId('social-production-required-0'),
        ).toHaveTextContent('Fremdkosten ist Pflicht');
    });

    it('zeigt bereits erfassten Line-Booster bei Hidden-Policy als captured_hidden statt zu verwerfen', async () => {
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
                {
                    ...createEmptySocialLine(),
                    social_service_type_id: 2,
                    booster: {
                        amount: '100',
                        starts_on: '',
                        ends_on: '',
                        planning_notes: '',
                        list_amount: null,
                        price_source: 'individual',
                    },
                },
            ],
        });
        const onChange = renderEditor(withBooster);

        await waitFor(() =>
            expect(screen.getByTestId('social-line-booster-0-0')).toHaveAttribute(
                'data-addon-state',
                'captured_hidden',
            ),
        );
        expect(
            screen.getByTestId('social-line-booster-amount-0-0'),
        ).toHaveValue('100');
        expect(onChange).not.toHaveBeenCalled();
    });

    it('füllt beim bewussten Hinzufügen den Line-Booster-Standardbetrag vor', async () => {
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

        const add = await screen.findByTestId('social-line-booster-add-0-0');
        fireEvent.click(add);
        expect(onChange).toHaveBeenCalledWith(
            expect.objectContaining({
                social_lines: [
                    expect.objectContaining({
                        booster: expect.objectContaining({
                            amount: '150.00',
                        }),
                    }),
                ],
            }),
        );
    });

    it('öffnet Line-Booster ohne Standard und erlaubt freie Eingabe (REV-02)', async () => {
        mockMetadata(metadata());
        const onChange = renderEditor(draft());

        const add = await screen.findByTestId('social-line-booster-add-0-0');
        fireEvent.click(add);
        expect(onChange).toHaveBeenCalledWith(
            expect.objectContaining({
                social_lines: [
                    expect.objectContaining({
                        booster: expect.objectContaining({ amount: '' }),
                    }),
                ],
            }),
        );

        // Nach Öffnen mit Betrag: Felder sichtbar
        cleanup();
        renderEditor(
            draft({
                social_lines: [
                    {
                        ...createEmptySocialLine(),
                        social_service_type_id: 1,
                        booster: {
                            amount: '42.50',
                            starts_on: '',
                            ends_on: '',
                            planning_notes: '',
                            list_amount: null,
                            price_source: 'individual',
                        },
                    },
                ],
            }),
        );
        expect(
            await screen.findByTestId('social-line-booster-amount-0-0'),
        ).toHaveValue('42.50');
    });

    it('zeigt Serverfehler zum Line-Booster an', async () => {
        mockMetadata(
            metadata({
                addon_policies: {
                    default: { booster: 'required' },
                    by_service_type_id: [],
                },
            }),
        );
        renderEditor(draft(), vi.fn(), {
            'positions.0.social_lines.0.booster_amount':
                'Booster ist für diese Leistungsart Pflicht (Betrag größer 0 erforderlich).',
        });
        expect(
            await screen.findByTestId('social-line-booster-0-0'),
        ).toBeInTheDocument();
        expect(screen.getByText(/Pflicht/)).toBeInTheDocument();
    });

    it('bewahrt individuellen Line-Booster beim Hinzufügen einer zweiten Leistungszeile', async () => {
        mockMetadata(metadata());
        const onChange = vi.fn();
        const line = {
            ...createEmptySocialLine(10),
            social_service_type_id: 1,
            unit_price: '200',
            booster: {
                amount: '100',
                starts_on: '',
                ends_on: '',
                planning_notes: '',
                list_amount: null,
                price_source: 'individual' as const,
            },
        };
        renderEditor(
            draft({
                social_lines: [line],
            }),
            onChange,
        );
        await waitFor(() => expect(fetch).toHaveBeenCalled());
        expect(
            screen.getByTestId('social-line-booster-amount-0-0'),
        ).toHaveValue('100');

        fireEvent.click(screen.getByTestId('social-add-line-0'));

        expect(onChange).toHaveBeenCalled();
        const last = onChange.mock.calls.at(-1)?.[0] as {
            social_lines: Array<{ booster?: { amount?: string } }>;
        };
        expect(last.social_lines).toHaveLength(2);
        expect(last.social_lines[0]?.booster?.amount).toBe('100');
    });

    it('zeigt Legacy-Booster nur bei social_booster_model=legacy', async () => {
        mockMetadata(metadata());
        renderEditor(
            draft({
                social_booster_model: 'legacy',
                social_booster: {
                    amount: '100',
                    starts_on: '',
                    ends_on: '',
                    planning_notes: '',
                },
            }),
        );
        await waitFor(() =>
            expect(screen.getByTestId('social-booster-0')).toBeInTheDocument(),
        );
        expect(screen.getByTestId('social-booster-amount-0')).toHaveValue(
            '100',
        );
    });
});
