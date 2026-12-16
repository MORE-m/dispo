import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    addonPolicyForServiceType,
    addonUiMode,
    boosterPriceBadge,
    CAPTURED_HIDDEN_HINT,
    effectiveAddonPolicies,
    formatEuro,
    missingRequiredProductionTypes,
    pickBoosterDefault,
    pickBoosterForLine,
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
    emptySocialLineBooster,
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

type InfluencerOption = {
    id: number;
    display_name: string;
};

type MetadataResponse = {
    service_types: ServiceTypeOption[];
    prices_by_service_type_id: Record<string, PriceMeta>;
    prices_by_influencer_id?: Record<string, Record<string, PriceMeta>>;
    influencers?: InfluencerOption[];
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
    const [influencers, setInfluencers] = useState<InfluencerOption[]>([]);
    const [pricesByInfluencer, setPricesByInfluencer] = useState<
        Record<string, Record<string, PriceMeta>>
    >({});
    /** REV-02: bewusst geöffnete Line-Booster, unabhängig vom Betrag. */
    const [openBoosterKeys, setOpenBoosterKeys] = useState<Set<string>>(
        () => new Set(),
    );

    useEffect(() => {
        if (!inventoryId || !advertisingMediumId) {
            setServiceTypes([]);
            setPrices({});
            setPricesByInfluencer({});
            setInfluencers([]);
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
                setPricesByInfluencer(data.prices_by_influencer_id ?? {});
                setInfluencers(data.influencers ?? []);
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
        const line = position.social_lines[index];
        const group = position.social_groups.find(
            (row) => row.client_key === line?.social_group_client_key,
        );
        const influencerPrice =
            group?.influencer_id != null
                ? pricesByInfluencer[String(group.influencer_id)]?.[
                      String(typeId)
                  ]
                : undefined;
        const price = influencerPrice ?? prices[String(typeId)];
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

    // REV-01: Single-Influencer-V2 vs. historische Multi-Gruppen.
    const isMultiGroup = position.social_groups.length > 1;
    const primaryGroup =
        position.social_groups.length === 1 ? position.social_groups[0] : null;

    // REV-03: Legacy-Positionsbooster nur bei explizitem Legacy-Vertrag.
    const boosterModel = position.social_booster_model ?? 'per_line';
    const showLegacyBooster =
        boosterModel === 'legacy' && boosterMode !== 'hidden';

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

    const addSocialLine = () => {
        const sort = (position.social_lines.length + 1) * 10;
        const line = createEmptySocialLine(sort);
        // REV-01: neue Zeilen automatisch der einzigen Gruppe zuordnen.
        if (position.social_groups.length === 1) {
            line.social_group_client_key = position.social_groups[0].client_key;
        }
        onChange({
            social_lines: [...position.social_lines, line],
        });
    };

    const applyPrimaryInfluencer = (influencerId: number | null) => {
        if (influencerId == null) {
            onChange({
                social_groups: [],
                social_lines: position.social_lines.map((line) => ({
                    ...line,
                    social_group_client_key: null,
                })),
            });
            return;
        }
        const selected = influencers.find((row) => row.id === influencerId);
        const displayName = selected?.display_name ?? null;
        if (primaryGroup) {
            onChange({
                social_groups: [
                    {
                        ...primaryGroup,
                        influencer_id: influencerId,
                        influencer_display_name: displayName,
                        label: displayName ?? primaryGroup.label,
                    },
                ],
                social_lines: position.social_lines.map((line) => ({
                    ...line,
                    social_group_client_key:
                        line.social_group_client_key ?? primaryGroup.client_key,
                })),
            });
            return;
        }
        const group = {
            ...createEmptySocialGroup(
                (position.social_groups.length + 1) * 10 || 10,
            ),
            influencer_id: influencerId,
            influencer_display_name: displayName,
            label: displayName ?? '',
        };
        onChange({
            social_groups: [group],
            social_lines: position.social_lines.map((line) => ({
                ...line,
                social_group_client_key: group.client_key,
            })),
        });
    };

    return (
        <div
            className="space-y-4"
            data-test={`social-media-editor-${positionIndex}`}
        >
            {loadError && (
                <p className="text-destructive text-sm">{loadError}</p>
            )}

            {/* REV-01: Influencer zuerst */}
            {groupsMode !== 'hidden' && (
                <div
                    className="space-y-2 rounded border p-3"
                    data-test={`social-groups-block-${positionIndex}`}
                    data-addon-state={groupsMode}
                >
                    <div className="flex items-center justify-between">
                        <h3 className="text-sm font-medium">
                            Influencer
                            {groupsMode === 'required' ? (
                                <RequiredMarker />
                            ) : (
                                ' (optional)'
                            )}
                        </h3>
                        {canEdit &&
                            isMultiGroup &&
                            groupsMode !== 'captured_hidden' && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    data-test={`social-add-influencer-${positionIndex}`}
                                    onClick={() =>
                                        onChange({
                                            social_groups: [
                                                ...position.social_groups,
                                                createEmptySocialGroup(
                                                    (position.social_groups
                                                        .length +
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
                    {groupsMode === 'required' && influencers.length === 0 && (
                        <p
                            className="text-destructive text-sm"
                            data-test={`social-influencer-config-missing-${positionIndex}`}
                        >
                            Für dieses Inventar und Werbemittel ist kein aktiver
                            Influencer konfiguriert. Bitte zuerst im Admin
                            zuordnen.
                        </p>
                    )}
                    {groupsMode === 'required' &&
                        influencers.length > 0 &&
                        position.social_groups.length === 0 && (
                            <p className="text-destructive text-sm">
                                Influencer-Auswahl ist Pflicht.
                            </p>
                        )}
                    {firstError(fieldErrors, `${prefix}.social_groups`) && (
                        <p className="text-destructive text-sm">
                            {firstError(fieldErrors, `${prefix}.social_groups`)}
                        </p>
                    )}

                    {!isMultiGroup ? (
                        <div className="flex gap-2">
                            {influencers.length > 0 ? (
                                <select
                                    className="flex-1 rounded border px-2 py-1"
                                    disabled={
                                        !canEdit ||
                                        groupsMode === 'captured_hidden'
                                    }
                                    data-test={`social-influencer-select-${positionIndex}-0`}
                                    value={primaryGroup?.influencer_id ?? ''}
                                    onChange={(e) =>
                                        applyPrimaryInfluencer(
                                            Number(e.target.value) || null,
                                        )
                                    }
                                >
                                    <option value="">Influencer wählen</option>
                                    {influencers.map((influencer) => (
                                        <option
                                            key={influencer.id}
                                            value={influencer.id}
                                        >
                                            {influencer.display_name}
                                        </option>
                                    ))}
                                </select>
                            ) : primaryGroup ? (
                                <input
                                    className="flex-1 rounded border px-2 py-1"
                                    disabled={
                                        !canEdit ||
                                        groupsMode === 'captured_hidden'
                                    }
                                    data-test={`social-influencer-select-${positionIndex}-0`}
                                    placeholder="Influencer-Name (Legacy)"
                                    value={primaryGroup.label}
                                    onChange={(e) => {
                                        onChange({
                                            social_groups: [
                                                {
                                                    ...primaryGroup,
                                                    label: e.target.value,
                                                    influencer_display_name:
                                                        e.target.value || null,
                                                },
                                            ],
                                        });
                                    }}
                                />
                            ) : null}
                            {canEdit && primaryGroup && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    onClick={() => applyPrimaryInfluencer(null)}
                                >
                                    Entfernen
                                </Button>
                            )}
                        </div>
                    ) : (
                        position.social_groups.map((group, index) => (
                            <div key={group.client_key} className="flex gap-2">
                                {influencers.length > 0 ? (
                                    <select
                                        className="flex-1 rounded border px-2 py-1"
                                        disabled={!canEdit}
                                        data-test={`social-influencer-select-${positionIndex}-${index}`}
                                        value={group.influencer_id ?? ''}
                                        onChange={(e) => {
                                            const id =
                                                Number(e.target.value) || null;
                                            const selected = influencers.find(
                                                (row) => row.id === id,
                                            );
                                            const next = [
                                                ...position.social_groups,
                                            ];
                                            next[index] = {
                                                ...group,
                                                influencer_id: id,
                                                influencer_display_name:
                                                    selected?.display_name ??
                                                    null,
                                                label:
                                                    selected?.display_name ??
                                                    group.label,
                                            };
                                            onChange({ social_groups: next });
                                        }}
                                    >
                                        <option value="">
                                            Influencer wählen
                                        </option>
                                        {influencers.map((influencer) => (
                                            <option
                                                key={influencer.id}
                                                value={influencer.id}
                                            >
                                                {influencer.display_name}
                                            </option>
                                        ))}
                                    </select>
                                ) : (
                                    <input
                                        className="flex-1 rounded border px-2 py-1"
                                        disabled={!canEdit}
                                        placeholder="Influencer-Name (Legacy)"
                                        value={group.label}
                                        onChange={(e) => {
                                            const next = [
                                                ...position.social_groups,
                                            ];
                                            next[index] = {
                                                ...group,
                                                label: e.target.value,
                                                influencer_display_name:
                                                    e.target.value || null,
                                            };
                                            onChange({ social_groups: next });
                                        }}
                                    />
                                )}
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
                        ))
                    )}
                </div>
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
                            onClick={addSocialLine}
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
                    const group = position.social_groups.find(
                        (row) =>
                            row.client_key === line.social_group_client_key,
                    );
                    const lineBoosterPolicy = addonPolicyForServiceType(
                        addonMeta,
                        line.social_service_type_id,
                        'booster',
                    );
                    const lineBoosterAmount = Number(
                        (line.booster?.amount || '0').replace(',', '.'),
                    );
                    const lineBoosterHasContent =
                        (Number.isFinite(lineBoosterAmount) &&
                            lineBoosterAmount > 0) ||
                        Boolean(line.booster?.starts_on) ||
                        Boolean(line.booster?.ends_on) ||
                        Boolean(line.booster?.planning_notes);
                    const lineBoosterMode = addonUiMode(
                        lineBoosterPolicy,
                        lineBoosterHasContent,
                    );
                    const lineStandard = pickBoosterForLine(
                        boosterMeta,
                        line.social_service_type_id,
                        group?.influencer_id,
                    );
                    const lineBoosterBadge = boosterPriceBadge(
                        line.booster?.amount ?? '',
                        lineStandard,
                    );
                    // REV-02: Felder bleiben offen, auch bei leerem Betrag.
                    const lineBoosterFieldsOpen =
                        openBoosterKeys.has(line.client_key) ||
                        lineBoosterMode === 'required' ||
                        lineBoosterHasContent;
                    return (
                        <div
                            key={line.client_key}
                            className="space-y-2 rounded border p-3"
                            data-test={`social-line-${positionIndex}-${index}`}
                        >
                            <div className="grid gap-2 md:grid-cols-6">
                                {isMultiGroup ? (
                                    <select
                                        className="rounded border px-2 py-1"
                                        disabled={!canEdit}
                                        value={
                                            line.social_group_client_key ?? ''
                                        }
                                        onChange={(e) =>
                                            updateLine(index, {
                                                social_group_client_key:
                                                    e.target.value || null,
                                            })
                                        }
                                    >
                                        <option value="">
                                            Ohne Influencer
                                        </option>
                                        {position.social_groups.map((g) => (
                                            <option
                                                key={g.client_key}
                                                value={g.client_key}
                                            >
                                                {g.influencer_display_name ||
                                                    g.label ||
                                                    'Influencer'}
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
                                    <option value="">
                                        Leistungsart wählen
                                    </option>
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
                                                nextPrice.replace(',', '.') ===
                                                    list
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
                                {canEdit &&
                                    position.social_lines.length > 1 && (
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onClick={() =>
                                                onChange({
                                                    social_lines:
                                                        position.social_lines.filter(
                                                            (_, i) =>
                                                                i !== index,
                                                        ),
                                                })
                                            }
                                        >
                                            Entfernen
                                        </Button>
                                    )}
                            </div>

                            {lineBoosterMode !== 'hidden' && (
                                <div
                                    className="bg-muted/20 space-y-2 rounded border p-2"
                                    data-test={`social-line-booster-${positionIndex}-${index}`}
                                    data-addon-state={lineBoosterMode}
                                >
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="text-sm font-medium">
                                            Boosterbudget
                                            {lineBoosterMode === 'required' && (
                                                <RequiredMarker />
                                            )}
                                        </span>
                                        {lineBoosterBadge !== 'none' && (
                                            <span className="text-muted-foreground text-xs">
                                                {lineBoosterBadge === 'standard'
                                                    ? 'Standard'
                                                    : lineBoosterBadge ===
                                                        'individual'
                                                      ? 'Individuell'
                                                      : 'Freie Eingabe'}
                                            </span>
                                        )}
                                        {canEdit &&
                                            lineBoosterMode === 'optional' &&
                                            !lineBoosterFieldsOpen && (
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    data-test={`social-line-booster-add-${positionIndex}-${index}`}
                                                    onClick={() => {
                                                        setOpenBoosterKeys(
                                                            (prev) => {
                                                                const next =
                                                                    new Set(
                                                                        prev,
                                                                    );
                                                                next.add(
                                                                    line.client_key,
                                                                );
                                                                return next;
                                                            },
                                                        );
                                                        updateLine(index, {
                                                            booster: {
                                                                ...emptySocialLineBooster(),
                                                                amount:
                                                                    lineStandard?.amount ??
                                                                    '',
                                                                list_amount:
                                                                    lineStandard?.amount ??
                                                                    null,
                                                                price_source:
                                                                    lineStandard
                                                                        ? 'admin_list'
                                                                        : 'individual',
                                                            },
                                                        });
                                                    }}
                                                >
                                                    Booster hinzufügen
                                                </Button>
                                            )}
                                    </div>
                                    {lineBoosterFieldsOpen && (
                                        <div className="grid gap-2 md:grid-cols-4">
                                            <input
                                                className="rounded border px-2 py-1"
                                                disabled={!canEdit}
                                                data-test={`social-line-booster-amount-${positionIndex}-${index}`}
                                                placeholder="Booster €"
                                                value={
                                                    line.booster?.amount ?? ''
                                                }
                                                onChange={(e) =>
                                                    updateLine(index, {
                                                        booster: {
                                                            ...(line.booster ??
                                                                emptySocialLineBooster()),
                                                            amount: e.target
                                                                .value,
                                                        },
                                                    })
                                                }
                                            />
                                            <input
                                                className="rounded border px-2 py-1"
                                                disabled={!canEdit}
                                                type="date"
                                                value={
                                                    line.booster?.starts_on ??
                                                    ''
                                                }
                                                onChange={(e) =>
                                                    updateLine(index, {
                                                        booster: {
                                                            ...(line.booster ??
                                                                emptySocialLineBooster()),
                                                            starts_on:
                                                                e.target.value,
                                                        },
                                                    })
                                                }
                                            />
                                            <input
                                                className="rounded border px-2 py-1"
                                                disabled={!canEdit}
                                                type="date"
                                                value={
                                                    line.booster?.ends_on ?? ''
                                                }
                                                onChange={(e) =>
                                                    updateLine(index, {
                                                        booster: {
                                                            ...(line.booster ??
                                                                emptySocialLineBooster()),
                                                            ends_on:
                                                                e.target.value,
                                                        },
                                                    })
                                                }
                                            />
                                            {canEdit &&
                                                lineBoosterMode !==
                                                    'required' && (
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        data-test={`social-line-booster-remove-${positionIndex}-${index}`}
                                                        onClick={() => {
                                                            setOpenBoosterKeys(
                                                                (prev) => {
                                                                    const next =
                                                                        new Set(
                                                                            prev,
                                                                        );
                                                                    next.delete(
                                                                        line.client_key,
                                                                    );
                                                                    return next;
                                                                },
                                                            );
                                                            updateLine(index, {
                                                                booster:
                                                                    emptySocialLineBooster(),
                                                            });
                                                        }}
                                                    >
                                                        Booster entfernen
                                                    </Button>
                                                )}
                                        </div>
                                    )}
                                    <p className="text-muted-foreground text-xs">
                                        Keine automatische Multiplikation mit
                                        Menge oder Laufzeit.
                                        {lineStandard
                                            ? ` Standard: ${formatEuro(lineStandard.amount)} €`
                                            : ''}
                                    </p>
                                </div>
                            )}
                        </div>
                    );
                })}
            </div>

            {/* REV-03: positionsweiter Booster nur bei Legacy-Modell */}
            {showLegacyBooster && (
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
