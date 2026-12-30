import type { HttpExceptionResponse, Page } from '@inertiajs/core';
import { Head, router, usePage } from '@inertiajs/react';
import { SlidersHorizontal, Wallet } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { CalculationMethodSelector } from '@/components/calculation-method-selector';
import {
    CrmAccountPicker,
    crmPickerFromCalculation,
    crmPickerToPayload,
    type CrmAccountPickerValue,
} from '@/components/crm-account-picker';
import { WizardInventorySelection } from '@/components/wizard-inventory-selection';
import { PricingSettlementSection } from '@/components/pricing-settlement-section';
import { ProductionLinesEditor } from '@/components/production-lines-editor';
import {
    productionLinesFromSaved,
    productionLinesPayload,
    productionSupported,
    type ProductionLineDraft,
    type ProductionLineResult,
    type SavedProductionLine,
} from '@/lib/production-lines';
import { CalculationSummaryPanel } from '@/components/calculation-summary-panel';
import { DispoOrderCreateAction } from '@/components/dispo-order-create-action';
import {
    CalcDispoIsolationBanner,
    type LinkedDispoOrdersProp,
} from '@/components/calc-dispo-isolation-banner';
import { DispoOrderRevisionBanner } from '@/components/dispo-order-revision-banner';
import type { DispoOrderRevisionContext } from '@/types/dispo-order';
import { type BudgetSpotProposal } from '@/components/budget-proposal-panel';
import { BudgetConditionsStep } from '@/components/budget-conditions-step';
import { BudgetElementsStep } from '@/components/budget-elements-step';
import { BudgetPlanningSidebar } from '@/components/budget-planning-sidebar';
import { BudgetProposalResultStep } from '@/components/budget-proposal-result-step';
import {
    DiscountListEditor,
    payloadDiscounts,
    type DiscountDraft,
    type DiscountTypeOption,
} from '@/components/discount-list-editor';
import {
    FormField,
    formSelectClass,
    formTextareaClass,
    formatPercent,
    money,
    moneyDeduction,
} from '@/components/form-field';
import {
    SchemaChoiceFields,
    customHeaderChoiceFieldsFromSchema,
    customPositionChoiceFieldsFromSchema,
} from '@/components/dynamic-fields/schema-choice-fields';
import {
    SchemaTextFields,
    customHeaderTextFieldsFromSchema,
    customPositionTextFieldsFromSchema,
} from '@/components/dynamic-fields/schema-text-fields';
import {
    choiceValuesForPayload,
    initChoiceEntriesMap,
    initChoiceValuesMap,
    type ChoiceFieldEntry,
    type ChoiceValue,
} from '@/lib/choice-field-values';
import { PriceTimeRanges } from '@/components/price-time-ranges';
import { SpotCalendarPlanner } from '@/components/spot-calendar-planner';
import {
    deriveCampaignPeriod,
    formatCampaignPeriodLabel,
} from '@/lib/calculation-campaign-period';
import {
    draftPlannerEntries,
    initialTimingFieldsForMethod,
    isCalendarCalculationMethod,
    positionTimingPayload,
    totalPlannerSpotCount,
    type PlannerEntryDraft,
} from '@/lib/pricing-calendar';
import {
    emptyTimeRange,
    type DistributionRangeDraft,
    formatHour,
    formatInclusiveEnd,
    schedulesForPosition,
    totalSpotCount,
    type DayGroupOption,
    type SwfScheduleOption,
    type TimeRangeDraft,
} from '@/lib/pricing-time';
import {
    defaultPricingSettlementDraft,
    isFixedPriceSettlement,
    parseFixedPriceNnInput,
    pricingSettlementDraftFromSaved,
    settlementPayloadFields,
    type PricingSettlementMode,
} from '@/lib/pricing-settlement';
import {
    calculationMethodPayloadFields,
    findMethodOption,
    hasSubmittableCalculationMethodKey,
    initMethodStateForExistingPosition,
    initMethodStateForNewPosition,
    methodStateAfterMediumIdChange,
    NO_CALCULATION_METHOD_MESSAGE,
    restoreHistoricalCalculationMethod,
    selectLiveCalculationMethod,
    type CalculationMethodOptions,
} from '@/lib/calculation-method-draft';
import { isSelectableForNewWizardPositions } from '@/lib/wizard-medium-selection';
import {
    buildOaTkpPositionPayload,
    draftBlocksOaTkpPreview,
    draftHasTkpPositions,
    isOaTkpSaveBlocked,
    oaTkpActivePickersAllowed,
    emptyOaTkpDraftFields,
    emptyOaTkpDraftFieldsWithoutSettlement,
    formatImpressions,
    formatTkpDisplay,
    hydrateOaTkpFromSaved,
    isSelectableForCalculationWizardPosition,
    isTkpPosition,
    oaTkpDraftPatchAfterResolvedMethod,
    oaTkpDraftPatchOnMethodSelect,
    type OaPlatformCatalogRow,
    type OaTargetingCatalogRow,
    type OaTkpMethodResult,
} from '@/lib/oa-tkp-wizard';
import { OaTkpPositionEditor } from '@/components/oa-tkp-position-editor';
import { FreePositionEditor } from '@/components/free-position-editor';
import {
    buildFreePositionPayload,
    draftBlocksFreePositionPreview,
    emptyFreePositionDraftFields,
    freePositionDraftPatchAfterResolvedMethod,
    freePositionDraftPatchOnMethodSelect,
    hydrateFreePositionFromSaved,
    freePositionPriceYearChoices,
    isFreePosition,
} from '@/lib/free-position-wizard';
import SocialMediaEditor from '@/components/social-media-editor';
import {
    buildSocialMediaPayload,
    draftBlocksSocialMediaPreview,
    emptySocialMediaCoreFields,
    emptySocialMediaDraftFields,
    hydrateSocialMediaFromSaved,
    isSocialMedia,
    socialMediaDraftPatchAfterResolvedMethod,
    socialMediaDraftPatchOnMethodSelect,
} from '@/lib/social-media-wizard';
import { shouldShowSpotPriceYearControls } from '@/lib/spot-price-year-visibility';
import { rebindPositionOnInventoryChange } from '@/lib/wizard-inventory-rebind';
import {
    createEmptyManualPositionDraft,
    createManualPositionDraftForInventory,
    createNextManualPositionDraft,
    hasManualInventorySelection,
    hasManualPositionIds,
    isManualPreviewIncomplete,
    manualPreviewIncompleteHint,
} from '@/lib/wizard-manual-position';
import { allongeConfigurationHint } from '@/lib/wizard-allonge-confirmation-hint';
import { applySuccessfulPositionSave } from '@/lib/wizard-allonge-saved-basis';
import {
    isSwfLengthMedium,
    mediumSupportsFixedPriceSettlement,
    resolveComponentsAfterMediumChange,
    shouldClearTrailerSettlementForTargetMedium,
    trailerSettlementReset,
    type ComponentStashEntry,
} from '@/lib/wizard-trailer-medium-change';
import { spotLengthSpt010Hint } from '@/lib/spot-length-hint';
import { SpotComponentsSection } from '@/components/spot-components-section';
import {
    activateComponentsFromLength,
    buildProfileComponents,
    isForcedProfile,
    resolveStrategyFromRule,
    totalComponentLength,
    type ComponentCalculationStrategy,
    type SpotComponentDraft,
    type SpotComponentProfile,
} from '@/lib/spot-components';
import {
    EmptyState,
    ErrorState,
    LoadingState,
    StatusBanner,
    SuccessState,
} from '@/components/feedback/states';
import PageHeader from '@/components/heading-page';
import { LogoSlot } from '@/components/logo-slot';
import {
    SelectionCard,
    SelectionCardGrid,
    SelectionCardOption,
} from '@/components/selection-card';
import {
    PositionPriceSummary,
    wizardCardClass,
    wizardCardContentClass,
    wizardCardHeaderClass,
    wizardCardTitleClass,
} from '@/components/wizard-section';
import { useCalculationPreview } from '@/hooks/use-calculation-preview';
import {
    buildBudgetProposalPayload,
    initBudgetElementsFromSources,
    initBudgetPositionDiscountsByClientId,
    isBudgetSetupPhase,
    payloadBudgetElementDiscounts,
    payloadBudgetElements,
    usesRegularPlanningEditor,
    validateBudgetBasics,
    validateBudgetElements,
    type BudgetElementDraft,
    type BudgetPositionDiscountsByClientId,
} from '@/lib/budget-planning';
import {
    budgetPriceYearOptions,
    defaultPriceYear,
    expectedPriceListIdForYear,
    expectedPriceListIdsForBudget,
    priceYearDirty,
    requireCurrentPriceYear,
    requireNextPriceYear,
    resolveDisplayedPriceYearOptions,
    restoreOriginalPriceListPin,
    type OriginalPriceListPin,
} from '@/lib/price-list-year-selection';
import {
    firstValidationMessage,
    mapValidationErrors,
} from '@/lib/validation-errors';
import {
    applyEffectiveRequired,
    evaluateSnapshotFieldRuntime,
    filterByEffectiveVisible,
} from '@/lib/snapshot-field-runtime';
import type { SnapshotFieldRule } from '@/lib/dynamic-field-rules';
import { JsonPostError, jsonPost } from '@/lib/json-post';
import {
    SCHEMA_FETCH_RECOVERY_MAX_ATTEMPTS,
    positionNeedsFieldSchema,
    schemaLoadBlockMessage,
    shouldApplyPositionSchemaResponse,
    type PositionSchemaFetchTarget,
} from '@/lib/position-field-schema';
import {
    beginPositionSchemaFetch,
    completePositionSchemaFetch,
    endSchemaFetchSession,
    planSchemaFetchRecovery,
    shouldClearLoadingAfterSchemaFetch,
    syncSchemaRecoveryScope,
} from '@/lib/position-schema-fetch';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { WizardStepper } from '@/components/wizard-stepper';

type PlanRow = {
    hour: number;
    day_group: string;
    second_price?: string | null;
};

type FieldSchema = {
    fields: Array<{
        key: string;
        field_type: string;
        label: string;
        help_text: string | null;
        scope: string;
        sort: number;
        is_system?: boolean;
        required?: boolean;
        visible?: boolean;
        max_length?: number | null;
        validation_json?: { max_length?: number } | null;
        options_json?: Array<{
            key: string;
            label: string;
            sort: number;
            is_active: boolean;
        }> | null;
    }>;
    rules: Array<{
        condition: { op?: string; field_key?: string; value?: unknown };
        action: { op?: string; field_key?: string };
    }>;
    schema_fingerprint?: string | null;
    format_version?: number;
    rules_integrity_error?: string | null;
};

type PositionDraft = {
    id?: number | null;
    client_key: string;
    /** `null` = noch keine Inventarwahl (PO-CALC-DISPO-UX-1). */
    inventory_id: number | null;
    inventory_name?: string | null;
    inventory_code?: string | null;
    advertising_medium_id: number | null;
    /** DF-3.3a2β: Fingerprint des positionsbezogenen Effektiv-Schemas. */
    schema_fingerprint?: string | null;
    /** DF-3.3a2β: Positions-Schema (Effektiv bzw. Live je Medium). */
    field_schema?: FieldSchema | null;
    /** ADV-001c4b: fachlicher Methoden-Key (moderner Wizard-Payload). */
    calculation_method_key: string | null;
    calculation_method_name: string | null;
    historical_calculation_method_key: string | null;
    historical_calculation_method_name: string | null;
    length_seconds: number;
    components: SpotComponentDraft[];
    component_calculation_strategy: ComponentCalculationStrategy | null;
    total_spot_count: number;
    needs_spot_redistribution?: boolean;
    position_discount_percent: string;
    ae_percent: string;
    plan_rows: PlanRow[];
    time_ranges: TimeRangeDraft[];
    planner_entries: PlannerEntryDraft[];
    position_discounts: DiscountDraft[];
    /** BL-P5-02a: Spotproduktion (nur Bezeichnung/Menge/Bemerkung; Preis liefert der Server). */
    production_lines?: ProductionLineDraft[];
    period_open: boolean;
    /** DISPO-UX-02 / PERIOD-04: bewusste Ausnahme, Default false (CALC-UX-01). */
    period_unknown_exception: boolean;
    period_unknown_reason: string;
    flight_period_start: string;
    flight_period_end: string;
    custom_fields: Record<string, string>;
    /** DF-3-REST-C2: Select = string|null, Multi = string[]. */
    custom_choice_fields: Record<string, ChoiceValue>;
    custom_choice_touched: Record<string, true>;
    custom_choice_meta: Record<
        string,
        Pick<ChoiceFieldEntry, 'initPayloadSafe' | 'issue'>
    >;
    /** PO-PRI-YEAR-1: gewähltes Preisjahr (Formularzustand). */
    price_year: number;
    /** Ursprünglich persistiertes Jahr (für Dirty/Rebind-Hinweis). */
    original_price_year: number | null;
    /** Unveränderlicher historischer Pin (Jahrwechsel weg/zurück). */
    original_price_list_id: number | null;
    original_price_list_version: string | null;
    original_price_list_status: string | null;
    expected_price_list_id: number | null;
    expected_spot_length_index_schedule_id?: number | null;
    spot_length_index_year?: number | null;
    spot_length_index_scope?: string | null;
    spot_length_index_version?: number | null;
    price_list_version: string | null;
    price_list_status: string | null;
    pricing_settlement_mode: PricingSettlementMode;
    fixed_price_nn_input: string;
    /**
     * Zuletzt erfolgreich gespeicherte Identität für den Allonge-Hinweis.
     * Unabhängig vom Preislisten-Pin original_price_year.
     */
    saved_inventory_id: number | null;
    saved_advertising_medium_id: number | null;
    saved_price_year: number | null;
    /** PO-CALC-TKP-1D2b */
    expected_oa_tkp_price_list_id: number | null;
    impressions_input: string;
    basis_tkp: string;
    list_tkp_snapshot: string | null;
    minimum_tkp_snapshot: string | null;
    final_tkp: string | null;
    targeting_surcharge_total: string | null;
    below_minimum_tkp: boolean;
    oa_platform_allocations: import('@/lib/oa-tkp-wizard').OaPlatformAllocationDraft[];
    oa_targeting_selections: import('@/lib/oa-tkp-wizard').OaTargetingSelectionDraft[];
    original_oa_tkp_price_list_id: number | null;
    original_oa_list_tkp: string | null;
    original_oa_minimum_tkp: string | null;
    original_oa_price_year: number | null;
    /** NATIVE-3: Freie Preisposition – Rohinput für „Preis“ (Payload: free_price). */
    free_price_input: string;
    /** WP-P2-03 Social Media */
    social_groups: import('@/lib/social-media-wizard').SocialGroupDraft[];
    social_lines: import('@/lib/social-media-wizard').SocialLineDraft[];
    social_booster: import('@/lib/social-media-wizard').SocialBoosterDraft;
    social_booster_model: import('@/lib/social-media-wizard').SocialBoosterModel;
};

type PeriodValue = { start: string | null; end: string | null } | null;

type ComponentProfilesProp = Record<
    SpotComponentProfile,
    {
        label: string;
        unit_label: string;
        unit_count: number;
        required_strategy: string;
        slots: Array<{
            role: string;
            label: string;
            display_label?: string;
            sort: number;
        }>;
    }
>;

type Catalog = {
    inventories: {
        id: number;
        name: string;
        code: string;
        type: string;
        logo_path: string | null;
        is_active: boolean;
    }[];
    media: {
        id: number;
        name: string;
        code: string;
        default_length_seconds: number;
        is_discountable: boolean;
        is_ae_eligible: boolean;
        is_active: boolean;
        is_bookable_for_new_positions: boolean;
        unbookable_reason: string | null;
        kind?: string | null;
        calculation_method_options?: CalculationMethodOptions | null;
        component_profile?: SpotComponentProfile | null;
    }[];
    rules: {
        id: number;
        inventory_id: number;
        advertising_medium_id: number;
        default_length_seconds: number | null;
        is_discountable: boolean;
        is_ae_eligible: boolean;
        is_active: boolean;
        component_calculation_strategy?: string | null;
        swf_allonge_confirmed_at?: string | null;
    }[];
    price_years_by_inventory?: Record<
        string,
        Array<{
            year: number;
            price_list_id: number | null;
            version: string | null;
            status: string | null;
            is_default: boolean;
            available: boolean;
        }>
    >;
    current_price_year?: number;
    next_price_year?: number;
    price_list_hours_by_id?: Record<
        string,
        Array<{
            hour: number;
            day_group: string;
            second_price: string;
        }>
    >;
    oa_platforms?: OaPlatformCatalogRow[];
    oa_targetings?: OaTargetingCatalogRow[];
};

type Totals = {
    media_gross: string;
    position_discount_total: string;
    order_discount_total: string;
    ae_total: string;
    nn_invest: string;
    target_budget_nn: string | null;
    budget_delta: string | null;
    requires_special_approval: boolean;
    after_position_discount_total?: string;
    after_order_discount_total?: string;
    ae_eligible_base?: string;
    ae_enabled?: boolean;
    order_discounts?: Array<{
        label: string;
        percent: string;
        amount: string;
        remaining: string;
    }>;
    positions: {
        media_gross: string;
        nn_invest: string;
        /** BL-P5-02a: nur Anzeige; media_gross bleibt medienrein. */
        production_gross?: string;
        production_nn_invest?: string;
        media_nn_invest?: string;
        production_lines?: ProductionLineResult[];
        spot_count: number;
        average_second_price?: string | null;
        after_position_discount?: string;
        time_ranges?: Array<{
            start_hour: number;
            end_hour_exclusive: number;
            day_group: string;
            spot_count: number;
            average_second_price: string;
            range_gross: string;
        }>;
        planner_entries?: Array<{
            date: string;
            hour: number;
            day_group?: string;
            spot_count: number;
            second_price?: string;
            line_gross?: string;
        }>;
        components?: Array<{
            role: string;
            label: string;
            length_seconds: number;
            sort?: number;
            length_index?: number | string | null;
            media_gross?: string | null;
        }>;
        component_calculation_strategy?: string | null;
        length_index?: number | string | null;
        length_index_meta?: {
            spot_length_index_schedule_id?: number | null;
            spot_length_index_year?: number | null;
            spot_length_index_scope?: string | null;
            spot_length_index_scope_label?: string | null;
            spot_length_index_version?: number | null;
            spot_length_index_individual?: boolean;
            spot_length_index_historical_without_schedule?: boolean;
        } | null;
        expected_spot_length_index_schedule_id?: number | null;
        position_discounts?: Array<{
            label: string;
            percent: string;
            amount: string;
            remaining: string;
        }>;
        pricing_settlement_mode?: string | null;
        fixed_price_nn?: string | null;
        effective_pay_factor_percent?: string | null;
        effective_discount_percent?: string | null;
        effective_discount_before_ae_percent?: string | null;
        ae_amount?: string | null;
        after_order_discount?: string | null;
        method_result?: {
            method: string;
            tkp?: OaTkpMethodResult;
            social_media?: {
                booster_amount?: string | null;
                media_gross?: string | null;
                [key: string]: unknown;
            };
        } | null;
    }[];
    special_approval_reasons?: Array<{
        code: string;
        message?: string;
        [key: string]: unknown;
    }>;
};

type Proposal = BudgetSpotProposal;

type SavedSummary = {
    media_gross: string;
    position_discount_total: string;
    order_discount_total: string;
    ae_total: string;
    nn_invest: string;
    target_budget_nn: string | null;
    requires_special_approval: boolean;
    ae_enabled?: boolean;
    order_discounts?: Array<{
        type: string;
        custom_label: string | null;
        percent: string;
    }>;
    positions: {
        inventory_name: string;
        spot_method: string;
        price_list_version: string | null;
        length_seconds: number;
        total_spot_count: number;
        media_gross: string;
        nn_invest: string;
        position_discount_percent: string;
        ae_percent: string;
        plan_rows: PlanRow[];
        time_ranges?: Array<{
            start_hour: number;
            end_hour_exclusive: number;
            day_group: string;
            spot_count: number;
            average_second_price?: string | null;
            range_gross?: string | null;
        }>;
        position_discounts?: Array<{
            type: string;
            custom_label: string | null;
            percent: string;
        }>;
    }[];
};

type SavedCalculation = {
    id: number | null;
    lock_version: number;
    planning_mode: string;
    customer_name: string | null;
    agency_name: string | null;
    customer_account_id: number | null;
    agency_account_id: number | null;
    invoice_recipient: string | null;
    customer_meridian_number: string | null;
    agency_meridian_number: string | null;
    campaign: string | null;
    product_title: string | null;
    briefing: string | null;
    order_discount_percent: string;
    ae_enabled?: boolean;
    target_budget_nn: string | null;
    production_takeover_review?: {
        notices?: string[];
        requires_confirmation?: boolean;
    } | null;
    budget_strategy: string | null;
    budget_proposal_status?: string | null;
    dynamic_field_values?: Record<string, unknown> & {
        campaign_period?: PeriodValue;
    };
    order_discounts?: Array<{
        type: string;
        custom_label: string | null;
        percent: string;
    }>;
    positions: {
        id: number | null;
        client_key: string | null;
        inventory_id: number;
        inventory_name?: string | null;
        inventory_code?: string | null;
        advertising_medium_id: number;
        schema_fingerprint?: string | null;
        field_schema?: FieldSchema | null;
        spot_method?: string;
        calculation_method_key?: string | null;
        calculation_method_name?: string | null;
        length_seconds: number;
        components?: SpotComponentDraft[];
        component_calculation_strategy?: string | null;
        component_profile?: SpotComponentProfile | null;
        total_spot_count: number;
        needs_spot_redistribution?: boolean;
        price_year?: number | null;
        price_list_version?: string | null;
        price_list_status?: string | null;
        expected_price_list_id?: number | null;
        expected_spot_length_index_schedule_id?: number | null;
        spot_length_index_schedule_id?: number | null;
        spot_length_index_year?: number | null;
        spot_length_index_scope?: string | null;
        spot_length_index_version?: number | null;
        length_index?: number | string | null;
        position_discount_percent: string;
        ae_percent: string;
        plan_rows: PlanRow[];
        time_ranges?: Array<{
            start_hour: number;
            end_hour_exclusive: number;
            day_group: string;
            spot_count: number;
            swf_schedule_id?: number | null;
            swf_schedule_name?: string | null;
            swf_schedule_deviates?: boolean;
        }>;
        planner_entries?: Array<{
            date: string;
            hour: number;
            spot_count: number;
            end_hour_exclusive?: number | null;
            swf_schedule_id?: number | null;
            swf_schedule_name?: string | null;
            swf_schedule_deviates?: boolean;
        }>;
        position_discounts?: Array<{
            type: string;
            custom_label: string | null;
            percent: string;
        }>;
        pricing_settlement_mode?: string | null;
        fixed_price_nn?: string | null;
        production_lines?: SavedProductionLine[];
        dynamic_field_values?: Record<string, unknown> & {
            period_open?: boolean;
            position_flight_period?: PeriodValue;
        };
        period_unknown_exception?: boolean;
        period_unknown_reason?: string | null;
        engine_profile_key?: string | null;
        /** NATIVE-3: gespeicherter Preis einer Freien Preisposition (Server). */
        free_price?: string | null;
        expected_oa_tkp_price_list_id?: number | null;
        impressions?: number | null;
        basis_tkp?: string | null;
        list_tkp_snapshot?: string | null;
        minimum_tkp_snapshot?: string | null;
        final_tkp?: string | null;
        targeting_surcharge_total?: string | null;
        below_minimum_tkp?: boolean;
        oa_platform_allocations?: Array<{
            oa_platform_id?: number | null;
            platform_code?: string | null;
            platform_name?: string | null;
            impressions?: number | null;
        }>;
        oa_targeting_selections?: Array<{
            oa_targeting_definition_id?: number | null;
            targeting_code?: string | null;
            targeting_name?: string | null;
            targeting_category?: string | null;
            tkp_surcharge_snapshot?: string | null;
            targeting_revision_number?: number | null;
        }>;
    }[];
};

const MANUAL_STEPS = [
    'Grunddaten',
    'Werbeelemente',
    'Konditionen',
    'Zusammenfassung',
] as const;

function schemaFieldsForPosition(
    position: Pick<PositionDraft, 'field_schema'>,
    fieldSchema: FieldSchema,
    existingGen3: boolean,
): FieldSchema['fields'] {
    if (position.field_schema?.fields) {
        return position.field_schema.fields;
    }

    // Gen-3-Edit ohne Effektiv-Schema: keine Positionsfelder aus der Header-Basis.
    if (existingGen3) {
        return [];
    }

    return fieldSchema.fields;
}

function schemaRulesForPosition(
    position: Pick<PositionDraft, 'field_schema'>,
    fieldSchema: FieldSchema,
    existingGen3: boolean,
): FieldSchema['rules'] {
    if (position.field_schema?.rules) {
        return position.field_schema.rules;
    }

    if (existingGen3) {
        return [];
    }

    return fieldSchema.rules;
}

const BUDGET_STEPS = [
    'Grunddaten',
    'Planungsrahmen',
    'Konditionen',
    'Budgetvorschlag',
] as const;

type LatestBudgetProposal = {
    id: number;
    input_fingerprint: string | null;
    status: string;
    payload: BudgetSpotProposal & {
        budget_elements?: Array<{
            client_id?: string;
            inventory_id: number;
            spot_length_seconds: number;
            distribution_ranges?: DistributionRangeDraft[];
            position_discounts?: Array<{
                type: string;
                custom_label: string | null;
                percent: string;
            }>;
        }>;
        wish_inventory_ids?: number[];
        spot_length_seconds?: number;
        distribution_ranges?: DistributionRangeDraft[];
        budget_position_discounts_by_inventory?: Array<{
            inventory_id: number;
            discounts?: Array<{
                type: string;
                custom_label: string | null;
                percent: string;
            }>;
        }>;
        order_discounts?: Array<{
            type: string;
            custom_label: string | null;
            percent: string;
        }>;
    };
};

type AppliedBudgetProposal = LatestBudgetProposal & {
    applied_at?: string | null;
};

function newClientKey(): string {
    return crypto.randomUUID();
}

function ruleFor(catalog: Catalog, inventoryId: number, mediumId: number) {
    return catalog.rules.find(
        (item) =>
            item.inventory_id === inventoryId &&
            item.advertising_medium_id === mediumId,
    );
}

function mediumSupportsSpotComponents(
    catalog: Catalog,
    mediumId: number,
): boolean {
    return !isSwfLengthMedium(catalog, mediumId);
}

function profileForMedium(
    catalog: Catalog,
    mediumId: number,
): SpotComponentProfile | null {
    const profile = catalog.media.find(
        (item) => item.id === mediumId,
    )?.component_profile;

    return profile === 'tandem' || profile === 'tridem' ? profile : null;
}

function positionUnitCount(position: PositionDraft): number {
    if (isCalendarCalculationMethod(position.calculation_method_key)) {
        return totalPlannerSpotCount(position.planner_entries);
    }

    if (position.time_ranges.length > 0) {
        return totalSpotCount(position.time_ranges);
    }

    return position.total_spot_count;
}

function withForcedProfileComponentsIfNeeded(
    position: PositionDraft,
    catalog: Catalog,
    componentProfiles: ComponentProfilesProp,
): PositionDraft {
    if (position.advertising_medium_id === null) {
        return position;
    }

    const profile = profileForMedium(catalog, position.advertising_medium_id);
    if (!isForcedProfile(profile) || position.components.length > 0) {
        return position;
    }

    const meta = componentProfiles[profile];
    if (!meta) {
        return position;
    }

    const components = buildProfileComponents(profile, meta.slots);

    return {
        ...position,
        components,
        component_calculation_strategy: 'shared_total_length',
        length_seconds: totalComponentLength(components),
    };
}

function catalogLabel(name: string, isActive: boolean): string {
    return isActive ? name : `${name} (inaktiv – historisch)`;
}

function positionInventoryName(
    position: {
        inventory_id: number | null;
        inventory_name?: string | null;
    },
    catalog: Catalog,
): string {
    if (position.inventory_id === null) {
        const frozenEmpty = (position.inventory_name ?? '').trim();
        return frozenEmpty !== '' ? frozenEmpty : 'Kein Inventar gewählt';
    }

    const frozen = (position.inventory_name ?? '').trim();
    if (frozen !== '') {
        const live = catalog.inventories.find(
            (item) => item.id === position.inventory_id,
        );
        return catalogLabel(frozen, live?.is_active ?? true);
    }

    const inventory = catalog.inventories.find(
        (item) => item.id === position.inventory_id,
    );

    return catalogLabel(
        inventory?.name ?? 'Sender',
        inventory?.is_active ?? true,
    );
}

/** CALC-DISCOUNT-01: Inventar + Werbemittel eindeutig (auch bei gleichem Inventar). */
function positionMediumName(
    position: {
        advertising_medium_id: number | null;
        advertising_medium_name?: string | null;
    },
    catalog: Catalog,
): string {
    const frozen = (position.advertising_medium_name ?? '').trim();
    if (frozen !== '') {
        return frozen;
    }

    if (position.advertising_medium_id === null) {
        return 'Kein Werbemittel gewählt';
    }

    const medium = catalog.media.find(
        (item) => item.id === position.advertising_medium_id,
    );

    return medium?.name ?? 'Werbemittel';
}

function positionElementLabel(
    position: {
        inventory_id: number | null;
        inventory_name?: string | null;
        advertising_medium_id: number | null;
        advertising_medium_name?: string | null;
    },
    catalog: Catalog,
): string {
    return `${positionInventoryName(position, catalog)} · ${positionMediumName(position, catalog)}`;
}

function positionDiscountsEditorDisabled(
    position: PositionDraft,
    catalog: Catalog,
    productionLinesDiscountable: boolean,
): boolean {
    if (
        position.inventory_id === null ||
        position.advertising_medium_id === null
    ) {
        return true;
    }

    const rule = ruleFor(
        catalog,
        position.inventory_id,
        position.advertising_medium_id,
    );
    const fixedSettlement = isFixedPriceSettlement(
        position.pricing_settlement_mode,
    );

    if (isSocialMedia(position) || fixedSettlement) {
        return true;
    }

    if (isFreePosition(position)) {
        return (
            rule?.is_discountable === false ||
            catalog.media.find(
                (item) => item.id === position.advertising_medium_id,
            )?.is_discountable === false
        );
    }

    return rule?.is_discountable === false && !productionLinesDiscountable;
}

function methodOptionsForMedium(
    catalog: Catalog,
    mediumId: number,
): CalculationMethodOptions | null {
    return (
        catalog.media.find((item) => item.id === mediumId)
            ?.calculation_method_options ?? null
    );
}

/** BL-P4-03g: in Vorlagen Average und Calendar (laut Backend-Vertrag). */
function methodOptionsForTemplate(
    options: CalculationMethodOptions | null,
    templateMode: boolean,
    allowedSpotMethods: string[] = ['average', 'calendar'],
): CalculationMethodOptions | null {
    if (!templateMode || options === null) {
        return options;
    }

    const allowed = new Set(allowedSpotMethods);
    const methods = (options.methods ?? []).filter((method) =>
        allowed.has(method.key),
    );
    const defaultKey = allowed.has('average')
        ? 'average'
        : (methods[0]?.key ?? 'average');

    return {
        ...options,
        default_calculation_method_key: defaultKey,
        methods: methods.map((method) => ({
            ...method,
            is_default: method.key === defaultKey,
        })),
    };
}

/** PO-CALC-DISPO-UX-1: frisches manuelles Werbeelement ohne Inventar-Default. */
function emptyManualPosition(catalog: Catalog): PositionDraft {
    return createEmptyManualPositionDraft(catalog) as PositionDraft;
}

function manualPositionForInventory(
    catalog: Catalog,
    inventoryId: number,
    oaTkpWizardCapability = false,
): PositionDraft | null {
    const seed = createManualPositionDraftForInventory(
        catalog,
        inventoryId,
        oaTkpWizardCapability,
    );
    return seed ? (seed as PositionDraft) : null;
}

function nextManualPosition(
    previous: PositionDraft | null | undefined,
    catalog: Catalog,
    oaTkpWizardCapability = false,
): PositionDraft {
    return createNextManualPositionDraft(
        previous,
        catalog,
        oaTkpWizardCapability,
    ) as PositionDraft;
}

function draftDiscounts(
    discounts?: Array<{
        type: string;
        custom_label: string | null;
        percent: string;
    }>,
    fallbackPercent?: string,
): DiscountDraft[] {
    if (discounts?.length) {
        return discounts.map((discount) => ({
            type: discount.type,
            custom_label: discount.custom_label ?? '',
            percent: discount.percent,
        }));
    }

    if (fallbackPercent && Number(fallbackPercent) > 0) {
        return [
            {
                type: 'other',
                custom_label: 'Positionsrabatt',
                percent: fallbackPercent,
            },
        ];
    }

    return [];
}

function draftTimeRanges(
    position: SavedCalculation['positions'][number],
): TimeRangeDraft[] {
    if (position.time_ranges?.length) {
        return position.time_ranges.map((range) => ({
            start_hour: range.start_hour,
            end_hour_exclusive: range.end_hour_exclusive,
            day_group: range.day_group,
            spot_count: range.spot_count,
            swf_schedule_id: range.swf_schedule_id ?? null,
            swf_schedule_name: range.swf_schedule_name ?? null,
        }));
    }

    if (
        position.plan_rows.length === 1 &&
        !position.needs_spot_redistribution
    ) {
        return [
            {
                start_hour: position.plan_rows[0].hour,
                end_hour_exclusive: position.plan_rows[0].hour + 1,
                day_group: position.plan_rows[0].day_group,
                spot_count: position.total_spot_count,
            },
        ];
    }

    if (position.plan_rows.length > 0) {
        return position.plan_rows.map((row) => ({
            start_hour: row.hour,
            end_hour_exclusive: row.hour + 1,
            day_group: row.day_group,
            spot_count: '' as const,
        }));
    }

    return [emptyTimeRange()];
}

function conflictMessage(
    data: string | Record<string, unknown>,
): string | null {
    let payload: unknown = data;

    if (typeof payload === 'string') {
        try {
            payload = JSON.parse(payload);
        } catch {
            return null;
        }
    }

    const message = (payload as { message?: unknown } | null)?.message;

    return typeof message === 'string' && message !== '' ? message : null;
}

export default function CalculationWizard({
    catalog,
    component_profiles,
    dayGroups,
    swfSchedules = [],
    discountTypes,
    fieldSchema,
    calculation,
    savedSummary,
    savedDisplayTotals,
    latestBudgetProposal,
    appliedBudgetProposal: _appliedBudgetProposal,
    canEdit,
    canProposeAsStandardOffer = false,
    canCreateDispoOrder = false,
    dispoOrderRevision = null,
    linkedDispoOrders = null,
    standardOffer = null,
    oa_tkp_wizard_capability = false,
    oa_tkp_preview_surface_allowed = false,
    oa_tkp_http_mutation_allowed = false,
}: {
    catalog: Catalog;
    component_profiles: ComponentProfilesProp;
    dayGroups: DayGroupOption[];
    /** SWF-SCHEDULE-01: wählbare feste Zeitschienen (Vorlage für Average-Preiszeiträume). */
    swfSchedules?: SwfScheduleOption[];
    discountTypes: DiscountTypeOption[];
    fieldSchema: FieldSchema;
    calculation: SavedCalculation | null;
    savedSummary: SavedSummary | null;
    savedDisplayTotals: Totals | null;
    latestBudgetProposal: LatestBudgetProposal | null;
    appliedBudgetProposal: AppliedBudgetProposal | null;
    canEdit: boolean;
    canProposeAsStandardOffer?: boolean;
    canCreateDispoOrder?: boolean;
    dispoOrderRevision?: DispoOrderRevisionContext | null;
    linkedDispoOrders?: LinkedDispoOrdersProp | null;
    oa_tkp_wizard_capability?: boolean;
    /** Preview-/Metadata-Signal; true bei Soft-Open oder released Pair. */
    oa_tkp_preview_surface_allowed?: boolean;
    /** Registry-Release-Signal für OA-TKP HTTP Store/Update + UI-Save (nicht Capability). */
    oa_tkp_http_mutation_allowed?: boolean;
    standardOffer?: {
        mode: 'create' | 'edit';
        offer_id: number | null;
        version_id: number | null;
        number: string | null;
        title: string;
        lock_version: number;
        status: string;
        status_label: string;
        allowed_spot_methods: string[];
        scope_note: string;
        proposal_review?: {
            field_keys_requiring_review: string[];
            review_required: boolean;
            acknowledged_at: string | null;
        } | null;
    } | null;
}) {
    const flash = usePage().props.flash;
    const isStandardOffer = standardOffer !== null;
    /** Soft-Open nur Kalkulationswizard – nie Standard Offers. */
    const oaTkpCapabilityEnabled =
        oa_tkp_wizard_capability === true && !isStandardOffer;
    /** Aktive OA-Picker/Metadata: Preview-Surface, nicht Soft-Open-Capability. */
    const oaTkpPreviewSurfaceAllowed = oaTkpActivePickersAllowed(
        oa_tkp_preview_surface_allowed === true,
        isStandardOffer,
    );
    const [templateTitle, setTemplateTitle] = useState(
        standardOffer?.title ?? 'Standardangebot',
    );
    const initialBudgetApplied =
        calculation?.budget_proposal_status === 'applied' ||
        calculation?.budget_proposal_status === 'manual';
    const [step, setStep] = useState(() => {
        if (isStandardOffer) {
            return 0;
        }
        if (calculation?.planning_mode === 'budget') {
            if (
                initialBudgetApplied &&
                (calculation.positions?.length ?? 0) > 0
            ) {
                return 1;
            }

            if (
                latestBudgetProposal &&
                (calculation.positions?.length ?? 0) === 0
            ) {
                return 3;
            }
        }

        return 0;
    });
    const [planningMode, setPlanningMode] = useState(
        isStandardOffer ? 'manual' : (calculation?.planning_mode ?? 'manual'),
    );
    const [customerPicker, setCustomerPicker] = useState<CrmAccountPickerValue>(
        () =>
            isStandardOffer
                ? { mode: 'empty' }
                : crmPickerFromCalculation({
                      accountId: calculation?.customer_account_id,
                      name: calculation?.customer_name,
                      meridianNumber: calculation?.customer_meridian_number,
                  }),
    );
    const customerName =
        customerPicker.mode === 'account' ||
        customerPicker.mode === 'freitext' ||
        customerPicker.mode === 'legacy_freitext'
            ? customerPicker.name
            : '';
    const [campaign, setCampaign] = useState(calculation?.campaign ?? '');
    const [productTitle, setProductTitle] = useState(
        calculation?.product_title ?? '',
    );
    // PO-PR5: manuelle Kopf-Zeitraum-UI entfernt. CALC-01: abgeleiteter Gesamtzeitraum.
    const campaignPeriodStart =
        calculation?.dynamic_field_values?.campaign_period?.start ?? '';
    const campaignPeriodEnd =
        calculation?.dynamic_field_values?.campaign_period?.end ?? '';
    const customHeaderFields = useMemo(
        () => customHeaderTextFieldsFromSchema(fieldSchema.fields),
        [fieldSchema.fields],
    );
    const customHeaderChoiceFields = useMemo(
        () => customHeaderChoiceFieldsFromSchema(fieldSchema.fields),
        [fieldSchema.fields],
    );
    const [schemaRetryToken, setSchemaRetryToken] = useState(0);
    const existingGen3 =
        calculation !== null && (fieldSchema.format_version ?? 0) >= 3;
    const [customHeaderValues, setCustomHeaderValues] = useState<
        Record<string, string>
    >(() => {
        const initial: Record<string, string> = {};
        const stored = calculation?.dynamic_field_values ?? {};
        for (const field of customHeaderTextFieldsFromSchema(
            fieldSchema.fields,
        )) {
            const raw = stored[field.key];
            initial[field.key] =
                typeof raw === 'string' || typeof raw === 'number'
                    ? String(raw)
                    : '';
        }
        return initial;
    });
    const [customHeaderChoiceValues, setCustomHeaderChoiceValues] = useState<
        Record<string, ChoiceValue>
    >(() =>
        initChoiceValuesMap(
            customHeaderChoiceFieldsFromSchema(fieldSchema.fields),
            calculation?.dynamic_field_values ?? {},
        ),
    );
    const [customHeaderChoiceTouched, setCustomHeaderChoiceTouched] = useState<
        Record<string, true>
    >({});
    const [customHeaderChoiceMeta, setCustomHeaderChoiceMeta] = useState(() => {
        const entries = initChoiceEntriesMap(
            customHeaderChoiceFieldsFromSchema(fieldSchema.fields),
            calculation?.dynamic_field_values ?? {},
        );
        const meta: Record<
            string,
            Pick<ChoiceFieldEntry, 'initPayloadSafe' | 'issue'>
        > = {};
        for (const [key, entry] of Object.entries(entries)) {
            meta[key] = {
                initPayloadSafe: entry.initPayloadSafe,
                issue: entry.issue,
            };
        }

        return meta;
    });
    const headerValuesForRules = useMemo(() => {
        const values: Record<string, unknown> = {
            campaign_period:
                campaignPeriodStart || campaignPeriodEnd
                    ? {
                          start: campaignPeriodStart || null,
                          end: campaignPeriodEnd || null,
                      }
                    : null,
        };
        for (const [key, value] of Object.entries(customHeaderValues)) {
            values[key] = value.trim() === '' ? null : value;
        }
        for (const [key, value] of Object.entries(customHeaderChoiceValues)) {
            values[key] = value;
        }

        return values;
    }, [
        campaignPeriodStart,
        campaignPeriodEnd,
        customHeaderValues,
        customHeaderChoiceValues,
    ]);
    const headerRuntime = useMemo(
        () =>
            evaluateSnapshotFieldRuntime({
                fields: fieldSchema.fields.filter(
                    (field) =>
                        field.scope === 'header' || field.scope === undefined,
                ),
                // Vollständiger Def-Katalog: Header-Pass inkl. Positionsregeln (DF-1-Seed).
                definitionFields: fieldSchema.fields,
                rules: fieldSchema.rules as SnapshotFieldRule[],
                scope: 'header',
                headerValues: headerValuesForRules,
                serverIntegrityError: fieldSchema.rules_integrity_error ?? null,
            }),
        [
            fieldSchema.fields,
            fieldSchema.rules,
            fieldSchema.rules_integrity_error,
            headerValuesForRules,
        ],
    );
    const visibleHeaderTextFields = useMemo(
        () =>
            applyEffectiveRequired(
                filterByEffectiveVisible(customHeaderFields, headerRuntime),
                headerRuntime,
            ),
        [customHeaderFields, headerRuntime],
    );
    const visibleHeaderChoiceFields = useMemo(
        () =>
            applyEffectiveRequired(
                filterByEffectiveVisible(
                    customHeaderChoiceFields,
                    headerRuntime,
                ),
                headerRuntime,
            ),
        [customHeaderChoiceFields, headerRuntime],
    );
    const [orderDiscounts, setOrderDiscounts] = useState<DiscountDraft[]>(() =>
        draftDiscounts(
            calculation?.order_discounts,
            calculation?.order_discount_percent,
        ),
    );
    const [aeEnabled, setAeEnabled] = useState(
        calculation?.ae_enabled ?? false,
    );
    const [targetBudget, setTargetBudget] = useState(
        calculation?.target_budget_nn ?? '',
    );
    const spotClassicMedium = catalog.media.find((item) =>
        isSelectableForNewWizardPositions(item),
    );
    const defaultSpotLength =
        catalog.rules.find(
            (rule) =>
                rule.is_active &&
                rule.advertising_medium_id === spotClassicMedium?.id,
        )?.default_length_seconds ??
        spotClassicMedium?.default_length_seconds ??
        30;
    const [budgetElements, setBudgetElements] = useState<BudgetElementDraft[]>(
        () =>
            initBudgetElementsFromSources(
                latestBudgetProposal,
                defaultSpotLength,
            ),
    );
    const [budgetPriceYear, setBudgetPriceYear] = useState<number>(() => {
        const fromProposal = latestBudgetProposal?.payload?.price_year;
        if (typeof fromProposal === 'number') {
            return fromProposal;
        }
        return catalog.current_price_year ?? defaultPriceYear(catalog, 0);
    });
    const [budgetPositionDiscounts, setBudgetPositionDiscounts] =
        useState<BudgetPositionDiscountsByClientId>(() =>
            initBudgetPositionDiscountsByClientId(
                latestBudgetProposal,
                initBudgetElementsFromSources(
                    latestBudgetProposal,
                    defaultSpotLength,
                ),
                calculation,
            ),
        );
    const [budgetProposalManual, setBudgetProposalManual] = useState(
        calculation?.budget_proposal_status === 'manual',
    );
    const [budgetAppliedLocally, setBudgetAppliedLocally] = useState(false);
    const [inputsRevision, setInputsRevision] = useState(0);
    const [proposalAtRevision, setProposalAtRevision] = useState<number | null>(
        latestBudgetProposal ? 0 : null,
    );
    const [proposalLoading, setProposalLoading] = useState(false);
    const [proposalError, setProposalError] = useState<string | null>(null);
    const [settlementValidationTouched, setSettlementValidationTouched] =
        useState<Record<number, true>>({});
    const componentStashRef = useRef(new Map<string, ComponentStashEntry>());
    const [positions, setPositions] = useState<PositionDraft[]>(() => {
        if (calculation?.positions?.length) {
            return calculation.positions.map((position) => {
                const methodState = initMethodStateForExistingPosition(
                    methodOptionsForMedium(
                        catalog,
                        position.advertising_medium_id,
                    ),
                    position.calculation_method_key ??
                        position.spot_method ??
                        null,
                    position.calculation_method_name ?? null,
                );
                const pinnedYear =
                    isFreePosition({
                        calculation_method_key:
                            position.calculation_method_key ??
                            position.spot_method ??
                            null,
                    }) &&
                    (position.price_year === null ||
                        position.price_year === undefined)
                        ? 0
                        : (position.price_year ??
                          defaultPriceYear(catalog, position.inventory_id));

                return {
                    id: position.id,
                    client_key: position.client_key ?? newClientKey(),
                    inventory_id: position.inventory_id,
                    inventory_name: position.inventory_name ?? null,
                    inventory_code: position.inventory_code ?? null,
                    advertising_medium_id: position.advertising_medium_id,
                    schema_fingerprint: position.schema_fingerprint ?? null,
                    field_schema: position.field_schema ?? null,
                    ...methodState,
                    length_seconds: position.length_seconds,
                    components: (position.components ?? []).map(
                        (component, sort) => ({
                            role: component.role as SpotComponentDraft['role'],
                            label: component.label,
                            length_seconds: component.length_seconds,
                            sort: component.sort ?? sort,
                        }),
                    ),
                    component_calculation_strategy:
                        (position.component_calculation_strategy as ComponentCalculationStrategy | null) ??
                        null,
                    total_spot_count: position.total_spot_count,
                    needs_spot_redistribution:
                        position.needs_spot_redistribution,
                    price_year: pinnedYear,
                    original_price_year: position.price_year ?? pinnedYear,
                    saved_inventory_id: position.inventory_id,
                    saved_advertising_medium_id: position.advertising_medium_id,
                    saved_price_year: position.price_year ?? pinnedYear,
                    original_price_list_id:
                        position.expected_price_list_id ?? null,
                    original_price_list_version:
                        position.price_list_version ?? null,
                    original_price_list_status:
                        position.price_list_status ?? null,
                    expected_price_list_id:
                        position.expected_price_list_id ??
                        expectedPriceListIdForYear(
                            catalog,
                            position.inventory_id,
                            pinnedYear,
                        ),
                    expected_spot_length_index_schedule_id:
                        position.expected_spot_length_index_schedule_id ??
                        position.spot_length_index_schedule_id ??
                        null,
                    spot_length_index_year:
                        position.spot_length_index_year ?? null,
                    spot_length_index_scope:
                        position.spot_length_index_scope ?? null,
                    spot_length_index_version:
                        position.spot_length_index_version ?? null,
                    price_list_version: position.price_list_version ?? null,
                    price_list_status: position.price_list_status ?? null,
                    position_discount_percent: String(
                        position.position_discount_percent,
                    ),
                    ae_percent: String(position.ae_percent),
                    plan_rows: position.plan_rows.map((row) => ({
                        hour: row.hour,
                        day_group: row.day_group,
                        second_price: row.second_price,
                    })),
                    time_ranges: isCalendarCalculationMethod(
                        methodState.calculation_method_key,
                    )
                        ? []
                        : draftTimeRanges(position),
                    planner_entries: draftPlannerEntries(
                        position,
                        methodState.calculation_method_key,
                    ),
                    position_discounts: draftDiscounts(
                        position.position_discounts,
                        position.position_discount_percent,
                    ),
                    period_open:
                        position.dynamic_field_values?.period_open ?? true,
                    period_unknown_exception:
                        position.period_unknown_exception === true,
                    period_unknown_reason: position.period_unknown_reason ?? '',
                    flight_period_start:
                        position.dynamic_field_values?.position_flight_period
                            ?.start ?? '',
                    flight_period_end:
                        position.dynamic_field_values?.position_flight_period
                            ?.end ?? '',
                    custom_fields: Object.fromEntries(
                        customPositionTextFieldsFromSchema(
                            schemaFieldsForPosition(
                                { field_schema: position.field_schema ?? null },
                                fieldSchema,
                                (fieldSchema.format_version ?? 0) >= 3,
                            ),
                        ).map((field) => {
                            const raw =
                                position.dynamic_field_values?.[field.key];
                            return [
                                field.key,
                                typeof raw === 'string' ||
                                typeof raw === 'number'
                                    ? String(raw)
                                    : '',
                            ];
                        }),
                    ),
                    custom_choice_fields: initChoiceValuesMap(
                        customPositionChoiceFieldsFromSchema(
                            schemaFieldsForPosition(
                                { field_schema: position.field_schema ?? null },
                                fieldSchema,
                                (fieldSchema.format_version ?? 0) >= 3,
                            ),
                        ),
                        position.dynamic_field_values ?? {},
                    ),
                    custom_choice_touched: {},
                    custom_choice_meta: (() => {
                        const entries = initChoiceEntriesMap(
                            customPositionChoiceFieldsFromSchema(
                                schemaFieldsForPosition(
                                    {
                                        field_schema:
                                            position.field_schema ?? null,
                                    },
                                    fieldSchema,
                                    (fieldSchema.format_version ?? 0) >= 3,
                                ),
                            ),
                            position.dynamic_field_values ?? {},
                        );
                        const meta: Record<
                            string,
                            Pick<ChoiceFieldEntry, 'initPayloadSafe' | 'issue'>
                        > = {};
                        for (const [key, entry] of Object.entries(entries)) {
                            meta[key] = {
                                initPayloadSafe: entry.initPayloadSafe,
                                issue: entry.issue,
                            };
                        }

                        return meta;
                    })(),
                    ...pricingSettlementDraftFromSaved(position),
                    ...(isTkpPosition({
                        calculation_method_key:
                            methodState.calculation_method_key,
                    })
                        ? hydrateOaTkpFromSaved(position)
                        : emptyOaTkpDraftFieldsWithoutSettlement(pinnedYear)),
                    ...(isFreePosition({
                        calculation_method_key:
                            methodState.calculation_method_key,
                    })
                        ? hydrateFreePositionFromSaved(position)
                        : emptyFreePositionDraftFields()),
                    ...(isSocialMedia({
                        calculation_method_key:
                            methodState.calculation_method_key,
                    })
                        ? hydrateSocialMediaFromSaved(position)
                        : {
                              ...emptySocialMediaCoreFields(),
                              production_lines: productionLinesFromSaved(
                                  position.production_lines,
                              ),
                          }),
                };
            });
        }

        if (calculation?.planning_mode === 'budget') {
            return [];
        }

        const hasCatalogForManual =
            catalog.inventories.some((item) => item.is_active) &&
            catalog.media.some((item) =>
                isSelectableForCalculationWizardPosition(
                    item,
                    oaTkpCapabilityEnabled,
                ),
            );

        return hasCatalogForManual
            ? [
                  withForcedProfileComponentsIfNeeded(
                      emptyManualPosition(catalog),
                      catalog,
                      component_profiles,
                  ),
              ]
            : [];
    });

    useEffect(() => {
        const reloadCatalog = () => {
            // reload setzt preserveState bereits. Nur der Katalog wird ersetzt.
            router.reload({ only: ['catalog'] });
        };
        window.addEventListener('dispo:reload-catalog', reloadCatalog);

        return () =>
            window.removeEventListener('dispo:reload-catalog', reloadCatalog);
    }, []);

    useEffect(() => {
        setPositions((current) => {
            let changed = false;
            const next = current.map((position) => {
                const patched = withForcedProfileComponentsIfNeeded(
                    position,
                    catalog,
                    component_profiles,
                );
                if (patched !== position) {
                    changed = true;
                }

                return patched;
            });

            return changed ? next : current;
        });
    }, [catalog, component_profiles]);

    // DF-3.3a2β / C2: Positions-Fingerprints und -Schemas nachladen.
    // Generation pro client_key verhindert Out-of-order-Überschreiben.
    const schemaFetchPendingRef = useRef<
        Map<string, PositionSchemaFetchTarget>
    >(new Map());
    const schemaRecoveryAttemptsRef = useRef(0);
    const schemaRecoveryScopeRef = useRef('');
    const schemaWizardMountedRef = useRef(true);
    const [schemaLoadingClientKeys, setSchemaLoadingClientKeys] = useState<
        Record<string, true>
    >({});
    const [schemaLoadError, setSchemaLoadError] = useState<string | null>(null);
    const positionsNeedingSchemaKey = useMemo(
        () =>
            positions
                .filter(positionNeedsFieldSchema)
                .map(
                    (position) =>
                        `${position.client_key}:${position.advertising_medium_id}`,
                )
                .sort()
                .join('|'),
        [positions],
    );

    // Echter Component-Unmount: Pending invalidieren. Effect-Restarts rühren
    // diese Map nicht an (Generation-Guard reicht dort).
    useEffect(() => {
        schemaWizardMountedRef.current = true;

        return () => {
            schemaWizardMountedRef.current = false;
            endSchemaFetchSession(schemaFetchPendingRef.current);
        };
    }, []);

    useEffect(() => {
        const missing = positions.filter(positionNeedsFieldSchema);

        if (missing.length === 0) {
            schemaRecoveryAttemptsRef.current = 0;
            schemaRecoveryScopeRef.current = '';
            return;
        }

        void (async () => {
            const updates = new Map<
                string,
                {
                    fingerprint: string;
                    fieldSchema: FieldSchema;
                    target: PositionSchemaFetchTarget;
                }
            >();
            let loadError: string | null = null;
            let abortedByUnmount = false;

            for (const position of missing) {
                if (position.advertising_medium_id === null) {
                    continue;
                }
                if (!schemaWizardMountedRef.current) {
                    abortedByUnmount = true;
                    break;
                }

                const target = beginPositionSchemaFetch(
                    schemaFetchPendingRef.current,
                    position.client_key,
                    position.advertising_medium_id,
                );
                setSchemaLoadingClientKeys((current) => ({
                    ...current,
                    [position.client_key]: true,
                }));
                setSchemaLoadError(null);

                try {
                    const response = await jsonPost<{
                        fieldSchema?: FieldSchema;
                    }>(
                        isStandardOffer
                            ? '/standardangebote/feldschema'
                            : '/kalkulationen/feldschema',
                        {
                            advertising_medium_id:
                                position.advertising_medium_id,
                            ...(!isStandardOffer && calculation?.id
                                ? { calculation_id: calculation.id }
                                : {}),
                        },
                    );
                    // Primärpfad: gültige 200 trotz Effect-Restart anwenden
                    // (Generation-Guard). Nach Unmount: stale via Session-Ende.
                    const completion = completePositionSchemaFetch(
                        schemaFetchPendingRef.current,
                        target,
                        { ok: true, fieldSchema: response.fieldSchema },
                    );
                    if (completion.action === 'apply') {
                        updates.set(position.client_key, {
                            fingerprint: completion.fingerprint,
                            fieldSchema: completion.fieldSchema as FieldSchema,
                            target,
                        });
                    } else if (completion.action === 'error') {
                        loadError = completion.message;
                    }
                } catch {
                    const completion = completePositionSchemaFetch(
                        schemaFetchPendingRef.current,
                        target,
                        { ok: false },
                    );
                    if (completion.action === 'error') {
                        loadError = completion.message;
                    }
                } finally {
                    if (schemaWizardMountedRef.current) {
                        setSchemaLoadingClientKeys((current) => {
                            if (
                                !shouldClearLoadingAfterSchemaFetch(
                                    schemaFetchPendingRef.current,
                                    target,
                                )
                            ) {
                                return current;
                            }
                            const next = { ...current };
                            delete next[position.client_key];

                            return next;
                        });
                    } else {
                        abortedByUnmount = true;
                    }
                }

                if (abortedByUnmount) {
                    break;
                }
            }

            if (abortedByUnmount || !schemaWizardMountedRef.current) {
                return;
            }

            // Apply auch nach Effect-Restart: Generation-Guard in complete*/shouldApply.
            if (updates.size === 0) {
                if (loadError) {
                    setSchemaLoadError(loadError);
                }
                return;
            }

            setSchemaLoadError(null);
            setPositions((current) =>
                current.map((position) => {
                    const next = updates.get(position.client_key);
                    if (!next) {
                        return position;
                    }
                    const pending = schemaFetchPendingRef.current.get(
                        position.client_key,
                    );
                    if (
                        !shouldApplyPositionSchemaResponse(
                            pending,
                            next.target,
                        ) ||
                        position.advertising_medium_id !==
                            next.target.advertisingMediumId
                    ) {
                        return position;
                    }

                    const nextCustomKeys = customPositionTextFieldsFromSchema(
                        next.fieldSchema.fields,
                    );
                    const custom_fields = Object.fromEntries(
                        nextCustomKeys.map((field) => [
                            field.key,
                            position.custom_fields[field.key] ?? '',
                        ]),
                    );
                    const nextChoiceFields =
                        customPositionChoiceFieldsFromSchema(
                            next.fieldSchema.fields,
                        );
                    const nextEntries = initChoiceEntriesMap(
                        nextChoiceFields,
                        {},
                    );
                    const custom_choice_fields: Record<string, ChoiceValue> =
                        {};
                    const custom_choice_meta: Record<
                        string,
                        Pick<ChoiceFieldEntry, 'initPayloadSafe' | 'issue'>
                    > = {};
                    for (const field of nextChoiceFields) {
                        if (
                            Object.prototype.hasOwnProperty.call(
                                position.custom_choice_fields,
                                field.key,
                            )
                        ) {
                            custom_choice_fields[field.key] =
                                position.custom_choice_fields[field.key];
                            custom_choice_meta[field.key] = position
                                .custom_choice_meta[field.key] ?? {
                                initPayloadSafe: true,
                                issue: null,
                            };
                        } else {
                            custom_choice_fields[field.key] =
                                nextEntries[field.key]?.value ??
                                (field.field_type === 'multi_select'
                                    ? []
                                    : null);
                            custom_choice_meta[field.key] = {
                                initPayloadSafe:
                                    nextEntries[field.key]?.initPayloadSafe ??
                                    true,
                                issue: nextEntries[field.key]?.issue ?? null,
                            };
                        }
                    }

                    return {
                        ...position,
                        schema_fingerprint: next.fingerprint,
                        field_schema: next.fieldSchema,
                        custom_fields,
                        custom_choice_fields,
                        custom_choice_touched: position.custom_choice_touched,
                        custom_choice_meta,
                    };
                }),
            );
        })();

        // Kein Effect-Cleanup, der Pending löscht: Restarts brauchen Generation-Guard.
        return undefined;
        // positionsNeedingSchemaKey + schemaRetryToken steuern den Reload;
        // positions wird bewusst nur gelesen, um Restart-Schleifen zu vermeiden.
        // eslint-disable-next-line react-hooks/exhaustive-deps -- siehe Kommentar
    }, [
        calculation?.id,
        positionsNeedingSchemaKey,
        schemaRetryToken,
        isStandardOffer,
    ]);

    const [proposal, setProposal] = useState<Proposal | null>(
        initialBudgetApplied ? null : (latestBudgetProposal?.payload ?? null),
    );
    const [busy, setBusy] = useState(false);
    const [saveError, setSaveError] = useState<string | null>(null);
    const [saveFieldErrors, setSaveFieldErrors] = useState<
        Record<string, string[]>
    >({});

    const [budgetReenterSetup, setBudgetReenterSetup] = useState(false);

    const planningViewState = {
        planningMode,
        budgetProposalStatus: calculation?.budget_proposal_status,
        budgetAppliedLocally,
        budgetProposalManual,
        positionsCount: positions.length,
        hasActiveProposal: proposal !== null,
        budgetReenterSetup,
    };
    const usesRegularPlanningEditorView =
        usesRegularPlanningEditor(planningViewState);
    const isBudgetSetup = isBudgetSetupPhase(planningViewState);

    const payload = useMemo(
        () => ({
            planning_mode: isStandardOffer ? 'manual' : planningMode,
            // PO-PR4: Agentur/RE/Briefing nicht senden (historisch preserve-on-absent;
            // neu → leere operative Felder / RE=null im Writer).
            ...(isStandardOffer
                ? {}
                : {
                      ...crmPickerToPayload('customer', customerPicker),
                  }),
            campaign: campaign || null,
            product_title: productTitle || null,
            // PO-PR5: campaign_period nicht senden (Preserve-on-absent; UI entfernt).
            dynamic_field_values: {
                ...Object.fromEntries(
                    customHeaderFields.map((field) => [
                        field.key,
                        customHeaderValues[field.key] ?? '',
                    ]),
                ),
                ...choiceValuesForPayload(
                    customHeaderChoiceFields,
                    customHeaderChoiceValues,
                    new Set(Object.keys(customHeaderChoiceTouched)),
                    customHeaderChoiceMeta,
                ).payload,
            },
            order_discount_percent: '0',
            order_discounts: payloadDiscounts(orderDiscounts),
            ae_enabled: aeEnabled,
            target_budget_nn: targetBudget === '' ? null : targetBudget,
            budget_strategy:
                planningMode === 'budget' ? 'equal_spot_count' : null,
            ...(isBudgetSetup && planningMode === 'budget'
                ? {
                      budget_elements: payloadBudgetElements(
                          budgetElements,
                      ).map((element) => ({
                          ...element,
                          position_discounts:
                              payloadBudgetElementDiscounts(
                                  budgetElements,
                                  budgetPositionDiscounts,
                              ).find(
                                  (row) => row.client_id === element.client_id,
                              )?.position_discounts ?? [],
                      })),
                  }
                : {}),
            budget_proposal_manual: budgetProposalManual,
            lock_version: isStandardOffer
                ? standardOffer.lock_version
                : calculation?.lock_version,
            calculation_id: isStandardOffer ? null : calculation?.id,
            schema_fingerprint: fieldSchema.schema_fingerprint ?? null,
            positions: isBudgetSetup
                ? []
                : positions.map((position) => {
                      // PO-CALC-DISPO-UX-1: Unvollständige Positionen (ohne Inventar/Werbemittel)
                      // werden mit null-IDs durchgereicht; save() blockiert sie clientseitig vorab.
                      if (!hasManualPositionIds(position)) {
                          return {
                              id: position.id ?? null,
                              client_key: position.client_key,
                              inventory_id: position.inventory_id,
                              advertising_medium_id:
                                  position.advertising_medium_id,
                          };
                      }

                      const hasConcreteFlight =
                          Boolean(position.flight_period_start) &&
                          Boolean(position.flight_period_end);
                      const periodUnknown =
                          position.period_unknown_exception === true;
                      // CALC-UX-01 / REV-01: Ausnahme nie automatisch. period_open bleibt
                      // intern true bei unvollständigem Draft (Rule-A), zählt aber nicht
                      // als Submit-Ausnahme – dafür braucht es period_unknown_exception.
                      const periodOpenForPayload = periodUnknown
                          ? true
                          : hasConcreteFlight
                            ? false
                            : true;
                      const dynamicFieldValues = {
                          period_open: periodOpenForPayload,
                          position_flight_period: periodUnknown
                              ? null
                              : position.flight_period_start ||
                                  position.flight_period_end
                                ? {
                                      start:
                                          position.flight_period_start || null,
                                      end: position.flight_period_end || null,
                                  }
                                : null,
                          ...Object.fromEntries(
                              customPositionTextFieldsFromSchema(
                                  schemaFieldsForPosition(
                                      position,
                                      fieldSchema,
                                      existingGen3,
                                  ),
                              ).map((field) => [
                                  field.key,
                                  position.custom_fields[field.key] ?? '',
                              ]),
                          ),
                          ...choiceValuesForPayload(
                              customPositionChoiceFieldsFromSchema(
                                  schemaFieldsForPosition(
                                      position,
                                      fieldSchema,
                                      existingGen3,
                                  ),
                              ),
                              position.custom_choice_fields,
                              new Set(
                                  Object.keys(position.custom_choice_touched),
                              ),
                              position.custom_choice_meta,
                          ).payload,
                      };

                      // WP-P2-03: Social vor Free/Spot.
                      const periodUnknownPayload = {
                          period_unknown_exception: periodUnknown,
                          period_unknown_reason: periodUnknown
                              ? position.period_unknown_reason || null
                              : null,
                      };

                      if (isSocialMedia(position)) {
                          return {
                              ...buildSocialMediaPayload({
                                  ...position,
                                  inventory_id: position.inventory_id as number,
                                  advertising_medium_id:
                                      position.advertising_medium_id as number,
                                  production_lines:
                                      position.production_lines ?? [],
                                  dynamic_field_values:
                                      dynamicFieldValues as Record<
                                          string,
                                          | string
                                          | number
                                          | boolean
                                          | null
                                          | Record<string, string | null>
                                      >,
                              }),
                              ...periodUnknownPayload,
                          };
                      }

                      // NATIVE-3: Free vor dem Spot-Builder; server-authoritativ, nur free_price.
                      if (isFreePosition(position)) {
                          return {
                              ...buildFreePositionPayload({
                                  ...position,
                                  position_discounts: payloadDiscounts(
                                      position.position_discounts,
                                  ),
                                  dynamic_field_values:
                                      dynamicFieldValues as Record<
                                          string,
                                          | string
                                          | number
                                          | boolean
                                          | null
                                          | Record<string, string | null>
                                      >,
                              }),
                              ...periodUnknownPayload,
                          };
                      }

                      if (isTkpPosition(position)) {
                          return {
                              ...buildOaTkpPositionPayload({
                                  ...position,
                                  position_discounts: payloadDiscounts(
                                      position.position_discounts,
                                  ),
                                  dynamic_field_values:
                                      dynamicFieldValues as Record<
                                          string,
                                          | string
                                          | number
                                          | boolean
                                          | null
                                          | Record<string, string | null>
                                      >,
                              }),
                              ...periodUnknownPayload,
                          };
                      }

                      const timing = positionTimingPayload(
                          position.calculation_method_key,
                          position.time_ranges,
                          position.planner_entries,
                      );
                      const methodPayload =
                          calculationMethodPayloadFields(position);

                      return {
                          id: position.id ?? null,
                          client_key: position.client_key,
                          inventory_id: position.inventory_id,
                          advertising_medium_id: position.advertising_medium_id,
                          schema_fingerprint:
                              position.schema_fingerprint ?? null,
                          ...methodPayload,
                          length_seconds:
                              position.components.length > 0
                                  ? totalComponentLength(position.components)
                                  : position.length_seconds,
                          components:
                              position.components.length > 0
                                  ? position.components
                                  : [],
                          component_calculation_strategy:
                              position.components.length > 0
                                  ? position.component_calculation_strategy
                                  : null,
                          component_profile: profileForMedium(
                              catalog,
                              position.advertising_medium_id,
                          ),
                          total_spot_count: timing.total_spot_count,
                          needs_spot_redistribution:
                              position.needs_spot_redistribution ?? false,
                          price_year: position.price_year,
                          expected_price_list_id:
                              position.expected_price_list_id,
                          expected_spot_length_index_schedule_id:
                              position.expected_spot_length_index_schedule_id ??
                              null,
                          position_discount_percent: '0',
                          ae_percent: '0',
                          time_ranges: timing.time_ranges,
                          planner_entries: timing.planner_entries,
                          position_discounts: payloadDiscounts(
                              position.position_discounts,
                          ),
                          ...settlementPayloadFields(position),
                          production_lines: productionLinesPayload(
                              position.production_lines,
                          ),
                          ...periodUnknownPayload,
                          dynamic_field_values: dynamicFieldValues,
                          plan_rows: timing.time_ranges.flatMap((range) =>
                              Array.from(
                                  {
                                      length:
                                          range.end_hour_exclusive -
                                          range.start_hour,
                                  },
                                  (_, offset) => ({
                                      hour: range.start_hour + offset,
                                      day_group: range.day_group,
                                  }),
                              ),
                          ),
                      };
                  }),
        }),
        [
            isStandardOffer,
            standardOffer?.lock_version,
            planningMode,
            customerPicker,
            campaign,
            productTitle,
            campaignPeriodStart,
            campaignPeriodEnd,
            customHeaderFields,
            customHeaderChoiceFields,
            existingGen3,
            customHeaderValues,
            customHeaderChoiceValues,
            customHeaderChoiceTouched,
            customHeaderChoiceMeta,
            fieldSchema,
            orderDiscounts,
            aeEnabled,
            targetBudget,
            budgetElements,
            budgetPositionDiscounts,
            budgetProposalManual,
            isBudgetSetup,
            usesRegularPlanningEditorView,
            calculation,
            positions,
            catalog,
        ],
    );

    const templateRequestPayload = useMemo(() => {
        if (!isStandardOffer) {
            return null;
        }

        const {
            customer_name: _c,
            agency_name: _a,
            target_budget_nn: _t,
            budget_strategy: _bs,
            budget_elements: _be,
            budget_distribution_ranges: _bdr,
            budget_proposal_manual: _bpm,
            calculation_id: _cid,
            ...rest
        } = payload as Record<string, unknown>;

        return {
            ...rest,
            title: templateTitle.trim() || 'Standardangebot',
            planning_mode: 'manual',
            positions: (
                (rest.positions as Array<Record<string, unknown>>) ?? []
            ).map((position) => {
                // BL-P4-03g: Calendar-planner_entries mitsenden; Average ohne Planner.
                // spot_method aus calculation_method_key spiegeln (Wizard sendet sonst nur den Key).
                const methodKey =
                    typeof position.calculation_method_key === 'string'
                        ? position.calculation_method_key
                        : typeof position.spot_method === 'string'
                          ? position.spot_method
                          : undefined;
                const isCalendar = methodKey === 'calendar';
                const { planner_entries: plannerEntries, ...posRest } =
                    position;

                return {
                    ...posRest,
                    ...(methodKey !== undefined
                        ? { spot_method: methodKey }
                        : {}),
                    planner_entries: isCalendar
                        ? Array.isArray(plannerEntries)
                            ? plannerEntries
                            : []
                        : [],
                };
            }),
        };
    }, [isStandardOffer, payload, templateTitle]);

    const steps = isBudgetSetup ? BUDGET_STEPS : MANUAL_STEPS;
    const budgetPreviewReady =
        planningMode === 'budget' &&
        usesRegularPlanningEditorView &&
        positions.length > 0;
    const showBudgetPlanningSidebar = isBudgetSetup;
    const showSaveButton = canEdit && !(isBudgetSetup && step === 3);

    function markBudgetInputsChanged() {
        setInputsRevision((value) => value + 1);
    }

    // UI-VALIDATION-01: ohne vollständige Position keine Vorschau (sonst technische 422-Meldung).
    const previewIncomplete =
        !isBudgetSetup && isManualPreviewIncomplete(positions);
    const previewIncompleteHint = previewIncomplete
        ? manualPreviewIncompleteHint(positions)
        : null;
    const {
        totals,
        previewLoading,
        error: rawPreviewError,
        fieldErrors: rawPreviewFieldErrors,
    } = useCalculationPreview<Totals>({
        url: isStandardOffer
            ? '/standardangebote/vorschau'
            : '/kalkulationen/vorschau',
        payload: isStandardOffer
            ? (templateRequestPayload ?? { ...payload, title: templateTitle })
            : payload,
        enabled: canEdit && (planningMode !== 'budget' || budgetPreviewReady),
        blocked:
            busy ||
            proposalLoading ||
            previewIncomplete ||
            (!isBudgetSetup &&
                (draftBlocksOaTkpPreview(
                    positions.filter(hasManualPositionIds),
                ) ||
                    draftBlocksFreePositionPreview(
                        positions.filter(hasManualPositionIds),
                    ) ||
                    draftBlocksSocialMediaPreview(
                        positions.filter(hasManualPositionIds),
                    ))),
    });
    useEffect(() => {
        if (!totals?.positions) {
            return;
        }

        setPositions((current) => {
            let changed = false;
            const next = current.map((position, index) => {
                const meta = totals.positions[index]?.length_index_meta;
                const scheduleId =
                    meta?.spot_length_index_schedule_id ??
                    totals.positions[index]
                        ?.expected_spot_length_index_schedule_id ??
                    null;
                if (
                    scheduleId ===
                    (position.expected_spot_length_index_schedule_id ?? null)
                ) {
                    return position;
                }
                if (scheduleId === null) {
                    return position;
                }

                changed = true;
                return {
                    ...position,
                    expected_spot_length_index_schedule_id: scheduleId,
                    spot_length_index_year:
                        meta?.spot_length_index_year ??
                        position.spot_length_index_year ??
                        null,
                    spot_length_index_scope:
                        meta?.spot_length_index_scope ??
                        position.spot_length_index_scope ??
                        null,
                    spot_length_index_version:
                        meta?.spot_length_index_version ??
                        position.spot_length_index_version ??
                        null,
                };
            });

            return changed ? next : current;
        });
    }, [totals]);
    const hasTkpPositions = draftHasTkpPositions(positions);
    const tkpSaveBlocked = isOaTkpSaveBlocked({
        hasTkpPositions,
        httpMutationAllowed: oa_tkp_http_mutation_allowed === true,
        isStandardOffer,
    });
    const schemaStillLoading = Object.keys(schemaLoadingClientKeys).length > 0;
    const schemaFingerprintMissing =
        !isBudgetSetup && positions.some(positionNeedsFieldSchema);
    const schemaSaveBlocked = schemaStillLoading || schemaFingerprintMissing;

    // Recovery nur als begrenztes Sicherheitsnetz – Primärfix muss ohne Retries greifen.
    // Retry-Budget gilt pro positionsNeedingSchemaKey (Position/Medium-Wechsel → Reset).
    useEffect(() => {
        const scoped = syncSchemaRecoveryScope(
            {
                scopeKey: schemaRecoveryScopeRef.current,
                attempts: schemaRecoveryAttemptsRef.current,
            },
            positionsNeedingSchemaKey,
        );
        schemaRecoveryScopeRef.current = scoped.scopeKey;
        schemaRecoveryAttemptsRef.current = scoped.attempts;

        if (!schemaFingerprintMissing) {
            schemaRecoveryAttemptsRef.current = 0;
            schemaRecoveryScopeRef.current = '';
            return;
        }
        if (schemaStillLoading) {
            return;
        }

        const handle = window.setTimeout(() => {
            if (!schemaWizardMountedRef.current) {
                return;
            }
            const plan = planSchemaFetchRecovery({
                needsSchema: true,
                isLoading: false,
                attempts: schemaRecoveryAttemptsRef.current,
                maxAttempts: SCHEMA_FETCH_RECOVERY_MAX_ATTEMPTS,
            });
            if (plan.action === 'none') {
                return;
            }
            if (plan.action === 'fail') {
                setSchemaLoadError((current) => current ?? plan.message);
                return;
            }
            schemaRecoveryAttemptsRef.current = plan.nextAttempts;
            setSchemaRetryToken((token) => token + 1);
        }, 150);

        return () => {
            window.clearTimeout(handle);
        };
    }, [
        schemaFingerprintMissing,
        schemaStillLoading,
        positionsNeedingSchemaKey,
    ]);
    const pageValidationErrors = mapValidationErrors(
        (usePage().props.errors ?? {}) as Record<string, string | string[]>,
    );
    // Veraltete Preview-Fehler nicht anzeigen, solange die Vorschau pausiert ist.
    const previewError = previewIncomplete ? null : rawPreviewError;
    const previewFieldErrors = previewIncomplete ? {} : rawPreviewFieldErrors;
    const fieldErrors = {
        ...pageValidationErrors,
        ...previewFieldErrors,
        ...saveFieldErrors,
    };
    const error =
        previewError ??
        saveError ??
        proposalError ??
        schemaLoadError ??
        firstValidationMessage(pageValidationErrors);

    function allowedMediaFor(inventoryId: number) {
        const mediumIds = new Set(
            catalog.rules
                .filter(
                    (rule) =>
                        rule.inventory_id === inventoryId && rule.is_active,
                )
                .map((rule) => rule.advertising_medium_id),
        );

        const allowTkpSoftOpen =
            oaTkpCapabilityEnabled &&
            planningMode === 'manual' &&
            !isBudgetSetup;

        return catalog.media.filter((medium) => {
            if (!mediumIds.has(medium.id)) {
                return false;
            }
            if (allowTkpSoftOpen) {
                return isSelectableForCalculationWizardPosition(
                    medium,
                    oaTkpCapabilityEnabled,
                );
            }

            return isSelectableForNewWizardPositions(medium);
        });
    }

    const unplannableInventoryIds = useMemo(() => {
        const ids = new Set<number>();
        for (const inventory of catalog.inventories) {
            if (allowedMediaFor(inventory.id).length === 0) {
                ids.add(inventory.id);
            }
        }
        return ids;
        // catalog is the reactive source; allowedMediaFor closes over it.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [catalog]);

    function selectInventoryForPosition(
        index: number,
        inventoryId: number,
    ): boolean {
        const current = positions[index];
        if (current === undefined) {
            return false;
        }
        if (current.inventory_id === inventoryId) {
            return true;
        }
        if (allowedMediaFor(inventoryId).length === 0) {
            return false;
        }

        // Erste Inventarwahl: vollständige Position neu aufbauen (kein Rebind von leerem Zustand).
        if (!hasManualInventorySelection(current)) {
            const created = manualPositionForInventory(
                catalog,
                inventoryId,
                oaTkpCapabilityEnabled,
            );
            if (!created) {
                return false;
            }
            if (usesRegularPlanningEditorView && planningMode === 'budget') {
                setBudgetProposalManual(true);
            }
            setPositions((prev) =>
                prev.map((item, itemIndex) =>
                    itemIndex === index
                        ? withForcedProfileComponentsIfNeeded(
                              {
                                  ...created,
                                  id: item.id,
                                  client_key: item.client_key,
                              },
                              catalog,
                              component_profiles,
                          )
                        : item,
                ),
            );
            return true;
        }

        updatePosition(index, { inventory_id: inventoryId });
        return true;
    }

    function resolveTargetMediumIdAfterPatch(
        item: PositionDraft,
        patch: Partial<PositionDraft>,
    ): number | null {
        if (patch.advertising_medium_id !== undefined) {
            const medium = catalog.media.find(
                (candidate) => candidate.id === patch.advertising_medium_id,
            );
            return medium?.id ?? null;
        }

        if (
            patch.inventory_id !== undefined &&
            patch.inventory_id !== null &&
            item.inventory_id !== null &&
            item.advertising_medium_id !== null
        ) {
            const rebound = rebindPositionOnInventoryChange(
                {
                    ...item,
                    inventory_id: item.inventory_id,
                    advertising_medium_id: item.advertising_medium_id,
                },
                patch.inventory_id,
                catalog,
                allowedMediaFor(patch.inventory_id),
            );
            return rebound?.advertising_medium_id ?? null;
        }

        return null;
    }

    function clearTrailerSettlementValidationForIndex(positionIndex: number) {
        setSettlementValidationTouched((current) => {
            const copy = { ...current };
            delete copy[positionIndex];
            return copy;
        });
        setSaveFieldErrors((current) => {
            const nextErrors = { ...current };
            delete nextErrors[`positions.${positionIndex}.fixed_price_nn`];
            delete nextErrors[
                `positions.${positionIndex}.pricing_settlement_mode`
            ];
            return nextErrors;
        });
        // Save-Banner (preview-error) von Festpreis-Validierung mitentfernen.
        setSaveError((current) =>
            current !== null && current.includes('Festpreis erfordert')
                ? null
                : current,
        );
    }

    function updatePosition(index: number, patch: Partial<PositionDraft>) {
        if (usesRegularPlanningEditorView && planningMode === 'budget') {
            setBudgetProposalManual(true);
        }

        // Zielmedium vor dem Positions-Updater bestimmen – Fehlerbereinigung darf
        // nicht davon abhängen, ob React den Updater synchron ausführt (Batching).
        const currentItem = positions[index];
        const targetMediumId =
            currentItem !== undefined
                ? resolveTargetMediumIdAfterPatch(currentItem, patch)
                : null;
        // OA-TKP hat eigenen Festpreis-Pfad: Spot/Trailer-Settlement-Clear nicht anwenden.
        const isOaTkp = currentItem !== undefined && isTkpPosition(currentItem);
        const isFreeCurrent =
            currentItem !== undefined && isFreePosition(currentItem);
        const clearTrailerSettlement =
            !isOaTkp &&
            !isFreeCurrent &&
            shouldClearTrailerSettlementForTargetMedium(
                catalog,
                targetMediumId,
            );

        if (clearTrailerSettlement) {
            clearTrailerSettlementValidationForIndex(index);
        } else if (
            patch.fixed_price_nn_input !== undefined &&
            String(patch.fixed_price_nn_input).trim() !== ''
        ) {
            // Settlement bleibt (Spot→SWF oder OA-Festpreis-Eingabe): N/N räumt Banner.
            clearTrailerSettlementValidationForIndex(index);
        } else if (isOaTkp && patch.pricing_settlement_mode !== undefined) {
            clearTrailerSettlementValidationForIndex(index);
        }

        setPositions((current) =>
            current.map((item, itemIndex) => {
                if (itemIndex !== index) {
                    return item;
                }

                let next = { ...item, ...patch };

                if (
                    patch.inventory_id !== undefined ||
                    patch.advertising_medium_id !== undefined
                ) {
                    // Mediumwechsel: Fingerprint und Schema müssen neu geladen werden.
                    next = {
                        ...next,
                        schema_fingerprint: null,
                        field_schema: null,
                        expected_spot_length_index_schedule_id: null,
                    };
                }

                if (
                    patch.inventory_id !== undefined &&
                    patch.inventory_id !== null &&
                    item.inventory_id !== null &&
                    item.advertising_medium_id !== null
                ) {
                    const rebound = rebindPositionOnInventoryChange(
                        {
                            ...item,
                            inventory_id: item.inventory_id,
                            advertising_medium_id: item.advertising_medium_id,
                        },
                        patch.inventory_id,
                        catalog,
                        allowedMediaFor(patch.inventory_id),
                    );

                    if (!rebound) {
                        return item;
                    }

                    const {
                        plan_rows: _ignoredPlanRows,
                        position_discounts: _ignoredDiscounts,
                        ...reboundFields
                    } = rebound;

                    next = {
                        ...next,
                        ...reboundFields,
                        plan_rows: [],
                        position_discounts: [],
                        field_schema: null,
                    };

                    const nextMediumId = next.advertising_medium_id;
                    const nextInventoryId = next.inventory_id;

                    if (nextMediumId === null || nextInventoryId === null) {
                        return item;
                    }

                    const itemWithIds = {
                        ...item,
                        inventory_id: item.inventory_id,
                        advertising_medium_id: item.advertising_medium_id,
                    };

                    // BL-P4-03k / BL-P5-01a: Inventarwechsel kann Medium ändern
                    // (Tandem↔Tridem, Spot→Trailer). Komponenten/Länge neu binden;
                    // Methode/Timing behalten, wenn auf dem neuen Medium noch wählbar.
                    if (
                        nextMediumId !== item.advertising_medium_id ||
                        isSwfLengthMedium(catalog, nextMediumId)
                    ) {
                        const componentState =
                            resolveComponentsAfterMediumChange(
                                itemWithIds,
                                nextMediumId,
                                catalog,
                                component_profiles,
                                componentStashRef.current,
                                nextInventoryId,
                            );
                        next = {
                            ...next,
                            length_seconds: componentState.length_seconds,
                            components: componentState.components,
                            component_calculation_strategy:
                                componentState.strategy,
                        };

                        if (
                            !mediumSupportsFixedPriceSettlement(
                                catalog,
                                nextMediumId,
                            )
                        ) {
                            next = {
                                ...next,
                                ...trailerSettlementReset(),
                            };
                        }

                        if (
                            next.advertising_medium_id !==
                            item.advertising_medium_id
                        ) {
                            const nextMedium = catalog.media.find(
                                (candidate) =>
                                    candidate.id === next.advertising_medium_id,
                            );
                            const previousMethodStillLive = findMethodOption(
                                nextMedium?.calculation_method_options,
                                item.calculation_method_key,
                            );
                            if (previousMethodStillLive) {
                                next = {
                                    ...next,
                                    calculation_method_key:
                                        previousMethodStillLive.key,
                                    calculation_method_name:
                                        previousMethodStillLive.name,
                                    historical_calculation_method_key: null,
                                    historical_calculation_method_name: null,
                                    planner_entries: item.planner_entries,
                                    time_ranges: item.time_ranges,
                                    total_spot_count:
                                        isCalendarCalculationMethod(
                                            previousMethodStillLive.key,
                                        )
                                            ? totalPlannerSpotCount(
                                                  item.planner_entries,
                                              )
                                            : totalSpotCount(item.time_ranges),
                                };
                            }
                        }
                    }

                    // NATIVE-3 / WP-P2-03: Mediumwechsel – Free/Social-Reste räumen.
                    if (
                        next.advertising_medium_id !==
                        item.advertising_medium_id
                    ) {
                        next = {
                            ...next,
                            ...(isFreePosition(item) && !isFreePosition(next)
                                ? initialTimingFieldsForMethod(
                                      next.calculation_method_key,
                                  )
                                : {}),
                            ...(isSocialMedia(item) && !isSocialMedia(next)
                                ? initialTimingFieldsForMethod(
                                      next.calculation_method_key,
                                  )
                                : {}),
                            ...freePositionDraftPatchAfterResolvedMethod(
                                item,
                                next.calculation_method_key,
                                item.price_year,
                            ),
                            ...socialMediaDraftPatchAfterResolvedMethod(
                                item,
                                next.calculation_method_key,
                                item.price_year,
                            ),
                        };
                    }
                } else if (patch.advertising_medium_id !== undefined) {
                    const medium = catalog.media.find(
                        (candidate) =>
                            candidate.id === patch.advertising_medium_id,
                    );
                    if (
                        !medium ||
                        item.inventory_id === null ||
                        item.advertising_medium_id === null
                    ) {
                        return item;
                    }

                    const itemWithIds = {
                        ...item,
                        inventory_id: item.inventory_id,
                        advertising_medium_id: item.advertising_medium_id,
                    };

                    const methodState = methodStateAfterMediumIdChange(
                        item.advertising_medium_id,
                        medium.id,
                        {
                            calculation_method_key: item.calculation_method_key,
                            calculation_method_name:
                                item.calculation_method_name,
                            historical_calculation_method_key:
                                item.historical_calculation_method_key,
                            historical_calculation_method_name:
                                item.historical_calculation_method_name,
                        },
                        medium.calculation_method_options,
                    );

                    const componentState = resolveComponentsAfterMediumChange(
                        itemWithIds,
                        medium.id,
                        catalog,
                        component_profiles,
                        componentStashRef.current,
                    );

                    next = {
                        ...next,
                        advertising_medium_id: medium.id,
                        ...methodState,
                        length_seconds: componentState.length_seconds,
                        components: componentState.components,
                        component_calculation_strategy: componentState.strategy,
                        schema_fingerprint: null,
                        field_schema: null,
                        ...oaTkpDraftPatchAfterResolvedMethod(
                            item,
                            methodState.calculation_method_key,
                            item.price_year,
                        ),
                        ...(isFreePosition(item) &&
                        !isFreePosition({
                            calculation_method_key:
                                methodState.calculation_method_key,
                        })
                            ? initialTimingFieldsForMethod(
                                  methodState.calculation_method_key,
                              )
                            : {}),
                        ...(isSocialMedia(item) &&
                        !isSocialMedia({
                            calculation_method_key:
                                methodState.calculation_method_key,
                        })
                            ? initialTimingFieldsForMethod(
                                  methodState.calculation_method_key,
                              )
                            : {}),
                        ...freePositionDraftPatchAfterResolvedMethod(
                            item,
                            methodState.calculation_method_key,
                            item.price_year,
                        ),
                        ...socialMediaDraftPatchAfterResolvedMethod(
                            item,
                            methodState.calculation_method_key,
                            item.price_year,
                        ),
                    };

                    if (
                        !mediumSupportsFixedPriceSettlement(catalog, medium.id)
                    ) {
                        next = {
                            ...next,
                            ...trailerSettlementReset(),
                        };
                    }
                }

                return next;
            }),
        );
    }

    function removePosition(index: number) {
        if (usesRegularPlanningEditorView && planningMode === 'budget') {
            setBudgetProposalManual(true);
        }

        setPositions((current) =>
            current.filter((_, itemIndex) => itemIndex !== index),
        );
    }

    function save() {
        if (!isBudgetSetup && !positions.every(hasManualPositionIds)) {
            setSaveError(
                'Speichern nicht möglich: Bitte wählen Sie für jedes Werbeelement ein Inventar und ein Werbemittel aus.',
            );
            return;
        }

        if (tkpSaveBlocked) {
            setSaveError(
                'TKP befindet sich noch in der Vorschauphase. Speichern wird mit der späteren Produktfreigabe aktiviert.',
            );
            return;
        }

        if (headerRuntime.integrityError) {
            setSaveError(
                `Speichern nicht möglich: ${headerRuntime.integrityError}`,
            );
            return;
        }

        for (const position of positions) {
            const positionFields = schemaFieldsForPosition(
                position,
                fieldSchema,
                existingGen3,
            );
            const positionRules = schemaRulesForPosition(
                position,
                fieldSchema,
                existingGen3,
            );
            const positionRuntime = evaluateSnapshotFieldRuntime({
                fields: positionFields,
                rules: positionRules as SnapshotFieldRule[],
                scope: 'position',
                headerValues: headerValuesForRules,
                positionValues: {
                    period_open: position.period_open,
                    ...position.custom_fields,
                    ...position.custom_choice_fields,
                },
                conditionFields: fieldSchema.fields.filter(
                    (field) =>
                        field.scope === 'header' || field.scope === undefined,
                ),
                additionalRules: fieldSchema.rules as SnapshotFieldRule[],
                serverIntegrityError: fieldSchema.rules_integrity_error ?? null,
            });
            if (positionRuntime.integrityError) {
                setSaveError(
                    `Speichern nicht möglich: ${positionRuntime.integrityError}`,
                );
                return;
            }
        }

        const missingMethod = positions.find(
            (position) => !hasSubmittableCalculationMethodKey(position),
        );
        if (missingMethod && !isBudgetSetup) {
            setSaveError(
                `Speichern nicht möglich: ${NO_CALCULATION_METHOD_MESSAGE}`,
            );
            return;
        }

        if (!isBudgetSetup) {
            const invalidFixedIndex = positions.findIndex(
                (position) =>
                    isFixedPriceSettlement(position.pricing_settlement_mode) &&
                    parseFixedPriceNnInput(position.fixed_price_nn_input) ===
                        null,
            );
            if (invalidFixedIndex >= 0) {
                setSettlementValidationTouched((current) => ({
                    ...current,
                    [invalidFixedIndex]: true,
                }));
                setSaveError(
                    'Speichern nicht möglich: Festpreis erfordert einen N/N-Endbetrag größer 0.',
                );
                return;
            }
        }

        if (!isBudgetSetup && positions.some(positionNeedsFieldSchema)) {
            const stillLoading =
                Object.keys(schemaLoadingClientKeys).length > 0;
            if (!stillLoading) {
                setSchemaRetryToken((token) => token + 1);
            }
            setSaveError(
                `Speichern nicht möglich: ${
                    schemaLoadBlockMessage(stillLoading, schemaLoadError) ??
                    'Positions-Feldschema wird noch geladen. Bitte kurz warten und erneut speichern.'
                }`,
            );
            return;
        }

        const headerChoiceBlock = choiceValuesForPayload(
            customHeaderChoiceFields,
            customHeaderChoiceValues,
            new Set(Object.keys(customHeaderChoiceTouched)),
            customHeaderChoiceMeta,
        ).blockReason;
        if (headerChoiceBlock) {
            setSaveError(`Speichern nicht möglich: ${headerChoiceBlock}`);
            return;
        }

        for (const [index, position] of positions.entries()) {
            const positionBlock = choiceValuesForPayload(
                customPositionChoiceFieldsFromSchema(
                    schemaFieldsForPosition(
                        position,
                        fieldSchema,
                        existingGen3,
                    ),
                ),
                position.custom_choice_fields,
                new Set(Object.keys(position.custom_choice_touched)),
                position.custom_choice_meta,
            ).blockReason;
            if (positionBlock) {
                setSaveError(
                    `Speichern nicht möglich (Position ${index + 1}): ${positionBlock}`,
                );
                return;
            }
        }

        setBusy(true);
        setSaveError(null);
        setSaveFieldErrors({});
        const url = isStandardOffer
            ? standardOffer.mode === 'edit' &&
              standardOffer.offer_id &&
              standardOffer.version_id
                ? `/standardangebote/${standardOffer.offer_id}/versionen/${standardOffer.version_id}`
                : '/standardangebote'
            : calculation
              ? `/kalkulationen/${calculation.id}`
              : '/kalkulationen';

        const savePayload = isStandardOffer
            ? (templateRequestPayload ?? {
                  ...payload,
                  title: templateTitle.trim() || 'Standardangebot',
                  planning_mode: 'manual',
              })
            : payload;

        const options = {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => setBusy(false),
            onSuccess: (page: Page) => {
                if (isStandardOffer) {
                    return;
                }
                const saved = (
                    page.props as {
                        calculation?: {
                            customer_account_id?: number | null;
                            agency_account_id?: number | null;
                            customer_name?: string | null;
                            agency_name?: string | null;
                            customer_meridian_number?: string | null;
                            agency_meridian_number?: string | null;
                            invoice_recipient?: string | null;
                            positions?: Array<{
                                id?: number | null;
                                client_key?: string | null;
                                schema_fingerprint?: string | null;
                                inventory_id?: number | null;
                                advertising_medium_id?: number | null;
                                price_year?: number | null;
                            }>;
                        } | null;
                    }
                ).calculation;
                if (!saved) {
                    return;
                }
                // Freitext→Provisional: Picker auf gespeicherte Account-Bindung umstellen,
                // damit ein weiterer Save mit preserveState keine Duplikate erzeugt.
                setCustomerPicker(
                    crmPickerFromCalculation({
                        accountId: saved.customer_account_id,
                        name: saved.customer_name,
                        meridianNumber: saved.customer_meridian_number,
                    }),
                );
                // ID, Fingerprint und gespeicherte Allonge-Vergleichsbasis
                // übernehmen. Preislisten-Pin und übrige Eingaben bleiben.
                const savedPositions = saved.positions ?? [];
                if (savedPositions.length > 0) {
                    setPositions((current) =>
                        current.map((position, index) =>
                            applySuccessfulPositionSave(
                                position,
                                savedPositions,
                                index,
                            ),
                        ),
                    );
                }
            },
            // Freeze-Konflikt: keine Validierung, sondern veraltetes Feldschema.
            onHttpException: (response: HttpExceptionResponse) => {
                if (response.status !== 409) {
                    return;
                }

                setSaveError(
                    conflictMessage(response.data) ??
                        'Die Feldkonfiguration hat sich geändert. Bitte neu laden und erneut speichern.',
                );
                setBusy(false);

                return false;
            },
            onError: (errors: Record<string, string | string[]>) => {
                // Fehlgeschlagener Save lässt die gespeicherte Vergleichsbasis unverändert.
                const mapped = mapValidationErrors(errors);
                setSaveFieldErrors(mapped);
                const detail = firstValidationMessage(mapped);
                setSaveError(
                    detail
                        ? `Speichern nicht möglich: ${detail}`
                        : 'Speichern nicht möglich. Angaben prüfen.',
                );
                setBusy(false);
            },
        };

        if (isStandardOffer) {
            if (standardOffer.mode === 'edit') {
                router.put(url, savePayload, options);
            } else {
                router.post(url, savePayload, options);
            }
        } else if (calculation) {
            router.put(url, savePayload, options);
        } else {
            router.post(url, savePayload, options);
        }
    }

    const proposalStatus =
        proposal &&
        proposalAtRevision !== null &&
        inputsRevision !== proposalAtRevision
            ? 'stale'
            : latestBudgetProposal?.status === 'stale'
              ? 'stale'
              : (proposal?.status ??
                calculation?.budget_proposal_status ??
                'current');

    async function createProposal() {
        const basicsError = validateBudgetBasics(targetBudget);
        if (basicsError) {
            setProposalError(basicsError);
            return;
        }

        const frameError = validateBudgetElements(budgetElements);
        if (frameError) {
            setProposalError(frameError);
            return;
        }

        setProposalLoading(true);
        setBusy(true);
        setProposalError(null);
        setSaveError(null);
        setSaveFieldErrors({});
        try {
            const proposalPayload = buildBudgetProposalPayload({
                planningMode,
                customerName,
                campaign,
                productTitle,
                orderDiscounts,
                aeEnabled,
                targetBudget,
                budgetElements,
                budgetPositionDiscounts,
                calculationId: calculation?.id ?? undefined,
                lockVersion: calculation?.lock_version,
                priceYear: budgetPriceYear,
                expectedPriceListIds: expectedPriceListIdsForBudget(
                    catalog,
                    budgetElements
                        .map((element) => element.inventory_id)
                        .filter(
                            (id): id is number =>
                                typeof id === 'number' && id > 0,
                        ),
                    budgetPriceYear,
                ),
            });
            const data = await jsonPost<{ proposal: Proposal }>(
                '/kalkulationen/budget-vorschlag',
                proposalPayload,
            );
            setProposal(data.proposal);
            setProposalAtRevision(inputsRevision);
            setStep(3);
        } catch (caught) {
            if (caught instanceof JsonPostError) {
                setSaveFieldErrors(caught.fieldErrors);
                setProposalError(caught.message);
            } else {
                setProposalError(
                    caught instanceof Error
                        ? caught.message
                        : 'Vorschlag nicht möglich.',
                );
            }
        } finally {
            setProposalLoading(false);
            setBusy(false);
        }
    }

    function takeProposal() {
        if (!proposal) {
            return;
        }

        if (calculation?.id && proposal.id) {
            setBusy(true);
            router.post(
                `/kalkulationen/${calculation.id}/budget-vorschlaege/${proposal.id}/uebernehmen`,
                {},
                {
                    preserveState: false,
                    onSuccess: () => setProposal(null),
                    onFinish: () => setBusy(false),
                    onError: () => {
                        setSaveError('Übernahme nicht möglich.');
                        setBusy(false);
                    },
                },
            );
            return;
        }

        setPositions(
            proposal.positions.map((item) => {
                const existing = positions.find(
                    (position) => position.inventory_id === item.inventory_id,
                );
                const mediumId =
                    spotClassicMedium?.id ??
                    existing?.advertising_medium_id ??
                    0;
                const proposalDiscounts = (
                    item as Proposal['positions'][number] & {
                        position_discounts?: Array<{
                            type: string;
                            custom_label: string | null;
                            percent: string;
                        }>;
                    }
                ).position_discounts;
                const element = budgetElements.find(
                    (candidate) => candidate.inventory_id === item.inventory_id,
                );

                const time_ranges = (item.time_ranges ?? [])
                    .filter((range) => Number(range.spot_count) > 0)
                    .map((range) => ({
                        start_hour: range.start_hour,
                        end_hour_exclusive: range.end_hour_exclusive,
                        day_group: range.day_group,
                        spot_count: range.spot_count,
                    }));
                const summedSpotCount = time_ranges.reduce(
                    (sum, range) => sum + Number(range.spot_count ?? 0),
                    0,
                );

                return {
                    id: existing?.id,
                    client_key: existing?.client_key ?? newClientKey(),
                    inventory_id: item.inventory_id,
                    inventory_name:
                        catalog.inventories.find(
                            (candidate) => candidate.id === item.inventory_id,
                        )?.name ??
                        existing?.inventory_name ??
                        null,
                    inventory_code:
                        catalog.inventories.find(
                            (candidate) => candidate.id === item.inventory_id,
                        )?.code ??
                        existing?.inventory_code ??
                        null,
                    advertising_medium_id: mediumId,
                    ...initMethodStateForNewPosition(
                        methodOptionsForMedium(catalog, mediumId),
                    ),
                    length_seconds:
                        item.length_seconds ??
                        element?.spot_length_seconds ??
                        defaultSpotLength,
                    components: [],
                    component_calculation_strategy: null,
                    total_spot_count:
                        summedSpotCount > 0
                            ? summedSpotCount
                            : item.total_spot_count,
                    needs_spot_redistribution: false,
                    price_year:
                        proposal.price_year ??
                        budgetPriceYear ??
                        defaultPriceYear(catalog, item.inventory_id),
                    original_price_year: existing?.original_price_year ?? null,
                    saved_inventory_id:
                        existing?.saved_inventory_id ??
                        existing?.inventory_id ??
                        null,
                    saved_advertising_medium_id:
                        existing?.saved_advertising_medium_id ??
                        existing?.advertising_medium_id ??
                        null,
                    saved_price_year:
                        existing?.saved_price_year ??
                        existing?.price_year ??
                        null,
                    original_price_list_id:
                        existing?.original_price_list_id ?? null,
                    original_price_list_version:
                        existing?.original_price_list_version ?? null,
                    original_price_list_status:
                        existing?.original_price_list_status ?? null,
                    expected_price_list_id: expectedPriceListIdForYear(
                        catalog,
                        item.inventory_id,
                        proposal.price_year ??
                            budgetPriceYear ??
                            defaultPriceYear(catalog, item.inventory_id),
                    ),
                    price_list_version: null,
                    price_list_status: null,
                    position_discount_percent: '0',
                    ae_percent: '0',
                    time_ranges,
                    planner_entries: [],
                    position_discounts:
                        proposalDiscounts?.map((discount) => ({
                            type: discount.type,
                            custom_label: discount.custom_label ?? '',
                            percent: discount.percent,
                        })) ??
                        (element
                            ? (budgetPositionDiscounts[element.client_id] ?? [])
                            : []),
                    plan_rows: [],
                    period_open: existing?.period_open ?? true,
                    period_unknown_exception:
                        existing?.period_unknown_exception ?? false,
                    period_unknown_reason:
                        existing?.period_unknown_reason ?? '',
                    flight_period_start: existing?.flight_period_start ?? '',
                    flight_period_end: existing?.flight_period_end ?? '',
                    custom_fields: existing?.custom_fields ?? {},
                    custom_choice_fields: existing?.custom_choice_fields ?? {},
                    custom_choice_touched:
                        existing?.custom_choice_touched ?? {},
                    custom_choice_meta: existing?.custom_choice_meta ?? {},
                    ...defaultPricingSettlementDraft(),
                    ...emptyOaTkpDraftFields(
                        proposal.price_year ??
                            budgetPriceYear ??
                            defaultPriceYear(catalog, item.inventory_id),
                    ),
                    ...emptyFreePositionDraftFields(),
                    ...emptySocialMediaDraftFields(),
                };
            }),
        );
        setProposal(null);
        setProposalAtRevision(null);
        setBudgetAppliedLocally(true);
        setBudgetReenterSetup(false);
        setStep(1);
    }

    function startBudgetReoptimize() {
        const confirmed = window.confirm(
            'Bei einer Neuoptimierung können deine manuellen Änderungen an Spotzahlen und Zeiträumen ersetzt werden.',
        );
        if (!confirmed) {
            return;
        }

        setBudgetReenterSetup(true);
        setBudgetAppliedLocally(false);
        setBudgetProposalManual(false);
        setProposal(null);
        setProposalAtRevision(null);
        setProposalError(null);
        setStep(0);
    }

    const derivedCampaignPeriod = useMemo(
        () =>
            deriveCampaignPeriod(
                positions.map((position) => ({
                    calculation_method_key: position.calculation_method_key,
                    planner_entries: position.planner_entries,
                    period_open: position.period_open,
                    period_unknown_exception:
                        position.period_unknown_exception === true,
                    flight_period_start: position.flight_period_start,
                    flight_period_end: position.flight_period_end,
                    starts_on: position.social_booster?.starts_on || null,
                    ends_on: position.social_booster?.ends_on || null,
                })),
            ),
        [positions],
    );
    const displayTotals = canEdit ? totals : null;
    const lastSuccessfulTotalsRef = useRef<Totals | null>(null);
    if (totals != null) {
        lastSuccessfulTotalsRef.current = totals;
    }
    const productionPreviewTotals =
        displayTotals ??
        (previewLoading ||
        Boolean(previewError) ||
        Object.keys(rawPreviewFieldErrors).length > 0
            ? lastSuccessfulTotalsRef.current
            : displayTotals);
    const summary = !canEdit && savedSummary ? savedSummary : null;
    const summaryTotals = displayTotals ?? savedDisplayTotals ?? null;
    const hasActiveCatalog =
        catalog.inventories.some((item) => item.is_active) &&
        catalog.media.some((item) =>
            isSelectableForCalculationWizardPosition(
                item,
                oaTkpCapabilityEnabled,
            ),
        );
    const catalogMissing =
        planningMode === 'manual' &&
        positions.length === 0 &&
        !hasActiveCatalog;

    function goNext() {
        if (isBudgetSetup) {
            if (step === 0) {
                const basicsError = validateBudgetBasics(targetBudget);
                if (basicsError) {
                    setProposalError(basicsError);
                    return;
                }
            }

            if (step === 1) {
                const frameError = validateBudgetElements(budgetElements);
                if (frameError) {
                    setProposalError(frameError);
                    return;
                }
            }
        }

        setProposalError(null);
        setStep(step + 1);
    }

    const nextLabel =
        isBudgetSetup && step === 1 ? 'Weiter zu Konditionen' : 'Weiter';

    return (
        <>
            <Head
                title={
                    isStandardOffer
                        ? standardOffer.number
                            ? `Standardangebot ${standardOffer.number}`
                            : 'Neues Standardangebot'
                        : calculation
                          ? `Kalkulation ${calculation.id}`
                          : 'Neue Kalkulation'
                }
            />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
                <PageHeader
                    title={
                        isStandardOffer
                            ? standardOffer.number
                                ? `Standardangebot ${standardOffer.number}`
                                : 'Neues Standardangebot'
                            : calculation
                              ? `Kalkulation`
                              : 'Neue Kalkulation'
                    }
                    description={
                        isStandardOffer ? standardOffer.scope_note : undefined
                    }
                />
                {!isStandardOffer &&
                canProposeAsStandardOffer &&
                calculation?.id ? (
                    <div className="flex flex-wrap items-center gap-3">
                        <Button
                            type="button"
                            variant="secondary"
                            data-test="calculation-save-as-standard-offer"
                            disabled={busy}
                            onClick={() => {
                                setProposalError(null);
                                router.post(
                                    `/kalkulationen/${calculation.id}/als-standardangebot`,
                                    {},
                                    {
                                        onError: (errors) => {
                                            const mapped = mapValidationErrors(
                                                errors as Record<
                                                    string,
                                                    string | string[]
                                                >,
                                            );
                                            setProposalError(
                                                firstValidationMessage(
                                                    mapped,
                                                ) ??
                                                    'Als Standardangebot speichern ist für diese Kalkulation nicht möglich.',
                                            );
                                        },
                                    },
                                );
                            }}
                        >
                            Als Standardangebot speichern
                        </Button>
                    </div>
                ) : null}
                {isStandardOffer &&
                standardOffer.proposal_review?.review_required &&
                !standardOffer.proposal_review.acknowledged_at ? (
                    <div
                        className="border-border bg-muted/40 space-y-3 rounded-md border p-4 text-sm"
                        data-test="standard-offer-proposal-review"
                    >
                        <p className="font-medium">
                            Freitext-Prüfung erforderlich
                        </p>
                        <p>
                            Aus der Quellkalkulation wurden mögliche
                            kundenbezogene Freitexte und nicht freigegebene
                            dynamische Felder entfernt. Bitte geeignete,
                            kundenfreie Angaben manuell ergänzen. Quellinhalte
                            werden nicht angezeigt und nicht gespeichert.
                        </p>
                        <ul className="list-disc space-y-1 pl-5">
                            {standardOffer.proposal_review.field_keys_requiring_review.map(
                                (key) => (
                                    <li key={key}>
                                        <span className="font-medium">
                                            {key}
                                        </span>
                                    </li>
                                ),
                            )}
                        </ul>
                        {canEdit &&
                        standardOffer.mode === 'edit' &&
                        standardOffer.offer_id &&
                        standardOffer.version_id ? (
                            <Button
                                type="button"
                                variant="secondary"
                                data-test="standard-offer-acknowledge-proposal-review"
                                disabled={busy}
                                onClick={() => {
                                    router.post(
                                        `/standardangebote/${standardOffer.offer_id}/versionen/${standardOffer.version_id}/pruefung-bestaetigen`,
                                        {
                                            lock_version:
                                                standardOffer.lock_version,
                                        },
                                    );
                                }}
                            >
                                Freitext-Prüfung bestätigt
                            </Button>
                        ) : null}
                    </div>
                ) : null}
                {isStandardOffer ? (
                    <StatusBanner data-test="standard-offer-scope-note">
                        {standardOffer.scope_note}
                    </StatusBanner>
                ) : null}
                {!canEdit ? (
                    <StatusBanner>
                        Lesemodus – keine Änderungen möglich.
                    </StatusBanner>
                ) : null}
                {flash.success ? (
                    <SuccessState message={flash.success} />
                ) : null}
                {dispoOrderRevision ? (
                    <DispoOrderRevisionBanner revision={dispoOrderRevision} />
                ) : null}
                {!isStandardOffer &&
                linkedDispoOrders &&
                linkedDispoOrders.count > 0 ? (
                    <CalcDispoIsolationBanner linked={linkedDispoOrders} />
                ) : null}
                {planningMode === 'budget' && usesRegularPlanningEditorView ? (
                    <div
                        className="flex flex-wrap items-center gap-3"
                        data-test="budget-applied-hint"
                    >
                        <StatusBanner className="flex-1">
                            Mit Budget geplant · anschließend frei bearbeitbar
                            {budgetProposalManual ? ' · manuell angepasst' : ''}
                            {targetBudget.trim() !== ''
                                ? ` · Zielbudget: ${money(targetBudget)} N/N`
                                : ''}
                        </StatusBanner>
                        {canEdit ? (
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                data-test="budget-reoptimize"
                                onClick={startBudgetReoptimize}
                            >
                                Budget neu optimieren
                            </Button>
                        ) : null}
                    </div>
                ) : null}
                {canEdit && previewIncompleteHint ? (
                    <StatusBanner data-test="preview-incomplete-hint">
                        {previewIncompleteHint}
                    </StatusBanner>
                ) : null}
                {error ? (
                    <ErrorState message={error} data-test="preview-error" />
                ) : null}
                {(calculation?.production_takeover_review?.notices ?? [])
                    .length > 0 ? (
                    <StatusBanner
                        tone="warning"
                        data-test="production-takeover-review"
                    >
                        <ul className="list-disc pl-5">
                            {(
                                calculation?.production_takeover_review
                                    ?.notices ?? []
                            ).map((notice) => (
                                <li key={notice}>{notice}</li>
                            ))}
                        </ul>
                    </StatusBanner>
                ) : null}

                <WizardStepper
                    steps={steps}
                    currentStep={step}
                    onStepChange={setStep}
                />

                <div className="grid min-w-0 gap-6 lg:grid-cols-[minmax(0,1fr)_360px] lg:grid-rows-[auto_auto] lg:items-start">
                    <div className="order-1 min-w-0 space-y-6 lg:col-start-1 lg:row-start-1">
                        {step === 0 ? (
                            <div className="space-y-6">
                                <Card className={wizardCardClass}>
                                    <CardHeader
                                        className={wizardCardHeaderClass}
                                    >
                                        <CardTitle
                                            className={wizardCardTitleClass}
                                        >
                                            Planungsweg
                                        </CardTitle>
                                    </CardHeader>
                                    <CardContent
                                        className={wizardCardContentClass}
                                    >
                                        <SelectionCardGrid
                                            className={
                                                isStandardOffer
                                                    ? 'sm:grid-cols-1'
                                                    : 'sm:grid-cols-2'
                                            }
                                        >
                                            <SelectionCard
                                                name="planning_mode"
                                                checked={
                                                    planningMode === 'manual'
                                                }
                                                disabled={!canEdit}
                                                onChange={() => {
                                                    setPlanningMode('manual');
                                                    if (
                                                        positions.length ===
                                                            0 &&
                                                        hasActiveCatalog
                                                    ) {
                                                        setPositions([
                                                            withForcedProfileComponentsIfNeeded(
                                                                emptyManualPosition(
                                                                    catalog,
                                                                ),
                                                                catalog,
                                                                component_profiles,
                                                            ),
                                                        ]);
                                                    }
                                                }}
                                            >
                                                <SelectionCardOption
                                                    icon={SlidersHorizontal}
                                                    title="Selbst planen"
                                                    description="Sender, Werbeelemente und Konditionen manuell festlegen."
                                                />
                                            </SelectionCard>
                                            {!isStandardOffer ? (
                                                <SelectionCard
                                                    name="planning_mode"
                                                    checked={
                                                        planningMode ===
                                                        'budget'
                                                    }
                                                    disabled={
                                                        !canEdit ||
                                                        hasTkpPositions
                                                    }
                                                    onChange={() => {
                                                        if (hasTkpPositions) {
                                                            return;
                                                        }
                                                        setPlanningMode(
                                                            'budget',
                                                        );
                                                        if (
                                                            !calculation
                                                                ?.positions
                                                                ?.length
                                                        ) {
                                                            setPositions([]);
                                                            setProposal(null);
                                                            setProposalAtRevision(
                                                                null,
                                                            );
                                                        }
                                                    }}
                                                >
                                                    <div data-test="planning-mode-budget">
                                                        <SelectionCardOption
                                                            icon={Wallet}
                                                            title="Mit Budget planen"
                                                            description="Zielbudget und Verteilungslogik vorgeben."
                                                        />
                                                    </div>
                                                </SelectionCard>
                                            ) : null}
                                        </SelectionCardGrid>
                                    </CardContent>
                                </Card>

                                <Card className={wizardCardClass}>
                                    <CardHeader
                                        className={wizardCardHeaderClass}
                                    >
                                        <CardTitle
                                            className={wizardCardTitleClass}
                                        >
                                            Grunddaten
                                        </CardTitle>
                                    </CardHeader>
                                    <CardContent
                                        className={`${wizardCardContentClass} grid gap-4 sm:grid-cols-2`}
                                    >
                                        {isStandardOffer ? (
                                            <FormField
                                                label="Vorlagen-Titel"
                                                htmlFor="template-title"
                                            >
                                                <Input
                                                    id="template-title"
                                                    data-test="standard-offer-title"
                                                    value={templateTitle}
                                                    onChange={(event) =>
                                                        setTemplateTitle(
                                                            event.target.value,
                                                        )
                                                    }
                                                    disabled={!canEdit}
                                                    className="sm:col-span-2"
                                                />
                                            </FormField>
                                        ) : (
                                            <>
                                                <div className="space-y-4 sm:col-span-2">
                                                    <CrmAccountPicker
                                                        label="Kunde"
                                                        type="customer"
                                                        testIdPrefix="crm-customer"
                                                        value={customerPicker}
                                                        disabled={!canEdit}
                                                        onChange={(next) => {
                                                            setCustomerPicker(
                                                                next,
                                                            );
                                                        }}
                                                    />
                                                </div>
                                            </>
                                        )}
                                        <FormField
                                            label="Kampagne"
                                            htmlFor="campaign"
                                        >
                                            <Input
                                                id="campaign"
                                                value={campaign}
                                                onChange={(event) =>
                                                    setCampaign(
                                                        event.target.value,
                                                    )
                                                }
                                                disabled={!canEdit}
                                            />
                                        </FormField>
                                        <div
                                            className="space-y-1 sm:col-span-2"
                                            data-test="derived-campaign-period"
                                        >
                                            <p className="text-sm font-medium">
                                                Kampagnenzeitraum (abgeleitet)
                                            </p>
                                            <p
                                                className="text-sm tabular-nums"
                                                data-test="derived-campaign-period-value"
                                            >
                                                {formatCampaignPeriodLabel(
                                                    derivedCampaignPeriod,
                                                )}
                                            </p>
                                            {derivedCampaignPeriod.status ===
                                            'partial' ? (
                                                <p className="text-muted-foreground text-sm">
                                                    Einzelne Positionen haben
                                                    noch keinen Zeitraum. Der
                                                    angezeigte Zeitraum ist
                                                    vorläufig.
                                                </p>
                                            ) : null}
                                            {derivedCampaignPeriod.status ===
                                            'open' ? (
                                                <p className="text-muted-foreground text-sm">
                                                    Zeitraum wird aus
                                                    Einsatzplänen bzw.
                                                    Positionszeiträumen
                                                    abgeleitet. Manuelle
                                                    Positionszeiträume bleiben
                                                    als Fallback verfügbar.
                                                </p>
                                            ) : null}
                                        </div>
                                        <FormField
                                            label="Produkt / Titel"
                                            htmlFor="product"
                                        >
                                            <Input
                                                id="product"
                                                value={productTitle}
                                                onChange={(event) =>
                                                    setProductTitle(
                                                        event.target.value,
                                                    )
                                                }
                                                disabled={!canEdit}
                                            />
                                        </FormField>
                                        {headerRuntime.integrityError ? (
                                            <p
                                                className="text-destructive text-sm sm:col-span-2"
                                                data-test="calculation-rules-integrity"
                                                role="alert"
                                            >
                                                {headerRuntime.integrityError}
                                            </p>
                                        ) : null}
                                        {visibleHeaderTextFields.length > 0 ||
                                        visibleHeaderChoiceFields.length > 0 ? (
                                            <div
                                                className="space-y-3 sm:col-span-2"
                                                data-test="calculation-custom-header-fields"
                                            >
                                                <h3 className="text-sm font-semibold">
                                                    Weitere Angaben
                                                </h3>
                                                <SchemaTextFields
                                                    fields={
                                                        visibleHeaderTextFields
                                                    }
                                                    values={customHeaderValues}
                                                    errors={fieldErrors}
                                                    disabled={
                                                        !canEdit ||
                                                        headerRuntime.integrityError !==
                                                            null
                                                    }
                                                    idPrefix="calc-custom"
                                                    onChange={(key, value) =>
                                                        setCustomHeaderValues(
                                                            (current) => ({
                                                                ...current,
                                                                [key]: value,
                                                            }),
                                                        )
                                                    }
                                                />
                                                <SchemaChoiceFields
                                                    fields={
                                                        visibleHeaderChoiceFields
                                                    }
                                                    values={
                                                        customHeaderChoiceValues
                                                    }
                                                    errors={fieldErrors}
                                                    disabled={
                                                        !canEdit ||
                                                        headerRuntime.integrityError !==
                                                            null
                                                    }
                                                    idPrefix="calc-choice"
                                                    onChange={(key, value) => {
                                                        setCustomHeaderChoiceValues(
                                                            (current) => ({
                                                                ...current,
                                                                [key]: value,
                                                            }),
                                                        );
                                                        setCustomHeaderChoiceTouched(
                                                            (current) => ({
                                                                ...current,
                                                                [key]: true,
                                                            }),
                                                        );
                                                        setCustomHeaderChoiceMeta(
                                                            (current) => ({
                                                                ...current,
                                                                [key]: {
                                                                    initPayloadSafe: true,
                                                                    issue: null,
                                                                },
                                                            }),
                                                        );
                                                    }}
                                                />
                                            </div>
                                        ) : null}
                                        {!isStandardOffer ? (
                                            <FormField
                                                label="Zielbudget N/N"
                                                htmlFor="budget"
                                                hint={
                                                    planningMode === 'manual'
                                                        ? 'Nur Vergleich mit dem aktuellen N/N-Invest.'
                                                        : 'Das Zielbudget wird bei der Berechnung nicht überschritten.'
                                                }
                                            >
                                                <Input
                                                    id="budget"
                                                    inputMode="decimal"
                                                    value={targetBudget}
                                                    onChange={(event) => {
                                                        setTargetBudget(
                                                            event.target.value,
                                                        );
                                                        markBudgetInputsChanged();
                                                    }}
                                                    disabled={!canEdit}
                                                />
                                            </FormField>
                                        ) : null}
                                    </CardContent>
                                </Card>
                            </div>
                        ) : null}

                        {step === 1 ? (
                            catalogMissing ||
                            (isBudgetSetup && !hasActiveCatalog) ? (
                                <EmptyState
                                    title="Kein Katalog"
                                    description="Sender, Werbemittel und Preise fehlen. Es werden keine Beispieldaten vorgetäuscht."
                                />
                            ) : isBudgetSetup ? (
                                <BudgetElementsStep
                                    elements={budgetElements}
                                    inventories={catalog.inventories}
                                    dayGroups={dayGroups}
                                    canEdit={canEdit}
                                    fieldErrors={fieldErrors}
                                    priceYear={budgetPriceYear}
                                    priceYearOptions={budgetPriceYearOptions(
                                        catalog,
                                        budgetElements
                                            .map(
                                                (element) =>
                                                    element.inventory_id,
                                            )
                                            .filter(
                                                (id): id is number =>
                                                    typeof id === 'number' &&
                                                    id > 0,
                                            ),
                                    )}
                                    onPriceYearChange={(year) => {
                                        setBudgetPriceYear(year);
                                        markBudgetInputsChanged();
                                    }}
                                    onChange={(elements) => {
                                        setBudgetElements(elements);
                                        markBudgetInputsChanged();
                                    }}
                                />
                            ) : (
                                <div className="space-y-6">
                                    {positions.map((position, index) => {
                                        const positionFields =
                                            schemaFieldsForPosition(
                                                position,
                                                fieldSchema,
                                                existingGen3,
                                            );
                                        const positionRules =
                                            schemaRulesForPosition(
                                                position,
                                                fieldSchema,
                                                existingGen3,
                                            );
                                        const positionCustomFields =
                                            customPositionTextFieldsFromSchema(
                                                positionFields,
                                            );
                                        const positionChoiceFields =
                                            customPositionChoiceFieldsFromSchema(
                                                positionFields,
                                            );
                                        const positionValuesForRules: Record<
                                            string,
                                            unknown
                                        > = {
                                            period_open: position.period_open,
                                            position_flight_period:
                                                position.period_unknown_exception
                                                    ? null
                                                    : position.flight_period_start ||
                                                        position.flight_period_end
                                                      ? {
                                                            start:
                                                                position.flight_period_start ||
                                                                null,
                                                            end:
                                                                position.flight_period_end ||
                                                                null,
                                                        }
                                                      : null,
                                            ...Object.fromEntries(
                                                Object.entries(
                                                    position.custom_fields,
                                                ).map(([key, value]) => [
                                                    key,
                                                    value.trim() === ''
                                                        ? null
                                                        : value,
                                                ]),
                                            ),
                                            ...position.custom_choice_fields,
                                        };
                                        const positionRuntime =
                                            evaluateSnapshotFieldRuntime({
                                                fields: positionFields,
                                                rules: positionRules as SnapshotFieldRule[],
                                                scope: 'position',
                                                headerValues:
                                                    headerValuesForRules,
                                                positionValues:
                                                    positionValuesForRules,
                                                conditionFields:
                                                    fieldSchema.fields.filter(
                                                        (field) =>
                                                            field.scope ===
                                                                'header' ||
                                                            field.scope ===
                                                                undefined,
                                                    ),
                                                additionalRules:
                                                    fieldSchema.rules as SnapshotFieldRule[],
                                                serverIntegrityError:
                                                    fieldSchema.rules_integrity_error ??
                                                    null,
                                            });
                                        const visiblePositionTextFields =
                                            applyEffectiveRequired(
                                                filterByEffectiveVisible(
                                                    positionCustomFields,
                                                    positionRuntime,
                                                ),
                                                positionRuntime,
                                            );
                                        const visiblePositionChoiceFields =
                                            applyEffectiveRequired(
                                                filterByEffectiveVisible(
                                                    positionChoiceFields,
                                                    positionRuntime,
                                                ),
                                                positionRuntime,
                                            );
                                        const rulesIntegrityError =
                                            headerRuntime.integrityError ??
                                            positionRuntime.integrityError;

                                        return (
                                            <section
                                                key={position.client_key}
                                                aria-labelledby={`pos-${index}`}
                                            >
                                                <Card
                                                    className={wizardCardClass}
                                                >
                                                    <CardHeader
                                                        className={`${wizardCardHeaderClass} flex flex-row flex-wrap items-center justify-between gap-2`}
                                                    >
                                                        <CardTitle
                                                            id={`pos-${index}`}
                                                            className={
                                                                wizardCardTitleClass
                                                            }
                                                        >
                                                            Werbeelement{' '}
                                                            {index + 1}
                                                        </CardTitle>
                                                        {canEdit &&
                                                        positions.length > 1 ? (
                                                            <Button
                                                                type="button"
                                                                variant="destructive"
                                                                size="sm"
                                                                data-test={`position-remove-${index}`}
                                                                onClick={() =>
                                                                    removePosition(
                                                                        index,
                                                                    )
                                                                }
                                                            >
                                                                Entfernen
                                                            </Button>
                                                        ) : null}
                                                    </CardHeader>
                                                    <CardContent
                                                        className={`${wizardCardContentClass} space-y-6`}
                                                    >
                                                        <WizardInventorySelection
                                                            positionIndex={
                                                                index
                                                            }
                                                            inventories={
                                                                catalog.inventories
                                                            }
                                                            selectedInventoryId={
                                                                position.inventory_id
                                                            }
                                                            canEdit={canEdit}
                                                            unplannableInventoryIds={
                                                                unplannableInventoryIds
                                                            }
                                                            catalogLabel={
                                                                catalogLabel
                                                            }
                                                            onSelectInventory={(
                                                                inventoryId,
                                                            ) =>
                                                                selectInventoryForPosition(
                                                                    index,
                                                                    inventoryId,
                                                                )
                                                            }
                                                        />

                                                        {!hasManualPositionIds(
                                                            position,
                                                        ) ? (
                                                            <p
                                                                className="text-muted-foreground text-sm"
                                                                data-test={`position-inventory-required-${index}`}
                                                            >
                                                                Bitte zuerst ein
                                                                Inventar wählen.
                                                                Danach werden
                                                                Werbemittel und
                                                                Konditionen
                                                                freigeschaltet.
                                                            </p>
                                                        ) : (
                                                            <>
                                                                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                                                    <FormField
                                                                        label="Werbemittel"
                                                                        htmlFor={`medium-${index}`}
                                                                    >
                                                                        <select
                                                                            id={`medium-${index}`}
                                                                            data-test={`position-medium-${index}`}
                                                                            className={
                                                                                formSelectClass
                                                                            }
                                                                            value={
                                                                                position.advertising_medium_id ??
                                                                                ''
                                                                            }
                                                                            disabled={
                                                                                !canEdit
                                                                            }
                                                                            onChange={(
                                                                                event,
                                                                            ) =>
                                                                                updatePosition(
                                                                                    index,
                                                                                    {
                                                                                        advertising_medium_id:
                                                                                            Number(
                                                                                                event
                                                                                                    .target
                                                                                                    .value,
                                                                                            ),
                                                                                    },
                                                                                )
                                                                            }
                                                                        >
                                                                            {(() => {
                                                                                const allowed =
                                                                                    allowedMediaFor(
                                                                                        position.inventory_id,
                                                                                    );
                                                                                const current =
                                                                                    catalog.media.find(
                                                                                        (
                                                                                            medium,
                                                                                        ) =>
                                                                                            medium.id ===
                                                                                            position.advertising_medium_id,
                                                                                    );
                                                                                const options =
                                                                                    current &&
                                                                                    !allowed.some(
                                                                                        (
                                                                                            medium,
                                                                                        ) =>
                                                                                            medium.id ===
                                                                                            current.id,
                                                                                    )
                                                                                        ? [
                                                                                              current,
                                                                                              ...allowed,
                                                                                          ]
                                                                                        : allowed;

                                                                                return options.map(
                                                                                    (
                                                                                        medium,
                                                                                    ) => (
                                                                                        <option
                                                                                            key={
                                                                                                medium.id
                                                                                            }
                                                                                            value={
                                                                                                medium.id
                                                                                            }
                                                                                        >
                                                                                            {catalogLabel(
                                                                                                medium.name,
                                                                                                medium.is_active,
                                                                                            )}
                                                                                        </option>
                                                                                    ),
                                                                                );
                                                                            })()}
                                                                        </select>
                                                                    </FormField>
                                                                    {/* NATIVE-3 / WP-P2-03: Länge gehört nicht zu Free/Social. */}
                                                                    {!isFreePosition(
                                                                        position,
                                                                    ) &&
                                                                    !isSocialMedia(
                                                                        position,
                                                                    ) ? (
                                                                        <>
                                                                            {position
                                                                                .components
                                                                                .length ===
                                                                            0 ? (
                                                                                <FormField
                                                                                    label="Länge (Sekunden)"
                                                                                    htmlFor={`length-${index}`}
                                                                                    hint={spotLengthSpt010Hint(
                                                                                        position.length_seconds,
                                                                                        catalog.media.find(
                                                                                            (
                                                                                                item,
                                                                                            ) =>
                                                                                                item.id ===
                                                                                                position.advertising_medium_id,
                                                                                        )
                                                                                            ?.code,
                                                                                    )}
                                                                                >
                                                                                    <Input
                                                                                        id={`length-${index}`}
                                                                                        data-test={`position-length-seconds-${index}`}
                                                                                        type="number"
                                                                                        min={
                                                                                            1
                                                                                        }
                                                                                        value={
                                                                                            position.length_seconds
                                                                                        }
                                                                                        disabled={
                                                                                            !canEdit
                                                                                        }
                                                                                        onChange={(
                                                                                            event,
                                                                                        ) =>
                                                                                            updatePosition(
                                                                                                index,
                                                                                                {
                                                                                                    length_seconds:
                                                                                                        Number(
                                                                                                            event
                                                                                                                .target
                                                                                                                .value,
                                                                                                        ),
                                                                                                },
                                                                                            )
                                                                                        }
                                                                                    />
                                                                                </FormField>
                                                                            ) : (
                                                                                <p
                                                                                    className="text-muted-foreground text-sm"
                                                                                    data-test={`position-length-from-components-${index}`}
                                                                                >
                                                                                    Länge
                                                                                    aus
                                                                                    Komponenten:{' '}
                                                                                    {totalComponentLength(
                                                                                        position.components,
                                                                                    )}
                                                                                    s
                                                                                </p>
                                                                            )}
                                                                            {allongeConfigurationHint(
                                                                                catalog,
                                                                                position,
                                                                            )
                                                                                ?.tone ===
                                                                            'block' ? (
                                                                                <p
                                                                                    className="text-sm text-amber-800"
                                                                                    data-test={`allonge-unconfirmed-${index}`}
                                                                                >
                                                                                    {
                                                                                        allongeConfigurationHint(
                                                                                            catalog,
                                                                                            position,
                                                                                        )
                                                                                            ?.text
                                                                                    }
                                                                                </p>
                                                                            ) : null}
                                                                            {allongeConfigurationHint(
                                                                                catalog,
                                                                                position,
                                                                            )
                                                                                ?.tone ===
                                                                            'snapshot' ? (
                                                                                <p
                                                                                    className="text-muted-foreground text-sm"
                                                                                    data-test={`allonge-snapshot-note-${index}`}
                                                                                >
                                                                                    {
                                                                                        allongeConfigurationHint(
                                                                                            catalog,
                                                                                            position,
                                                                                        )
                                                                                            ?.text
                                                                                    }
                                                                                </p>
                                                                            ) : null}
                                                                        </>
                                                                    ) : null}
                                                                    {/* Preisjahr: Spot/SWF und Free Position; nicht OA-TKP/Social. */}
                                                                    {!isSocialMedia(
                                                                        position,
                                                                    ) &&
                                                                    shouldShowSpotPriceYearControls(
                                                                        position,
                                                                    ) ? (
                                                                        <FormField
                                                                            label="Preisjahr"
                                                                            htmlFor={`price-year-${index}`}
                                                                            hint={
                                                                                isFreePosition(
                                                                                    position,
                                                                                )
                                                                                    ? 'Das Preisjahr gilt für vorhandene Produktionspreislisten und bleibt gespeichert.'
                                                                                    : priceYearDirty(
                                                                                            position.original_price_year,
                                                                                            position.price_year,
                                                                                        )
                                                                                      ? 'Nach dem Speichern wird die Position mit der aktiven Preisliste dieses Jahres neu bepreist.'
                                                                                      : position.price_list_status ===
                                                                                          'archived'
                                                                                        ? 'Historische Preisliste (unverändert gepinnt).'
                                                                                        : undefined
                                                                            }
                                                                        >
                                                                            <select
                                                                                id={`price-year-${index}`}
                                                                                data-test={`position-price-year-${index}`}
                                                                                className={
                                                                                    formSelectClass
                                                                                }
                                                                                value={
                                                                                    position.price_year
                                                                                }
                                                                                disabled={
                                                                                    !canEdit
                                                                                }
                                                                                onChange={(
                                                                                    event,
                                                                                ) => {
                                                                                    const year =
                                                                                        Number(
                                                                                            event
                                                                                                .target
                                                                                                .value,
                                                                                        );
                                                                                    const originalPin: OriginalPriceListPin | null =
                                                                                        position.original_price_year !==
                                                                                        null
                                                                                            ? {
                                                                                                  year: position.original_price_year,
                                                                                                  price_list_id:
                                                                                                      position.original_price_list_id,
                                                                                                  version:
                                                                                                      position.original_price_list_version,
                                                                                                  status: position.original_price_list_status,
                                                                                              }
                                                                                            : null;

                                                                                    if (
                                                                                        originalPin &&
                                                                                        year ===
                                                                                            originalPin.year
                                                                                    ) {
                                                                                        updatePosition(
                                                                                            index,
                                                                                            restoreOriginalPriceListPin(
                                                                                                originalPin,
                                                                                            ),
                                                                                        );
                                                                                        return;
                                                                                    }

                                                                                    const option =
                                                                                        resolveDisplayedPriceYearOptions(
                                                                                            catalog,
                                                                                            position.inventory_id,
                                                                                            year,
                                                                                            originalPin,
                                                                                        ).find(
                                                                                            (
                                                                                                row,
                                                                                            ) =>
                                                                                                row.year ===
                                                                                                year,
                                                                                        );

                                                                                    updatePosition(
                                                                                        index,
                                                                                        {
                                                                                            price_year:
                                                                                                year,
                                                                                            expected_price_list_id:
                                                                                                option?.price_list_id ??
                                                                                                expectedPriceListIdForYear(
                                                                                                    catalog,
                                                                                                    position.inventory_id,
                                                                                                    year,
                                                                                                ),
                                                                                            expected_spot_length_index_schedule_id:
                                                                                                null,
                                                                                            price_list_version:
                                                                                                option?.version ??
                                                                                                null,
                                                                                            price_list_status:
                                                                                                option?.status ??
                                                                                                null,
                                                                                        },
                                                                                    );
                                                                                }}
                                                                            >
                                                                                {position.price_year ===
                                                                                0 ? (
                                                                                    <option
                                                                                        value={
                                                                                            0
                                                                                        }
                                                                                    >
                                                                                        Preisjahr
                                                                                        fehlt
                                                                                    </option>
                                                                                ) : null}
                                                                                {(isFreePosition(
                                                                                    position,
                                                                                )
                                                                                    ? freePositionPriceYearChoices(
                                                                                          catalog.current_price_year,
                                                                                          catalog.next_price_year,
                                                                                          position.price_year,
                                                                                      ).map(
                                                                                          (
                                                                                              year,
                                                                                          ) => ({
                                                                                              year,
                                                                                              version:
                                                                                                  null,
                                                                                              available: true,
                                                                                              status: null,
                                                                                          }),
                                                                                      )
                                                                                    : resolveDisplayedPriceYearOptions(
                                                                                          catalog,
                                                                                          position.inventory_id,
                                                                                          position.price_year,
                                                                                          position.original_price_year !==
                                                                                              null
                                                                                              ? {
                                                                                                    year: position.original_price_year,
                                                                                                    price_list_id:
                                                                                                        position.original_price_list_id,
                                                                                                    version:
                                                                                                        position.original_price_list_version,
                                                                                                    status: position.original_price_list_status,
                                                                                                }
                                                                                              : null,
                                                                                      )
                                                                                ).map(
                                                                                    (
                                                                                        option,
                                                                                    ) => (
                                                                                        <option
                                                                                            key={
                                                                                                option.year
                                                                                            }
                                                                                            value={
                                                                                                option.year
                                                                                            }
                                                                                            disabled={
                                                                                                !option.available &&
                                                                                                option.year !==
                                                                                                    position.original_price_year
                                                                                            }
                                                                                        >
                                                                                            {
                                                                                                option.year
                                                                                            }
                                                                                            {option.version
                                                                                                ? ` · ${option.version}`
                                                                                                : option.available
                                                                                                  ? ''
                                                                                                  : ' · keine aktive Liste'}
                                                                                            {option.status ===
                                                                                            'archived'
                                                                                                ? ' · historisch'
                                                                                                : ''}
                                                                                        </option>
                                                                                    ),
                                                                                )}
                                                                            </select>
                                                                            {!isFreePosition(
                                                                                position,
                                                                            ) &&
                                                                            !resolveDisplayedPriceYearOptions(
                                                                                catalog,
                                                                                position.inventory_id,
                                                                                position.price_year,
                                                                                position.original_price_year !==
                                                                                    null
                                                                                    ? {
                                                                                          year: position.original_price_year,
                                                                                          price_list_id:
                                                                                              position.original_price_list_id,
                                                                                          version:
                                                                                              position.original_price_list_version,
                                                                                          status: position.original_price_list_status,
                                                                                      }
                                                                                    : null,
                                                                            ).find(
                                                                                (
                                                                                    option,
                                                                                ) =>
                                                                                    option.year ===
                                                                                        position.price_year &&
                                                                                    option.available,
                                                                            ) &&
                                                                            position.price_list_status !==
                                                                                'archived' &&
                                                                            !(
                                                                                position.original_price_year ===
                                                                                    position.price_year &&
                                                                                position.original_price_list_id !==
                                                                                    null
                                                                            ) ? (
                                                                                <p
                                                                                    className="text-destructive mt-1 text-xs"
                                                                                    data-test={`position-price-year-missing-${index}`}
                                                                                >
                                                                                    Für
                                                                                    dieses
                                                                                    Jahr
                                                                                    liegt
                                                                                    keine
                                                                                    aktive
                                                                                    Preisliste
                                                                                    vor.
                                                                                </p>
                                                                            ) : null}
                                                                        </FormField>
                                                                    ) : null}
                                                                </div>

                                                                <CalculationMethodSelector
                                                                    positionIndex={
                                                                        index
                                                                    }
                                                                    legendLabel="Berechnungsbasis für Mediabrutto"
                                                                    options={methodOptionsForTemplate(
                                                                        methodOptionsForMedium(
                                                                            catalog,
                                                                            position.advertising_medium_id,
                                                                        ),
                                                                        isStandardOffer,
                                                                        standardOffer?.allowed_spot_methods,
                                                                    )}
                                                                    state={{
                                                                        calculation_method_key:
                                                                            position.calculation_method_key,
                                                                        calculation_method_name:
                                                                            position.calculation_method_name,
                                                                        historical_calculation_method_key:
                                                                            position.historical_calculation_method_key,
                                                                        historical_calculation_method_name:
                                                                            position.historical_calculation_method_name,
                                                                    }}
                                                                    disabled={
                                                                        !canEdit
                                                                    }
                                                                    error={
                                                                        fieldErrors[
                                                                            `positions.${index}.calculation_method_key`
                                                                        ]?.[0]
                                                                    }
                                                                    onSelectLiveKey={(
                                                                        key,
                                                                    ) => {
                                                                        if (
                                                                            isStandardOffer &&
                                                                            !(
                                                                                standardOffer?.allowed_spot_methods ?? [
                                                                                    'average',
                                                                                    'calendar',
                                                                                ]
                                                                            ).includes(
                                                                                key,
                                                                            )
                                                                        ) {
                                                                            return;
                                                                        }
                                                                        const next =
                                                                            selectLiveCalculationMethod(
                                                                                {
                                                                                    calculation_method_key:
                                                                                        position.calculation_method_key,
                                                                                    calculation_method_name:
                                                                                        position.calculation_method_name,
                                                                                    historical_calculation_method_key:
                                                                                        position.historical_calculation_method_key,
                                                                                    historical_calculation_method_name:
                                                                                        position.historical_calculation_method_name,
                                                                                },
                                                                                methodOptionsForTemplate(
                                                                                    methodOptionsForMedium(
                                                                                        catalog,
                                                                                        position.advertising_medium_id,
                                                                                    ),
                                                                                    isStandardOffer,
                                                                                    standardOffer?.allowed_spot_methods,
                                                                                ),
                                                                                key,
                                                                            );
                                                                        updatePosition(
                                                                            index,
                                                                            {
                                                                                ...next,
                                                                                ...initialTimingFieldsForMethod(
                                                                                    key,
                                                                                ),
                                                                                ...oaTkpDraftPatchOnMethodSelect(
                                                                                    key,
                                                                                    position.price_year,
                                                                                ),
                                                                                ...freePositionDraftPatchOnMethodSelect(
                                                                                    position,
                                                                                    key,
                                                                                    position.price_year,
                                                                                ),
                                                                                ...socialMediaDraftPatchOnMethodSelect(
                                                                                    position,
                                                                                    key,
                                                                                    position.price_year,
                                                                                ),
                                                                            },
                                                                        );
                                                                    }}
                                                                    onRestoreHistorical={() =>
                                                                        updatePosition(
                                                                            index,
                                                                            restoreHistoricalCalculationMethod(
                                                                                {
                                                                                    calculation_method_key:
                                                                                        position.calculation_method_key,
                                                                                    calculation_method_name:
                                                                                        position.calculation_method_name,
                                                                                    historical_calculation_method_key:
                                                                                        position.historical_calculation_method_key,
                                                                                    historical_calculation_method_name:
                                                                                        position.historical_calculation_method_name,
                                                                                },
                                                                            ),
                                                                        )
                                                                    }
                                                                />

                                                                {isTkpPosition(
                                                                    position,
                                                                ) ? (
                                                                    <OaTkpPositionEditor
                                                                        positionIndex={
                                                                            index
                                                                        }
                                                                        position={
                                                                            position
                                                                        }
                                                                        targetings={
                                                                            catalog.oa_targetings ??
                                                                            []
                                                                        }
                                                                        currentPriceYear={requireCurrentPriceYear(
                                                                            catalog,
                                                                        )}
                                                                        nextPriceYear={requireNextPriceYear(
                                                                            catalog,
                                                                        )}
                                                                        methodResult={
                                                                            totals
                                                                                ?.positions?.[
                                                                                index
                                                                            ]
                                                                                ?.method_result
                                                                                ?.tkp ??
                                                                            null
                                                                        }
                                                                        mediaGross={
                                                                            totals
                                                                                ?.positions?.[
                                                                                index
                                                                            ]
                                                                                ?.media_gross
                                                                        }
                                                                        fieldErrors={
                                                                            fieldErrors
                                                                        }
                                                                        canEdit={
                                                                            canEdit
                                                                        }
                                                                        showActivePickers={
                                                                            oaTkpPreviewSurfaceAllowed
                                                                        }
                                                                        onChange={(
                                                                            patch,
                                                                        ) =>
                                                                            updatePosition(
                                                                                index,
                                                                                patch,
                                                                            )
                                                                        }
                                                                    />
                                                                ) : null}

                                                                {isFreePosition(
                                                                    position,
                                                                ) ? (
                                                                    <FreePositionEditor
                                                                        positionIndex={
                                                                            index
                                                                        }
                                                                        position={
                                                                            position
                                                                        }
                                                                        mediaGross={
                                                                            totals
                                                                                ?.positions?.[
                                                                                index
                                                                            ]
                                                                                ?.media_gross
                                                                        }
                                                                        fieldErrors={
                                                                            fieldErrors
                                                                        }
                                                                        canEdit={
                                                                            canEdit
                                                                        }
                                                                        onChange={(
                                                                            patch,
                                                                        ) =>
                                                                            updatePosition(
                                                                                index,
                                                                                patch,
                                                                            )
                                                                        }
                                                                    />
                                                                ) : null}

                                                                {isSocialMedia(
                                                                    position,
                                                                ) ? (
                                                                    <SocialMediaEditor
                                                                        positionIndex={
                                                                            index
                                                                        }
                                                                        inventoryId={
                                                                            position.inventory_id
                                                                        }
                                                                        advertisingMediumId={
                                                                            position.advertising_medium_id
                                                                        }
                                                                        priceYear={
                                                                            position.price_year ??
                                                                            new Date().getFullYear()
                                                                        }
                                                                        position={{
                                                                            social_groups:
                                                                                position.social_groups,
                                                                            social_lines:
                                                                                position.social_lines,
                                                                            social_booster:
                                                                                position.social_booster,
                                                                            social_booster_model:
                                                                                position.social_booster_model ??
                                                                                'per_line',
                                                                            production_lines:
                                                                                position.production_lines ??
                                                                                [],
                                                                        }}
                                                                        mediaGross={
                                                                            totals
                                                                                ?.positions?.[
                                                                                index
                                                                            ]
                                                                                ?.media_gross
                                                                        }
                                                                        boosterAmount={
                                                                            totals
                                                                                ?.positions?.[
                                                                                index
                                                                            ]
                                                                                ?.method_result
                                                                                ?.social_media
                                                                                ?.booster_amount
                                                                        }
                                                                        fieldErrors={
                                                                            fieldErrors
                                                                        }
                                                                        canEdit={
                                                                            canEdit
                                                                        }
                                                                        onChange={(
                                                                            patch,
                                                                        ) =>
                                                                            updatePosition(
                                                                                index,
                                                                                patch,
                                                                            )
                                                                        }
                                                                    />
                                                                ) : null}

                                                                {positionRuntime.isFieldVisible(
                                                                    'position_flight_period',
                                                                ) ? (
                                                                    <div className="space-y-3">
                                                                        <FormField
                                                                            label={
                                                                                (positionFields.find(
                                                                                    (
                                                                                        field,
                                                                                    ) =>
                                                                                        field.key ===
                                                                                        'position_flight_period',
                                                                                )
                                                                                    ?.label ??
                                                                                    'Flugzeitraum') +
                                                                                (!position.period_unknown_exception &&
                                                                                positionRuntime.isFieldRequired(
                                                                                    'position_flight_period',
                                                                                )
                                                                                    ? ' *'
                                                                                    : '')
                                                                            }
                                                                            htmlFor={`flight-start-${index}`}
                                                                            hint={
                                                                                positionFields.find(
                                                                                    (
                                                                                        field,
                                                                                    ) =>
                                                                                        field.key ===
                                                                                        'position_flight_period',
                                                                                )
                                                                                    ?.help_text ??
                                                                                undefined
                                                                            }
                                                                        >
                                                                            {!position.period_unknown_exception ? (
                                                                                <div className="grid grid-cols-2 gap-2">
                                                                                    <Input
                                                                                        id={`flight-start-${index}`}
                                                                                        type="date"
                                                                                        value={
                                                                                            position.flight_period_start
                                                                                        }
                                                                                        disabled={
                                                                                            !canEdit ||
                                                                                            rulesIntegrityError !==
                                                                                                null
                                                                                        }
                                                                                        data-test={`flight-period-start-${index}`}
                                                                                        onChange={(
                                                                                            event,
                                                                                        ) =>
                                                                                            updatePosition(
                                                                                                index,
                                                                                                {
                                                                                                    flight_period_start:
                                                                                                        event
                                                                                                            .target
                                                                                                            .value,
                                                                                                    period_open:
                                                                                                        !(
                                                                                                            event
                                                                                                                .target
                                                                                                                .value &&
                                                                                                            position.flight_period_end
                                                                                                        ),
                                                                                                },
                                                                                            )
                                                                                        }
                                                                                    />
                                                                                    <Input
                                                                                        id={`flight-end-${index}`}
                                                                                        type="date"
                                                                                        value={
                                                                                            position.flight_period_end
                                                                                        }
                                                                                        disabled={
                                                                                            !canEdit ||
                                                                                            rulesIntegrityError !==
                                                                                                null
                                                                                        }
                                                                                        data-test={`flight-period-end-${index}`}
                                                                                        onChange={(
                                                                                            event,
                                                                                        ) =>
                                                                                            updatePosition(
                                                                                                index,
                                                                                                {
                                                                                                    flight_period_end:
                                                                                                        event
                                                                                                            .target
                                                                                                            .value,
                                                                                                    period_open:
                                                                                                        !(
                                                                                                            position.flight_period_start &&
                                                                                                            event
                                                                                                                .target
                                                                                                                .value
                                                                                                        ),
                                                                                                },
                                                                                            )
                                                                                        }
                                                                                    />
                                                                                </div>
                                                                            ) : (
                                                                                <p
                                                                                    className="text-muted-foreground text-sm"
                                                                                    data-test={`flight-period-hidden-${index}`}
                                                                                >
                                                                                    Flugzeitraum
                                                                                    ausgeblendet,
                                                                                    weil
                                                                                    der
                                                                                    Zeitraum
                                                                                    ausnahmsweise
                                                                                    noch
                                                                                    nicht
                                                                                    feststeht.
                                                                                </p>
                                                                            )}
                                                                        </FormField>
                                                                        <FormField
                                                                            label="Zeitraum steht ausnahmsweise noch nicht fest"
                                                                            htmlFor={`period-unknown-${index}`}
                                                                            hint="Nur in Ausnahmefällen. Standard: konkreten Einsatzzeitraum setzen. Nicht vorausgewählt (CALC-UX-01)."
                                                                        >
                                                                            <Checkbox
                                                                                id={`period-unknown-${index}`}
                                                                                data-test={`period-unknown-exception-${index}`}
                                                                                checked={
                                                                                    position.period_unknown_exception
                                                                                }
                                                                                disabled={
                                                                                    !canEdit ||
                                                                                    rulesIntegrityError !==
                                                                                        null
                                                                                }
                                                                                onCheckedChange={(
                                                                                    checked,
                                                                                ) =>
                                                                                    updatePosition(
                                                                                        index,
                                                                                        {
                                                                                            // REV-01/05: Ausnahme bewusst; period_open steuert der Payload-Builder.
                                                                                            period_unknown_exception:
                                                                                                checked ===
                                                                                                true,
                                                                                            period_unknown_reason:
                                                                                                checked ===
                                                                                                true
                                                                                                    ? position.period_unknown_reason
                                                                                                    : '',
                                                                                            period_open:
                                                                                                checked ===
                                                                                                true
                                                                                                    ? true
                                                                                                    : !(
                                                                                                          position.flight_period_start &&
                                                                                                          position.flight_period_end
                                                                                                      ),
                                                                                        },
                                                                                    )
                                                                                }
                                                                            />
                                                                        </FormField>
                                                                        {position.period_unknown_exception ? (
                                                                            <FormField
                                                                                label="Begründung zur Ausnahme"
                                                                                htmlFor={`period-unknown-reason-${index}`}
                                                                            >
                                                                                <textarea
                                                                                    id={`period-unknown-reason-${index}`}
                                                                                    data-test={`period-unknown-reason-${index}`}
                                                                                    className={
                                                                                        formTextareaClass
                                                                                    }
                                                                                    value={
                                                                                        position.period_unknown_reason
                                                                                    }
                                                                                    disabled={
                                                                                        !canEdit ||
                                                                                        rulesIntegrityError !==
                                                                                            null
                                                                                    }
                                                                                    rows={
                                                                                        2
                                                                                    }
                                                                                    onChange={(
                                                                                        event,
                                                                                    ) =>
                                                                                        updatePosition(
                                                                                            index,
                                                                                            {
                                                                                                period_unknown_reason:
                                                                                                    event
                                                                                                        .target
                                                                                                        .value,
                                                                                            },
                                                                                        )
                                                                                    }
                                                                                />
                                                                            </FormField>
                                                                        ) : null}
                                                                    </div>
                                                                ) : (
                                                                    <div className="space-y-3">
                                                                        <FormField
                                                                            label="Zeitraum steht ausnahmsweise noch nicht fest"
                                                                            htmlFor={`period-unknown-${index}`}
                                                                            hint="Nur in Ausnahmefällen. Standard: konkreten Einsatzzeitraum setzen. Nicht vorausgewählt (CALC-UX-01)."
                                                                        >
                                                                            <Checkbox
                                                                                id={`period-unknown-${index}`}
                                                                                data-test={`period-unknown-exception-${index}`}
                                                                                checked={
                                                                                    position.period_unknown_exception
                                                                                }
                                                                                disabled={
                                                                                    !canEdit ||
                                                                                    rulesIntegrityError !==
                                                                                        null
                                                                                }
                                                                                onCheckedChange={(
                                                                                    checked,
                                                                                ) =>
                                                                                    updatePosition(
                                                                                        index,
                                                                                        {
                                                                                            period_unknown_exception:
                                                                                                checked ===
                                                                                                true,
                                                                                            period_unknown_reason:
                                                                                                checked ===
                                                                                                true
                                                                                                    ? position.period_unknown_reason
                                                                                                    : '',
                                                                                            period_open:
                                                                                                checked ===
                                                                                                true
                                                                                                    ? true
                                                                                                    : !(
                                                                                                          position.flight_period_start &&
                                                                                                          position.flight_period_end
                                                                                                      ),
                                                                                        },
                                                                                    )
                                                                                }
                                                                            />
                                                                        </FormField>
                                                                        {position.period_unknown_exception ? (
                                                                            <FormField
                                                                                label="Begründung zur Ausnahme"
                                                                                htmlFor={`period-unknown-reason-${index}`}
                                                                            >
                                                                                <textarea
                                                                                    id={`period-unknown-reason-${index}`}
                                                                                    data-test={`period-unknown-reason-${index}`}
                                                                                    className={
                                                                                        formTextareaClass
                                                                                    }
                                                                                    value={
                                                                                        position.period_unknown_reason
                                                                                    }
                                                                                    disabled={
                                                                                        !canEdit ||
                                                                                        rulesIntegrityError !==
                                                                                            null
                                                                                    }
                                                                                    rows={
                                                                                        2
                                                                                    }
                                                                                    onChange={(
                                                                                        event,
                                                                                    ) =>
                                                                                        updatePosition(
                                                                                            index,
                                                                                            {
                                                                                                period_unknown_reason:
                                                                                                    event
                                                                                                        .target
                                                                                                        .value,
                                                                                            },
                                                                                        )
                                                                                    }
                                                                                />
                                                                            </FormField>
                                                                        ) : null}
                                                                    </div>
                                                                )}

                                                                {!isTkpPosition(
                                                                    position,
                                                                ) &&
                                                                !isFreePosition(
                                                                    position,
                                                                ) &&
                                                                !isSocialMedia(
                                                                    position,
                                                                ) ? (
                                                                    <>
                                                                        <PricingSettlementSection
                                                                            positionIndex={
                                                                                index
                                                                            }
                                                                            mode={
                                                                                position.pricing_settlement_mode
                                                                            }
                                                                            fixedPriceNnInput={
                                                                                position.fixed_price_nn_input
                                                                            }
                                                                            disabled={
                                                                                !canEdit
                                                                            }
                                                                            hideFixedPrice={
                                                                                !mediumSupportsFixedPriceSettlement(
                                                                                    catalog,
                                                                                    position.advertising_medium_id,
                                                                                )
                                                                            }
                                                                            showFixedPriceValidation={
                                                                                settlementValidationTouched[
                                                                                    index
                                                                                ] ===
                                                                                true
                                                                            }
                                                                            fieldError={
                                                                                fieldErrors[
                                                                                    `positions.${index}.fixed_price_nn`
                                                                                ]?.[0] ??
                                                                                fieldErrors[
                                                                                    `positions.${index}.pricing_settlement_mode`
                                                                                ]?.[0]
                                                                            }
                                                                            onModeChange={(
                                                                                pricing_settlement_mode,
                                                                            ) => {
                                                                                if (
                                                                                    pricing_settlement_mode ===
                                                                                    'fixed_price'
                                                                                ) {
                                                                                    setSettlementValidationTouched(
                                                                                        (
                                                                                            current,
                                                                                        ) => ({
                                                                                            ...current,
                                                                                            [index]: true,
                                                                                        }),
                                                                                    );
                                                                                }
                                                                                updatePosition(
                                                                                    index,
                                                                                    {
                                                                                        pricing_settlement_mode,
                                                                                    },
                                                                                );
                                                                            }}
                                                                            onFixedPriceInputChange={(
                                                                                fixed_price_nn_input,
                                                                            ) =>
                                                                                updatePosition(
                                                                                    index,
                                                                                    {
                                                                                        fixed_price_nn_input,
                                                                                    },
                                                                                )
                                                                            }
                                                                        />

                                                                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                                                            {rulesIntegrityError ? (
                                                                                <p
                                                                                    className="text-destructive text-sm sm:col-span-2 lg:col-span-3"
                                                                                    data-test={`calculation-rules-integrity-${position.client_key}`}
                                                                                    role="alert"
                                                                                >
                                                                                    {
                                                                                        rulesIntegrityError
                                                                                    }
                                                                                </p>
                                                                            ) : null}
                                                                            {visiblePositionTextFields.length >
                                                                                0 ||
                                                                            visiblePositionChoiceFields.length >
                                                                                0 ? (
                                                                                <div
                                                                                    className="space-y-3 sm:col-span-2"
                                                                                    data-test={`calculation-custom-position-fields-${position.client_key}`}
                                                                                >
                                                                                    <h3 className="text-sm font-semibold">
                                                                                        Weitere
                                                                                        Angaben
                                                                                    </h3>
                                                                                    <SchemaTextFields
                                                                                        fields={
                                                                                            visiblePositionTextFields
                                                                                        }
                                                                                        values={
                                                                                            position.custom_fields
                                                                                        }
                                                                                        errors={
                                                                                            fieldErrors
                                                                                        }
                                                                                        errorKeyPrefixes={[
                                                                                            `positions.${index}.dynamic_field_values`,
                                                                                        ]}
                                                                                        disabled={
                                                                                            !canEdit ||
                                                                                            rulesIntegrityError !==
                                                                                                null
                                                                                        }
                                                                                        idPrefix={`calc-pos-custom-${position.client_key}`}
                                                                                        onChange={(
                                                                                            key,
                                                                                            value,
                                                                                        ) =>
                                                                                            updatePosition(
                                                                                                index,
                                                                                                {
                                                                                                    custom_fields:
                                                                                                        {
                                                                                                            ...position.custom_fields,
                                                                                                            [key]: value,
                                                                                                        },
                                                                                                },
                                                                                            )
                                                                                        }
                                                                                    />
                                                                                    <SchemaChoiceFields
                                                                                        fields={
                                                                                            visiblePositionChoiceFields
                                                                                        }
                                                                                        values={
                                                                                            position.custom_choice_fields
                                                                                        }
                                                                                        errors={
                                                                                            fieldErrors
                                                                                        }
                                                                                        errorKeyPrefixes={[
                                                                                            `positions.${index}.dynamic_field_values`,
                                                                                        ]}
                                                                                        disabled={
                                                                                            !canEdit ||
                                                                                            rulesIntegrityError !==
                                                                                                null
                                                                                        }
                                                                                        idPrefix={`calc-pos-choice-${position.client_key}`}
                                                                                        onChange={(
                                                                                            key,
                                                                                            value,
                                                                                        ) =>
                                                                                            updatePosition(
                                                                                                index,
                                                                                                {
                                                                                                    custom_choice_fields:
                                                                                                        {
                                                                                                            ...position.custom_choice_fields,
                                                                                                            [key]: value,
                                                                                                        },
                                                                                                    custom_choice_touched:
                                                                                                        {
                                                                                                            ...position.custom_choice_touched,
                                                                                                            [key]: true,
                                                                                                        },
                                                                                                    custom_choice_meta:
                                                                                                        {
                                                                                                            ...position.custom_choice_meta,
                                                                                                            [key]: {
                                                                                                                initPayloadSafe: true,
                                                                                                                issue: null,
                                                                                                            },
                                                                                                        },
                                                                                                },
                                                                                            )
                                                                                        }
                                                                                    />
                                                                                </div>
                                                                            ) : null}
                                                                        </div>

                                                                        {(() => {
                                                                            // BL-P4-03c/03f/03h/03k: Hauptspot+Allonge und Tandem/Tridem im Vorlagenmodus.
                                                                            // Calendar-Vorlagen: optionale Allonge und Forced-Profile (Tandem/Tridem) erlaubt.
                                                                            const positionProfile =
                                                                                profileForMedium(
                                                                                    catalog,
                                                                                    position.advertising_medium_id,
                                                                                );
                                                                            const forcedProfile =
                                                                                isForcedProfile(
                                                                                    positionProfile,
                                                                                );
                                                                            const profileMeta =
                                                                                positionProfile
                                                                                    ? component_profiles[
                                                                                          positionProfile
                                                                                      ]
                                                                                    : undefined;

                                                                            const showForcedProfileUi =
                                                                                forcedProfile;
                                                                            const showOptionalComponentsUi =
                                                                                !forcedProfile &&
                                                                                position
                                                                                    .components
                                                                                    .length >
                                                                                    0;

                                                                            return (
                                                                                <div className="space-y-2">
                                                                                    {!forcedProfile &&
                                                                                    mediumSupportsSpotComponents(
                                                                                        catalog,
                                                                                        position.advertising_medium_id,
                                                                                    ) &&
                                                                                    position
                                                                                        .components
                                                                                        .length ===
                                                                                        0 &&
                                                                                    canEdit ? (
                                                                                        <Button
                                                                                            type="button"
                                                                                            variant="outline"
                                                                                            size="sm"
                                                                                            data-test={`spot-components-activate-${index}`}
                                                                                            onClick={() => {
                                                                                                const rule =
                                                                                                    ruleFor(
                                                                                                        catalog,
                                                                                                        position.inventory_id,
                                                                                                        position.advertising_medium_id,
                                                                                                    );
                                                                                                const next =
                                                                                                    activateComponentsFromLength(
                                                                                                        position.length_seconds,
                                                                                                    );
                                                                                                updatePosition(
                                                                                                    index,
                                                                                                    {
                                                                                                        components:
                                                                                                            next,
                                                                                                        length_seconds:
                                                                                                            totalComponentLength(
                                                                                                                next,
                                                                                                            ),
                                                                                                        component_calculation_strategy:
                                                                                                            position.component_calculation_strategy ??
                                                                                                            resolveStrategyFromRule(
                                                                                                                rule?.component_calculation_strategy,
                                                                                                            ),
                                                                                                    },
                                                                                                );
                                                                                            }}
                                                                                        >
                                                                                            Spot-Komponenten
                                                                                            aktivieren
                                                                                        </Button>
                                                                                    ) : null}
                                                                                    {showForcedProfileUi ||
                                                                                    showOptionalComponentsUi ? (
                                                                                        <SpotComponentsSection
                                                                                            positionIndex={
                                                                                                index
                                                                                            }
                                                                                            profile={
                                                                                                showForcedProfileUi
                                                                                                    ? positionProfile
                                                                                                    : null
                                                                                            }
                                                                                            profileLabel={
                                                                                                showForcedProfileUi
                                                                                                    ? profileMeta?.label
                                                                                                    : undefined
                                                                                            }
                                                                                            profileMeta={
                                                                                                showForcedProfileUi &&
                                                                                                profileMeta
                                                                                                    ? {
                                                                                                          unit_label:
                                                                                                              profileMeta.unit_label,
                                                                                                          unit_count:
                                                                                                              profileMeta.unit_count,
                                                                                                          slots: profileMeta.slots,
                                                                                                      }
                                                                                                    : undefined
                                                                                            }
                                                                                            unitCount={positionUnitCount(
                                                                                                position,
                                                                                            )}
                                                                                            components={
                                                                                                position.components
                                                                                            }
                                                                                            strategy={
                                                                                                position.component_calculation_strategy ??
                                                                                                'shared_total_length'
                                                                                            }
                                                                                            canEdit={
                                                                                                canEdit
                                                                                            }
                                                                                            positionMediaGross={
                                                                                                displayTotals
                                                                                                    ?.positions?.[
                                                                                                    index
                                                                                                ]
                                                                                                    ?.media_gross
                                                                                            }
                                                                                            componentResults={
                                                                                                displayTotals
                                                                                                    ?.positions?.[
                                                                                                    index
                                                                                                ]
                                                                                                    ?.components
                                                                                            }
                                                                                            lengthIndex={
                                                                                                displayTotals
                                                                                                    ?.positions?.[
                                                                                                    index
                                                                                                ]
                                                                                                    ?.length_index
                                                                                            }
                                                                                            errors={
                                                                                                fieldErrors
                                                                                            }
                                                                                            onChange={(
                                                                                                components,
                                                                                            ) =>
                                                                                                updatePosition(
                                                                                                    index,
                                                                                                    {
                                                                                                        components,
                                                                                                        length_seconds:
                                                                                                            totalComponentLength(
                                                                                                                components,
                                                                                                            ),
                                                                                                    },
                                                                                                )
                                                                                            }
                                                                                            onDeactivate={() =>
                                                                                                updatePosition(
                                                                                                    index,
                                                                                                    {
                                                                                                        components:
                                                                                                            [],
                                                                                                        component_calculation_strategy:
                                                                                                            null,
                                                                                                    },
                                                                                                )
                                                                                            }
                                                                                        />
                                                                                    ) : null}
                                                                                </div>
                                                                            );
                                                                        })()}

                                                                        {(() => {
                                                                            const positionProfile =
                                                                                profileForMedium(
                                                                                    catalog,
                                                                                    position.advertising_medium_id,
                                                                                );
                                                                            const profileMeta =
                                                                                positionProfile
                                                                                    ? component_profiles[
                                                                                          positionProfile
                                                                                      ]
                                                                                    : undefined;

                                                                            if (
                                                                                !profileMeta
                                                                            ) {
                                                                                return null;
                                                                            }

                                                                            return (
                                                                                <p
                                                                                    className="text-muted-foreground text-xs"
                                                                                    data-test={`spot-units-hint-${index}`}
                                                                                >
                                                                                    {
                                                                                        profileMeta.unit_label
                                                                                    }{' '}
                                                                                    (Spot-Anzahlen
                                                                                    unten
                                                                                    entsprechen{' '}
                                                                                    {
                                                                                        profileMeta.unit_label
                                                                                    }
                                                                                    )
                                                                                </p>
                                                                            );
                                                                        })()}

                                                                        {isCalendarCalculationMethod(
                                                                            position.calculation_method_key,
                                                                        ) ? (
                                                                            <SpotCalendarPlanner
                                                                                positionIndex={
                                                                                    index
                                                                                }
                                                                                entries={
                                                                                    position.planner_entries
                                                                                }
                                                                                canEdit={
                                                                                    canEdit
                                                                                }
                                                                                fieldErrors={
                                                                                    fieldErrors
                                                                                }
                                                                                entryTotals={
                                                                                    displayTotals
                                                                                        ?.positions[
                                                                                        index
                                                                                    ]
                                                                                        ?.planner_entries
                                                                                }
                                                                                positionMediaGross={
                                                                                    displayTotals
                                                                                        ?.positions[
                                                                                        index
                                                                                    ]
                                                                                        ?.media_gross
                                                                                }
                                                                                priceListHours={
                                                                                    catalog
                                                                                        .price_list_hours_by_id?.[
                                                                                        String(
                                                                                            position.expected_price_list_id ??
                                                                                                '',
                                                                                        )
                                                                                    ] ??
                                                                                    []
                                                                                }
                                                                                priceYear={
                                                                                    position.price_year
                                                                                }
                                                                                schedules={schedulesForPosition(
                                                                                    swfSchedules,
                                                                                    position.advertising_medium_id,
                                                                                    position.inventory_id,
                                                                                )}
                                                                                onChange={(
                                                                                    planner_entries,
                                                                                ) =>
                                                                                    updatePosition(
                                                                                        index,
                                                                                        {
                                                                                            planner_entries,
                                                                                            total_spot_count:
                                                                                                totalPlannerSpotCount(
                                                                                                    planner_entries,
                                                                                                ),
                                                                                        },
                                                                                    )
                                                                                }
                                                                            />
                                                                        ) : (
                                                                            <PriceTimeRanges
                                                                                positionIndex={
                                                                                    index
                                                                                }
                                                                                ranges={
                                                                                    position.time_ranges
                                                                                }
                                                                                dayGroups={
                                                                                    dayGroups
                                                                                }
                                                                                canEdit={
                                                                                    canEdit
                                                                                }
                                                                                fieldErrors={
                                                                                    fieldErrors
                                                                                }
                                                                                rangeTotals={
                                                                                    displayTotals
                                                                                        ?.positions[
                                                                                        index
                                                                                    ]
                                                                                        ?.time_ranges
                                                                                }
                                                                                legacyTotalSpotCount={
                                                                                    position.needs_spot_redistribution
                                                                                        ? position.total_spot_count
                                                                                        : null
                                                                                }
                                                                                needsRedistribution={
                                                                                    position.needs_spot_redistribution
                                                                                }
                                                                                schedules={schedulesForPosition(
                                                                                    swfSchedules,
                                                                                    position.advertising_medium_id,
                                                                                    position.inventory_id,
                                                                                )}
                                                                                onChange={(
                                                                                    time_ranges,
                                                                                ) =>
                                                                                    updatePosition(
                                                                                        index,
                                                                                        {
                                                                                            time_ranges,
                                                                                            total_spot_count:
                                                                                                totalSpotCount(
                                                                                                    time_ranges,
                                                                                                ),
                                                                                        },
                                                                                    )
                                                                                }
                                                                            />
                                                                        )}

                                                                        {displayTotals
                                                                            ?.positions[
                                                                            index
                                                                        ] &&
                                                                        !previewLoading ? (
                                                                            <PositionPriceSummary
                                                                                positionIndex={
                                                                                    index
                                                                                }
                                                                                averageSecondPrice={
                                                                                    displayTotals
                                                                                        .positions[
                                                                                        index
                                                                                    ]
                                                                                        .average_second_price
                                                                                }
                                                                                mediaGross={
                                                                                    displayTotals
                                                                                        .positions[
                                                                                        index
                                                                                    ]
                                                                                        .media_gross
                                                                                }
                                                                                nnInvest={
                                                                                    displayTotals
                                                                                        .positions[
                                                                                        index
                                                                                    ]
                                                                                        .nn_invest
                                                                                }
                                                                                pricingSettlementMode={
                                                                                    displayTotals
                                                                                        .positions[
                                                                                        index
                                                                                    ]
                                                                                        .pricing_settlement_mode
                                                                                }
                                                                                effectivePayFactorPercent={
                                                                                    displayTotals
                                                                                        .positions[
                                                                                        index
                                                                                    ]
                                                                                        .effective_pay_factor_percent
                                                                                }
                                                                                effectiveDiscountPercent={
                                                                                    displayTotals
                                                                                        .positions[
                                                                                        index
                                                                                    ]
                                                                                        .effective_discount_percent
                                                                                }
                                                                                effectiveDiscountBeforeAePercent={
                                                                                    displayTotals
                                                                                        .positions[
                                                                                        index
                                                                                    ]
                                                                                        .effective_discount_before_ae_percent
                                                                                }
                                                                                aeAmount={
                                                                                    displayTotals
                                                                                        .positions[
                                                                                        index
                                                                                    ]
                                                                                        .ae_amount
                                                                                }
                                                                                afterOrderDiscount={
                                                                                    displayTotals
                                                                                        .positions[
                                                                                        index
                                                                                    ]
                                                                                        .after_order_discount
                                                                                }
                                                                            />
                                                                        ) : previewLoading ? (
                                                                            <LoadingState
                                                                                label="Berechnet"
                                                                                data-test="preview-loading"
                                                                            />
                                                                        ) : null}
                                                                        {displayTotals
                                                                            ?.positions[
                                                                            index
                                                                        ]
                                                                            ?.length_index_meta &&
                                                                        !previewLoading ? (
                                                                            <p
                                                                                className="text-muted-foreground text-sm"
                                                                                data-test="spot-length-index-explanation"
                                                                            >
                                                                                Spotlängenindex:{' '}
                                                                                {
                                                                                    displayTotals
                                                                                        .positions[
                                                                                        index
                                                                                    ]
                                                                                        .length_index
                                                                                }
                                                                                {
                                                                                    ' · '
                                                                                }
                                                                                Preisjahr{' '}
                                                                                {displayTotals
                                                                                    .positions[
                                                                                    index
                                                                                ]
                                                                                    .length_index_meta
                                                                                    ?.spot_length_index_year ??
                                                                                    position.price_year}
                                                                                {
                                                                                    ' · '
                                                                                }
                                                                                {displayTotals
                                                                                    .positions[
                                                                                    index
                                                                                ]
                                                                                    .length_index_meta
                                                                                    ?.spot_length_index_scope_label ??
                                                                                    'Staffel'}
                                                                                {displayTotals
                                                                                    .positions[
                                                                                    index
                                                                                ]
                                                                                    .length_index_meta
                                                                                    ?.spot_length_index_version
                                                                                    ? ` · Version ${displayTotals.positions[index].length_index_meta?.spot_length_index_version}`
                                                                                    : ''}
                                                                                {
                                                                                    ' · '
                                                                                }
                                                                                Länge{' '}
                                                                                {
                                                                                    position.length_seconds
                                                                                }{' '}
                                                                                s
                                                                            </p>
                                                                        ) : null}
                                                                    </>
                                                                ) : null}
                                                            </>
                                                        )}

                                                        {hasManualPositionIds(
                                                            position,
                                                        ) ? (
                                                            <div
                                                                className="border-border/60 space-y-3 border-t pt-6"
                                                                data-test={`position-discounts-panel-${index}`}
                                                            >
                                                                <p className="text-muted-foreground text-sm">
                                                                    Bruttoausgangswert{' '}
                                                                    <span className="text-foreground font-medium">
                                                                        {displayTotals &&
                                                                        !previewLoading &&
                                                                        displayTotals
                                                                            .positions[
                                                                            index
                                                                        ]
                                                                            ?.media_gross
                                                                            ? money(
                                                                                  displayTotals
                                                                                      .positions[
                                                                                      index
                                                                                  ]
                                                                                      .media_gross,
                                                                              )
                                                                            : previewLoading
                                                                              ? '…'
                                                                              : '–'}
                                                                    </span>
                                                                </p>
                                                                {isFixedPriceSettlement(
                                                                    position.pricing_settlement_mode,
                                                                ) ? (
                                                                    <p
                                                                        className="text-muted-foreground text-sm"
                                                                        data-test={`position-discounts-fixed-hint-${index}`}
                                                                    >
                                                                        Im
                                                                        Festpreismodus
                                                                        werden
                                                                        Positionsrabatte
                                                                        nicht
                                                                        angewendet
                                                                        (Eingaben
                                                                        bleiben
                                                                        für
                                                                        einen
                                                                        Wechsel
                                                                        zurück
                                                                        gespeichert).
                                                                    </p>
                                                                ) : null}
                                                                <DiscountListEditor
                                                                    title={`Positionsrabatte – ${positionElementLabel(position, catalog)}`}
                                                                    description="Individuelle Rabatte nur für dieses Werbeelement; werden vor dem Gesamtrabatt nacheinander gerechnet."
                                                                    discounts={
                                                                        position.position_discounts
                                                                    }
                                                                    types={
                                                                        discountTypes
                                                                    }
                                                                    canEdit={
                                                                        canEdit
                                                                    }
                                                                    disabled={positionDiscountsEditorDisabled(
                                                                        position,
                                                                        catalog,
                                                                        (
                                                                            displayTotals
                                                                                ?.positions[
                                                                                index
                                                                            ]
                                                                                ?.production_lines ??
                                                                            []
                                                                        ).some(
                                                                            (
                                                                                line,
                                                                            ) =>
                                                                                line.is_discountable ===
                                                                                true,
                                                                        ),
                                                                    )}
                                                                    fieldPrefix={`positions.${index}.position_discounts`}
                                                                    fieldErrors={
                                                                        fieldErrors
                                                                    }
                                                                    breakdown={
                                                                        displayTotals
                                                                            ?.positions[
                                                                            index
                                                                        ]
                                                                            ?.position_discounts
                                                                    }
                                                                    onChange={(
                                                                        position_discounts,
                                                                    ) =>
                                                                        updatePosition(
                                                                            index,
                                                                            {
                                                                                position_discounts,
                                                                            },
                                                                        )
                                                                    }
                                                                />
                                                                {displayTotals
                                                                    ?.positions[
                                                                    index
                                                                ]
                                                                    ?.after_position_discount ? (
                                                                    <p
                                                                        className="text-sm"
                                                                        data-test={`position-after-discount-${index}`}
                                                                    >
                                                                        Media-Netto
                                                                        nach
                                                                        Positionsrabatten{' '}
                                                                        <span className="font-medium">
                                                                            {money(
                                                                                displayTotals
                                                                                    .positions[
                                                                                    index
                                                                                ]
                                                                                    .after_position_discount,
                                                                            )}
                                                                        </span>
                                                                    </p>
                                                                ) : null}
                                                            </div>
                                                        ) : null}
                                                    </CardContent>
                                                </Card>
                                            </section>
                                        );
                                    })}
                                    {canEdit ? (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            className="w-full border-dashed"
                                            data-test="add-manual-position"
                                            onClick={() => {
                                                const previous =
                                                    positions[
                                                        positions.length - 1
                                                    ] ?? null;
                                                const next = nextManualPosition(
                                                    previous,
                                                    catalog,
                                                    oaTkpCapabilityEnabled,
                                                );
                                                setPositions([
                                                    ...positions,
                                                    withForcedProfileComponentsIfNeeded(
                                                        next,
                                                        catalog,
                                                        component_profiles,
                                                    ),
                                                ]);
                                            }}
                                        >
                                            Werbeelement hinzufügen
                                        </Button>
                                    ) : null}
                                </div>
                            )
                        ) : null}

                        {step === 2 ? (
                            isBudgetSetup ? (
                                <div className="space-y-6">
                                    <BudgetConditionsStep
                                        budgetElements={budgetElements}
                                        inventories={catalog.inventories}
                                        catalogRules={catalog.rules}
                                        budgetPositionDiscounts={
                                            budgetPositionDiscounts
                                        }
                                        orderDiscounts={orderDiscounts}
                                        aeEnabled={aeEnabled}
                                        discountTypes={discountTypes}
                                        canEdit={canEdit}
                                        fieldErrors={fieldErrors}
                                        onBudgetPositionDiscountsChange={(
                                            discounts,
                                        ) => {
                                            setBudgetPositionDiscounts(
                                                discounts,
                                            );
                                            markBudgetInputsChanged();
                                        }}
                                        onOrderDiscountsChange={(discounts) => {
                                            setOrderDiscounts(discounts);
                                            markBudgetInputsChanged();
                                        }}
                                        onAeEnabledChange={(enabled) => {
                                            setAeEnabled(enabled);
                                            markBudgetInputsChanged();
                                        }}
                                    />
                                    {proposalStatus === 'stale' ? (
                                        <StatusBanner data-test="budget-stale-hint">
                                            Die Eingaben haben sich geändert.
                                            Berechne den Vorschlag neu, bevor du
                                            ihn übernimmst.
                                        </StatusBanner>
                                    ) : null}
                                </div>
                            ) : (
                                <div className="space-y-6">
                                    <Card
                                        className={wizardCardClass}
                                        data-test="position-discounts-summary"
                                    >
                                        <CardHeader
                                            className={wizardCardHeaderClass}
                                        >
                                            <CardTitle
                                                className={wizardCardTitleClass}
                                            >
                                                Positionsrabatte
                                                (Zusammenfassung)
                                            </CardTitle>
                                        </CardHeader>
                                        <CardContent
                                            className={`${wizardCardContentClass} space-y-3`}
                                        >
                                            <p className="text-muted-foreground text-sm">
                                                Individuelle Rabatte werden
                                                unter „2. Werbeelemente“
                                                gepflegt. Hier nur Übersicht –
                                                keine zweite Berechnung oder
                                                Bearbeitung.
                                            </p>
                                            <ul className="space-y-2 text-sm">
                                                {positions.map(
                                                    (position, index) => {
                                                        if (
                                                            !hasManualPositionIds(
                                                                position,
                                                            )
                                                        ) {
                                                            return null;
                                                        }

                                                        const applied =
                                                            payloadDiscounts(
                                                                position.position_discounts,
                                                            );
                                                        const result =
                                                            displayTotals
                                                                ?.positions[
                                                                index
                                                            ];

                                                        return (
                                                            <li
                                                                key={`pos-disc-sum-${position.client_key}`}
                                                                className="border-border/60 rounded-lg border p-3"
                                                                data-test={`position-discounts-summary-${index}`}
                                                            >
                                                                <p className="font-medium">
                                                                    {positionElementLabel(
                                                                        position,
                                                                        catalog,
                                                                    )}
                                                                </p>
                                                                <p className="text-muted-foreground mt-1">
                                                                    Media-Brutto{' '}
                                                                    {result?.media_gross
                                                                        ? money(
                                                                              result.media_gross,
                                                                          )
                                                                        : '–'}
                                                                    {applied.length >
                                                                    0
                                                                        ? ` · ${applied
                                                                              .map(
                                                                                  (
                                                                                      d,
                                                                                  ) =>
                                                                                      `${d.percent} %`,
                                                                              )
                                                                              .join(
                                                                                  ' + ',
                                                                              )}`
                                                                        : ' · keine Positionsrabatte'}
                                                                    {result?.after_position_discount
                                                                        ? ` → Media-Netto ${money(result.after_position_discount)}`
                                                                        : ''}
                                                                </p>
                                                            </li>
                                                        );
                                                    },
                                                )}
                                            </ul>
                                        </CardContent>
                                    </Card>
                                    {positions.map((position, index) => {
                                        // Produktion bleibt unter Konditionen; Positionsrabatte unter Werbeelemente.
                                        if (!hasManualPositionIds(position)) {
                                            return null;
                                        }

                                        if (isSocialMedia(position)) {
                                            return null;
                                        }

                                        const inventory =
                                            catalog.inventories.find(
                                                (item) =>
                                                    item.id ===
                                                    position.inventory_id,
                                            );

                                        return (
                                            <Card
                                                key={`cond-prod-${position.client_key}`}
                                                className={wizardCardClass}
                                            >
                                                <CardHeader
                                                    className={
                                                        wizardCardHeaderClass
                                                    }
                                                >
                                                    <CardTitle
                                                        className={`${wizardCardTitleClass} flex items-center gap-2`}
                                                    >
                                                        <LogoSlot
                                                            name={positionElementLabel(
                                                                position,
                                                                catalog,
                                                            )}
                                                            logoPath={
                                                                inventory?.logo_path
                                                            }
                                                        />
                                                        Produktion –{' '}
                                                        {positionElementLabel(
                                                            position,
                                                            catalog,
                                                        )}
                                                    </CardTitle>
                                                </CardHeader>
                                                <CardContent
                                                    className={`${wizardCardContentClass} space-y-4`}
                                                >
                                                    <ProductionLinesEditor
                                                        positionIndex={index}
                                                        lines={
                                                            position.production_lines ??
                                                            []
                                                        }
                                                        results={
                                                            productionPreviewTotals
                                                                ?.positions[
                                                                index
                                                            ]?.production_lines
                                                        }
                                                        canEdit={canEdit}
                                                        supported={productionSupported(
                                                            {
                                                                mediumKind:
                                                                    catalog.media.find(
                                                                        (
                                                                            item,
                                                                        ) =>
                                                                            item.id ===
                                                                            position.advertising_medium_id,
                                                                    )?.kind,
                                                                mediumCode:
                                                                    catalog.media.find(
                                                                        (
                                                                            item,
                                                                        ) =>
                                                                            item.id ===
                                                                            position.advertising_medium_id,
                                                                    )?.code,
                                                                methodKey:
                                                                    position.calculation_method_key,
                                                                settlementMode:
                                                                    position.pricing_settlement_mode,
                                                            },
                                                        )}
                                                        previewLoading={
                                                            previewLoading
                                                        }
                                                        error={
                                                            fieldErrors[
                                                                `positions.${index}.production_lines`
                                                            ]?.[0]
                                                        }
                                                        fieldErrors={
                                                            fieldErrors
                                                        }
                                                        onChange={(
                                                            production_lines,
                                                        ) =>
                                                            updatePosition(
                                                                index,
                                                                {
                                                                    production_lines,
                                                                },
                                                            )
                                                        }
                                                    />
                                                </CardContent>
                                            </Card>
                                        );
                                    })}
                                    <Card className={wizardCardClass}>
                                        <CardHeader
                                            className={wizardCardHeaderClass}
                                        >
                                            <CardTitle
                                                className={wizardCardTitleClass}
                                            >
                                                Auftragskonditionen
                                            </CardTitle>
                                        </CardHeader>
                                        <CardContent
                                            className={wizardCardContentClass}
                                        >
                                            <div className="space-y-4">
                                                <DiscountListEditor
                                                    title="Rabatte auf den Gesamtauftrag"
                                                    description="Diese Rabatte werden nach den Rabatten der einzelnen Werbeelemente auf die verbleibende Auftragssumme angewendet."
                                                    discounts={orderDiscounts}
                                                    types={discountTypes}
                                                    canEdit={canEdit}
                                                    fieldPrefix="order_discounts"
                                                    fieldErrors={fieldErrors}
                                                    breakdown={
                                                        displayTotals?.order_discounts
                                                    }
                                                    onChange={setOrderDiscounts}
                                                />
                                                <label className="flex items-start gap-3 text-sm">
                                                    <Checkbox
                                                        id="ae-enabled"
                                                        data-test="ae-enabled"
                                                        className="mt-0.5"
                                                        checked={aeEnabled}
                                                        disabled={!canEdit}
                                                        onCheckedChange={(
                                                            checked,
                                                        ) =>
                                                            setAeEnabled(
                                                                checked ===
                                                                    true,
                                                            )
                                                        }
                                                    />
                                                    <span>
                                                        <span className="font-medium">
                                                            15 % AE
                                                            berücksichtigen
                                                        </span>
                                                        <span className="text-muted-foreground mt-1 block text-xs">
                                                            Bei Normalpositionen
                                                            wird AE nach allen
                                                            Positions- und
                                                            Auftragsrabatten nur
                                                            auf den AE-fähigen
                                                            Anteil angewendet.
                                                            Bei
                                                            Festpreispositionen
                                                            wird AE aus dem
                                                            N/N-Festpreis
                                                            rückwärts
                                                            ausgewiesen, ohne
                                                            den Festpreis zu
                                                            ändern.
                                                            {displayTotals?.ae_eligible_base
                                                                ? ` Berechnungsbasis ${money(displayTotals.ae_eligible_base)}.`
                                                                : ''}
                                                        </span>
                                                    </span>
                                                </label>
                                                {displayTotals &&
                                                !previewLoading ? (
                                                    <div
                                                        className="border-border/60 space-y-2 border-t pt-4 text-sm"
                                                        data-test="step-3-totals"
                                                    >
                                                        <p>
                                                            Ausgangssumme für
                                                            Auftragsrabatte{' '}
                                                            <span className="font-medium">
                                                                {money(
                                                                    displayTotals.after_position_discount_total ??
                                                                        displayTotals.media_gross,
                                                                )}
                                                            </span>
                                                        </p>
                                                        {aeEnabled ||
                                                        Number(
                                                            displayTotals.ae_total,
                                                        ) > 0 ? (
                                                            <p>
                                                                AE-Abzug{' '}
                                                                <span
                                                                    className="font-medium"
                                                                    data-test="ae-deduction"
                                                                >
                                                                    {money(
                                                                        displayTotals.ae_total,
                                                                    )}
                                                                </span>
                                                            </p>
                                                        ) : null}
                                                        <p className="font-medium">
                                                            Netto-Endsumme{' '}
                                                            <span
                                                                className="text-primary text-base"
                                                                data-test="preview-net-total"
                                                            >
                                                                {money(
                                                                    displayTotals.nn_invest,
                                                                )}
                                                            </span>
                                                        </p>
                                                    </div>
                                                ) : previewLoading ? (
                                                    <LoadingState
                                                        label="Berechnet"
                                                        data-test="preview-loading"
                                                    />
                                                ) : null}
                                            </div>
                                        </CardContent>
                                    </Card>
                                    {isBudgetSetup &&
                                    proposalStatus === 'stale' ? (
                                        <StatusBanner data-test="budget-stale-hint">
                                            Die Konditionen haben sich geändert.
                                            Optimiere den Vorschlag erneut, um
                                            das Zielbudget bestmöglich
                                            auszuschöpfen.
                                        </StatusBanner>
                                    ) : null}
                                </div>
                            )
                        ) : null}

                        {step === 3 ? (
                            isBudgetSetup ? (
                                <BudgetProposalResultStep
                                    proposal={proposal}
                                    proposalStatus={proposalStatus}
                                    proposalLoading={proposalLoading}
                                    busy={busy}
                                    onApply={takeProposal}
                                    onEditInputs={() => setStep(0)}
                                    onRecalculate={() => void createProposal()}
                                    showApplyHint={isBudgetSetup}
                                />
                            ) : (
                                <Card className={wizardCardClass}>
                                    <CardHeader
                                        className={`${wizardCardHeaderClass} flex flex-row items-center justify-between gap-3`}
                                    >
                                        <CardTitle
                                            className={wizardCardTitleClass}
                                        >
                                            Zusammenfassung
                                        </CardTitle>
                                        {/*
                                          PO-CALC-TKP-1D3b: Create nur bei persistierter Kalkulation.
                                          Der Dialog lädt gespeicherte Positionen vom Server (Spot/OA/Mixed).
                                          Preview-only / ungespeicherte OA-Drafts haben keine calculation.id
                                          bzw. erscheinen nicht in der Adoption-API – kein produktiver Handoff.
                                        */}
                                        {calculation?.id &&
                                        canCreateDispoOrder ? (
                                            <DispoOrderCreateAction
                                                calculationId={calculation.id}
                                                revision={dispoOrderRevision}
                                            />
                                        ) : null}
                                    </CardHeader>
                                    <CardContent
                                        className={`${wizardCardContentClass} space-y-4 text-sm`}
                                    >
                                        {summary ? (
                                            <>
                                                <dl className="grid gap-2 sm:grid-cols-2">
                                                    <SummaryDetail
                                                        label="Media-Brutto"
                                                        value={money(
                                                            summary.media_gross,
                                                        )}
                                                    />
                                                    <SummaryDetail
                                                        label="Rabatte Werbeelemente"
                                                        value={money(
                                                            summary.position_discount_total,
                                                        )}
                                                    />
                                                    <SummaryDetail
                                                        label="Rabatte Auftrag"
                                                        value={money(
                                                            summary.order_discount_total,
                                                        )}
                                                    />
                                                    <SummaryDetail
                                                        label="AE gesamt"
                                                        value={money(
                                                            summary.ae_total,
                                                        )}
                                                    />
                                                    <SummaryDetail
                                                        label="N/N-Invest"
                                                        value={money(
                                                            summary.nn_invest,
                                                        )}
                                                        emphasis
                                                    />
                                                    {summary.target_budget_nn ? (
                                                        <SummaryDetail
                                                            label="Zielbudget"
                                                            value={money(
                                                                summary.target_budget_nn,
                                                            )}
                                                        />
                                                    ) : null}
                                                </dl>
                                                {summary.positions.map(
                                                    (position) => (
                                                        <section
                                                            key={
                                                                position.inventory_name
                                                            }
                                                            className="rounded-lg border p-4"
                                                        >
                                                            <p className="font-medium">
                                                                {
                                                                    position.inventory_name
                                                                }{' '}
                                                                ·{' '}
                                                                {
                                                                    position.spot_method
                                                                }{' '}
                                                                · Preisliste{' '}
                                                                {
                                                                    position.price_list_version
                                                                }
                                                            </p>
                                                            <p className="text-muted-foreground mt-1">
                                                                {position.spot_method ===
                                                                'free_position' ? (
                                                                    <>
                                                                        Freie
                                                                        Preisposition
                                                                        · Brutto{' '}
                                                                        {money(
                                                                            position.media_gross,
                                                                        )}{' '}
                                                                        · N/N{' '}
                                                                        {money(
                                                                            position.nn_invest,
                                                                        )}
                                                                    </>
                                                                ) : position.spot_method ===
                                                                      'tkp' ||
                                                                  (
                                                                      position as {
                                                                          calculation_method_key?: string;
                                                                      }
                                                                  )
                                                                      .calculation_method_key ===
                                                                      'tkp' ? (
                                                                    <>
                                                                        TKP-Position
                                                                        · Brutto{' '}
                                                                        {money(
                                                                            position.media_gross,
                                                                        )}{' '}
                                                                        · N/N{' '}
                                                                        {money(
                                                                            position.nn_invest,
                                                                        )}
                                                                    </>
                                                                ) : (
                                                                    <>
                                                                        {
                                                                            position.total_spot_count
                                                                        }{' '}
                                                                        Spots à{' '}
                                                                        {
                                                                            position.length_seconds
                                                                        }
                                                                        s ·
                                                                        Pos.-Rab.{' '}
                                                                        {
                                                                            position.position_discount_percent
                                                                        }
                                                                        % · AE{' '}
                                                                        {
                                                                            position.ae_percent
                                                                        }
                                                                        %
                                                                    </>
                                                                )}
                                                            </p>
                                                            <ul className="text-muted-foreground mt-2 list-inside list-disc">
                                                                {(position.spot_method ===
                                                                    'tkp' ||
                                                                position.spot_method ===
                                                                    'free_position'
                                                                    ? []
                                                                    : position
                                                                            .time_ranges
                                                                            ?.length
                                                                      ? position.time_ranges
                                                                      : []
                                                                ).map(
                                                                    (range) => (
                                                                        <li
                                                                            key={`${range.start_hour}-${range.end_hour_exclusive}-${range.day_group}`}
                                                                        >
                                                                            {String(
                                                                                range.start_hour,
                                                                            ).padStart(
                                                                                2,
                                                                                '0',
                                                                            )}
                                                                            :00–
                                                                            {String(
                                                                                range.end_hour_exclusive -
                                                                                    1,
                                                                            ).padStart(
                                                                                2,
                                                                                '0',
                                                                            )}
                                                                            :59,{' '}
                                                                            {
                                                                                range.day_group
                                                                            }
                                                                            ,{' '}
                                                                            {
                                                                                range.spot_count
                                                                            }{' '}
                                                                            Spots
                                                                            {range.range_gross
                                                                                ? ` · ${money(range.range_gross)}`
                                                                                : ''}
                                                                        </li>
                                                                    ),
                                                                )}
                                                            </ul>
                                                            <p className="mt-2">
                                                                {money(
                                                                    position.media_gross,
                                                                )}{' '}
                                                                Brutto ·{' '}
                                                                {money(
                                                                    position.nn_invest,
                                                                )}{' '}
                                                                N/N
                                                            </p>
                                                        </section>
                                                    ),
                                                )}
                                            </>
                                        ) : displayTotals ? (
                                            <>
                                                <dl className="grid gap-2 sm:grid-cols-2">
                                                    <SummaryDetail
                                                        label="Media-Brutto"
                                                        value={money(
                                                            displayTotals.media_gross,
                                                        )}
                                                    />
                                                    <SummaryDetail
                                                        label="Rabatte Werbeelemente"
                                                        value={money(
                                                            displayTotals.position_discount_total,
                                                        )}
                                                    />
                                                    <SummaryDetail
                                                        label="Rabatte Auftrag"
                                                        value={money(
                                                            displayTotals.order_discount_total,
                                                        )}
                                                    />
                                                    <SummaryDetail
                                                        label="AE gesamt"
                                                        value={money(
                                                            displayTotals.ae_total,
                                                        )}
                                                    />
                                                    <SummaryDetail
                                                        label="N/N-Invest"
                                                        value={money(
                                                            displayTotals.nn_invest,
                                                        )}
                                                        emphasis
                                                    />
                                                    {displayTotals.target_budget_nn ? (
                                                        <SummaryDetail
                                                            label="Zielbudget"
                                                            value={money(
                                                                displayTotals.target_budget_nn,
                                                            )}
                                                        />
                                                    ) : null}
                                                </dl>
                                                {displayTotals.target_budget_nn &&
                                                displayTotals.budget_delta !==
                                                    null ? (
                                                    <p className="text-muted-foreground">
                                                        {Number(
                                                            displayTotals.budget_delta,
                                                        ) >= 0
                                                            ? `Rest ${money(displayTotals.budget_delta)}`
                                                            : `Überschreitung ${money(Math.abs(Number(displayTotals.budget_delta)))}`}
                                                    </p>
                                                ) : null}
                                                {displayTotals.requires_special_approval ? (
                                                    <StatusBanner tone="warning">
                                                        Sonderfreigabe
                                                        erforderlich.
                                                    </StatusBanner>
                                                ) : null}
                                                {positions.map(
                                                    (position, index) => {
                                                        const result =
                                                            displayTotals
                                                                .positions[
                                                                index
                                                            ];

                                                        return (
                                                            <section
                                                                key={
                                                                    position.client_key
                                                                }
                                                                className="rounded-lg border p-4"
                                                            >
                                                                <p className="font-medium">
                                                                    {positionInventoryName(
                                                                        position,
                                                                        catalog,
                                                                    )}
                                                                </p>
                                                                <p className="text-muted-foreground mt-1">
                                                                    {isFreePosition(
                                                                        position,
                                                                    ) ? (
                                                                        <>
                                                                            Freie
                                                                            Preisposition
                                                                            {result?.media_gross
                                                                                ? ` · Preis ${money(result.media_gross)}`
                                                                                : ''}
                                                                            {result?.nn_invest
                                                                                ? ` · N/N ${money(result.nn_invest)}`
                                                                                : ''}
                                                                        </>
                                                                    ) : isTkpPosition(
                                                                          position,
                                                                      ) ? (
                                                                        <>
                                                                            Methode
                                                                            TKP
                                                                            ·{' '}
                                                                            {position.impressions_input !==
                                                                            ''
                                                                                ? `${formatImpressions(Number(position.impressions_input) || 0)} Impressions`
                                                                                : 'Impressions offen'}
                                                                            {result
                                                                                ?.method_result
                                                                                ?.tkp
                                                                                ?.final_tkp
                                                                                ? ` · TKP ${formatTkpDisplay(result.method_result.tkp.final_tkp)}`
                                                                                : ''}
                                                                            {result?.media_gross
                                                                                ? ` · Brutto ${money(result.media_gross)}`
                                                                                : ''}
                                                                            {result?.nn_invest
                                                                                ? ` · N/N ${money(result.nn_invest)}`
                                                                                : ''}
                                                                        </>
                                                                    ) : (
                                                                        <>
                                                                            {
                                                                                position.total_spot_count
                                                                            }{' '}
                                                                            Spots
                                                                            à{' '}
                                                                            {
                                                                                position.length_seconds
                                                                            }
                                                                            s
                                                                        </>
                                                                    )}
                                                                </p>
                                                                <ul className="text-muted-foreground mt-2 list-inside list-disc">
                                                                    {(
                                                                        result?.time_ranges ??
                                                                        []
                                                                    ).map(
                                                                        (
                                                                            range,
                                                                        ) => (
                                                                            <li
                                                                                key={`${range.start_hour}-${range.end_hour_exclusive}-${range.day_group}`}
                                                                            >
                                                                                {formatHour(
                                                                                    range.start_hour,
                                                                                )}
                                                                                –
                                                                                {formatInclusiveEnd(
                                                                                    range.end_hour_exclusive,
                                                                                )}
                                                                                ,{' '}
                                                                                {
                                                                                    range.spot_count
                                                                                }{' '}
                                                                                Spots
                                                                                {range.range_gross
                                                                                    ? ` · ${money(range.range_gross)}`
                                                                                    : ''}
                                                                            </li>
                                                                        ),
                                                                    )}
                                                                </ul>
                                                                {(
                                                                    result?.position_discounts ??
                                                                    []
                                                                ).map(
                                                                    (
                                                                        discount,
                                                                        discountIndex,
                                                                    ) => (
                                                                        <p
                                                                            key={`${discount.label}-${discountIndex}`}
                                                                            className="text-muted-foreground mt-1"
                                                                        >
                                                                            {
                                                                                discount.label
                                                                            }{' '}
                                                                            {formatPercent(
                                                                                discount.percent,
                                                                            )}{' '}
                                                                            ·{' '}
                                                                            {moneyDeduction(
                                                                                discount.amount,
                                                                            )}
                                                                        </p>
                                                                    ),
                                                                )}
                                                                {result?.media_gross ? (
                                                                    <div className="mt-2 space-y-1 text-sm">
                                                                        {isFixedPriceSettlement(
                                                                            result.pricing_settlement_mode,
                                                                        ) ? (
                                                                            <>
                                                                                <p>
                                                                                    Festpreis
                                                                                    (N/N):{' '}
                                                                                    {money(
                                                                                        result.fixed_price_nn ??
                                                                                            result.nn_invest,
                                                                                    )}
                                                                                </p>
                                                                                <p className="text-muted-foreground">
                                                                                    Referenz-Mediabrutto{' '}
                                                                                    {money(
                                                                                        result.media_gross,
                                                                                    )}
                                                                                </p>
                                                                                {result.effective_pay_factor_percent ? (
                                                                                    <p className="text-muted-foreground">
                                                                                        Payfaktor{' '}
                                                                                        {formatPercent(
                                                                                            result.effective_pay_factor_percent,
                                                                                        )}
                                                                                        {result.effective_discount_percent
                                                                                            ? ` · Gesamtabschlag (→ N/N) ${formatPercent(result.effective_discount_percent)}`
                                                                                            : ''}
                                                                                    </p>
                                                                                ) : null}
                                                                                {result.ae_amount &&
                                                                                Number(
                                                                                    result.ae_amount,
                                                                                ) >
                                                                                    0 ? (
                                                                                    <p className="text-muted-foreground">
                                                                                        Netto
                                                                                        vor
                                                                                        AE{' '}
                                                                                        {money(
                                                                                            result.after_order_discount ??
                                                                                                result.nn_invest,
                                                                                        )}{' '}
                                                                                        ·
                                                                                        AE{' '}
                                                                                        {money(
                                                                                            result.ae_amount,
                                                                                        )}
                                                                                    </p>
                                                                                ) : null}
                                                                            </>
                                                                        ) : (
                                                                            <p>
                                                                                {money(
                                                                                    result.media_gross,
                                                                                )}{' '}
                                                                                Brutto
                                                                                ·{' '}
                                                                                {money(
                                                                                    result.nn_invest,
                                                                                )}{' '}
                                                                                N/N
                                                                            </p>
                                                                        )}
                                                                    </div>
                                                                ) : null}
                                                            </section>
                                                        );
                                                    },
                                                )}
                                            </>
                                        ) : (
                                            <LoadingState />
                                        )}
                                    </CardContent>
                                </Card>
                            )
                        ) : null}
                    </div>

                    <aside className="order-2 min-w-0 lg:sticky lg:top-6 lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:self-start">
                        {showBudgetPlanningSidebar ? (
                            <BudgetPlanningSidebar
                                targetBudget={targetBudget}
                                budgetElements={budgetElements}
                                inventories={catalog.inventories}
                                dayGroups={dayGroups}
                            />
                        ) : (
                            <CalculationSummaryPanel
                                totals={summaryTotals}
                                loading={canEdit && previewLoading}
                                aeEnabled={aeEnabled}
                                positions={positions.filter(
                                    hasManualInventorySelection,
                                )}
                                inventories={catalog.inventories}
                            />
                        )}
                    </aside>

                    <div className="border-border order-3 flex flex-wrap gap-3 border-t pt-6 lg:col-start-1 lg:row-start-2">
                        {schemaSaveBlocked ? (
                            <p
                                className="text-muted-foreground w-full text-sm"
                                data-test="wizard-schema-loading"
                                role="status"
                            >
                                {schemaLoadBlockMessage(
                                    schemaStillLoading,
                                    schemaLoadError,
                                ) ??
                                    'Positions-Feldschema wird noch geladen. Bitte kurz warten und erneut speichern.'}
                            </p>
                        ) : null}
                        {step > 0 ? (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setStep(step - 1)}
                            >
                                Zurück
                            </Button>
                        ) : null}
                        {step < steps.length - 1 &&
                        !(isBudgetSetup && step === 2) ? (
                            <Button type="button" onClick={goNext}>
                                {nextLabel}
                            </Button>
                        ) : null}
                        {isBudgetSetup && step === 2 ? (
                            <Button
                                type="button"
                                data-test="budget-propose"
                                onClick={() => void createProposal()}
                                disabled={busy || proposalLoading}
                            >
                                Budgetvorschlag berechnen
                            </Button>
                        ) : null}
                        {canEdit && showSaveButton ? (
                            <div className="flex flex-col items-stretch gap-2 sm:items-end">
                                {tkpSaveBlocked ? (
                                    <p
                                        className="text-muted-foreground max-w-sm text-right text-xs"
                                        data-test="oa-tkp-save-blocked"
                                    >
                                        TKP befindet sich noch in der
                                        Vorschauphase. Speichern wird mit der
                                        späteren Produktfreigabe aktiviert.
                                    </p>
                                ) : null}
                                <Button
                                    type="button"
                                    onClick={save}
                                    disabled={
                                        busy ||
                                        schemaStillLoading ||
                                        tkpSaveBlocked ||
                                        headerRuntime.integrityError !== null ||
                                        (planningMode === 'budget' &&
                                            positions.length === 0 &&
                                            !isBudgetSetup)
                                    }
                                    variant={
                                        step === steps.length - 1
                                            ? 'default'
                                            : 'secondary'
                                    }
                                    data-test="wizard-save"
                                >
                                    Speichern
                                </Button>
                            </div>
                        ) : null}
                        {isStandardOffer &&
                        canEdit &&
                        standardOffer.mode === 'edit' &&
                        standardOffer.status === 'draft' &&
                        standardOffer.offer_id &&
                        standardOffer.version_id ? (
                            <Button
                                type="button"
                                variant="default"
                                data-test="standard-offer-publish"
                                disabled={busy}
                                onClick={() => {
                                    router.post(
                                        `/standardangebote/${standardOffer.offer_id}/versionen/${standardOffer.version_id}/veroeffentlichen`,
                                        {
                                            lock_version:
                                                standardOffer.lock_version,
                                        },
                                    );
                                }}
                            >
                                Veröffentlichen
                            </Button>
                        ) : null}
                    </div>
                </div>
            </div>
        </>
    );
}

function SummaryDetail({
    label,
    value,
    emphasis,
}: {
    label: string;
    value: string;
    emphasis?: boolean;
}) {
    return (
        <div>
            <dt className="text-muted-foreground">{label}</dt>
            <dd
                className={
                    emphasis ? 'text-primary font-semibold' : 'font-medium'
                }
            >
                {value}
            </dd>
        </div>
    );
}

CalculationWizard.layout = {
    breadcrumbs: [
        { title: 'Kalkulationen', href: '/kalkulationen' },
        { title: 'Wizard', href: '/kalkulationen/neu' },
    ],
};
