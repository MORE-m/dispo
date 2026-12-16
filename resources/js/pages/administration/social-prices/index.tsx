import { Head, router, useForm } from '@inertiajs/react';
import PageHeader from '@/components/heading-page';
import { Button } from '@/components/ui/button';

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
    inventory_ids?: number[];
    advertising_medium_ids?: number[];
};
type PriceList = {
    id: number;
    name: string;
    inventory_code?: string;
    service_type_code?: string;
    service_type_name?: string;
    influencer_id?: number | null;
    influencer_name?: string | null;
    year: number;
    revision_number: number;
    status: string;
    unit_price: string;
    lock_version: number;
};

export default function SocialPricesIndex({
    lists,
    inventories,
    serviceTypes,
    influencers = [],
}: {
    lists: PriceList[];
    inventories: Inventory[];
    serviceTypes: ServiceType[];
    influencers?: Influencer[];
}) {
    const form = useForm({
        inventory_id: inventories[0]?.id ?? 0,
        social_service_type_id: serviceTypes[0]?.id ?? 0,
        influencer_id: '' as number | '',
        year: new Date().getFullYear(),
        name: '',
        unit_price: '',
    });

    const selectedServiceType = serviceTypes.find(
        (type) => type.id === form.data.social_service_type_id,
    );
    const scopedInfluencers = influencers.filter((influencer) => {
        const inventoryIds = influencer.inventory_ids ?? [];
        const mediumIds = influencer.advertising_medium_ids ?? [];
        const inventoryOk = inventoryIds.includes(form.data.inventory_id);
        const mediumOk =
            selectedServiceType != null &&
            mediumIds.includes(selectedServiceType.advertising_medium_id);
        return inventoryOk && mediumOk;
    });

    return (
        <>
            <Head title="Social-Standardpreise" />
            <div className="flex flex-1 flex-col gap-6 p-6">
                <PageHeader
                    title="Social-Standardpreise"
                    description="Admin-Standardpreise je Inventar × Leistungsart × Jahr (P2-PO-02). Keine erfundenen Verkaufspreise."
                />

                <form
                    className="grid gap-3 rounded border p-4 md:grid-cols-2"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post('/administration/social-preise');
                    }}
                >
                    <select
                        className="rounded border px-3 py-2"
                        value={form.data.inventory_id}
                        onChange={(e) =>
                            form.setData('inventory_id', Number(e.target.value))
                        }
                    >
                        {inventories.map((i) => (
                            <option key={i.id} value={i.id}>
                                {i.name}
                            </option>
                        ))}
                    </select>
                    <select
                        className="rounded border px-3 py-2"
                        value={form.data.social_service_type_id}
                        onChange={(e) =>
                            form.setData(
                                'social_service_type_id',
                                Number(e.target.value),
                            )
                        }
                    >
                        {serviceTypes.map((t) => (
                            <option key={t.id} value={t.id}>
                                {t.name} ({t.code})
                            </option>
                        ))}
                    </select>
                    <select
                        className="rounded border px-3 py-2"
                        data-test="social-price-influencer"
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
                        <option value="">Allgemein (ohne Influencer)</option>
                        {scopedInfluencers.map((inf) => (
                            <option key={inf.id} value={inf.id}>
                                {inf.display_name}
                            </option>
                        ))}
                    </select>
                    <input
                        className="rounded border px-3 py-2"
                        type="number"
                        value={form.data.year}
                        onChange={(e) =>
                            form.setData('year', Number(e.target.value))
                        }
                    />
                    <input
                        className="rounded border px-3 py-2"
                        placeholder="Name"
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                    />
                    <input
                        className="rounded border px-3 py-2"
                        placeholder="Einzelpreis"
                        value={form.data.unit_price}
                        onChange={(e) =>
                            form.setData('unit_price', e.target.value)
                        }
                    />
                    <Button type="submit">Entwurf anlegen</Button>
                </form>

                <table className="w-full text-sm">
                    <thead>
                        <tr className="border-b text-left">
                            <th className="py-2">Inventar</th>
                            <th>Leistung</th>
                            <th>Influencer</th>
                            <th>Jahr</th>
                            <th>Rev</th>
                            <th>Preis</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        {lists.map((list) => (
                            <tr key={list.id} className="border-b">
                                <td className="py-2">{list.inventory_code}</td>
                                <td>{list.service_type_name}</td>
                                <td>{list.influencer_name ?? 'Allgemein'}</td>
                                <td>{list.year}</td>
                                <td>{list.revision_number}</td>
                                <td>{list.unit_price}</td>
                                <td>{list.status}</td>
                                <td>
                                    {list.status === 'draft' && (
                                        <button
                                            type="button"
                                            className="underline"
                                            onClick={() =>
                                                router.post(
                                                    `/administration/social-preise/${list.id}/aktivieren`,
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
