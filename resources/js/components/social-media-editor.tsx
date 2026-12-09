import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    addonUiMode,
    boosterPriceBadge,
    CAPTURED_HIDDEN_HINT,
    effectiveAddonPolicies,
    formatEuro,
    missingRequiredProductionTypes,
    pickBoosterDefault,
    productionBlockVisible,
    SOCIAL_ADDON_LABELS,
    selectableProductionTypes,
    type BoosterPriceMeta,
    type SocialAddonPolicyMeta,
    type SocialProductionAddonKey,
} from '@/lib/social-addon-policy';
import {
    createEmptySocialGroup,
    createEmptySocialLine,
    emptySocialBooster,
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
    addon_policies?: SocialAddonPolicyMeta;
    booster_prices?: BoosterPriceMeta;
};

function RequiredMarker() {
    return (
        <span className="text-destructive ml-2 text-xs font-semibold">
            Pflicht
        </span>
    );
}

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
    const [addonMeta, setAddonMeta] = useState<SocialAddonPolicyMeta | null>(
        null,
    );
    const [boosterMeta, setBoosterMeta] = useState<BoosterPriceMeta | null>(
        null,
    );

    useEffect(() => {
        if (!inventoryId || !advertisingMediumId) {
            setServiceTypes([]);
            setPrices({});
            setAddonMeta(null);
            setBoosterMeta(null);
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
                setAddonMeta(data.addon_policies ?? null);
                setBoosterMeta(data.booster_prices ?? null);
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

    // SOCIAL-CONFIG-01/02: Zusatzbereiche je Leistungsart; Server validiert erneut.
    const serviceTypeIds = position.social_lines.map(
        (line) => line.social_service_type_id,
    );
    const policies = effectiveAddonPolicies(addonMeta, serviceTypeIds);
    const standardBooster = pickBoosterDefault(boosterMeta, serviceTypeIds);
    const booster = position.social_booster;
    const boosterAmountNumber = Number(
        (booster.amount || '0').replace(',', '.'),
    );
    const boosterHasContent =
        (Number.isFinite(boosterAmountNumber) && boosterAmountNumber > 0) ||
        booster.starts_on !== '' ||
        booster.ends_on !== '' ||
        booster.planning_notes !== '';
    const [boosterOpen, setBoosterOpen] = useState(boosterHasContent);
    useEffect(() => {
        if (boosterHasContent) {
            setBoosterOpen(true);
        }
    }, [boosterHasContent]);
    const boosterMode = addonUiMode(policies.booster, boosterHasContent);
    const boosterBadge = boosterPriceBadge(booster.amount, standardBooster);
    const groupsMode = addonUiMode(
        policies.influencer_groups,
        position.social_groups.length > 0,
    );
    const productionSelectable = selectableProductionTypes(policies);
    const missingRequired = missingRequiredProductionTypes(
        policies,
        position.production_lines,
    );
    const showProduction = productionBlockVisible(
        policies,
        position.production_lines,
    );

    const addProductionLine = (type: SocialProductionAddonKey) =>
        onChange({
            production_lines: [
                ...position.production_lines,
                {
                    client_key: `prod-${Date.now()}-${position.production_lines.length}`,
                    production_type: type,
                    label: '',
                    quantity: '1',
                    unit_price: '',
                    remark: '',
                    sort: (position.production_lines.length + 1) * 10,
                },
            ],
        });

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

            {boosterMode !== 'hidden' && (
                <div
                    className="space-y-2 rounded border p-3"
                    data-test={`social-booster-${positionIndex}`}
                    data-addon-state={boosterMode}
                >
                    <h3 className="text-sm font-medium">
                        Booster
                        {boosterMode === 'required' && <RequiredMarker />}
                    </h3>
                    {boosterMode === 'captured_hidden' && (
                        <p
                            className="text-sm text-amber-700"
                            data-test={`social-booster-captured-hint-${positionIndex}`}
                        >
                            {CAPTURED_HIDDEN_HINT}
                        </p>
                    )}
                    {/* SOC-02: optional ohne Inhalt → bewusst hinzufügen (Vorbefüllung). */}
                    {boosterMode === 'optional' && !boosterOpen && canEdit ? (
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            data-test={`social-booster-add-${positionIndex}`}
                            onClick={() => {
                                setBoosterOpen(true);
                                onChange({
                                    social_booster: {
                                        ...emptySocialBooster(),
                                        amount: standardBooster?.amount ?? '',
                                    },
                                });
                            }}
                        >
                            Booster hinzufügen
                            {standardBooster
                                ? ` (${formatEuro(standardBooster.amount)} €)`
                                : ''}
                        </Button>
                    ) : (
                        <>
                            {standardBooster && canEdit && (
                                <div
                                    className="flex flex-wrap items-center gap-2 text-sm"
                                    data-test={`social-booster-standard-${positionIndex}`}
                                >
                                    <span>
                                        Standardbetrag (einmalig je Position):{' '}
                                        {formatEuro(standardBooster.amount)} €
                                        (Liste {standardBooster.version},{' '}
                                        {standardBooster.year})
                                    </span>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        data-test={`social-booster-apply-standard-${positionIndex}`}
                                        onClick={() =>
                                            onChange({
                                                social_booster: {
                                                    ...booster,
                                                    amount: standardBooster.amount,
                                                },
                                            })
                                        }
                                    >
                                        Standard übernehmen
                                    </Button>
                                </div>
                            )}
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
                                    value={
                                        position.social_booster.planning_notes
                                    }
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
                            <div
                                className="text-muted-foreground text-xs"
                                data-test={`social-booster-price-badge-${positionIndex}`}
                                data-badge={boosterBadge}
                            >
                                {boosterBadge === 'standard' &&
                                    'Standardbetrag'}
                                {boosterBadge === 'individual' &&
                                    `Individuell (Standard: ${formatEuro(standardBooster?.amount ?? '0')} €)`}
                                {boosterBadge === 'free' &&
                                    'Kein Standardbetrag hinterlegt – freie Eingabe'}
                                {boosterBadge === 'none' &&
                                    (standardBooster
                                        ? 'Kein Betrag erfasst'
                                        : 'Kein Standardbetrag hinterlegt')}
                            </div>
                            {firstError(
                                fieldErrors,
                                `${prefix}.social_booster.amount`,
                            ) && (
                                <p
                                    className="text-destructive text-sm"
                                    data-test={`social-booster-error-${positionIndex}`}
                                >
                                    {firstError(
                                        fieldErrors,
                                        `${prefix}.social_booster.amount`,
                                    )}
                                </p>
                            )}
                            {boosterMode !== 'required' && canEdit && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    data-test={`social-booster-remove-${positionIndex}`}
                                    onClick={() => {
                                        setBoosterOpen(false);
                                        onChange({
                                            social_booster:
                                                emptySocialBooster(),
                                        });
                                    }}
                                >
                                    Booster entfernen
                                </Button>
                            )}
                        </>
                    )}
                </div>
            )}

            {showProduction && (
                <div
                    className="space-y-2 rounded border p-3"
                    data-test={`social-production-block-${positionIndex}`}
                >
                    <div className="flex items-center justify-between">
                        <h3 className="text-sm font-medium">
                            Zusatzkosten
                            {missingRequired.length === 0 &&
                            productionSelectable.every(
                                (key) => policies[key] !== 'required',
                            )
                                ? ' (optional)'
                                : ''}
                        </h3>
                        {canEdit && productionSelectable.length > 0 && (
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                data-test={`social-add-production-${positionIndex}`}
                                onClick={() =>
                                    addProductionLine(
                                        missingRequired[0] ??
                                            productionSelectable[0],
                                    )
                                }
                            >
                                Kostenzeile
                            </Button>
                        )}
                    </div>
                    {missingRequired.length > 0 && (
                        <div
                            className="text-destructive space-y-1 text-sm"
                            data-test={`social-production-required-${positionIndex}`}
                        >
                            {missingRequired.map((key) => (
                                <div
                                    key={key}
                                    className="flex items-center gap-2"
                                >
                                    <span>
                                        {SOCIAL_ADDON_LABELS[key]} ist Pflicht
                                        und noch nicht erfasst.
                                    </span>
                                    {canEdit && (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={() =>
                                                addProductionLine(key)
                                            }
                                        >
                                            Hinzufügen
                                        </Button>
                                    )}
                                </div>
                            ))}
                        </div>
                    )}
                    {firstError(fieldErrors, `${prefix}.production_lines`) && (
                        <p className="text-destructive text-sm">
                            {firstError(
                                fieldErrors,
                                `${prefix}.production_lines`,
                            )}
                        </p>
                    )}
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
                                {selectableProductionTypes(
                                    policies,
                                    line.production_type,
                                ).map((key) => (
                                    <option key={key} value={key}>
                                        {SOCIAL_ADDON_LABELS[key]}
                                        {policies[key] === 'hidden'
                                            ? ' (nicht mehr vorgesehen)'
                                            : policies[key] === 'required'
                                              ? ' (Pflicht)'
                                              : ''}
                                    </option>
                                ))}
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
            )}

            {groupsMode !== 'hidden' && (
                <div
                    className="space-y-2 rounded border p-3"
                    data-test={`social-groups-block-${positionIndex}`}
                    data-addon-state={groupsMode}
                >
                    <div className="flex items-center justify-between">
                        <h3 className="text-sm font-medium">
                            Influencer-Unterpositionen
                            {groupsMode === 'required' ? (
                                <RequiredMarker />
                            ) : (
                                ' (optional)'
                            )}
                        </h3>
                        {canEdit && groupsMode !== 'captured_hidden' && (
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
                    {groupsMode === 'captured_hidden' && (
                        <p className="text-sm text-amber-700">
                            {CAPTURED_HIDDEN_HINT}
                        </p>
                    )}
                    {groupsMode === 'required' &&
                        position.social_groups.length === 0 && (
                            <p className="text-destructive text-sm">
                                Mindestens eine Influencer-Unterposition ist
                                Pflicht.
                            </p>
                        )}
                    {firstError(fieldErrors, `${prefix}.social_groups`) && (
                        <p className="text-destructive text-sm">
                            {firstError(fieldErrors, `${prefix}.social_groups`)}
                        </p>
                    )}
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
                                            social_lines:
                                                position.social_lines.map(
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
            )}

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
