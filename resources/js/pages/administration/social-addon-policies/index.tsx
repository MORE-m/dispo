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
type Option = { value: string; label: string };
type Policy = {
    id: number;
    advertising_medium_id: number;
    advertising_medium_name: string | null;
    inventory_id: number | null;
    inventory_name: string | null;
    social_service_type_id: number | null;
    service_type_name: string | null;
    addon_key: string;
    addon_label: string;
    state: string;
    state_label: string;
};

export default function SocialAddonPoliciesIndex({
    policies,
    media,
    inventories,
    inventoriesByMedium,
    serviceTypes,
    addons,
    states,
}: {
    policies: Policy[];
    media: Medium[];
    inventories: Inventory[];
    inventoriesByMedium: Record<string, number[]>;
    serviceTypes: ServiceType[];
    addons: Option[];
    states: Option[];
}) {
    const form = useForm({
        advertising_medium_id: media[0]?.id ?? 0,
        inventory_id: '' as number | '',
        social_service_type_id: '' as number | '',
        addon_key: addons[0]?.value ?? 'booster',
        state: 'hidden',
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

    const submit = (payload: Record<string, unknown>) =>
        router.post('/administration/social-zusatzbereiche', payload as never);

    return (
        <>
            <Head title="Social-Zusatzbereiche" />
            <div className="flex flex-1 flex-col gap-6 p-6">
                <PageHeader
                    title="Social-Zusatzbereiche"
                    description="Steuert, ob Booster, Influencer-Unterpositionen und Zusatzkostenarten im Kalkulator ausgeblendet, optional oder Pflicht sind (SOCIAL-CONFIG-01)."
                />

                <div className="text-muted-foreground rounded border p-4 text-sm">
                    <p>
                        Ohne Eintrag gilt <strong>Optional</strong> (wie bisher:
                        alles wird angeboten). Es gilt der spezifischste
                        Eintrag: Leistungsart vor Inventar vor Medium. Mehrere
                        Leistungsarten in einer Position: der stärkste Zustand
                        gewinnt (Pflicht vor Optional vor Ausgeblendet).
                    </p>
                    <p className="mt-2">
                        Änderungen wirken nur auf neue Eingaben. Gespeicherte
                        Kalkulationen und Dispo-Aufträge bleiben unverändert;
                        bereits erfasste Kosten werden nie still verworfen.
                    </p>
                </div>

                <form
                    className="grid gap-3 rounded border p-4 md:grid-cols-2"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post('/administration/social-zusatzbereiche');
                    }}
                    data-test="social-addon-form"
                >
                    <label className="text-sm">
                        Social-Werbemittel
                        <select
                            className="mt-1 w-full rounded border px-3 py-2"
                            value={form.data.advertising_medium_id}
                            onChange={(e) => {
                                form.setData({
                                    ...form.data,
                                    advertising_medium_id: Number(
                                        e.target.value,
                                    ),
                                    inventory_id: '',
                                    social_service_type_id: '',
                                });
                            }}
                        >
                            {media.map((medium) => (
                                <option key={medium.id} value={medium.id}>
                                    {medium.name}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="text-sm">
                        Zusatzbereich
                        <select
                            className="mt-1 w-full rounded border px-3 py-2"
                            value={form.data.addon_key}
                            onChange={(e) =>
                                form.setData('addon_key', e.target.value)
                            }
                        >
                            {addons.map((addon) => (
                                <option key={addon.value} value={addon.value}>
                                    {addon.label}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="text-sm">
                        Inventar (optional)
                        <select
                            className="mt-1 w-full rounded border px-3 py-2"
                            value={form.data.inventory_id}
                            onChange={(e) =>
                                form.setData(
                                    'inventory_id',
                                    e.target.value === ''
                                        ? ''
                                        : Number(e.target.value),
                                )
                            }
                        >
                            <option value="">Alle Inventare</option>
                            {mediumInventories.map((inventory) => (
                                <option key={inventory.id} value={inventory.id}>
                                    {inventory.name}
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
                        Zustand
                        <select
                            className="mt-1 w-full rounded border px-3 py-2"
                            value={form.data.state}
                            onChange={(e) =>
                                form.setData('state', e.target.value)
                            }
                        >
                            {states.map((state) => (
                                <option key={state.value} value={state.value}>
                                    {state.label}
                                </option>
                            ))}
                            <option value="inherit">
                                Erben (Eintrag entfernen)
                            </option>
                        </select>
                    </label>
                    <div className="flex items-end">
                        <Button type="submit" disabled={form.processing}>
                            Speichern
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
                    data-test="social-addon-table"
                >
                    <thead>
                        <tr className="border-b text-left">
                            <th className="py-2">Werbemittel</th>
                            <th>Zusatzbereich</th>
                            <th>Inventar</th>
                            <th>Leistungsart</th>
                            <th>Zustand</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        {policies.length === 0 && (
                            <tr>
                                <td
                                    colSpan={6}
                                    className="text-muted-foreground py-3"
                                >
                                    Keine Konfiguration: alle Zusatzbereiche
                                    sind optional (wie bisher).
                                </td>
                            </tr>
                        )}
                        {policies.map((policy) => (
                            <tr key={policy.id} className="border-b">
                                <td className="py-2">
                                    {policy.advertising_medium_name}
                                </td>
                                <td>{policy.addon_label}</td>
                                <td>{policy.inventory_name ?? 'Alle'}</td>
                                <td>{policy.service_type_name ?? 'Alle'}</td>
                                <td>{policy.state_label}</td>
                                <td>
                                    <button
                                        type="button"
                                        className="underline"
                                        onClick={() =>
                                            submit({
                                                advertising_medium_id:
                                                    policy.advertising_medium_id,
                                                inventory_id:
                                                    policy.inventory_id,
                                                social_service_type_id:
                                                    policy.social_service_type_id,
                                                addon_key: policy.addon_key,
                                                state: 'inherit',
                                            })
                                        }
                                    >
                                        Entfernen (erben)
                                    </button>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </>
    );
}
