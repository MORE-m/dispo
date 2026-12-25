import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import {
    DispoOrderInvoiceEndMonths,
    INVOICE_END_MONTH_OPTIONS,
} from '@/components/dispo-order-invoice-end-months';

const mockVisit = vi.fn();
const mockJsonPut = vi.fn();

vi.mock('@inertiajs/react', () => ({
    router: {
        visit: (...args: unknown[]) => mockVisit(...args),
        flushByCacheTags: vi.fn(),
        flush: vi.fn(),
    },
}));

vi.mock('@/lib/dispo-order-inertia-cache', async (importOriginal) => {
    const actual =
        await importOriginal<typeof import('@/lib/dispo-order-inertia-cache')>();

    return {
        ...actual,
        flushDispoOrderInertiaCache: vi.fn(),
    };
});

vi.mock('@/lib/json-post', async (importOriginal) => {
    const actual = await importOriginal<typeof import('@/lib/json-post')>();

    return {
        ...actual,
        jsonPut: (...args: unknown[]) => mockJsonPut(...args),
        JsonPostError: actual.JsonPostError,
    };
});

describe('DispoOrderInvoiceEndMonths', () => {
    afterEach(() => {
        cleanup();
    });

    beforeEach(() => {
        mockVisit.mockReset();
        mockJsonPut.mockReset();
        mockJsonPut.mockResolvedValue({
            message: 'ok',
            redirect: '/dispoauftraege/1',
        });
    });

    it('keeps german month labels and saves a year-month selection', async () => {
        render(
            <DispoOrderInvoiceEndMonths
                orderId={1}
                positionId={9}
                lockVersion={3}
                months={['2026-03']}
                suggestedMonths={['2026-03']}
                selectionSource="auto"
                periodState="concrete"
                canEdit
            />,
        );

        expect(INVOICE_END_MONTH_OPTIONS).toHaveLength(12);
        expect(screen.getByText('März 2026 ×')).toBeInTheDocument();
        expect(
            screen.getByTestId('dispo-order-invoice-end-source'),
        ).toHaveTextContent('Automatisch');

        fireEvent.change(
            screen.getByTestId('dispo-order-invoice-end-month-input'),
            { target: { value: '2026-04' } },
        );
        fireEvent.click(screen.getByTestId('dispo-order-invoice-end-add'));
        fireEvent.click(screen.getByTestId('dispo-order-invoice-end-save'));

        await waitFor(() => {
            expect(mockJsonPut).toHaveBeenCalledWith(
                '/dispoauftraege/1/positionen/9/rechnung-per-ende',
                {
                    lock_version: 3,
                    months: ['2026-03', '2026-04'],
                    restore_auto: false,
                },
            );
        });
    });

    it('requires unique year-months before saving historical values', async () => {
        render(
            <DispoOrderInvoiceEndMonths
                orderId={1}
                positionId={9}
                lockVersion={3}
                months={[3]}
                selectionSource="legacy"
                periodState="concrete"
                canEdit
            />,
        );

        expect(screen.getByText('März ×')).toBeInTheDocument();
        expect(
            screen.getByTestId('dispo-order-invoice-end-legacy-hint'),
        ).toBeInTheDocument();
        expect(screen.getByTestId('dispo-order-invoice-end-save')).toBeDisabled();

        fireEvent.change(
            screen.getByTestId('dispo-order-invoice-end-month-input'),
            { target: { value: '2027-03' } },
        );
        fireEvent.click(screen.getByTestId('dispo-order-invoice-end-add'));
        fireEvent.click(screen.getByTestId('dispo-order-invoice-end-save'));

        await waitFor(() => {
            expect(mockJsonPut).toHaveBeenCalledWith(
                '/dispoauftraege/1/positionen/9/rechnung-per-ende',
                {
                    lock_version: 3,
                    months: ['2027-03'],
                    restore_auto: false,
                },
            );
        });
    });

    it('renders historical month numbers without inventing a year', () => {
        render(
            <DispoOrderInvoiceEndMonths
                orderId={1}
                positionId={9}
                lockVersion={3}
                months={[1, 12]}
                monthLabels={['Januar', 'Dezember']}
                selectionSource="legacy"
                periodState="concrete"
                canEdit={false}
            />,
        );

        expect(
            screen.getByTestId('dispo-order-invoice-end-readonly'),
        ).toHaveTextContent('Januar, Dezember');
        expect(
            screen.queryByTestId('dispo-order-invoice-end-save'),
        ).not.toBeInTheDocument();
    });

    it('shows open-period hint', () => {
        render(
            <DispoOrderInvoiceEndMonths
                orderId={1}
                positionId={9}
                lockVersion={3}
                months={null}
                periodState="open"
                canEdit
            />,
        );

        expect(
            screen.getByTestId('dispo-order-invoice-end-hint-open'),
        ).toBeInTheDocument();
    });

    it('shows the required hint when concrete period has no months', () => {
        render(
            <DispoOrderInvoiceEndMonths
                orderId={1}
                positionId={9}
                lockVersion={3}
                months={null}
                periodState="concrete"
                canEdit
            />,
        );

        expect(
            screen.getByTestId('dispo-order-invoice-end-hint-required'),
        ).toBeInTheDocument();
    });
});
