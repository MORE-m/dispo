<?php

namespace App\Services\DispoOrder;

use App\Enums\DispoOrderApprovalKind;
use App\Models\Calculation;
use App\Models\CalculationOrderDiscount;
use App\Models\CalculationPosition;
use App\Models\CalculationPositionComponent;
use App\Models\CalculationPositionDiscount;
use App\Models\CalculationPositionOaPlatformAllocation;
use App\Models\CalculationPositionOaTargetingSelection;
use App\Models\CalculationPositionPlannerEntry;
use App\Models\CalculationPositionProductionLine;
use App\Models\CalculationPositionTimeRange;
use App\Models\DispoOrderPosition;
use App\Models\SpotClassicPlanRow;
use App\Services\Calculation\Decimal;
use App\Services\Calculation\SpecialApprovalAssessor;
use App\Services\Calculation\StoredPositionTotals;
use App\Support\Advertising\SpotComponentProfileContract;
use App\Support\Calculation\CalculationMethodFreezeResolver;
use App\Support\DispoOrder\DispoPositionMethodClassifier;
use App\Support\Inventory\InventoryIdentity;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Snapshot-Mapping aus gespeicherten Kalkulationswerten – keine Neuberechnung.
 */
final class DispoOrderSnapshotMapper
{
    public function __construct(
        private readonly SpecialApprovalAssessor $assessor = new SpecialApprovalAssessor,
        private readonly CalculationMethodFreezeResolver $freezeResolver = new CalculationMethodFreezeResolver,
    ) {}

    /**
     * @param  Collection<int, CalculationPosition>  $selectedPositions
     * @return array<string, mixed>
     */
    public function headerFromCalculation(Calculation $calculation, Collection $selectedPositions): array
    {
        $calculation->loadMissing(['advisor', 'orderDiscounts', 'positions.inventory']);
        $allSelected = $selectedPositions->count() === $calculation->positions->count();
        $orderTotals = StoredPositionTotals::sum($selectedPositions);
        $sourceTotals = StoredPositionTotals::fromCalculation($calculation);
        $assessment = $this->assessor->assessFromCalculation($calculation, $selectedPositions);

        return [
            'source_calculation_number' => $calculation->number,
            'customer_name' => $calculation->customer_name,
            'agency_name' => $calculation->agency_name,
            'customer_account_id' => $calculation->customer_account_id,
            'agency_account_id' => $calculation->agency_account_id,
            'customer_version_id' => $calculation->customer_version_id,
            'agency_version_id' => $calculation->agency_version_id,
            'invoice_recipient' => $calculation->invoice_recipient,
            'customer_meridian_number' => $calculation->customer_meridian_number,
            'agency_meridian_number' => $calculation->agency_meridian_number,
            'customer_salesforce_account_id' => $calculation->customer_salesforce_account_id,
            'agency_salesforce_account_id' => $calculation->agency_salesforce_account_id,
            'campaign' => $calculation->campaign,
            'product_title' => $calculation->product_title,
            'briefing' => $calculation->briefing,
            'advisor_id' => $calculation->advisor_id,
            'advisor_name' => $calculation->advisor?->name,
            'order_discount_percent' => (string) $calculation->order_discount_percent,
            'ae_enabled' => (bool) $calculation->ae_enabled,
            'target_budget_nn' => $allSelected && $calculation->target_budget_nn !== null
                ? (string) $calculation->target_budget_nn
                : null,
            'media_gross' => $orderTotals['media_gross'],
            'position_discount_total' => $orderTotals['position_discount_total'],
            'order_discount_total' => $orderTotals['order_discount_total'],
            'ae_total' => $orderTotals['ae_total'],
            'nn_invest' => $orderTotals['nn_invest'],
            'requires_special_approval' => $assessment->requiresSpecialApproval,
            'approval_kind' => $assessment->requiresSpecialApproval
                ? DispoOrderApprovalKind::Special->value
                : DispoOrderApprovalKind::Regular->value,
            'special_approval_reasons' => $assessment->reasons,
            'order_discounts_snapshot' => $calculation->orderDiscounts->map(
                fn (CalculationOrderDiscount $discount): array => [
                    'type' => $discount->type->value,
                    'custom_label' => $discount->custom_label,
                    'percent' => (string) $discount->percent,
                ]
            )->all(),
            'source_calculation_totals_snapshot' => $sourceTotals,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function positionFromCalculationPosition(CalculationPosition $position, int $sort): array
    {
        $position->loadMissing([
            'inventory',
            'advertisingMedium',
            'priceList',
            'planRows',
            'timeRanges',
            'plannerEntries',
            'components',
            'discounts',
            'oaPlatformAllocations',
            'oaTargetingSelections',
        ]);

        // PO-CALC-TKP-1D3d-1: inkonsistente Paare nicht still in den Spot-Pfad leiten.
        DispoPositionMethodClassifier::assertAdoptable($position);

        // NATIVE-4: explizite Pfade je Klassifikation; kein Default, der Free still verschluckt.
        return match (DispoPositionMethodClassifier::classifyPosition($position)) {
            DispoPositionMethodClassifier::KIND_OA_TKP => $this->oaTkpPositionFromCalculationPosition($position, $sort),
            DispoPositionMethodClassifier::KIND_FREE_POSITION => $this->freePositionFromCalculationPosition($position, $sort),
            DispoPositionMethodClassifier::KIND_SOCIAL_MEDIA => $this->socialMediaFromCalculationPosition($position, $sort),
            DispoPositionMethodClassifier::KIND_SPOT_FAMILY => $this->spotPositionFromCalculationPosition($position, $sort),
            default => throw ValidationException::withMessages([
                'position_ids' => DispoPositionMethodClassifier::inconsistencyMessage(),
            ]),
        };
    }

    /**
     * Spot-/SWF-Mediazeile (bisheriger Mapper-Pfad).
     *
     * @return array<string, mixed>
     */
    private function spotPositionFromCalculationPosition(CalculationPosition $position, int $sort): array
    {
        // Dispoerzeugung ist Mutation: Descriptor muss ausführbar sein.
        $freeze = $this->freezeResolver->resolveStoredPosition($position, forExecution: true);

        return [
            'line_role' => DispoOrderPosition::LINE_ROLE_MEDIA,
            'calculation_position_id' => $position->id,
            'sort' => $sort,
            'period_unknown_exception' => (bool) $position->period_unknown_exception,
            'period_unknown_reason' => $position->period_unknown_reason,
            'inventory_id' => $position->inventory_id,
            'inventory_name' => InventoryIdentity::displayName($position),
            'inventory_code' => InventoryIdentity::displayCode($position),
            'advertising_medium_id' => $position->advertising_medium_id,
            'advertising_medium_name' => $position->advertisingMedium->name ?? 'Unbekannt',
            'advertising_medium_code' => $position->advertisingMedium->code ?? null,
            // MAT-CORE-1 / PO-MAT-BOOKING-VIS-1 A: Freeze aus Calc, kein Live-Nachziehen.
            'booking_code' => $position->booking_code,
            'planning_responsibility_key' => $position->planning_responsibility_key,
            'planning_responsibility_label' => $position->planning_responsibility_label,
            'combination_hint_text' => $position->combination_hint_text,
            'kind' => $freeze->legacyKind()->value,
            'spot_method' => $freeze->legacySpotMethod()->value,
            'engine_profile_key' => $freeze->engineProfileKey,
            'calculation_method_key' => $freeze->calculationMethodKey,
            'calculation_method_name' => $freeze->calculationMethodName,
            'algorithm_version' => $freeze->algorithmVersion,
            'length_seconds' => $position->length_seconds,
            'component_calculation_strategy' => $position->component_calculation_strategy,
            'component_profile' => $position->component_profile?->value,
            'derived_component_airings' => $position->component_profile !== null
                ? SpotComponentProfileContract::derivedAirings(
                    $position->component_profile,
                    (int) $position->total_spot_count,
                )
                : null,
            'total_spot_count' => $position->total_spot_count,
            'impressions' => null,
            'basis_tkp' => null,
            'list_tkp_snapshot' => null,
            'minimum_tkp_snapshot' => null,
            'final_tkp' => null,
            'targeting_surcharge_total' => null,
            'below_minimum_tkp' => null,
            'needs_spot_redistribution' => (bool) $position->needs_spot_redistribution,
            'price_list_id' => $position->price_list_id,
            'oa_tkp_price_list_id' => null,
            'oa_tkp_price_list_version' => null,
            'oa_tkp_price_list_year' => null,
            'oa_tkp_price_list_revision' => null,
            'price_list_version' => $position->price_list_version,
            'price_list_name' => $position->priceList?->name,
            'average_second_price' => $position->average_second_price === null ? null : (string) $position->average_second_price,
            'length_index' => $position->length_index,
            'spot_length_index_schedule_id' => $position->spot_length_index_schedule_id,
            'spot_length_index_year' => $position->spot_length_index_year,
            'spot_length_index_scope' => $position->spot_length_index_scope,
            'spot_length_index_version' => $position->spot_length_index_version,
            'surcharge_percent' => (string) $position->surcharge_percent,
            'position_discount_percent' => (string) $position->position_discount_percent,
            'ae_percent' => (string) $position->ae_percent,
            'is_discountable' => $position->is_discountable,
            'is_ae_eligible' => $position->is_ae_eligible,
            'media_gross' => (string) $position->media_gross,
            'position_discount_amount' => (string) $position->position_discount_amount,
            'order_discount_amount' => (string) $position->order_discount_amount,
            'ae_amount' => (string) $position->ae_amount,
            // BL-P5-02a: Trägerzeile medienrein; Produktions-N/N steht in den eigenen S-Zeilen.
            'nn_invest' => Decimal::roundMoney(Decimal::sub((string) $position->nn_invest, (string) $position->production_nn_invest)),
            'pricing_settlement_mode' => $position->pricing_settlement_mode->value,
            'fixed_price_nn' => $position->fixed_price_nn === null ? null : (string) $position->fixed_price_nn,
            'effective_pay_factor_percent' => $position->effective_pay_factor_percent === null
                ? null
                : (string) $position->effective_pay_factor_percent,
            'effective_total_discount_percent' => $position->effective_total_discount_percent === null
                ? null
                : (string) $position->effective_total_discount_percent,
            'plan_rows_snapshot' => $position->planRows->map(
                fn (SpotClassicPlanRow $row): array => [
                    'hour' => $row->hour,
                    'day_group' => $row->day_group->value,
                    'spot_count' => $row->spot_count,
                    'second_price' => (string) $row->second_price,
                    'line_gross' => (string) $row->line_gross,
                ]
            )->all(),
            'time_ranges_snapshot' => $position->timeRanges->map(
                fn (CalculationPositionTimeRange $range): array => [
                    'start_hour' => $range->start_hour,
                    'end_hour_exclusive' => $range->end_hour_exclusive,
                    'day_group' => $range->day_group->value,
                    'spot_count' => $range->spot_count,
                    'average_second_price' => $range->average_second_price === null ? null : (string) $range->average_second_price,
                    'range_gross' => $range->range_gross === null ? null : (string) $range->range_gross,
                ] + ($range->swf_schedule_id === null ? [] : [
                    // SWF-SCHEDULE-01: Nachvollziehbarkeit der gewählten festen Zeitschiene (informativ).
                    'swf_schedule_id' => $range->swf_schedule_id,
                    'swf_schedule_name' => $range->swf_schedule_name,
                    'swf_schedule_deviates' => (bool) $range->swf_schedule_deviates,
                ])
            )->all(),
            'planner_entries_snapshot' => $position->plannerEntries->map(
                fn (CalculationPositionPlannerEntry $entry): array => [
                    'date' => $entry->dateIso(),
                    'hour' => $entry->hour,
                    'end_hour_exclusive' => $entry->end_hour_exclusive,
                    'day_group' => $entry->day_group->value,
                    'spot_count' => $entry->spot_count,
                    'second_price' => (string) $entry->second_price,
                    'line_gross' => (string) $entry->line_gross,
                    'swf_schedule_id' => $entry->swf_schedule_id,
                    'swf_schedule_name' => $entry->swf_schedule_name,
                    'swf_schedule_deviates' => (bool) $entry->swf_schedule_deviates,
                ]
            )->all(),
            'components_snapshot' => $position->components->map(
                fn (CalculationPositionComponent $component): array => [
                    'role' => $component->role->value,
                    'label' => $component->label,
                    'length_seconds' => $component->length_seconds,
                    'sort' => $component->sort,
                    'length_index' => $component->length_index,
                    'media_gross' => $component->media_gross === null ? null : (string) $component->media_gross,
                ]
            )->values()->all(),
            'position_discounts_snapshot' => $position->discounts->map(
                fn (CalculationPositionDiscount $discount): array => [
                    'type' => $discount->type->value,
                    'custom_label' => $discount->custom_label,
                    'percent' => (string) $discount->percent,
                ]
            )->all(),
            'oa_platform_allocations_snapshot' => null,
            'oa_targeting_selections_snapshot' => null,
        ];
    }

    /**
     * NATIVE-4: Free-Position-Mediazeile aus gespeicherten Calc-Werten (keine Neuberechnung).
     * Freeze, Geldwerte, Flags und Rabatte werden kopiert; keine Spot-/OA-/TKP-Felder.
     *
     * @return array<string, mixed>
     */
    private function freePositionFromCalculationPosition(CalculationPosition $position, int $sort): array
    {
        $freeze = $this->freezeResolver->resolveStoredPosition($position, forExecution: true);

        return [
            'line_role' => DispoOrderPosition::LINE_ROLE_MEDIA,
            'calculation_position_id' => $position->id,
            'sort' => $sort,
            'period_unknown_exception' => (bool) $position->period_unknown_exception,
            'period_unknown_reason' => $position->period_unknown_reason,
            'inventory_id' => $position->inventory_id,
            'inventory_name' => InventoryIdentity::displayName($position),
            'inventory_code' => InventoryIdentity::displayCode($position),
            'advertising_medium_id' => $position->advertising_medium_id,
            'advertising_medium_name' => $position->advertisingMedium->name ?? 'Unbekannt',
            'advertising_medium_code' => $position->advertisingMedium->code ?? null,
            'booking_code' => $position->booking_code,
            'planning_responsibility_key' => $position->planning_responsibility_key,
            'planning_responsibility_label' => $position->planning_responsibility_label,
            'combination_hint_text' => $position->combination_hint_text,
            'kind' => $freeze->legacyKind()->value,
            'spot_method' => $freeze->legacySpotMethod()->value,
            'engine_profile_key' => $freeze->engineProfileKey,
            'calculation_method_key' => $freeze->calculationMethodKey,
            'calculation_method_name' => $freeze->calculationMethodName,
            'algorithm_version' => $freeze->algorithmVersion,
            'length_seconds' => 0,
            'component_calculation_strategy' => null,
            'component_profile' => null,
            'derived_component_airings' => null,
            'total_spot_count' => 0,
            'impressions' => null,
            'basis_tkp' => null,
            'list_tkp_snapshot' => null,
            'minimum_tkp_snapshot' => null,
            'final_tkp' => null,
            'targeting_surcharge_total' => null,
            'below_minimum_tkp' => null,
            'needs_spot_redistribution' => false,
            'price_list_id' => null,
            'oa_tkp_price_list_id' => null,
            'oa_tkp_price_list_version' => null,
            'oa_tkp_price_list_year' => null,
            'oa_tkp_price_list_revision' => null,
            'price_year' => $position->price_year,
            'price_list_version' => null,
            'price_list_name' => null,
            'average_second_price' => null,
            'length_index' => null,
            'surcharge_percent' => '0',
            'position_discount_percent' => (string) $position->position_discount_percent,
            'ae_percent' => (string) $position->ae_percent,
            'is_discountable' => $position->is_discountable,
            'is_ae_eligible' => $position->is_ae_eligible,
            'media_gross' => (string) $position->media_gross,
            'position_discount_amount' => (string) $position->position_discount_amount,
            'order_discount_amount' => (string) $position->order_discount_amount,
            'ae_amount' => (string) $position->ae_amount,
            // Trägerzeile medienrein; Produktions-N/N steht in den eigenen S-Zeilen.
            'nn_invest' => Decimal::roundMoney(Decimal::sub((string) $position->nn_invest, (string) ($position->production_nn_invest ?? '0.00'))),
            'pricing_settlement_mode' => 'normal',
            'fixed_price_nn' => null,
            'effective_pay_factor_percent' => null,
            'effective_total_discount_percent' => null,
            'plan_rows_snapshot' => [],
            'time_ranges_snapshot' => [],
            'planner_entries_snapshot' => [],
            'components_snapshot' => [],
            'position_discounts_snapshot' => $position->discounts->map(
                fn (CalculationPositionDiscount $discount): array => [
                    'type' => $discount->type->value,
                    'custom_label' => $discount->custom_label,
                    'percent' => (string) $discount->percent,
                ]
            )->all(),
            'oa_platform_allocations_snapshot' => null,
            'oa_targeting_selections_snapshot' => null,
        ];
    }

    /**
     * WP-P2-03: Social-Media-Mediazeile; Struktur wird separat in Spiegel-Kinder kopiert.
     *
     * @return array<string, mixed>
     */
    private function socialMediaFromCalculationPosition(CalculationPosition $position, int $sort): array
    {
        $base = $this->freePositionFromCalculationPosition($position, $sort);
        $base['nn_invest'] = Decimal::roundMoney(Decimal::sub(
            (string) $position->nn_invest,
            (string) ($position->production_nn_invest ?? '0.00'),
        ));
        $base['production_gross'] = (string) ($position->production_gross ?? '0.00');
        $base['production_nn_invest'] = (string) ($position->production_nn_invest ?? '0.00');
        $base['effective_pay_factor_percent'] = $position->effective_pay_factor_percent === null
            ? null
            : (string) $position->effective_pay_factor_percent;
        $base['effective_total_discount_percent'] = $position->effective_total_discount_percent === null
            ? null
            : (string) $position->effective_total_discount_percent;
        $base['social_booster_model'] = (string) ($position->social_booster_model ?? 'legacy');

        return $base;
    }

    /**
     * PO-CALC-TKP-1D3a: OA-TKP-Mediazeile aus gespeicherten Calc-Werten (keine Neuberechnung).
     *
     * @return array<string, mixed>
     */
    private function oaTkpPositionFromCalculationPosition(CalculationPosition $position, int $sort): array
    {
        $this->assertStoredOaTkpSnapshotComplete($position);

        $freeze = $this->freezeResolver->resolveStoredPosition($position, forExecution: true);

        $platformSnapshot = $position->oaPlatformAllocations
            ->sortBy('sort')
            ->values()
            ->map(fn (CalculationPositionOaPlatformAllocation $row): array => [
                'oa_platform_id' => $row->oa_platform_id,
                'platform_code' => $row->platform_code,
                'platform_name' => $row->platform_name,
                'impressions' => (int) $row->impressions,
                'sort' => (int) $row->sort,
            ])
            ->all();

        $targetingSnapshot = $position->oaTargetingSelections
            ->sortBy('sort')
            ->values()
            ->map(fn (CalculationPositionOaTargetingSelection $row): array => [
                'oa_targeting_definition_id' => $row->oa_targeting_definition_id,
                'targeting_code' => $row->targeting_code,
                'targeting_name' => $row->targeting_name,
                'targeting_category' => $row->targeting_category,
                'tkp_surcharge_snapshot' => Decimal::roundPrice((string) $row->tkp_surcharge_snapshot),
                'minimum_tkp_surcharge_snapshot' => $row->minimum_tkp_surcharge_snapshot === null
                    || $row->minimum_tkp_surcharge_snapshot === ''
                    ? null
                    : Decimal::roundPrice((string) $row->minimum_tkp_surcharge_snapshot),
                'targeting_revision_number' => (int) $row->targeting_revision_number,
                'sort' => (int) $row->sort,
            ])
            ->all();

        return [
            'line_role' => DispoOrderPosition::LINE_ROLE_MEDIA,
            'calculation_position_id' => $position->id,
            'sort' => $sort,
            'period_unknown_exception' => (bool) $position->period_unknown_exception,
            'period_unknown_reason' => $position->period_unknown_reason,
            'inventory_id' => $position->inventory_id,
            'inventory_name' => InventoryIdentity::displayName($position),
            'inventory_code' => InventoryIdentity::displayCode($position),
            'advertising_medium_id' => $position->advertising_medium_id,
            'advertising_medium_name' => $position->advertisingMedium->name ?? 'Unbekannt',
            'advertising_medium_code' => $position->advertisingMedium->code ?? null,
            'booking_code' => $position->booking_code,
            'planning_responsibility_key' => $position->planning_responsibility_key,
            'planning_responsibility_label' => $position->planning_responsibility_label,
            'combination_hint_text' => $position->combination_hint_text,
            'kind' => $freeze->legacyKind()->value,
            'spot_method' => $freeze->legacySpotMethod()->value,
            'engine_profile_key' => $freeze->engineProfileKey,
            'calculation_method_key' => $freeze->calculationMethodKey,
            'calculation_method_name' => $freeze->calculationMethodName,
            'algorithm_version' => $freeze->algorithmVersion,
            'length_seconds' => 0,
            'component_calculation_strategy' => null,
            'component_profile' => null,
            'derived_component_airings' => null,
            'total_spot_count' => 0,
            'impressions' => (int) $position->impressions,
            'basis_tkp' => Decimal::roundPrice((string) $position->basis_tkp),
            'list_tkp_snapshot' => Decimal::roundPrice((string) $position->list_tkp_snapshot),
            // Effektive Mindestschwelle (FD-D4c-4b). Grundminimum bleibt nur in Calc
            // (price_list_minimum_tkp_snapshot) – kein Dispo-Schema-Risiko in 4b.
            'minimum_tkp_snapshot' => Decimal::roundPrice((string) $position->minimum_tkp_snapshot),
            'final_tkp' => Decimal::roundPrice((string) $position->final_tkp),
            'targeting_surcharge_total' => Decimal::roundPrice((string) $position->targeting_surcharge_total),
            'below_minimum_tkp' => (bool) $position->below_minimum_tkp,
            'needs_spot_redistribution' => false,
            'price_list_id' => null,
            'oa_tkp_price_list_id' => $position->oa_tkp_price_list_id,
            'oa_tkp_price_list_version' => $position->oa_tkp_price_list_version,
            'oa_tkp_price_list_year' => $position->oa_tkp_price_list_year,
            'oa_tkp_price_list_revision' => $position->oa_tkp_price_list_revision,
            'price_list_version' => null,
            'price_list_name' => null,
            'average_second_price' => null,
            'length_index' => null,
            'surcharge_percent' => (string) ($position->surcharge_percent ?? '0'),
            'position_discount_percent' => (string) $position->position_discount_percent,
            'ae_percent' => (string) $position->ae_percent,
            'is_discountable' => $position->is_discountable,
            'is_ae_eligible' => $position->is_ae_eligible,
            'media_gross' => (string) $position->media_gross,
            'position_discount_amount' => (string) $position->position_discount_amount,
            'order_discount_amount' => (string) $position->order_discount_amount,
            'ae_amount' => (string) $position->ae_amount,
            // Trägerzeile medienrein; Produktions-N/N steht in den eigenen S-Zeilen.
            'nn_invest' => Decimal::roundMoney(Decimal::sub((string) $position->nn_invest, (string) ($position->production_nn_invest ?? '0.00'))),
            'pricing_settlement_mode' => $position->pricing_settlement_mode->value,
            'fixed_price_nn' => $position->fixed_price_nn === null
                ? null
                : (string) $position->fixed_price_nn,
            'effective_pay_factor_percent' => $position->effective_pay_factor_percent === null
                ? null
                : (string) $position->effective_pay_factor_percent,
            'effective_total_discount_percent' => $position->effective_total_discount_percent === null
                ? null
                : (string) $position->effective_total_discount_percent,
            'plan_rows_snapshot' => [],
            'time_ranges_snapshot' => [],
            'planner_entries_snapshot' => [],
            'components_snapshot' => [],
            'position_discounts_snapshot' => $position->discounts->map(
                fn (CalculationPositionDiscount $discount): array => [
                    'type' => $discount->type->value,
                    'custom_label' => $discount->custom_label,
                    'percent' => (string) $discount->percent,
                ]
            )->all(),
            'oa_platform_allocations_snapshot' => $platformSnapshot,
            'oa_targeting_selections_snapshot' => $targetingSnapshot,
        ];
    }

    /**
     * BL-P5-02a: eingefrorene Produktionszeile als eigene Dispozeile (Kennzeichen S, ohne Planung/Airings).
     *
     * Freeze-Spalten (kind/spot_method/engine_*) kommen vom Träger, damit die DB-Freeze-Guards konsistent bleiben.
     *
     * @return array<string, mixed>
     */
    public function productionFromLine(CalculationPosition $carrier, CalculationPositionProductionLine $line, int $sort): array
    {
        $carrierKind = DispoPositionMethodClassifier::classifyPosition($carrier);
        DispoPositionMethodClassifier::assertAdoptable($carrier);

        $base = match ($carrierKind) {
            DispoPositionMethodClassifier::KIND_SOCIAL_MEDIA => $this->socialMediaFromCalculationPosition($carrier, $sort),
            DispoPositionMethodClassifier::KIND_OA_TKP => $this->oaTkpPositionFromCalculationPosition($carrier, $sort),
            DispoPositionMethodClassifier::KIND_FREE_POSITION => $this->freePositionFromCalculationPosition($carrier, $sort),
            default => $this->spotPositionFromCalculationPosition($carrier, $sort),
        };
        $label = trim($line->label) !== ''
            ? $line->label
            : ($carrierKind === DispoPositionMethodClassifier::KIND_SOCIAL_MEDIA ? 'Zusatzkosten' : 'Spotproduktion');

        return array_merge($base, [
            'line_role' => DispoOrderPosition::LINE_ROLE_PRODUCTION,
            'calculation_position_id' => $carrier->id,
            'sort' => $sort,
            'advertising_medium_id' => null,
            'advertising_medium_name' => $label,
            'advertising_medium_code' => null,
            'booking_code' => 'S',
            'planning_responsibility_key' => null,
            'planning_responsibility_label' => null,
            'combination_hint_text' => null,
            'component_calculation_strategy' => null,
            'component_profile' => null,
            'derived_component_airings' => null,
            'length_seconds' => 0,
            'total_spot_count' => 0,
            'needs_spot_redistribution' => false,
            'price_list_id' => null,
            'price_list_version' => null,
            'price_list_name' => null,
            'average_second_price' => null,
            'length_index' => null,
            'surcharge_percent' => '0',
            // BL-P5-02a Review P2: angewendete Produktions-Positionsrabatte, nicht Trägerkonditionen.
            'position_discount_percent' => (string) $line->position_discount_percent,
            // BL-P5-02a Review: eingefrorener Produktions-AE-Satz, nicht Träger-ae_percent.
            'ae_percent' => (string) $line->ae_percent,
            'is_discountable' => (bool) $line->is_discountable,
            'is_ae_eligible' => (bool) $line->is_ae_eligible,
            'media_gross' => '0.00',
            'position_discount_amount' => (string) $line->position_discount_amount,
            'order_discount_amount' => (string) $line->order_discount_amount,
            'ae_amount' => (string) $line->ae_amount,
            'nn_invest' => (string) $line->nn_invest,
            'pricing_settlement_mode' => 'normal',
            'fixed_price_nn' => null,
            'effective_pay_factor_percent' => null,
            'effective_total_discount_percent' => null,
            'plan_rows_snapshot' => [],
            'time_ranges_snapshot' => [],
            'planner_entries_snapshot' => [],
            'components_snapshot' => [],
            'position_discounts_snapshot' => is_array($line->position_discounts_snapshot)
                ? $line->position_discounts_snapshot
                : [],
            'production_type' => $line->production_type,
            'production_label' => $line->label,
            'production_quantity' => (string) $line->quantity,
            'production_unit_price' => (string) $line->unit_price,
            'production_list_unit_price' => $line->list_unit_price === null ? null : (string) $line->list_unit_price,
            'production_override_reason' => $line->override_reason,
            'production_price_source' => $line->price_source,
            'production_remark' => $line->remark,
            'production_price_list_id' => $line->production_price_list_id,
            'production_price_list_version' => $line->production_price_list_version,
            'production_line_gross' => (string) $line->line_gross,
            // PRO-03 / UX-03: S-Zeile trägt das tatsächlich verwendete Produktionspreisjahr.
            'price_year' => $this->usedProductionPriceYear($carrier, $line),
        ]);
    }

    /**
     * Tatsächlich verwendetes Preisjahr der Produktionszeile – ohne Neuberechnung.
     * Listenbindung: Jahr der gepinnten Produktionsliste. Sonst Trägerjahr aus
     * gespeichertem Free-Position-Jahr, OA-Listenjahr oder Media-Preislistenjahr.
     */
    private function usedProductionPriceYear(
        CalculationPosition $carrier,
        CalculationPositionProductionLine $line,
    ): ?int {
        $line->loadMissing('productionPriceList');
        if ($line->productionPriceList !== null) {
            return (int) $line->productionPriceList->year;
        }

        if ($carrier->price_year !== null) {
            return (int) $carrier->price_year;
        }

        if ($carrier->oa_tkp_price_list_year !== null) {
            return (int) $carrier->oa_tkp_price_list_year;
        }

        $carrier->loadMissing('priceList');

        return $carrier->priceList !== null ? (int) $carrier->priceList->year : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function orderSnapshot(DispoOrderWriterResult $result): array
    {
        $order = $result->order;
        $order->loadMissing(['positions', 'productionLines', 'creator']);

        return [
            'number' => $order->number,
            'calculation_id' => $order->calculation_id,
            'source_calculation_number' => $order->source_calculation_number,
            'status' => $order->status->value,
            'created_by_id' => $order->created_by_id,
            'position_ids' => $result->positionIds,
            'nn_invest' => (string) $order->nn_invest,
            'approval_kind' => $order->approval_kind->value,
            'requires_special_approval' => (bool) $order->requires_special_approval,
            'special_approval_reasons' => $order->special_approval_reasons ?? [],
            'positions' => $order->positions->map(fn ($position): array => [
                'calculation_position_id' => $position->calculation_position_id,
                'inventory_name' => $position->inventory_name,
                'nn_invest' => (string) $position->nn_invest,
            ])->all(),
            'production_lines' => $order->productionLines->map(fn ($position): array => [
                'calculation_position_id' => $position->calculation_position_id,
                'label' => $position->production_label,
                'production_line_gross' => $position->production_line_gross === null ? null : (string) $position->production_line_gross,
                'nn_invest' => (string) $position->nn_invest,
            ])->all(),
        ];
    }

    /**
     * PO-CALC-TKP-1D3a: gespeicherte OA-Position muss vollständigen Handoff-Snapshot tragen.
     * Keine Neuberechnung; fehlende Persistenzfelder → fail-closed + TX-Rollback.
     */
    private function assertStoredOaTkpSnapshotComplete(CalculationPosition $position): void
    {
        $message = 'TKP-Position ist unvollständig und kann nicht an die Disposition übergeben werden.';

        if ($position->impressions === null || (int) $position->impressions < 1) {
            throw ValidationException::withMessages(['position_ids' => $message]);
        }

        foreach ([
            'basis_tkp',
            'list_tkp_snapshot',
            'minimum_tkp_snapshot',
            'final_tkp',
            'targeting_surcharge_total',
        ] as $field) {
            $value = $position->{$field};
            if ($value === null || trim((string) $value) === '') {
                throw ValidationException::withMessages(['position_ids' => $message]);
            }
        }

        if (
            $position->oa_tkp_price_list_id === null
            || $position->oa_tkp_price_list_year === null
            || $position->oa_tkp_price_list_revision === null
            || $position->oa_tkp_price_list_version === null
            || trim((string) $position->oa_tkp_price_list_version) === ''
        ) {
            throw ValidationException::withMessages(['position_ids' => $message]);
        }

        // V1: leere Platform-Allocations sind zulässig. Nicht-leer: bisheriger Summenvertrag.
        $allocations = $position->oaPlatformAllocations;
        if (! $allocations->isEmpty()) {
            $sum = 0;
            foreach ($allocations as $row) {
                $impressions = (int) $row->impressions;
                if ($impressions < 1 || trim((string) $row->platform_code) === '') {
                    throw ValidationException::withMessages(['position_ids' => $message]);
                }
                $sum += $impressions;
            }

            if ($sum !== (int) $position->impressions) {
                throw ValidationException::withMessages(['position_ids' => $message]);
            }
        }

        foreach ($position->oaTargetingSelections as $row) {
            if (trim((string) $row->targeting_code) === '') {
                throw ValidationException::withMessages(['position_ids' => $message]);
            }
        }
    }
}
