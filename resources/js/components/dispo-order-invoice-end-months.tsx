import { router } from '@inertiajs/react';
import { useId, useMemo, useState } from 'react';
import { ErrorState } from '@/components/feedback/states';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    DISPO_ORDERS_CACHE_TAG,
    flushDispoOrderInertiaCache,
} from '@/lib/dispo-order-inertia-cache';
import { JsonPostError, jsonPut } from '@/lib/json-post';
import { firstValidationMessage } from '@/lib/validation-errors';

export const INVOICE_END_MONTH_OPTIONS: { value: number; label: string }[] = [
    { value: 1, label: 'Januar' },
    { value: 2, label: 'Februar' },
    { value: 3, label: 'März' },
    { value: 4, label: 'April' },
    { value: 5, label: 'Mai' },
    { value: 6, label: 'Juni' },
    { value: 7, label: 'Juli' },
    { value: 8, label: 'August' },
    { value: 9, label: 'September' },
    { value: 10, label: 'Oktober' },
    { value: 11, label: 'November' },
    { value: 12, label: 'Dezember' },
];

type InvoiceMonth = number | string;

type ActionResponse = {
    message: string;
    redirect: string;
};

function isYearMonth(value: InvoiceMonth): value is string {
    return typeof value === 'string' && /^\d{4}-(0[1-9]|1[0-2])$/.test(value);
}

function monthLabel(value: InvoiceMonth): string {
    if (isYearMonth(value)) {
        const [year, month] = value.split('-');
        const name =
            INVOICE_END_MONTH_OPTIONS.find(
                (option) => option.value === Number(month),
            )?.label ?? month;

        return `${name} ${year}`;
    }

    return (
        INVOICE_END_MONTH_OPTIONS.find(
            (option) => option.value === Number(value),
        )?.label ?? String(value)
    );
}

function sortMonths(values: InvoiceMonth[]): InvoiceMonth[] {
    return [...values].sort((left, right) =>
        String(left).localeCompare(String(right), 'de', { numeric: true }),
    );
}

function sourceLabel(source: string | null | undefined): string | null {
    if (source === 'auto') {
        return 'Automatisch aus dem Flight vorgeschlagen';
    }
    if (source === 'manual') {
        return 'Individuell angepasst';
    }
    if (source === 'legacy') {
        return 'Historische Monatsangabe ohne Jahr';
    }

    return null;
}

export function DispoOrderInvoiceEndMonths({
    orderId,
    positionId,
    lockVersion,
    months,
    monthLabels,
    suggestedMonths,
    suggestedLabels,
    selectionSource,
    deviatesFromSuggestion,
    periodState,
    canEdit,
}: {
    orderId: number;
    positionId: number;
    lockVersion: number;
    months: InvoiceMonth[] | null;
    monthLabels?: string[];
    suggestedMonths?: string[] | null;
    suggestedLabels?: string[];
    selectionSource?: string | null;
    deviatesFromSuggestion?: boolean;
    periodState: 'open' | 'concrete' | 'invalid';
    canEdit: boolean;
}) {
    const initial = months ?? [];
    const [selected, setSelected] = useState<InvoiceMonth[]>(() => initial);
    const [draftMonth, setDraftMonth] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const groupId = useId();

    const readOnlyLabels = useMemo(() => {
        if (monthLabels && monthLabels.length > 0) {
            return monthLabels;
        }
        return (months ?? []).map(monthLabel);
    }, [monthLabels, months]);

    const suggestion = suggestedMonths ?? [];
    const suggestionText =
        suggestedLabels && suggestedLabels.length > 0
            ? suggestedLabels.join(', ')
            : suggestion.map(monthLabel).join(', ');
    const historical = selected.some(
        (value) => typeof value === 'number' || /^\d{1,2}$/.test(String(value)),
    );
    const yearMonthSelection = selected.filter(isYearMonth);

    async function save(next: InvoiceMonth[], restoreAuto = false) {
        if (submitting || !canEdit) {
            return;
        }
        if (
            !restoreAuto &&
            next.some(
                (value) =>
                    typeof value === 'number' ||
                    /^\d{1,2}$/.test(String(value)),
            )
        ) {
            return;
        }

        setSubmitting(true);
        setError(null);

        try {
            const result = await jsonPut<ActionResponse>(
                `/dispoauftraege/${orderId}/positionen/${positionId}/rechnung-per-ende`,
                {
                    lock_version: lockVersion,
                    months: next,
                    restore_auto: restoreAuto,
                },
            );
            flushDispoOrderInertiaCache(orderId);
            router.visit(result.redirect, {
                invalidateCacheTags: DISPO_ORDERS_CACHE_TAG,
            });
        } catch (caught) {
            if (caught instanceof JsonPostError) {
                setError(
                    caught.isConflict
                        ? caught.message
                        : (firstValidationMessage(caught.fieldErrors) ??
                              caught.message),
                );
            } else {
                setError('Die Anfrage ist fehlgeschlagen.');
            }
            setSubmitting(false);
        }
    }

    function addDraftMonth() {
        if (!/^\d{4}-(0[1-9]|1[0-2])$/.test(draftMonth)) {
            return;
        }
        if (selected.includes(draftMonth)) {
            setDraftMonth('');
            return;
        }
        setSelected(sortMonths([...selected.filter(isYearMonth), draftMonth]));
        setDraftMonth('');
    }

    function removeMonth(value: InvoiceMonth) {
        setSelected(selected.filter((month) => month !== value));
    }

    return (
        <div
            className="mt-3 space-y-2"
            data-test={`dispo-order-invoice-end-${positionId}`}
        >
            <p className="text-sm font-medium">Rechnung per Ende</p>

            {periodState === 'open' ? (
                <p
                    className="text-muted-foreground text-xs"
                    data-test="dispo-order-invoice-end-hint-open"
                >
                    Bei offenem Zeitraum ist noch keine Auswahl erforderlich.
                </p>
            ) : null}

            {periodState === 'concrete' &&
            (months === null || months.length === 0) ? (
                <p
                    className="text-muted-foreground text-xs"
                    data-test="dispo-order-invoice-end-hint-required"
                >
                    Vor Abschluss muss mindestens ein Rechnungsmonat gewählt
                    werden.
                </p>
            ) : null}

            {sourceLabel(selectionSource) ? (
                <p
                    className="text-muted-foreground text-xs"
                    data-test="dispo-order-invoice-end-source"
                >
                    {sourceLabel(selectionSource)}
                </p>
            ) : null}

            {deviatesFromSuggestion && suggestionText ? (
                <p
                    className="text-xs"
                    data-test="dispo-order-invoice-end-deviation"
                >
                    Aktueller Flight-Vorschlag: {suggestionText}
                </p>
            ) : null}

            {canEdit ? (
                <>
                    <div
                        className="flex flex-wrap gap-1.5"
                        role="group"
                        aria-labelledby={groupId}
                        data-test="dispo-order-invoice-end-options"
                    >
                        <span id={groupId} className="sr-only">
                            Rechnungsmonate
                        </span>
                        {selected.length === 0 ? (
                            <span className="text-muted-foreground text-xs">
                                Noch nicht festgelegt
                            </span>
                        ) : (
                            selected.map((value) => (
                                <button
                                    key={String(value)}
                                    type="button"
                                    data-test={`dispo-order-invoice-end-month-${value}`}
                                    disabled={submitting}
                                    className="border-primary bg-primary/10 rounded-md border px-2 py-1 text-xs font-medium"
                                    onClick={() => removeMonth(value)}
                                >
                                    {monthLabel(value)} ×
                                </button>
                            ))
                        )}
                    </div>
                    {historical ? (
                        <p
                            className="text-muted-foreground text-xs"
                            data-test="dispo-order-invoice-end-legacy-hint"
                        >
                            Historische Monate bleiben ohne erfundenes Jahr
                            lesbar. Zum Speichern bitte eindeutige Jahr-Monate
                            wählen.
                        </p>
                    ) : null}
                    <div className="flex flex-wrap items-center gap-2">
                        <Input
                            type="month"
                            value={draftMonth}
                            disabled={submitting}
                            data-test="dispo-order-invoice-end-month-input"
                            onChange={(event) =>
                                setDraftMonth(event.target.value)
                            }
                        />
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            data-test="dispo-order-invoice-end-add"
                            disabled={submitting || draftMonth === ''}
                            onClick={addDraftMonth}
                        >
                            Monat hinzufügen
                        </Button>
                    </div>
                    {error ? (
                        <ErrorState
                            message={error}
                            data-test="dispo-order-invoice-end-error"
                        />
                    ) : null}
                    <div className="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            data-test="dispo-order-invoice-end-save"
                            disabled={submitting || historical}
                            onClick={() => void save(yearMonthSelection)}
                        >
                            Speichern
                        </Button>
                        {suggestion.length > 0 ? (
                            <Button
                                type="button"
                                size="sm"
                                variant="ghost"
                                data-test="dispo-order-invoice-end-restore"
                                disabled={submitting}
                                onClick={() => void save(suggestion, true)}
                            >
                                Automatischen Vorschlag wiederherstellen
                            </Button>
                        ) : null}
                    </div>
                </>
            ) : (
                <p
                    className="text-sm"
                    data-test="dispo-order-invoice-end-readonly"
                >
                    {readOnlyLabels.length > 0
                        ? readOnlyLabels.join(', ')
                        : 'Noch nicht festgelegt'}
                </p>
            )}
        </div>
    );
}
