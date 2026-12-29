import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { ErrorState, SuccessState } from '@/components/feedback/states';
import PageHeader from '@/components/heading-page';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type Band = {
    min_seconds: number;
    max_seconds: number | null;
    index_value: string;
};

type Schedule = {
    id: number;
    price_year: number;
    scope: string;
    scope_label: string;
    inventory_name: string | null;
    version_number: number;
    status: string;
    status_label: string;
    lock_version: number;
    editable: boolean;
    notes: string | null;
    bands: Band[];
};

export default function SpotLengthIndexShow({
    schedule,
    history,
    versions,
    standardAvailable,
}: {
    schedule: Schedule;
    history: Array<{ id: number; action: string; created_at: string | null }>;
    versions: Array<{
        id: number;
        version_number: number;
        status_label: string;
    }>;
    standardAvailable: boolean;
    inventories: unknown[];
}) {
    const flash = usePage().props.flash as {
        success?: string;
        error?: string;
    };
    const form = useForm({
        lock_version: schedule.lock_version,
        notes: schedule.notes ?? '',
        bands: schedule.bands,
    });

    return (
        <>
            <Head title={`Spotlängenindex ${schedule.price_year}`} />
            <div className="flex flex-1 flex-col gap-6 p-6">
                <PageHeader
                    title={`${schedule.scope_label} ${schedule.price_year} · Version ${schedule.version_number}`}
                    description={`${schedule.inventory_name ?? 'Senderübergreifend'} · ${schedule.status_label}`}
                    actions={
                        <Button variant="outline" asChild>
                            <Link href="/administration/spotlaengenindex">
                                Übersicht
                            </Link>
                        </Button>
                    }
                />
                {flash.success ? (
                    <SuccessState message={flash.success} />
                ) : null}
                {flash.error ? <ErrorState message={flash.error} /> : null}

                <p className="text-sm">
                    Standardstaffel {schedule.price_year}:{' '}
                    {standardAvailable ? 'aktiv vorhanden' : 'fehlt'}
                </p>

                <form
                    className="grid max-w-3xl gap-3"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.put(
                            `/administration/spotlaengenindex/${schedule.id}`,
                        );
                    }}
                >
                    {form.data.bands.map((band, index) => (
                        <div key={index} className="grid grid-cols-4 gap-2">
                            <Input
                                disabled={!schedule.editable}
                                value={String(band.min_seconds)}
                                onChange={(event) => {
                                    const bands = [...form.data.bands];
                                    bands[index] = {
                                        ...band,
                                        min_seconds: Number(event.target.value),
                                    };
                                    form.setData('bands', bands);
                                }}
                            />
                            <Input
                                disabled={!schedule.editable}
                                value={
                                    band.max_seconds === null
                                        ? ''
                                        : String(band.max_seconds)
                                }
                                placeholder="unbegrenzt"
                                onChange={(event) => {
                                    const bands = [...form.data.bands];
                                    bands[index] = {
                                        ...band,
                                        max_seconds:
                                            event.target.value === ''
                                                ? null
                                                : Number(event.target.value),
                                    };
                                    form.setData('bands', bands);
                                }}
                            />
                            <Input
                                disabled={!schedule.editable}
                                value={String(band.index_value)}
                                onChange={(event) => {
                                    const bands = [...form.data.bands];
                                    bands[index] = {
                                        ...band,
                                        index_value: event.target.value,
                                    };
                                    form.setData('bands', bands);
                                }}
                            />
                            {schedule.editable ? (
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() =>
                                        form.setData(
                                            'bands',
                                            form.data.bands.filter(
                                                (_, bandIndex) =>
                                                    bandIndex !== index,
                                            ),
                                        )
                                    }
                                >
                                    Entfernen
                                </Button>
                            ) : null}
                        </div>
                    ))}
                    {schedule.editable ? (
                        <div className="flex flex-wrap gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() =>
                                    form.setData('bands', [
                                        ...form.data.bands,
                                        {
                                            min_seconds: 1,
                                            max_seconds: null,
                                            index_value: '',
                                        },
                                    ])
                                }
                            >
                                Bereich hinzufügen
                            </Button>
                            <Button type="submit">Entwurf speichern</Button>
                        </div>
                    ) : (
                        <p className="text-muted-foreground text-sm">
                            Aktivierte und archivierte Versionen sind
                            unveränderlich. Änderungen erfolgen über eine neue
                            Version.
                        </p>
                    )}
                </form>

                <div className="flex flex-wrap gap-2">
                    <Button
                        variant="outline"
                        onClick={() =>
                            router.post(
                                `/administration/spotlaengenindex/${schedule.id}/pruefen`,
                            )
                        }
                    >
                        Prüfen
                    </Button>
                    {schedule.status === 'draft' ? (
                        <Button
                            onClick={() =>
                                router.post(
                                    `/administration/spotlaengenindex/${schedule.id}/aktivieren`,
                                    { lock_version: schedule.lock_version },
                                )
                            }
                        >
                            Aktivieren
                        </Button>
                    ) : null}
                    {schedule.status === 'active' &&
                    schedule.scope === 'inventory' ? (
                        <Button
                            variant="outline"
                            onClick={() =>
                                router.post(
                                    `/administration/spotlaengenindex/${schedule.id}/deaktivieren`,
                                    { lock_version: schedule.lock_version },
                                )
                            }
                        >
                            Individuelle Staffel deaktivieren
                        </Button>
                    ) : null}
                    <Button
                        variant="outline"
                        onClick={() =>
                            router.post(
                                `/administration/spotlaengenindex/${schedule.id}/kopieren`,
                            )
                        }
                    >
                        Als Entwurf kopieren
                    </Button>
                    <Button
                        variant="outline"
                        onClick={() =>
                            router.post(
                                `/administration/spotlaengenindex/${schedule.id}/kopieren`,
                                {
                                    price_year: schedule.price_year + 1,
                                },
                            )
                        }
                    >
                        Vorjahr / Version ins Folgejahr kopieren
                    </Button>
                    {schedule.scope === 'standard' ? (
                        <Button variant="outline" asChild>
                            <Link
                                href={`/administration/spotlaengenindex/neu?copy_from=${schedule.id}&from_standard=1&price_year=${schedule.price_year}`}
                            >
                                Als individuelle Vorlage
                            </Link>
                        </Button>
                    ) : null}
                    {schedule.status === 'draft' ? (
                        <Button
                            variant="outline"
                            onClick={() =>
                                router.delete(
                                    `/administration/spotlaengenindex/${schedule.id}`,
                                )
                            }
                        >
                            Entwurf löschen
                        </Button>
                    ) : null}
                </div>

                <div>
                    <h2 className="mb-2 font-semibold">Versionen</h2>
                    <ul className="text-sm">
                        {versions.map((version) => (
                            <li key={version.id}>
                                <Link
                                    className="underline"
                                    href={`/administration/spotlaengenindex/${version.id}`}
                                >
                                    Version {version.version_number} ·{' '}
                                    {version.status_label}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </div>
                <div>
                    <h2 className="mb-2 font-semibold">Änderungshistorie</h2>
                    <ul className="text-sm">
                        {history.map((event) => (
                            <li key={event.id}>
                                {event.created_at} · {event.action}
                            </li>
                        ))}
                    </ul>
                </div>
            </div>
        </>
    );
}
