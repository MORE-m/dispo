import { Head, Link, router } from '@inertiajs/react';
import { EmptyState } from '@/components/feedback/states';
import PageHeader from '@/components/heading-page';
import { Button } from '@/components/ui/button';

type InventoryOption = {
    id: number;
    name: string;
    code: string;
    type: string;
    type_label: string;
};

type ScheduleRow = {
    id: number;
    price_year: number;
    scope: string;
    scope_label: string;
    inventory_name: string | null;
    inventory_type_label: string | null;
    version_number: number;
    status: string;
    status_label: string;
    band_count: number;
    updated_at: string | null;
    activated_at: string | null;
    standard_available: boolean;
    individual_deviation: boolean;
};

type Filters = {
    status: string;
    scope: string;
    year: number | null;
    inventory_id: number | null;
};

function filterHref(filters: Filters, patch: Partial<Filters>): string {
    const next = { ...filters, ...patch };
    const params = new URLSearchParams();
    if (next.status !== 'all') params.set('status', next.status);
    if (next.scope !== 'all') params.set('scope', next.scope);
    if (next.year) params.set('year', String(next.year));
    if (next.inventory_id)
        params.set('inventory_id', String(next.inventory_id));
    const query = params.toString();
    return query === ''
        ? '/administration/spotlaengenindex'
        : `/administration/spotlaengenindex?${query}`;
}

export default function SpotLengthIndexAdminIndex({
    schedules,
    inventories,
    filters,
    currentYear,
    yearReadiness,
}: {
    schedules: ScheduleRow[];
    inventories: InventoryOption[];
    filters: Filters;
    currentYear: number;
    yearReadiness: Array<{
        price_year: number;
        standard_available: boolean;
        individual_count: number;
    }>;
}) {
    return (
        <>
            <Head title="Spotlängenindex" />
            <div className="flex flex-1 flex-col gap-6 p-6">
                <PageHeader
                    title="Spotlängenindex"
                    description="Höchstens eine aktive Standardstaffel je Preisjahr und höchstens eine aktive individuelle Staffel je Inventar. Aktivierte Versionen bleiben unveränderlich."
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Button variant="outline" asChild>
                                <Link href="/administration">
                                    Administration
                                </Link>
                            </Button>
                            <Button asChild>
                                <Link
                                    href="/administration/spotlaengenindex/neu"
                                    data-test="spot-length-index-create-link"
                                >
                                    Staffel anlegen
                                </Link>
                            </Button>
                            <Button variant="outline" asChild>
                                <Link
                                    href={`/administration/spotlaengenindex/neu?price_year=${currentYear + 1}`}
                                >
                                    Neues Preisjahr
                                </Link>
                            </Button>
                        </div>
                    }
                />

                <div className="grid gap-2 text-sm">
                    {yearReadiness.map((row) => (
                        <p key={row.price_year}>
                            Preisjahr {row.price_year}: Standardstaffel{' '}
                            {row.standard_available ? 'aktiv' : 'fehlt'}
                            {row.individual_count > 0
                                ? ` · ${row.individual_count} individuelle Abweichung${row.individual_count === 1 ? '' : 'en'}`
                                : ''}
                        </p>
                    ))}
                </div>

                <div className="flex flex-wrap gap-4 text-sm">
                    <label className="flex items-center gap-2">
                        Status
                        <select
                            className="rounded-md border px-2 py-1"
                            value={filters.status}
                            onChange={(event) =>
                                router.get(
                                    filterHref(filters, {
                                        status: event.target.value,
                                    }),
                                )
                            }
                        >
                            <option value="all">Alle</option>
                            <option value="draft">Entwurf</option>
                            <option value="active">Aktiv</option>
                            <option value="archived">Archiviert</option>
                        </select>
                    </label>
                    <label className="flex items-center gap-2">
                        Geltungsbereich
                        <select
                            className="rounded-md border px-2 py-1"
                            value={filters.scope}
                            onChange={(event) =>
                                router.get(
                                    filterHref(filters, {
                                        scope: event.target.value,
                                    }),
                                )
                            }
                        >
                            <option value="all">Alle</option>
                            <option value="standard">Standard</option>
                            <option value="inventory">Individuell</option>
                        </select>
                    </label>
                    <label className="flex items-center gap-2">
                        Preisjahr
                        <input
                            type="number"
                            className="w-24 rounded-md border px-2 py-1"
                            defaultValue={filters.year ?? ''}
                            placeholder={String(currentYear)}
                            onBlur={(event) => {
                                const raw = event.target.value.trim();
                                router.get(
                                    filterHref(filters, {
                                        year:
                                            raw === ''
                                                ? null
                                                : Number(raw) || null,
                                    }),
                                );
                            }}
                        />
                    </label>
                    <label className="flex items-center gap-2">
                        Inventar
                        <select
                            className="rounded-md border px-2 py-1"
                            value={filters.inventory_id ?? ''}
                            onChange={(event) =>
                                router.get(
                                    filterHref(filters, {
                                        inventory_id: event.target.value
                                            ? Number(event.target.value)
                                            : null,
                                    }),
                                )
                            }
                        >
                            <option value="">Alle</option>
                            {inventories.map((inventory) => (
                                <option key={inventory.id} value={inventory.id}>
                                    {inventory.name} ({inventory.type_label})
                                </option>
                            ))}
                        </select>
                    </label>
                </div>

                {schedules.length === 0 ? (
                    <EmptyState
                        title="Keine Staffeln"
                        description="Für das gewählte Filterkriterium ist keine Spotlängenindex-Staffel vorhanden."
                    />
                ) : (
                    <div className="overflow-x-auto rounded-xl border">
                        <table className="w-full text-left text-sm">
                            <thead className="bg-muted/40">
                                <tr>
                                    <th className="px-3 py-2">Preisjahr</th>
                                    <th className="px-3 py-2">Geltung</th>
                                    <th className="px-3 py-2">Inventar</th>
                                    <th className="px-3 py-2">Version</th>
                                    <th className="px-3 py-2">Status</th>
                                    <th className="px-3 py-2">Bereiche</th>
                                    <th className="px-3 py-2">Standard</th>
                                    <th className="px-3 py-2">
                                        Letzte Änderung
                                    </th>
                                    <th className="px-3 py-2">Aktiviert</th>
                                    <th className="px-3 py-2"></th>
                                </tr>
                            </thead>
                            <tbody>
                                {schedules.map((row) => (
                                    <tr key={row.id} className="border-t">
                                        <td className="px-3 py-2">
                                            {row.price_year}
                                        </td>
                                        <td className="px-3 py-2">
                                            {row.scope_label}
                                        </td>
                                        <td className="px-3 py-2">
                                            {row.inventory_name ??
                                                'Senderübergreifend'}
                                            {row.inventory_type_label
                                                ? ` · ${row.inventory_type_label}`
                                                : ''}
                                        </td>
                                        <td className="px-3 py-2">
                                            {row.version_number}
                                        </td>
                                        <td className="px-3 py-2">
                                            {row.status_label}
                                        </td>
                                        <td className="px-3 py-2">
                                            {row.band_count}
                                        </td>
                                        <td className="px-3 py-2">
                                            {row.standard_available
                                                ? 'vorhanden'
                                                : 'fehlt'}
                                            {row.individual_deviation
                                                ? ' · Abweichung'
                                                : ''}
                                        </td>
                                        <td className="px-3 py-2">
                                            {row.updated_at ?? '–'}
                                        </td>
                                        <td className="px-3 py-2">
                                            {row.activated_at ?? '–'}
                                        </td>
                                        <td className="px-3 py-2">
                                            <Link
                                                className="underline"
                                                href={`/administration/spotlaengenindex/${row.id}`}
                                            >
                                                Öffnen
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </>
    );
}
