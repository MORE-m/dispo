import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { FormField, formSelectClass } from '@/components/form-field';
import PageHeader from '@/components/heading-page';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    END_HOURS,
    START_HOURS,
    formatHour,
    type DayGroupOption,
} from '@/lib/pricing-time';

type Medium = { id: number; code: string; name: string; is_binding: boolean };
type InventoryOption = { id: number; code: string; name: string };
type Schedule = {
    id: number;
    name: string;
    advertising_medium_id: number;
    advertising_medium_name: string | null;
    advertising_medium_code: string | null;
    inventory_id: number | null;
    inventory_name: string | null;
    start_hour: number;
    end_hour_exclusive: number;
    day_group: string;
    day_group_label: string;
    sort: number;
    is_active: boolean;
    lock_version: number;
};

type FormData = {
    name: string;
    advertising_medium_id: number;
    inventory_id: number | '';
    start_hour: number;
    end_hour_exclusive: number;
    day_group: string;
    sort: number;
    is_active: boolean;
    lock_version: number;
};

function ScheduleForm({
    initial,
    media,
    inventories,
    dayGroups,
    editing,
    onDone,
}: {
    initial: FormData;
    media: Medium[];
    inventories: InventoryOption[];
    dayGroups: DayGroupOption[];
    editing: Schedule | null;
    onDone?: () => void;
}) {
    const form = useForm<FormData>(initial);
    const testKey = editing ? `edit-${editing.id}` : 'new';

    return (
        <form
            className="grid gap-3 rounded border p-4 md:grid-cols-3"
            data-test={`swf-schedule-form-${testKey}`}
            onSubmit={(event) => {
                event.preventDefault();
                const options = {
                    preserveScroll: true,
                    onSuccess: () => {
                        if (!editing) {
                            form.reset();
                        }
                        onDone?.();
                    },
                };
                form.transform((data) => ({
                    ...data,
                    inventory_id:
                        data.inventory_id === '' ? null : data.inventory_id,
                }));

                if (editing) {
                    form.put(
                        `/administration/swf-zeitschienen/${editing.id}`,
                        options,
                    );
                } else {
                    form.post('/administration/swf-zeitschienen', options);
                }
            }}
        >
            <FormField
                label="Name"
                htmlFor={`swf-name-${testKey}`}
                error={form.errors.name}
            >
                <Input
                    id={`swf-name-${testKey}`}
                    data-test={`swf-name-${testKey}`}
                    value={form.data.name}
                    onChange={(event) =>
                        form.setData('name', event.target.value)
                    }
                />
            </FormField>
            <FormField
                label="Werbemittel"
                htmlFor={`swf-medium-${testKey}`}
                error={form.errors.advertising_medium_id}
            >
                <select
                    id={`swf-medium-${testKey}`}
                    data-test={`swf-medium-${testKey}`}
                    className={formSelectClass}
                    value={form.data.advertising_medium_id}
                    disabled={editing !== null}
                    onChange={(event) =>
                        form.setData(
                            'advertising_medium_id',
                            Number(event.target.value),
                        )
                    }
                >
                    {media.map((medium) => (
                        <option key={medium.id} value={medium.id}>
                            {medium.name} ({medium.code})
                            {medium.is_binding ? ' – verbindlich' : ''}
                        </option>
                    ))}
                </select>
            </FormField>
            <FormField
                label="Inventar (optional)"
                htmlFor={`swf-inventory-${testKey}`}
                error={form.errors.inventory_id}
                hint="Leer = für alle Inventare mit zulässiger Kombination."
            >
                <select
                    id={`swf-inventory-${testKey}`}
                    data-test={`swf-inventory-${testKey}`}
                    className={formSelectClass}
                    value={form.data.inventory_id}
                    disabled={editing !== null}
                    onChange={(event) =>
                        form.setData(
                            'inventory_id',
                            event.target.value === ''
                                ? ''
                                : Number(event.target.value),
                        )
                    }
                >
                    <option value="">Alle Inventare</option>
                    {inventories.map((inventory) => (
                        <option key={inventory.id} value={inventory.id}>
                            {inventory.name}
                        </option>
                    ))}
                </select>
            </FormField>
            <FormField
                label="Beginn"
                htmlFor={`swf-start-${testKey}`}
                error={form.errors.start_hour}
            >
                <select
                    id={`swf-start-${testKey}`}
                    data-test={`swf-start-${testKey}`}
                    className={formSelectClass}
                    value={form.data.start_hour}
                    onChange={(event) =>
                        form.setData('start_hour', Number(event.target.value))
                    }
                >
                    {START_HOURS.map((hour) => (
                        <option key={hour} value={hour}>
                            {formatHour(hour)}
                        </option>
                    ))}
                </select>
            </FormField>
            <FormField
                label="Ende (exklusiv)"
                htmlFor={`swf-end-${testKey}`}
                error={form.errors.end_hour_exclusive}
            >
                <select
                    id={`swf-end-${testKey}`}
                    data-test={`swf-end-${testKey}`}
                    className={formSelectClass}
                    value={form.data.end_hour_exclusive}
                    onChange={(event) =>
                        form.setData(
                            'end_hour_exclusive',
                            Number(event.target.value),
                        )
                    }
                >
                    {END_HOURS.map((hour) => (
                        <option key={hour} value={hour}>
                            {formatHour(hour)}
                        </option>
                    ))}
                </select>
            </FormField>
            <FormField
                label="Tagesgruppe"
                htmlFor={`swf-day-${testKey}`}
                error={form.errors.day_group}
            >
                <select
                    id={`swf-day-${testKey}`}
                    data-test={`swf-day-${testKey}`}
                    className={formSelectClass}
                    value={form.data.day_group}
                    onChange={(event) =>
                        form.setData('day_group', event.target.value)
                    }
                >
                    {dayGroups.map((group) => (
                        <option key={group.value} value={group.value}>
                            {group.label}
                        </option>
                    ))}
                </select>
            </FormField>
            <FormField
                label="Sortierung"
                htmlFor={`swf-sort-${testKey}`}
                error={form.errors.sort}
            >
                <Input
                    id={`swf-sort-${testKey}`}
                    type="number"
                    value={form.data.sort}
                    onChange={(event) =>
                        form.setData('sort', Number(event.target.value))
                    }
                />
            </FormField>
            <label className="flex items-end gap-2 pb-2 text-sm">
                <input
                    type="checkbox"
                    checked={form.data.is_active}
                    onChange={(event) =>
                        form.setData('is_active', event.target.checked)
                    }
                />
                Aktiv
            </label>
            {form.errors.lock_version ? (
                <p className="text-destructive text-sm md:col-span-3">
                    {form.errors.lock_version}
                </p>
            ) : null}
            <div className="flex gap-2 md:col-span-3">
                <Button type="submit" data-test={`swf-submit-${testKey}`}>
                    {editing ? 'Speichern' : 'Anlegen'}
                </Button>
                {editing ? (
                    <Button type="button" variant="outline" onClick={onDone}>
                        Abbrechen
                    </Button>
                ) : null}
            </div>
        </form>
    );
}

export default function SwfSchedulesIndex({
    schedules,
    media,
    inventories,
    dayGroups,
}: {
    schedules: Schedule[];
    media: Medium[];
    inventories: InventoryOption[];
    dayGroups: DayGroupOption[];
}) {
    const [editingId, setEditingId] = useState<number | null>(null);

    return (
        <>
            <Head title="SWF-Zeitschienen" />
            <div className="flex flex-1 flex-col gap-6 p-6">
                <PageHeader
                    title="SWF-Zeitschienen"
                    description="Feste Zeitschienen (Beginn, Ende, Tagesgruppe) für SWF-Werbemittel wie Trailer, Promo und Pay-Off. Sie dienen als Vorlage für den Preiszeitraum der Durchschnittskalkulation; die Berechnung ändert sich dadurch nicht. Keine Löschung – nur Deaktivierung."
                />

                {media.length === 0 ? (
                    <p className="text-muted-foreground text-sm">
                        Es sind keine SWF-Werbemittel im Katalog vorhanden.
                    </p>
                ) : (
                    <ScheduleForm
                        initial={{
                            name: '',
                            advertising_medium_id: media[0].id,
                            inventory_id: '',
                            start_hour: 6,
                            end_hour_exclusive: 10,
                            day_group: dayGroups[0]?.value ?? 'mo_fr',
                            sort: 10,
                            is_active: true,
                            lock_version: 1,
                        }}
                        media={media}
                        inventories={inventories}
                        dayGroups={dayGroups}
                        editing={null}
                    />
                )}

                {schedules.length === 0 ? (
                    <p
                        className="text-muted-foreground text-sm"
                        data-test="swf-schedules-empty"
                    >
                        Noch keine Zeitschienen angelegt.
                    </p>
                ) : (
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b text-left">
                                <th className="py-2">Name</th>
                                <th>Werbemittel</th>
                                <th>Inventar</th>
                                <th>Zeit</th>
                                <th>Tagesgruppe</th>
                                <th>Sort.</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            {schedules.map((schedule) => (
                                <tr
                                    key={schedule.id}
                                    className="border-b align-top"
                                    data-test={`swf-schedule-row-${schedule.id}`}
                                >
                                    {editingId === schedule.id ? (
                                        <td colSpan={8} className="py-2">
                                            <ScheduleForm
                                                initial={{
                                                    name: schedule.name,
                                                    advertising_medium_id:
                                                        schedule.advertising_medium_id,
                                                    inventory_id:
                                                        schedule.inventory_id ??
                                                        '',
                                                    start_hour:
                                                        schedule.start_hour,
                                                    end_hour_exclusive:
                                                        schedule.end_hour_exclusive,
                                                    day_group:
                                                        schedule.day_group,
                                                    sort: schedule.sort,
                                                    is_active:
                                                        schedule.is_active,
                                                    lock_version:
                                                        schedule.lock_version,
                                                }}
                                                media={media}
                                                inventories={inventories}
                                                dayGroups={dayGroups}
                                                editing={schedule}
                                                onDone={() =>
                                                    setEditingId(null)
                                                }
                                            />
                                        </td>
                                    ) : (
                                        <>
                                            <td className="py-2">
                                                {schedule.name}
                                            </td>
                                            <td>
                                                {
                                                    schedule.advertising_medium_name
                                                }{' '}
                                                <span className="text-muted-foreground font-mono text-xs">
                                                    {
                                                        schedule.advertising_medium_code
                                                    }
                                                </span>
                                            </td>
                                            <td>
                                                {schedule.inventory_name ??
                                                    'Alle'}
                                            </td>
                                            <td className="tabular-nums">
                                                {formatHour(
                                                    schedule.start_hour,
                                                )}
                                                –
                                                {formatHour(
                                                    schedule.end_hour_exclusive,
                                                )}
                                            </td>
                                            <td>{schedule.day_group_label}</td>
                                            <td>{schedule.sort}</td>
                                            <td>
                                                {schedule.is_active
                                                    ? 'aktiv'
                                                    : 'inaktiv'}
                                            </td>
                                            <td className="space-x-3 whitespace-nowrap">
                                                <button
                                                    type="button"
                                                    className="underline"
                                                    onClick={() =>
                                                        setEditingId(
                                                            schedule.id,
                                                        )
                                                    }
                                                >
                                                    Bearbeiten
                                                </button>
                                                {schedule.is_active ? (
                                                    <button
                                                        type="button"
                                                        className="underline"
                                                        onClick={() =>
                                                            router.post(
                                                                `/administration/swf-zeitschienen/${schedule.id}/deaktivieren`,
                                                                {
                                                                    lock_version:
                                                                        schedule.lock_version,
                                                                },
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        Deaktivieren
                                                    </button>
                                                ) : null}
                                            </td>
                                        </>
                                    )}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}
            </div>
        </>
    );
}
