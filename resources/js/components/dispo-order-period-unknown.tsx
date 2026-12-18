import { router } from '@inertiajs/react';
import { useId, useState } from 'react';
import { ErrorState } from '@/components/feedback/states';
import { formTextareaClass } from '@/components/form-field';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    DISPO_ORDERS_CACHE_TAG,
    flushDispoOrderInertiaCache,
} from '@/lib/dispo-order-inertia-cache';
import { JsonPostError, jsonPut } from '@/lib/json-post';
import { firstValidationMessage } from '@/lib/validation-errors';

type ActionResponse = {
    message: string;
    redirect: string;
};

export function DispoOrderPeriodUnknown({
    orderId,
    positionId,
    lockVersion,
    exception,
    reason,
    canEdit,
}: {
    orderId: number;
    positionId: number;
    lockVersion: number;
    exception: boolean;
    reason: string | null;
    canEdit: boolean;
}) {
    const [checked, setChecked] = useState(exception);
    const [text, setText] = useState(reason ?? '');
    const [submitting, setSubmitting] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const checkboxId = useId();
    const reasonId = useId();

    const dirty =
        checked !== exception ||
        (checked ? text.trim() : '') !==
            (exception ? (reason ?? '').trim() : '');

    async function save() {
        if (submitting || !canEdit) {
            return;
        }

        setSubmitting(true);
        setError(null);

        try {
            const result = await jsonPut<ActionResponse>(
                `/dispoauftraege/${orderId}/positionen/${positionId}/zeitraum-ausnahme`,
                {
                    lock_version: lockVersion,
                    period_unknown_exception: checked,
                    period_unknown_reason: checked ? text : null,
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

    return (
        <div
            className="mt-3 space-y-2"
            data-test={`dispo-order-period-unknown-${positionId}`}
        >
            <p className="text-sm font-medium">Einsatzzeitraum</p>

            {!canEdit && exception ? (
                <p
                    className="text-xs text-amber-800 dark:text-amber-200"
                    data-test="dispo-order-period-unknown-readonly"
                >
                    Ausnahme: Zeitraum steht noch nicht fest
                    {reason ? ` – ${reason}` : ''}
                </p>
            ) : null}

            {!canEdit && !exception ? null : (
                <>
                    <label
                        htmlFor={checkboxId}
                        className="flex items-start gap-2 text-sm"
                    >
                        <Checkbox
                            id={checkboxId}
                            checked={checked}
                            disabled={!canEdit || submitting}
                            data-test={`period-unknown-exception-${positionId}`}
                            onCheckedChange={(value) =>
                                setChecked(value === true)
                            }
                        />
                        <span>
                            Zeitraum steht ausnahmsweise noch nicht fest
                        </span>
                    </label>

                    {checked ? (
                        <div className="space-y-1">
                            <label
                                htmlFor={reasonId}
                                className="text-muted-foreground text-xs"
                            >
                                Begründung (Pflicht vor Einreichung)
                            </label>
                            <textarea
                                id={reasonId}
                                value={text}
                                disabled={!canEdit || submitting}
                                rows={2}
                                className={formTextareaClass}
                                data-test={`period-unknown-reason-${positionId}`}
                                onChange={(event) =>
                                    setText(event.target.value)
                                }
                            />
                        </div>
                    ) : null}

                    {canEdit && dirty ? (
                        <Button
                            type="button"
                            size="sm"
                            disabled={submitting}
                            data-test={`period-unknown-save-${positionId}`}
                            onClick={() => void save()}
                        >
                            Ausnahme speichern
                        </Button>
                    ) : null}
                </>
            )}

            {error ? <ErrorState message={error} /> : null}
        </div>
    );
}
