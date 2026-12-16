import { Head, router, useForm } from '@inertiajs/react';
import PageHeader from '@/components/heading-page';
import { Button } from '@/components/ui/button';

type Option = { id: number; code: string; name: string };
type InfluencerRow = {
    id: number;
    display_name: string;
    is_active: boolean;
    lock_version: number;
    inventory_ids: number[];
    inventory_labels: string[];
    advertising_medium_ids: number[];
    advertising_medium_labels: string[];
};

export default function InfluencersIndex({
    influencers,
    inventories,
    media,
}: {
    influencers: InfluencerRow[];
    inventories: Option[];
    media: Option[];
}) {
    const form = useForm({
        display_name: '',
        is_active: true,
        inventory_ids: [] as number[],
        advertising_medium_ids: [] as number[],
    });

    const toggleId = (
        field: 'inventory_ids' | 'advertising_medium_ids',
        id: number,
    ) => {
        const current = form.data[field];
        form.setData(
            field,
            current.includes(id)
                ? current.filter((value) => value !== id)
                : [...current, id],
        );
    };

    return (
        <>
            <Head title="Influencer" />
            <div className="flex flex-1 flex-col gap-6 p-6">
                <PageHeader
                    title="Influencer"
                    description="Zentraler Influencer-Stamm mit Inventar- und Social-Werbemittel-Zuordnung. Keine Löschung – nur Deaktivierung."
                />

                <form
                    className="grid gap-3 rounded border p-4"
                    data-test="influencer-create-form"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post('/administration/influencer');
                    }}
                >
                    <input
                        className="rounded border px-3 py-2"
                        data-test="influencer-display-name"
                        placeholder="Anzeigename"
                        value={form.data.display_name}
                        onChange={(e) =>
                            form.setData('display_name', e.target.value)
                        }
                    />
                    <fieldset className="space-y-2 rounded border p-3">
                        <legend className="px-1 text-sm font-medium">
                            Inventare
                        </legend>
                        <div className="grid gap-1 md:grid-cols-2">
                            {inventories.map((inventory) => (
                                <label
                                    key={inventory.id}
                                    className="flex items-center gap-2 text-sm"
                                >
                                    <input
                                        type="checkbox"
                                        checked={form.data.inventory_ids.includes(
                                            inventory.id,
                                        )}
                                        onChange={() =>
                                            toggleId(
                                                'inventory_ids',
                                                inventory.id,
                                            )
                                        }
                                    />
                                    {inventory.name}
                                </label>
                            ))}
                        </div>
                    </fieldset>
                    <fieldset className="space-y-2 rounded border p-3">
                        <legend className="px-1 text-sm font-medium">
                            Social-Werbemittel / Plattformen
                        </legend>
                        <div className="grid gap-1 md:grid-cols-2">
                            {media.map((medium) => (
                                <label
                                    key={medium.id}
                                    className="flex items-center gap-2 text-sm"
                                >
                                    <input
                                        type="checkbox"
                                        checked={form.data.advertising_medium_ids.includes(
                                            medium.id,
                                        )}
                                        onChange={() =>
                                            toggleId(
                                                'advertising_medium_ids',
                                                medium.id,
                                            )
                                        }
                                    />
                                    {medium.name}
                                </label>
                            ))}
                        </div>
                    </fieldset>
                    <Button type="submit" data-test="influencer-create-submit">
                        Anlegen
                    </Button>
                </form>

                <div className="space-y-3" data-test="influencer-list">
                    {influencers.map((influencer) => (
                        <div
                            key={influencer.id}
                            className="rounded border p-4"
                            data-test={`influencer-row-${influencer.id}`}
                        >
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p className="font-medium">
                                        {influencer.display_name}
                                        {!influencer.is_active ? (
                                            <span className="text-muted-foreground ml-2 text-xs">
                                                (deaktiviert)
                                            </span>
                                        ) : null}
                                    </p>
                                    <p className="text-muted-foreground text-xs">
                                        Inventare:{' '}
                                        {influencer.inventory_labels.join(
                                            ', ',
                                        ) || '—'}
                                    </p>
                                    <p className="text-muted-foreground text-xs">
                                        Plattformen:{' '}
                                        {influencer.advertising_medium_labels.join(
                                            ', ',
                                        ) || '—'}
                                    </p>
                                </div>
                                {influencer.is_active ? (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        data-test={`influencer-deactivate-${influencer.id}`}
                                        onClick={() =>
                                            router.post(
                                                `/administration/influencer/${influencer.id}/deaktivieren`,
                                                {
                                                    lock_version:
                                                        influencer.lock_version,
                                                },
                                            )
                                        }
                                    >
                                        Deaktivieren
                                    </Button>
                                ) : null}
                            </div>
                        </div>
                    ))}
                </div>
            </div>
        </>
    );
}
