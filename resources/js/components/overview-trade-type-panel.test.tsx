import { cleanup, render, screen } from '@testing-library/react';
import type { ReactNode } from 'react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { OverviewTradeTypePanel } from '@/components/overview-trade-type-panel';

vi.mock('@inertiajs/react', () => ({
    Link: ({
        href,
        children,
        ...props
    }: {
        href: string;
        children: ReactNode;
        [key: string]: unknown;
    }) => (
        <a href={href} {...props}>
            {children}
        </a>
    ),
    router: {
        get: vi.fn(),
    },
}));

describe('OverviewTradeTypePanel', () => {
    afterEach(() => {
        cleanup();
    });

    it('zeigt Werbewert-Labels und Gegengeschäftssummen', () => {
        render(
            <OverviewTradeTypePanel
                basePath="/kalkulationen"
                filters={{ trade_type: 'all', q: '' }}
                filteredTotals={{
                    media_gross: '420.00',
                    media_net: '370.00',
                    nn_invest: '320.00',
                    positions_count: 4,
                    value_kind: 'werbewert',
                }}
                barterTotals={{
                    media_gross: '150.00',
                    media_net: '130.00',
                    nn_invest: '110.00',
                    positions_count: 2,
                    value_kind: 'werbewert',
                }}
                pagination={{
                    current_page: 1,
                    last_page: 1,
                    per_page: 50,
                    total: 3,
                    from: 1,
                    to: 3,
                }}
                searchPlaceholder="Suche"
                testIdPrefix="calculations"
            />,
        );

        expect(
            screen.getByTestId('calculations-filtered-totals'),
        ).toHaveTextContent('Gefilterter Werbewert');
        expect(
            screen.getByTestId('calculations-filtered-totals'),
        ).toHaveTextContent('keine Faktura-Umsätze');
        expect(
            screen.getByTestId('calculations-filtered-totals'),
        ).toHaveTextContent('Entwürfe, Ablehnungen, Stornos, Revisionen');
        expect(
            screen.getByTestId('calculations-filtered-totals'),
        ).toHaveTextContent('Auftrags-N/N in der Liste bleibt getrennt');
        expect(
            screen.getByTestId('calculations-barter-totals'),
        ).toHaveTextContent('Gegengeschäftswerte (B)');
        expect(
            screen.getByTestId('calculations-barter-positions'),
        ).toHaveTextContent('2');
        expect(
            screen.getByTestId('calculations-filter-trade-type'),
        ).toHaveValue('all');
    });
});
