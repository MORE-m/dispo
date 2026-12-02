import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    createEmptySocialGroup,
    createEmptySocialLine,
    lineTotal,
    type SocialMediaDraftFields,
    type SocialLineDraft,
} from '@/lib/social-media-wizard';

type ServiceTypeOption = {
    id: number;
    code: string;
    name: string;
    unit: string;
    unit_label: string;
};

type PriceMeta = {
    unit_price: string;
    unit: string;
};

type Props = {
    positionIndex: number;
    inventoryId: number;
    advertisingMediumId: number;
    priceYear: number;
    position: SocialMediaDraftFields;
    fieldErrors: Record<string, string | string[] | undefined>;
    canEdit: boolean;
    mediaGross?: string | null;
    boosterAmount?: string | null;
    onChange: (patch: Partial<SocialMediaDraftFields>) => void;
};

function firstError(
    fieldErrors: Props['fieldErrors'],
    key: string,
): string | undefined {
    const value = fieldErrors[key];
    if (Array.isArray(value)) {
        return value[0];
    }
    return value;
}

type MetadataResponse = {
    service_types: ServiceTypeOption[];
    prices_by_service_type_id: Record<string, PriceMeta>;
};

export default function SocialMediaEditor({
    positionIndex,
    inventoryId,
    advertisingMediumId,
    priceYear,
    position,
    fieldErrors,
    canEdit,
    mediaGross,
    boosterAmount,
    onChange,
}: Props) {
    const [serviceTypes, setServiceTypes] = useState<ServiceTypeOption[]>([]);
    const [prices, setPrices] = useState<Record<string, PriceMeta>>({});
    const [loadError, setLoadError] = useState<string | null>(null);

    useEffect(() => {
        if (!inventoryId || !advertisingMediumId) {
            setServiceTypes([]);
            setPrices({});
            return;
        }

        const url = `/kalkulationen/social/pricing-metadata?inventory_id=${inventoryId}&advertising_medium_id=${advertisingMediumId}&year=${priceYear}`;
        let cancelled = false;
        fetch(url, { headers: { Accept: 'application/json' } })
            .then(async (response) => {
                if (!response.ok) {
                    throw new Error('Metadaten konnten nicht geladen werden.');
                }
                return (await response.json()) as MetadataResponse;
            })
            .then((data) => {
                if (cancelled) return;
                setServiceTypes(data.service_types ?? []);
                setPrices(data.prices_by_service_type_id ?? {});
                setLoadError(null);
            })
            .catch((error: Error) => {
                if (cancelled) return;
                setLoadError(error.message);
            });

        return () => {
            cancelled = true;
        };
    }, [inventoryId, advertisingMediumId, priceYear]);

    const updateLine = (index: number, patch: Partial<SocialLineDraft>) => {
        const next = position.social_lines.map((line, i) =>
            i === index ? { ...line, ...patch } : line,
        );
        onChange({ social_lines: next });
    };

    const applyServiceType = (index: number, typeId: number) => {
        const type = serviceTypes.find((row) => row.id === typeId);
        if (!type) {
            return;
        }
        const price = prices[String(typeId)];
        updateLine(index, {
            social_service_type_id: type.id,
            service_type_code: type.code,
            service_type_name: type.name,
            unit: type.unit,
            list_unit_price: price?.unit_price ?? null,
            unit_price: price?.unit_price ?? '',
            price_source: price ? 'admin_list' : 'individual',
        });
    };

    const prefix = `positions.${positionIndex}`;

    return (
        <div
            className="space-y-4"
            data-test={`social-media-editor-${positionIndex}`}
        >
            {loadError && (
                <p className="text-destructive text-sm">{loadError}</p>
            )}

            <div className="space-y-3">
                <div className="flex items-center justify-between">
                    <h3 className="text-sm font-medium">Leistungen</h3>
                    {canEdit && (
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            data-test={`social-add-line-${positionIndex}`}
                            onClick={() =>
                                onChange({
                                    social_lines: [
                                        ...position.social_lines,
                                        createEmptySocialLine(
                                            (position.social_lines.length + 1) *
                                                10,
                                        ),
                                    ],
                                })
                            }
                        >
                            Leistung hinzufügen
                        </Button>
                    )}
                </div>

                {firstError(fieldErrors, `${prefix}.social_lines`) && (
                    <p className="text-destructive text-sm">
                        {firstError(fieldErrors, `${prefix}.social_lines`)}
                    </p>
                )}

                {position.social_lines.map((line, index) => {
                    const total = lineTotal(line.quantity, line.unit_price);
                    return (
                        <div
                            key={line.client_key}
                            className="grid gap-2 rounded border p-3 md:grid-cols-6"
                            data-test={`social-line-${positionIndex}-${index}`}
                        >
                            {position.social_groups.length > 0 ? (
                                <select
                                    className="rounded border px-2 py-1"
                                    disabled={!canEdit}
                                    value={line.social_group_client_key ?? ''}
                                    onChange={(e) =>
                                        updateLine(index, {
                                            social_group_client_key:
                                                e.target.value || null,
                                        })
                                    }
                                >
                                    <option value="">Ohne Influencer</option>
                                    {position.social_groups.map((group) => (
                                        <option
                                            key={group.client_key}
                                            value={group.client_key}
                                        >
                                            {group.label || 'Influencer'}
                                        </option>
                                    ))}
                                </select>
                            ) : null}
                            <select
                                className="rounded border px-2 py-1 md:col-span-2"
                                disabled={!canEdit}
                                data-test={`social-line-service-type-${positionIndex}-${index}`}
                                value={line.social_service_type_id ?? ''}
                                onChange={(e) =>
                                    applyServiceType(
                                        index,
                                        Number(e.target.value),
                                    )
                                }
                            >
                                <option value="">Leistungsart wählen</option>
                                {serviceTypes.map((type) => (
                                    <option key={type.id} value={type.id}>
                                        {type.name}
                                    </option>
                                ))}
                            </select>
                            <input
                                className="rounded border px-2 py-1"
                                disabled={!canEdit}
                                data-test={`social-line-quantity-${positionIndex}-${index}`}
                                placeholder="Menge"
                                value={line.quantity}
                                onChange={(e) =>
                                    updateLine(index, {
                                        quantity: e.target.value,
                                    })
                                }
                            />
                            <input
                                className="rounded border px-2 py-1"
                                disabled={!canEdit}
                                data-test={`social-line-unit-price-${positionIndex}-${index}`}
                                placeholder="Einzelpreis"
                                value={line.unit_price}
                                onChange={(e) => {
                                    const nextPrice = e.target.value;
                                    const list = line.list_unit_price;
                                    updateLine(index, {
                                        unit_price: nextPrice,
                                        price_source:
                                            list !== null &&
                                            nextPrice.replace(',', '.') === list
                                                ? 'admin_list'
                                                : 'individual',
                                    });
                                }}
                            />
                            <div className="self-center text-sm">
                                {total ?? '—'} €
                                <div className="text-muted-foreground text-xs">
                                    {line.price_source === 'admin_list'
                                        ? 'Standardpreis'
                                        : 'Individuell'}
                                    {line.list_unit_price
                                        ? ` (Liste ${line.list_unit_price})`
                                        : ' (kein Standardpreis)'}
                                </div>
                            </div>
                            {canEdit && position.social_lines.length > 1 && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    onClick={() =>
                                        onChange({
                                            social_lines:
                                                position.social_lines.filter(
                                                    (_, i) => i !== index,
                                                ),
                                        })
                                    }
                                >
                                    Entfernen
                                </Button>
                            )}
                        </div>
                    );
                })}
            </div>

            <div
                className="space-y-2 rounded border p-3"
                data-test={`social-booster-${positionIndex}`}
            >
                <h3 className="text-sm font-medium">Booster</h3>
                <div className="grid gap-2 md:grid-cols-4">
                    <input
                        className="rounded border px-2 py-1"
                        disabled={!canEdit}
                        data-test={`social-booster-amount-${positionIndex}`}
                        placeholder="Betrag"
                        value={position.social_booster.amount}
                        onChange={(e) =>
                            onChange({
                                social_booster: {
                                    ...position.social_booster,
                                    amount: e.target.value,
                                },
                            })
                        }
                    />
                    <input
                        type="date"
                        className="rounded border px-2 py-1"
                        disabled={!canEdit}
                        value={position.social_booster.starts_on}
                        onChange={(e) =>
                            onChange({
                                social_booster: {
                                    ...position.social_booster,
                                    starts_on: e.target.value,
                                },
                            })
                        }
                    />
                    <input
                        type="date"
                        className="rounded border px-2 py-1"
                        disabled={!canEdit}
                        value={position.social_booster.ends_on}
                        onChange={(e) =>
                            onChange({
                                social_booster: {
                                    ...position.social_booster,
                                    ends_on: e.target.value,
                                },
                            })
                        }
                    />
                    <input
                        className="rounded border px-2 py-1"
                        disabled={!canEdit}
                        placeholder="Planungshinweise"
                        value={position.social_booster.planning_notes}
                        onChange={(e) =>
                            onChange({
                                social_booster: {
                                    ...position.social_booster,
                                    planning_notes: e.target.value,
                                },
                            })
                        }
                    />
                </div>
            </div>

            <div className="space-y-2 rounded border p-3">
                <div className="flex items-center justify-between">
                    <h3 className="text-sm font-medium">
                        Zusatzkosten (optional)
                    </h3>
                    {canEdit && (
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            data-test={`social-add-production-${positionIndex}`}
                            onClick={() =>
                                onChange({
                                    production_lines: [
                                        ...position.production_lines,
                                        {
                                            client_key: `prod-${Date.now()}`,
                                            production_type:
                                                'social_media_production',
                                            label: '',
                                            quantity: '1',
                                            unit_price: '',
                                            remark: '',
                                            sort:
                                                (position.production_lines
                                                    .length +
                                                    1) *
                                                10,
                                        },
                                    ],
                                })
                            }
                        >
                            Kostenzeile
                        </Button>
                    )}
                </div>
                {position.production_lines.map((line, index) => (
                    <div
                        key={line.client_key}
                        className="grid gap-2 md:grid-cols-5"
                        data-test={`social-production-${positionIndex}-${index}`}
                    >
                        <select
                            className="rounded border px-2 py-1"
                            disabled={!canEdit}
                            value={line.production_type}
                            onChange={(e) => {
                                const next = [...position.production_lines];
                                next[index] = {
                                    ...line,
                                    production_type: e.target.value,
                                };
                                onChange({ production_lines: next });
                            }}
                        >
                            <option value="social_media_production">
                                Social-Media-Produktion
                            </option>
                            <option value="external_costs">Fremdkosten</option>
                            <option value="influencer_production">
                                Influencer-Kosten
                            </option>
                            <option value="other">Sonstiges</option>
                        </select>
                        <input
                            className="rounded border px-2 py-1"
                            disabled={!canEdit}
                            data-test={`social-production-label-${positionIndex}-${index}`}
                            placeholder="Bezeichnung"
                            value={line.label}
                            onChange={(e) => {
                                const next = [...position.production_lines];
                                next[index] = {
                                    ...line,
                                    label: e.target.value,
                                };
                                onChange({ production_lines: next });
                            }}
                        />
                        <input
                            className="rounded border px-2 py-1"
                            disabled={!canEdit}
                            data-test={`social-production-quantity-${positionIndex}-${index}`}
                            placeholder="Menge"
                            value={line.quantity}
                            onChange={(e) => {
                                const next = [...position.production_lines];
                                next[index] = {
                                    ...line,
                                    quantity: e.target.value,
                                };
                                onChange({ production_lines: next });
                            }}
                        />
                        <input
                            className="rounded border px-2 py-1"
                            disabled={!canEdit}
                            data-test={`social-production-unit-price-${positionIndex}-${index}`}
                            placeholder="Einzelpreis"
                            value={line.unit_price ?? ''}
                            onChange={(e) => {
                                const next = [...position.production_lines];
                                next[index] = {
                                    ...line,
                                    unit_price: e.target.value,
                                };
                                onChange({ production_lines: next });
                            }}
                        />
                        {canEdit && (
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={() =>
                                    onChange({
                                        production_lines:
                                            position.production_lines.filter(
                                                (_, i) => i !== index,
                                            ),
                                    })
                                }
                            >
                                Entfernen
                            </Button>
                        )}
                    </div>
                ))}
            </div>

            <div className="space-y-2 rounded border p-3">
                <div className="flex items-center justify-between">
                    <h3 className="text-sm font-medium">
                        Influencer-Unterpositionen (optional)
                    </h3>
                    {canEdit && (
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                onChange({
                                    social_groups: [
                                        ...position.social_groups,
                                        createEmptySocialGroup(
                                            (position.social_groups.length +
                                                1) *
                                                10,
                                        ),
                                    ],
                                })
                            }
                        >
                            Influencer hinzufügen
                        </Button>
                    )}
                </div>
                {position.social_groups.map((group, index) => (
                    <div key={group.client_key} className="flex gap-2">
                        <input
                            className="flex-1 rounded border px-2 py-1"
                            disabled={!canEdit}
                            placeholder="Influencer-Name"
                            value={group.label}
                            onChange={(e) => {
                                const next = [...position.social_groups];
                                next[index] = {
                                    ...group,
                                    label: e.target.value,
                                };
                                onChange({ social_groups: next });
                            }}
                        />
                        {canEdit && (
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={() =>
                                    onChange({
                                        social_groups:
                                            position.social_groups.filter(
                                                (_, i) => i !== index,
                                            ),
                                        social_lines: position.social_lines.map(
                                            (line) =>
                                                line.social_group_client_key ===
                                                group.client_key
                                                    ? {
                                                          ...line,
                                                          social_group_client_key:
                                                              null,
                                                      }
                                                    : line,
                                        ),
                                    })
                                }
                            >
                                Entfernen
                            </Button>
                        )}
                    </div>
                ))}
                {position.social_groups.length > 0 && (
                    <p className="text-muted-foreground text-xs">
                        Leistungen können über die Gruppen-Zuordnung einem
                        Influencer zugeordnet werden (SOC-003).
                    </p>
                )}
            </div>

            {(mediaGross || boosterAmount) && (
                <div
                    className="text-sm"
                    data-test={`social-media-summary-${positionIndex}`}
                >
                    <div>Medienpreis: {mediaGross ?? '—'} €</div>
                    <div>Booster: {boosterAmount ?? '0.00'} €</div>
                </div>
            )}
        </div>
    );
}
