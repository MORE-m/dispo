import { Link, router } from '@inertiajs/react';
import { money } from '@/components/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

export type TradeTypeFilter = 'all' | 'barter' | 'regular';

export type OverviewFilters = {
    trade_type: TradeTypeFilter;
    q: string;
};

export type OverviewTotals = {
    media_gross: string;
    media_net: string;
    nn_invest: string;
    positions_count: number;
    value_kind: 'werbewert';
};

export type OverviewPagination = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
};

type Props = {
    basePath: string;
    filters: OverviewFilters;
    filteredTotals: OverviewTotals;
    barterTotals: OverviewTotals;
    pagination: OverviewPagination;
    searchPlaceholder: string;
    testIdPrefix: string;
};

function hrefFor(
    basePath: string,
    filters: OverviewFilters,
    page?: number,
): string {
    const params = new URLSearchParams();
    if (filters.trade_type !== 'all') {
        params.set('trade_type', filters.trade_type);
    }
    if (filters.q.trim() !== '') {
        params.set('q', filters.q.trim());
    }
    if (page != null && page > 1) {
        params.set('page', String(page));
    }
    const query = params.toString();

    return query === '' ? basePath : `${basePath}?${query}`;
}

export function OverviewTradeTypePanel({
    basePath,
    filters,
    filteredTotals,
    barterTotals,
    pagination,
    searchPlaceholder,
    testIdPrefix,
}: Props) {
    const visit = (patch: Partial<OverviewFilters>, page = 1) => {
        router.get(
            hrefFor(basePath, { ...filters, ...patch }, page),
            {},
            { preserveState: true, replace: true },
        );
    };

    return (
        <div
            className="flex flex-col gap-4"
            data-test={`${testIdPrefix}-filters`}
        >
            <div className="flex flex-wrap items-end gap-4 text-sm">
                <label className="flex flex-col gap-1">
                    <span className="text-muted-foreground text-xs font-medium">
                        Gegengeschäft
                    </span>
                    <select
                        className="rounded-md border px-2 py-1.5"
                        value={filters.trade_type}
                        onChange={(event) =>
                            visit({
                                trade_type: event.target
                                    .value as TradeTypeFilter,
                            })
                        }
                        data-test={`${testIdPrefix}-filter-trade-type`}
                    >
                        <option value="all">Alle</option>
                        <option value="barter">Nur Gegengeschäft (B)</option>
                        <option value="regular">Ohne Gegengeschäft</option>
                    </select>
                </label>
                <label className="flex min-w-[16rem] flex-1 flex-col gap-1">
                    <span className="text-muted-foreground text-xs font-medium">
                        Suche
                    </span>
                    <Input
                        defaultValue={filters.q}
                        placeholder={searchPlaceholder}
                        data-test={`${testIdPrefix}-filter-q`}
                        onKeyDown={(event) => {
                            if (event.key === 'Enter') {
                                visit({
                                    q: (event.target as HTMLInputElement).value,
                                });
                            }
                        }}
                    />
                </label>
                <Button
                    type="button"
                    variant="outline"
                    data-test={`${testIdPrefix}-filter-apply`}
                    onClick={() => {
                        const input = document.querySelector<HTMLInputElement>(
                            `[data-test="${testIdPrefix}-filter-q"]`,
                        );
                        visit({ q: input?.value ?? filters.q });
                    }}
                >
                    Filtern
                </Button>
            </div>

            <div
                className="grid gap-3 sm:grid-cols-2"
                data-test={`${testIdPrefix}-totals`}
            >
                <div
                    className="rounded-xl border px-4 py-3"
                    data-test={`${testIdPrefix}-filtered-totals`}
                >
                    <p className="text-muted-foreground text-xs font-semibold tracking-wide uppercase">
                        Gefilterter Werbewert
                    </p>
                    <p className="text-muted-foreground mt-1 text-xs">
                        Kalkulierte Positionswerte über alle sichtbaren Treffer
                        (inkl. Entwürfe, Ablehnungen, Stornos, Revisionen) ·
                        keine Faktura-Umsätze · Auftrags-N/N in der Liste bleibt
                        getrennt
                    </p>
                    <dl className="mt-3 grid grid-cols-2 gap-x-4 gap-y-1 text-sm">
                        <dt>Brutto</dt>
                        <dd
                            className="tabular-nums"
                            data-test={`${testIdPrefix}-filtered-gross`}
                        >
                            {money(filteredTotals.media_gross)}
                        </dd>
                        <dt>Netto</dt>
                        <dd
                            className="tabular-nums"
                            data-test={`${testIdPrefix}-filtered-net`}
                        >
                            {money(filteredTotals.media_net)}
                        </dd>
                        <dt>N/N</dt>
                        <dd
                            className="tabular-nums"
                            data-test={`${testIdPrefix}-filtered-nn`}
                        >
                            {money(filteredTotals.nn_invest)}
                        </dd>
                        <dt>Positionen</dt>
                        <dd
                            className="tabular-nums"
                            data-test={`${testIdPrefix}-filtered-positions`}
                        >
                            {filteredTotals.positions_count}
                        </dd>
                    </dl>
                </div>
                <div
                    className="rounded-xl border px-4 py-3"
                    data-test={`${testIdPrefix}-barter-totals`}
                >
                    <p className="text-muted-foreground text-xs font-semibold tracking-wide uppercase">
                        Gegengeschäftswerte (B)
                    </p>
                    <p className="text-muted-foreground mt-1 text-xs">
                        Nur Positionen mit Kennzeichen B · gemischte Aufträge
                        anteilig
                    </p>
                    <dl className="mt-3 grid grid-cols-2 gap-x-4 gap-y-1 text-sm">
                        <dt>Brutto</dt>
                        <dd
                            className="tabular-nums"
                            data-test={`${testIdPrefix}-barter-gross`}
                        >
                            {money(barterTotals.media_gross)}
                        </dd>
                        <dt>Netto</dt>
                        <dd
                            className="tabular-nums"
                            data-test={`${testIdPrefix}-barter-net`}
                        >
                            {money(barterTotals.media_net)}
                        </dd>
                        <dt>N/N</dt>
                        <dd
                            className="tabular-nums"
                            data-test={`${testIdPrefix}-barter-nn`}
                        >
                            {money(barterTotals.nn_invest)}
                        </dd>
                        <dt>Positionen</dt>
                        <dd
                            className="tabular-nums"
                            data-test={`${testIdPrefix}-barter-positions`}
                        >
                            {barterTotals.positions_count}
                        </dd>
                    </dl>
                </div>
            </div>

            <div
                className="text-muted-foreground flex flex-wrap items-center gap-3 text-sm"
                data-test={`${testIdPrefix}-pagination`}
            >
                <span>
                    {pagination.total === 0
                        ? 'Keine Treffer'
                        : `${pagination.from}–${pagination.to} von ${pagination.total}`}
                </span>
                {pagination.current_page > 1 ? (
                    <Button variant="outline" size="sm" asChild>
                        <Link
                            href={hrefFor(
                                basePath,
                                filters,
                                pagination.current_page - 1,
                            )}
                            data-test={`${testIdPrefix}-pagination-prev`}
                        >
                            Zurück
                        </Link>
                    </Button>
                ) : null}
                {pagination.current_page < pagination.last_page ? (
                    <Button variant="outline" size="sm" asChild>
                        <Link
                            href={hrefFor(
                                basePath,
                                filters,
                                pagination.current_page + 1,
                            )}
                            data-test={`${testIdPrefix}-pagination-next`}
                        >
                            Weiter
                        </Link>
                    </Button>
                ) : null}
            </div>
        </div>
    );
}
