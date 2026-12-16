import { Head, router, useForm } from '@inertiajs/react';
import PageHeader from '@/components/heading-page';
import { Button } from '@/components/ui/button';

type Medium = { id: number; code: string; name: string };
type Inventory = { id: number; code: string; name: string };
type ServiceType = {
    id: number;
    code: string;
    name: string;
    advertising_medium_id: number;
};
type Influencer = {
    id: number;
    display_name: string;
    inventory_ids: number[];
    advertising_medium_ids: number[];
};
type BoosterList = {
    id: number;
    name: string;
    inventory_name: string | null;
    medium_name: string | null;
    service_type_name: string | null;
    influencer_id?: number | null;
    influencer_name?: string | null;
    year: number;
    revision_number: number;
    status: string;
    amount: string;
    lock_version: number;
};

const STATUS_LABEL: Record<string, string> = {
    draft: 'Entwurf',
    active: 'Aktiv',
    archived: 'Archiviert',
};

export default function SocialBoosterPricesIndex({
    lists,
    media,
    inventories,
    inventoriesByMedium,
    serviceTypes,
    influencers = [],
}: {
    lists: BoosterList[];
    media: Medium[];
    inventories: Inventory[];
    inventoriesByMedium: Record<string, number[]>;
    serviceTypes: ServiceType[];
    influencers?: Influencer[];
}) {
    const form = useForm({
        advertising_medium_id: media[0]?.id ?? 0,
        inventory_id: '' as number | '',
        social_service_type_id: '' as number | '',
        influencer_id: '' as number | '',
        year: new Date().getFullYear(),
        name: '',
        amount: '',
    });

    const allowedInventoryIds =
        inventoriesByMedium[String(form.data.advertising_medium_id)] ?? [];
    const mediumInventories = inventories.filter((inventory) =>
        allowedInventoryIds.includes(inventory.id),
    );
    const mediumServiceTypes = serviceTypes.filter(
        (type) =>
            type.advertising_medium_id === form.data.advertising_medium_id,
    );
    const scopedInfluencers = influencers.filter((influencer) => {
        const inventoryOk =
            form.data.inventory_id === '' ||
            influencer.inventory_ids.includes(Number(form.data.inventory_id));
        const mediumOk = influencer.advertising_medium_ids.includes(
            form.data.advertising_medium_id,
        );
        return inventoryOk && mediumOk;
    });

    return (
        <>
            <Head title="Social-Booster-Standardbeträge" />
            <div className="flex flex-1 flex-col gap-6 p-6">
                <PageHeader
                    title="Social-Booster-Standardbeträge"
                    description="Standardbetrag für den Booster je Inventar, Medium und Preisjahr, optional je Leistungsart (SOCIAL-CONFIG-02). Es werden keine Beträge vorbelegt."
                />

                <div className="text-muted-foreground rounded border p-4 text-sm">
                    <p>
                        Der Betrag ist der{' '}
                        <strong>
                            einmalige Booster-Gesamtbetrag je Position
                        </strong>{' '}
                        (nicht je Tag oder Einheit). Im Kalkulator wird er als
                        Standard angeboten und kann überschrieben werden; ohne
                        Standard ist die Eingabe frei. Ein Betrag für eine
                        Leistungsart hat Vorrang vor dem allgemeinen Betrag. Der
                        Booster bleibt im Kundeninvestment enthalten, aber nicht
                        im Medienpreis (media_gross).
                    </p>
                </div>

                <form
                    className="grid gap-3 rounded border p-4 md:grid-cols-2"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post('/administration/social-booster-betraege');
                    }}
                    data-test="social-booster-price-form"
                >
                    <label className="text-sm">
                        Social-Werbemittel
                        <select
                            className="mt-1 w-full rounded border px-3 py-2"
                            value={form.data.advertising_medium_id}
                            onChange={(e) =>
                                form.setData({
                                    ...form.data,
                                    advertising_medium_id: Number(
                                        e.target.value,
                                    ),
                                    inventory_id: '',
                                    social_service_type_id: '',
                                    influencer_id: '',
                                })
                            }
                        >
                            {media.map((medium) => (
                                <option key={medium.id} value={medium.id}>
                                    {medium.name}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="text-sm">
                        Inventar
                        <select
                            className="mt-1 w-full rounded border px-3 py-2"
                            value={form.data.inventory_id}
                            onChange={(e) =>
                                form.setData({
                                    ...form.data,
                                    inventory_id:
                                        e.target.value === ''
                                            ? ''
                                            : Number(e.target.value),
                                    influencer_id: '',
                                })
                            }
                        >
                            <option value="">Inventar wählen</option>
                            {mediumInventories.map((inventory) => (
                                <option key={inventory.id} value={inventory.id}>
                                    {inventory.name}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="text-sm">
                        Influencer (optional)
                        <select
                            className="mt-1 w-full rounded border px-3 py-2"
                            data-test="social-booster-price-influencer"
                            value={form.data.influencer_id}
                            onChange={(e) =>
                                form.setData(
                                    'influencer_id',
                                    e.target.value === ''
                                        ? ''
                                        : Number(e.target.value),
                                )
                            }
                        >
                            <option value="">
                                Allgemein (ohne Influencer)
                            </option>
                            {scopedInfluencers.map((influencer) => (
                                <option
                                    key={influencer.id}
                                    value={influencer.id}
                                >
                                    {influencer.display_name}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="text-sm">
                        Leistungsart (optional)
                        <select
                            className="mt-1 w-full rounded border px-3 py-2"
                            value={form.data.social_service_type_id}
                            onChange={(e) =>
                                form.setData(
                                    'social_service_type_id',
                                    e.target.value === ''
                                        ? ''
                                        : Number(e.target.value),
                                )
                            }
                        >
                            <option value="">Alle Leistungsarten</option>
                            {mediumServiceTypes.map((type) => (
                                <option key={type.id} value={type.id}>
                                    {type.name}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="text-sm">
                        Preisjahr
                        <input
                            className="mt-1 w-full rounded border px-3 py-2"
                            type="number"
                            value={form.data.year}
                            onChange={(e) =>
                                form.setData('year', Number(e.target.value))
                            }
                        />
                    </label>
                    <label className="text-sm">
                        Name
                        <input
                            className="mt-1 w-full rounded border px-3 py-2"
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                        />
                    </label>
                    <label className="text-sm">
                        Booster-Betrag (einmalig, EUR)
                        <input
                            className="mt-1 w-full rounded border px-3 py-2"
                            value={form.data.amount}
                            onChange={(e) =>
                                form.setData('amount', e.target.value)
                            }
                        />
                    </label>
                    <div>
                        <Button type="submit" disabled={form.processing}>
                            Entwurf anlegen
                        </Button>
                    </div>
                    {Object.values(form.errors).map((message) => (
                        <p
                            key={message}
                            className="text-destructive text-sm md:col-span-2"
                        >
                            {message}
                        </p>
                    ))}
                </form>

                <table
                    className="w-full text-sm"
                    data-test="social-booster-price-table"
                >
                    <thead>
                        <tr className="border-b text-left">
                            <th className="py-2">Werbemittel</th>
                            <th>Inventar</th>
                            <th>Leistungsart</th>
                            <th>Influencer</th>
                            <th>Jahr</th>
                            <th>Rev</th>
                            <th>Betrag</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        {lists.length === 0 && (
                            <tr>
                                <td
                                    colSpan={9}
                                    className="text-muted-foreground py-3"
                                >
                                    Keine Standardbeträge hinterlegt: der
                                    Booster wird frei eingegeben.
                                </td>
                            </tr>
                        )}
                        {lists.map((list) => (
                            <tr key={list.id} className="border-b">
                                <td className="py-2">{list.medium_name}</td>
                                <td>{list.inventory_name}</td>
                                <td>{list.service_type_name ?? 'Alle'}</td>
                                <td>{list.influencer_name ?? 'Allgemein'}</td>
                                <td>{list.year}</td>
                                <td>{list.revision_number}</td>
                                <td>{list.amount}</td>
                                <td>
                                    {STATUS_LABEL[list.status] ?? list.status}
                                </td>
                                <td>
                                    {list.status === 'draft' && (
                                        <button
                                            type="button"
                                            className="underline"
                                            onClick={() =>
                                                router.post(
                                                    `/administration/social-booster-betraege/${list.id}/aktivieren`,
                                                    {
                                                        lock_version:
                                                            list.lock_version,
                                                    },
                                                )
                                            }
                                        >
                                            Aktivieren
                                        </button>
                                    )}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </>
    );
}
