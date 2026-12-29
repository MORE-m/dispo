import { Head, Link, useForm } from '@inertiajs/react';
import { FormField } from '@/components/form-field';
import PageHeader from '@/components/heading-page';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type InventoryOption = {
    id: number;
    name: string;
    type_label: string;
};

type Band = {
    min_seconds: number;
    max_seconds: number | null;
    index_value: string;
};

export default function SpotLengthIndexCreate({
    inventories,
    currentYear,
    copySource,
    defaults,
}: {
    inventories: InventoryOption[];
    currentYear: number;
    copySource: { id: number; bands: Band[] } | null;
    defaults: {
        price_year: number;
        inventory_id: number | string | null;
        as_individual_from_standard: boolean;
    };
}) {
    const form = useForm({
        price_year: String(defaults.price_year || currentYear),
        inventory_id: defaults.inventory_id
            ? String(defaults.inventory_id)
            : '',
        copy_from_id: copySource ? String(copySource.id) : '',
        notes: '',
        bands: copySource?.bands?.length
            ? copySource.bands
            : [
                  { min_seconds: 1, max_seconds: 15, index_value: '' },
                  { min_seconds: 16, max_seconds: null, index_value: '' },
              ],
    });

    return (
        <>
            <Head title="Spotlängenindex anlegen" />
            <div className="flex flex-1 flex-col gap-6 p-6">
                <PageHeader
                    title="Staffel-Entwurf anlegen"
                    description="Neue Preisjahre, Standardstaffeln und individuelle Sender- oder Kombistaffeln. Aktivierung erst nach vollständiger Prüfung."
                    actions={
                        <Button variant="outline" asChild>
                            <Link href="/administration/spotlaengenindex">
                                Zur Übersicht
                            </Link>
                        </Button>
                    }
                />
                <form
                    className="grid max-w-3xl gap-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post('/administration/spotlaengenindex');
                    }}
                >
                    <FormField label="Preisjahr" error={form.errors.price_year}>
                        <Input
                            value={form.data.price_year}
                            onChange={(event) =>
                                form.setData('price_year', event.target.value)
                            }
                        />
                    </FormField>
                    <FormField
                        label="Geltungsbereich"
                        error={form.errors.inventory_id}
                    >
                        <select
                            className="rounded-md border px-2 py-1"
                            value={form.data.inventory_id}
                            onChange={(event) =>
                                form.setData('inventory_id', event.target.value)
                            }
                        >
                            <option value="">
                                Standardstaffel (alle Inventare)
                            </option>
                            {inventories.map((inventory) => (
                                <option key={inventory.id} value={inventory.id}>
                                    {inventory.name} ({inventory.type_label})
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <div className="grid gap-2">
                        <p className="text-sm font-medium">Längenbereiche</p>
                        {form.data.bands.map((band, index) => (
                            <div key={index} className="grid grid-cols-3 gap-2">
                                <Input
                                    value={String(band.min_seconds)}
                                    onChange={(event) => {
                                        const bands = [...form.data.bands];
                                        bands[index] = {
                                            ...band,
                                            min_seconds: Number(
                                                event.target.value,
                                            ),
                                        };
                                        form.setData('bands', bands);
                                    }}
                                />
                                <Input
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
                                                    : Number(
                                                          event.target.value,
                                                      ),
                                        };
                                        form.setData('bands', bands);
                                    }}
                                />
                                <Input
                                    value={band.index_value}
                                    placeholder="Index"
                                    onChange={(event) => {
                                        const bands = [...form.data.bands];
                                        bands[index] = {
                                            ...band,
                                            index_value: event.target.value,
                                        };
                                        form.setData('bands', bands);
                                    }}
                                />
                            </div>
                        ))}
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
                    </div>
                    <Button type="submit" disabled={form.processing}>
                        Entwurf speichern
                    </Button>
                </form>
            </div>
        </>
    );
}
