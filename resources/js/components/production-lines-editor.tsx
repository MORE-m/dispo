import { Plus, Trash2 } from 'lucide-react';
import { useEffect, useRef } from 'react';
import { FormField, money } from '@/components/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    hydrateIndividualProductionPrices,
    newProductionLine,
    productionPriceSourceLabel,
    type ProductionLineDraft,
    type ProductionLineResult,
} from '@/lib/production-lines';

type Props = {
    positionIndex: number;
    lines: ProductionLineDraft[];
    /** Server-Preview je Zeile (gleiche Reihenfolge). */
    results?: ProductionLineResult[] | null;
    canEdit: boolean;
    /** false: Medium/Methode/Preisabschluss lässt Produktion nicht zu (Zeilen nur noch entfernbar). */
    supported: boolean;
    previewLoading?: boolean;
    /** Fehler der Position (z. B. fehlender Produktionspreis, nicht unterstützte Methode). */
    error?: string;
    fieldErrors?: Record<string, string[]>;
    onChange: (lines: ProductionLineDraft[]) => void;
};

export function ProductionLinesEditor({
    positionIndex,
    lines,
    results,
    canEdit,
    supported,
    previewLoading = false,
    error,
    fieldErrors = {},
    onChange,
}: Props) {
    if (!supported && lines.length === 0) {
        return null;
    }

    const prefix = `positions.${positionIndex}.production_lines`;
    const lastResultsRef = useRef<ProductionLineResult[] | null>(null);
    if (results != null && results.length > 0) {
        lastResultsRef.current = results;
    }
    const displayResults =
        results ??
        (previewLoading || Boolean(error) || Object.keys(fieldErrors).length > 0
            ? lastResultsRef.current
            : results);

    useEffect(() => {
        if (!canEdit) {
            return;
        }

        const hydrated = hydrateIndividualProductionPrices(
            lines,
            displayResults,
        );
        if (hydrated !== lines) {
            onChange(hydrated);
        }
    }, [canEdit, displayResults, lines, onChange]);

    function update(index: number, patch: Partial<ProductionLineDraft>) {
        onChange(
            lines.map((line, lineIndex) =>
                lineIndex === index ? { ...line, ...patch } : line,
            ),
        );
    }

    return (
        <section
            className="space-y-3 border-t pt-4"
            data-test={`production-lines-${positionIndex}`}
        >
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h4 className="text-sm font-medium">Produktion</h4>
                    <p className="text-muted-foreground text-sm">
                        Ist ein Standardpreis hinterlegt, gilt der Listenpreis.
                        Abweichungen brauchen Begründung und Sonderfreigabe.
                        Ohne Preisliste kann Spotproduktion individuell
                        vereinbart werden. Sonstiges bleibt ein freier Preis.
                    </p>
                </div>
                {supported && canEdit ? (
                    <div className="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            data-test={`production-add-${positionIndex}`}
                            onClick={() =>
                                onChange([...lines, newProductionLine()])
                            }
                        >
                            <Plus className="size-4" />
                            Spotproduktion hinzufügen
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            data-test={`production-add-other-${positionIndex}`}
                            onClick={() =>
                                onChange([
                                    ...lines,
                                    newProductionLine(
                                        crypto.randomUUID(),
                                        'other',
                                    ),
                                ])
                            }
                        >
                            <Plus className="size-4" />
                            Sonstiges hinzufügen
                        </Button>
                    </div>
                ) : null}
            </div>

            {!supported ? (
                <p
                    className="text-destructive text-sm"
                    role="alert"
                    data-test={`production-unsupported-${positionIndex}`}
                >
                    Produktion ist für diese Auswahl derzeit nicht verfügbar.
                    Entferne die Produktionszeilen oder ändere die Auswahl.
                </p>
            ) : null}

            {error ? (
                <p
                    className="text-destructive text-sm"
                    role="alert"
                    data-test={`production-error-${positionIndex}`}
                >
                    {error}
                </p>
            ) : null}

            {lines.map((line, index) => {
                const result = displayResults?.[index];
                const isOther = line.production_type === 'other';
                const quantityError =
                    fieldErrors[`${prefix}.${index}.quantity`]?.[0];
                const priceError =
                    fieldErrors[`${prefix}.${index}.unit_price`]?.[0];
                const reasonError =
                    fieldErrors[`${prefix}.${index}.override_reason`]?.[0];
                const confirmationError =
                    fieldErrors[`${prefix}.${index}.adoption_confirmed`]?.[0];
                const listPrice = result?.list_unit_price ?? null;
                const hasListPrice =
                    !isOther &&
                    listPrice != null &&
                    String(listPrice).trim() !== '';
                const individualWithoutList = !isOther && !hasListPrice;
                const agreedPrice = line.unit_price ?? result?.unit_price ?? '';
                const agreedFilled = agreedPrice.trim() !== '';
                const pricesDiffer =
                    hasListPrice &&
                    agreedFilled &&
                    agreedPrice.trim().replace(',', '.') !==
                        String(listPrice).trim().replace(',', '.');
                const overriding =
                    hasListPrice &&
                    ((line.override_reason ?? '').trim() !== '' ||
                        Boolean(reasonError) ||
                        pricesDiffer);
                const priceSource =
                    result?.price_source ??
                    (isOther || individualWithoutList
                        ? 'individual'
                        : overriding
                          ? 'list_override'
                          : hasListPrice
                            ? 'list'
                            : null);

                return (
                    <div
                        key={line.client_key}
                        className="grid gap-3 rounded-lg border p-3 sm:grid-cols-12"
                        data-test={`production-line-${positionIndex}-${index}`}
                    >
                        <div className="sm:col-span-3">
                            <FormField
                                label="Typ"
                                htmlFor={`production-type-${positionIndex}-${index}`}
                            >
                                <select
                                    id={`production-type-${positionIndex}-${index}`}
                                    className="border-input bg-background h-9 w-full rounded-md border px-2 text-sm"
                                    value={
                                        isOther ? 'other' : 'spot_production'
                                    }
                                    disabled={!canEdit}
                                    data-test={`production-type-${positionIndex}-${index}`}
                                    onChange={(event) => {
                                        const nextType =
                                            event.target.value === 'other'
                                                ? 'other'
                                                : 'spot_production';
                                        update(index, {
                                            production_type: nextType,
                                            label:
                                                nextType === 'other'
                                                    ? 'Sonstiges'
                                                    : 'Spotproduktion',
                                            unit_price:
                                                nextType === 'other'
                                                    ? (line.unit_price ?? '')
                                                    : undefined,
                                            override_reason: '',
                                        });
                                    }}
                                >
                                    <option value="spot_production">
                                        Spotproduktion
                                    </option>
                                    <option value="other">Sonstiges</option>
                                </select>
                            </FormField>
                        </div>
                        <div className="sm:col-span-3">
                            <FormField
                                label="Bezeichnung"
                                htmlFor={`production-label-${positionIndex}-${index}`}
                                error={
                                    fieldErrors[`${prefix}.${index}.label`]?.[0]
                                }
                            >
                                <Input
                                    id={`production-label-${positionIndex}-${index}`}
                                    value={line.label}
                                    maxLength={120}
                                    disabled={!canEdit}
                                    data-test={`production-label-${positionIndex}-${index}`}
                                    onChange={(event) =>
                                        update(index, {
                                            label: event.target.value,
                                        })
                                    }
                                />
                            </FormField>
                        </div>
                        <div className="sm:col-span-2">
                            <FormField
                                label="Menge"
                                htmlFor={`production-quantity-${positionIndex}-${index}`}
                                error={quantityError}
                            >
                                <Input
                                    id={`production-quantity-${positionIndex}-${index}`}
                                    inputMode="decimal"
                                    value={line.quantity}
                                    disabled={!canEdit}
                                    data-test={`production-quantity-${positionIndex}-${index}`}
                                    onChange={(event) =>
                                        update(index, {
                                            quantity: event.target.value,
                                        })
                                    }
                                />
                            </FormField>
                        </div>
                        <div className="sm:col-span-2">
                            <FormField
                                label={
                                    isOther || individualWithoutList
                                        ? 'Einzelpreis'
                                        : 'Listenpreis'
                                }
                                htmlFor={`production-unit-price-${positionIndex}-${index}`}
                                error={priceError}
                            >
                                {isOther || individualWithoutList ? (
                                    <Input
                                        id={`production-unit-price-${positionIndex}-${index}`}
                                        inputMode="decimal"
                                        value={
                                            (line.unit_price ?? '').trim() !==
                                            ''
                                                ? (line.unit_price ?? '')
                                                : (result?.unit_price ?? '')
                                        }
                                        disabled={!canEdit}
                                        data-test={`production-unit-price-${positionIndex}-${index}`}
                                        onChange={(event) =>
                                            update(index, {
                                                unit_price: event.target.value,
                                            })
                                        }
                                    />
                                ) : (
                                    <Input
                                        id={`production-unit-price-${positionIndex}-${index}`}
                                        readOnly
                                        tabIndex={-1}
                                        value={
                                            listPrice
                                                ? money(listPrice)
                                                : previewLoading
                                                  ? '…'
                                                  : '–'
                                        }
                                        data-test={`production-unit-price-${positionIndex}-${index}`}
                                    />
                                )}
                            </FormField>
                        </div>
                        <div className="sm:col-span-2">
                            <FormField
                                label="Summe"
                                htmlFor={`production-total-${positionIndex}-${index}`}
                            >
                                <Input
                                    id={`production-total-${positionIndex}-${index}`}
                                    readOnly
                                    tabIndex={-1}
                                    value={
                                        result?.line_gross
                                            ? money(result.line_gross)
                                            : previewLoading
                                              ? '…'
                                              : '–'
                                    }
                                    data-test={`production-total-${positionIndex}-${index}`}
                                />
                            </FormField>
                        </div>
                        <div className="sm:col-span-3">
                            <FormField
                                label="Preisquelle"
                                htmlFor={`production-price-source-${positionIndex}-${index}`}
                            >
                                <Input
                                    id={`production-price-source-${positionIndex}-${index}`}
                                    readOnly
                                    tabIndex={-1}
                                    value={productionPriceSourceLabel(
                                        priceSource,
                                    )}
                                    data-test={`production-price-source-${positionIndex}-${index}`}
                                />
                            </FormField>
                        </div>
                        <div className="sm:col-span-3">
                            <FormField
                                label="Rabatt / AE"
                                htmlFor={`production-flags-${positionIndex}-${index}`}
                            >
                                <Input
                                    id={`production-flags-${positionIndex}-${index}`}
                                    readOnly
                                    tabIndex={-1}
                                    value={
                                        result
                                            ? `${result.is_discountable ? 'rabattfähig' : 'nicht rabattfähig'} · ${result.is_ae_eligible ? 'AE-fähig' : 'nicht AE-fähig'}`
                                            : previewLoading
                                              ? '…'
                                              : '–'
                                    }
                                    data-test={`production-flags-${positionIndex}-${index}`}
                                />
                            </FormField>
                        </div>
                        {hasListPrice ? (
                            <div className="sm:col-span-4">
                                <FormField
                                    label="Vereinbarter Preis"
                                    htmlFor={`production-agreed-price-${positionIndex}-${index}`}
                                >
                                    <Input
                                        id={`production-agreed-price-${positionIndex}-${index}`}
                                        inputMode="decimal"
                                        value={line.unit_price ?? ''}
                                        disabled={!canEdit}
                                        placeholder={
                                            listPrice
                                                ? money(listPrice)
                                                : 'Listenpreis'
                                        }
                                        data-test={`production-agreed-price-${positionIndex}-${index}`}
                                        onChange={(event) =>
                                            update(index, {
                                                unit_price: event.target.value,
                                            })
                                        }
                                    />
                                </FormField>
                            </div>
                        ) : null}
                        {hasListPrice && overriding ? (
                            <div className="sm:col-span-8">
                                <FormField
                                    label="Begründung der Preisabweichung"
                                    htmlFor={`production-override-reason-${positionIndex}-${index}`}
                                    error={reasonError}
                                >
                                    <Input
                                        id={`production-override-reason-${positionIndex}-${index}`}
                                        value={line.override_reason ?? ''}
                                        maxLength={1000}
                                        disabled={!canEdit}
                                        data-test={`production-override-reason-${positionIndex}-${index}`}
                                        onChange={(event) =>
                                            update(index, {
                                                override_reason:
                                                    event.target.value,
                                            })
                                        }
                                    />
                                </FormField>
                            </div>
                        ) : null}
                        <div className="flex items-end sm:col-span-2">
                            {canEdit ? (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    data-test={`production-remove-${positionIndex}-${index}`}
                                    onClick={() =>
                                        onChange(
                                            lines.filter(
                                                (_, lineIndex) =>
                                                    lineIndex !== index,
                                            ),
                                        )
                                    }
                                >
                                    <Trash2 className="size-4" />
                                    Entfernen
                                </Button>
                            ) : null}
                        </div>
                        {line.requires_adoption_confirmation ? (
                            <div className="sm:col-span-12">
                                <label className="flex items-center gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        checked={Boolean(
                                            line.adoption_confirmed,
                                        )}
                                        disabled={!canEdit}
                                        data-test={`production-adoption-confirm-${positionIndex}-${index}`}
                                        onChange={(event) =>
                                            update(index, {
                                                adoption_confirmed:
                                                    event.target.checked,
                                            })
                                        }
                                    />
                                    Individuell vereinbarten Produktionspreis
                                    vor Verwendung bestätigen
                                </label>
                                {confirmationError ? (
                                    <p className="text-destructive text-sm">
                                        {confirmationError}
                                    </p>
                                ) : null}
                            </div>
                        ) : null}
                        <div className="sm:col-span-12">
                            <FormField
                                label="Bemerkung"
                                htmlFor={`production-remark-${positionIndex}-${index}`}
                            >
                                <Input
                                    id={`production-remark-${positionIndex}-${index}`}
                                    value={line.remark}
                                    maxLength={1000}
                                    disabled={!canEdit}
                                    data-test={`production-remark-${positionIndex}-${index}`}
                                    onChange={(event) =>
                                        update(index, {
                                            remark: event.target.value,
                                        })
                                    }
                                />
                            </FormField>
                        </div>
                    </div>
                );
            })}
        </section>
    );
}
