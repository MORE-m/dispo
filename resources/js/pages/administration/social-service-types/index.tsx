import { Head, router, useForm } from '@inertiajs/react';
import PageHeader from '@/components/heading-page';
import { Button } from '@/components/ui/button';

type Medium = { id: number; code: string; name: string };
type Unit = { value: string; label: string };
type ServiceType = {
    id: number;
    code: string;
    name: string;
    description: string | null;
    advertising_medium_id: number;
    advertising_medium_name?: string;
    advertising_medium_code?: string;
    unit: string;
    unit_label: string;
    sort: number;
    is_active: boolean;
    lock_version: number;
};

export default function SocialServiceTypesIndex({
    types,
    media,
    units,
}: {
    types: ServiceType[];
    media: Medium[];
    units: Unit[];
}) {
    const form = useForm({
        code: '',
        name: '',
        description: '',
        advertising_medium_id: media[0]?.id ?? 0,
        unit: units[0]?.value ?? 'piece',
        sort: 10,
        is_active: true,
    });

    return (
        <>
            <Head title="Social-Leistungsarten" />
            <div className="flex flex-1 flex-col gap-6 p-6">
                <PageHeader
                    title="Social-Leistungsarten"
                    description="Flexible Leistungsarten je Social-Medium (S02). Keine Löschung – nur Deaktivierung."
                />

                <form
                    className="grid gap-3 rounded border p-4 md:grid-cols-2"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post('/administration/social-leistungsarten');
                    }}
                >
                    <input
                        className="rounded border px-3 py-2"
                        placeholder="Schlüssel (code)"
                        value={form.data.code}
                        onChange={(e) => form.setData('code', e.target.value)}
                    />
                    <input
                        className="rounded border px-3 py-2"
                        placeholder="Anzeigename"
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                    />
                    <select
                        className="rounded border px-3 py-2"
                        value={form.data.advertising_medium_id}
                        onChange={(e) =>
                            form.setData(
                                'advertising_medium_id',
                                Number(e.target.value),
                            )
                        }
                    >
                        {media.map((m) => (
                            <option key={m.id} value={m.id}>
                                {m.name} ({m.code})
                            </option>
                        ))}
                    </select>
                    <select
                        className="rounded border px-3 py-2"
                        value={form.data.unit}
                        onChange={(e) => form.setData('unit', e.target.value)}
                    >
                        {units.map((u) => (
                            <option key={u.value} value={u.value}>
                                {u.label}
                            </option>
                        ))}
                    </select>
                    <Button type="submit" className="md:col-span-2">
                        Anlegen
                    </Button>
                </form>

                <table className="w-full text-sm">
                    <thead>
                        <tr className="border-b text-left">
                            <th className="py-2">Code</th>
                            <th>Name</th>
                            <th>Medium</th>
                            <th>Einheit</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        {types.map((type) => (
                            <tr key={type.id} className="border-b">
                                <td className="py-2 font-mono">{type.code}</td>
                                <td>{type.name}</td>
                                <td>{type.advertising_medium_code}</td>
                                <td>{type.unit_label}</td>
                                <td>{type.is_active ? 'aktiv' : 'inaktiv'}</td>
                                <td>
                                    {type.is_active && (
                                        <button
                                            type="button"
                                            className="underline"
                                            onClick={() =>
                                                router.post(
                                                    `/administration/social-leistungsarten/${type.id}/deaktivieren`,
                                                    {
                                                        lock_version:
                                                            type.lock_version,
                                                    },
                                                )
                                            }
                                        >
                                            Deaktivieren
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
