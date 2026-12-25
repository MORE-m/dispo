<?php

namespace App\Services\Calculation;

use App\Enums\PricingSettlementMode;
use App\Enums\SpecialApprovalReasonCode;
use App\Models\Calculation;
use App\Models\CalculationPosition;
use App\Support\Calculation\EngineProfileRegistry;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Kanonische Sonderfreigabe-Regeln für Kalkulation und Dispo-Snapshot (COM-002).
 */
final class SpecialApprovalAssessor
{
    /**
     * @param  list<string>  $percents
     */
    public function stackedPercent(array $percents): string
    {
        $factor = '1';

        foreach ($percents as $percent) {
            if ($percent === '' || Decimal::cmp($percent, '0') === 0) {
                continue;
            }

            $factor = Decimal::mul($factor, Decimal::oneMinusPercent($percent));
        }

        return Decimal::roundPrice(Decimal::mul(Decimal::sub('1', $factor), '100'));
    }

    public function exceedsLimit(string $actualPercent, ?string $personalLimitPercent): bool
    {
        if ($personalLimitPercent === null || $personalLimitPercent === '') {
            return false;
        }

        return Decimal::cmp($actualPercent, $personalLimitPercent, 4) === 1;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function reasonsForRates(
        string $positionDiscountPercent,
        string $orderDiscountPercent,
        string $effectiveDiscountPercent,
        ?string $personalLimitPercent,
        ?int $positionId = null,
        ?string $positionKey = null,
        ?string $positionLabel = null,
    ): array {
        if ($personalLimitPercent === null || $personalLimitPercent === '') {
            return [];
        }

        $reasons = [];
        $positionExceeded = $this->exceedsLimit($positionDiscountPercent, $personalLimitPercent);
        $orderExceeded = $this->exceedsLimit($orderDiscountPercent, $personalLimitPercent);

        if ($positionExceeded) {
            $reasons[] = $this->reason(
                SpecialApprovalReasonCode::PositionDiscountExceedsLimit,
                $positionDiscountPercent,
                $personalLimitPercent,
                $positionId,
                $positionKey,
                $positionLabel,
            );
        }

        if ($orderExceeded) {
            $reasons[] = $this->reason(
                SpecialApprovalReasonCode::OrderDiscountExceedsLimit,
                $orderDiscountPercent,
                $personalLimitPercent,
                $positionId,
                $positionKey,
                $positionLabel,
            );
        }

        if (! $positionExceeded && ! $orderExceeded && $this->exceedsLimit($effectiveDiscountPercent, $personalLimitPercent)) {
            $reasons[] = $this->reason(
                SpecialApprovalReasonCode::EffectiveDiscountExceedsLimit,
                $effectiveDiscountPercent,
                $personalLimitPercent,
                $positionId,
                $positionKey,
                $positionLabel,
            );
        }

        return $reasons;
    }

    /**
     * @param  Collection<int, CalculationPosition>  $selectedPositions
     */
    public function assessFromCalculation(Calculation $calculation, Collection $selectedPositions): SpecialApprovalAssessment
    {
        $calculation->loadMissing(['positions.inventory', 'positions.productionLines', 'positions.discounts']);
        foreach ($selectedPositions as $selectedPosition) {
            $selectedPosition->loadMissing(['inventory', 'productionLines', 'discounts']);
        }

        $limit = $calculation->personal_discount_limit_percent;
        $limitString = $limit === null || $limit === '' ? null : (string) $limit;
        $storedReasons = is_array($calculation->special_approval_reasons)
            ? $calculation->special_approval_reasons
            : [];

        $selectedIds = array_values(
            $selectedPositions->pluck('id')->map(fn (mixed $id): int => (int) $id)->all(),
        );
        $allIds = array_values(
            $calculation->positions->pluck('id')->map(fn (mixed $id): int => (int) $id)->all(),
        );

        $reasons = [];
        foreach ($selectedPositions as $position) {
            $reasons = array_merge(
                $reasons,
                $this->reasonsFromStoredPosition(
                    $position,
                    (string) $calculation->order_discount_percent,
                    $limitString,
                ),
            );
        }

        /** @var list<array<string, mixed>> $storedReasonsList */
        $storedReasonsList = array_values($storedReasons);

        $reasons = array_merge(
            $reasons,
            $this->inheritedUnattributableReasons(
                $storedReasonsList,
                $selectedIds,
                $allIds,
                (bool) $calculation->requires_special_approval,
                $limitString,
            ),
        );

        return SpecialApprovalAssessment::fromReasons($reasons);
    }

    public function effectivePercentFromAmounts(
        string $mediaGross,
        string $positionDiscountAmount,
        string $orderDiscountAmount,
    ): string {
        if (Decimal::cmp($mediaGross, '0') === 0) {
            return Decimal::roundPrice('0');
        }

        $afterOrder = Decimal::sub($mediaGross, Decimal::add($positionDiscountAmount, $orderDiscountAmount));

        return Decimal::roundPrice(
            Decimal::mul(Decimal::sub('1', Decimal::div($afterOrder, $mediaGross)), '100'),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function reasonsFromStoredPosition(
        CalculationPosition $position,
        string $orderDiscountPercent,
        ?string $limit,
    ): array {
        // OA-Festpreis: Forward-Rabatte wirken nicht – keine Rabattgrenzen-Reasons aus der Medienposition.
        $rateReasons = [];
        if (! $this->isStoredOaTkpFixedPricePosition($position)) {
            $discountable = (bool) $position->is_discountable;
            $positionPercent = $discountable ? (string) $position->position_discount_percent : '0';
            $orderPercent = $discountable ? $orderDiscountPercent : '0';
            $effective = $this->effectivePercentFromAmounts(
                (string) $position->media_gross,
                (string) $position->position_discount_amount,
                (string) $position->order_discount_amount,
            );

            $rateReasons = $this->reasonsForRates(
                $positionPercent,
                $orderPercent,
                $effective,
                $limit,
                (int) $position->id,
                'id:'.$position->id,
                $position->inventory?->name,
            );
        }

        return array_merge(
            $rateReasons,
            $this->productionReasonsFromStoredPosition($position, $orderDiscountPercent, $limit),
            $this->productionOverrideReasonsFromStoredPosition($position),
            $this->oaTkpFixedPriceReasonsFromStoredPosition($position),
            $this->oaTkpBelowMinimumReasonsFromStoredPosition($position),
        );
    }

    /**
     * OA-003: Festpreispositionen erfordern immer Sonderfreigabe.
     *
     * @return list<array<string, mixed>>
     */
    private function oaTkpFixedPriceReasonsFromStoredPosition(CalculationPosition $position): array
    {
        if (! $this->isStoredOaTkpFixedPricePosition($position)) {
            return [];
        }

        $inventoryName = $position->inventory !== null ? $position->inventory->name : null;
        $label = $inventoryName
            ?? (is_string($position->inventory_name) && $position->inventory_name !== ''
                ? $position->inventory_name
                : null);

        return [[
            'code' => SpecialApprovalReasonCode::OaTkpFixedPrice->value,
            'label' => SpecialApprovalReasonCode::OaTkpFixedPrice->label(),
            'position_id' => (int) $position->id,
            'position_key' => 'id:'.$position->id,
            'position_label' => $label,
            'fixed_price_nn' => $position->fixed_price_nn === null
                ? null
                : (string) $position->fixed_price_nn,
        ]];
    }

    /**
     * OA-TKP Under-Min aus Positions-Snapshot-Decimals.
     *
     * D4c-4b (neu, price_list_minimum_tkp_snapshot gesetzt):
     *   final_tkp < minimum_tkp_snapshot (effektive Schwelle); Gleichheit ok.
     * Legacy (Feld fehlt): basis_tkp < minimum_tkp_snapshot (1C1-Vertrag).
     *
     * Boolean below_minimum_tkp ist nur Marker, nicht kanonisch.
     *
     * @return list<array<string, mixed>>
     */
    private function oaTkpBelowMinimumReasonsFromStoredPosition(CalculationPosition $position): array
    {
        if (! $this->isStoredOaTkpPosition($position)) {
            return [];
        }

        $basisRaw = $position->basis_tkp;
        $minimumRaw = $position->minimum_tkp_snapshot;
        if ($basisRaw === null || $basisRaw === '' || $minimumRaw === null || $minimumRaw === '') {
            throw ValidationException::withMessages([
                'positions' => 'OA-TKP-Position ohne gültigen Basis-/Mindest-TKP-Snapshot ist nicht bewertbar.',
            ]);
        }

        $basis = Decimal::roundPrice((string) $basisRaw);
        $minimum = Decimal::roundPrice((string) $minimumRaw);
        $usesEffectiveMinimumContract = $position->price_list_minimum_tkp_snapshot !== null
            && $position->price_list_minimum_tkp_snapshot !== '';

        if ($usesEffectiveMinimumContract) {
            $finalRaw = $position->final_tkp;
            if ($finalRaw === null || $finalRaw === '') {
                throw ValidationException::withMessages([
                    'positions' => 'OA-TKP-Position ohne gültigen Final-TKP-Snapshot ist nicht bewertbar.',
                ]);
            }
            $final = Decimal::roundPrice((string) $finalRaw);
            if (Decimal::cmp($final, $minimum, Decimal::PRICE_SCALE) >= 0) {
                return [];
            }
            $compared = $final;
            $comparedKey = 'final_tkp';
        } else {
            if (Decimal::cmp($basis, $minimum, Decimal::PRICE_SCALE) >= 0) {
                return [];
            }
            $compared = $basis;
            $comparedKey = 'basis_tkp';
        }

        $inventoryName = $position->inventory !== null ? $position->inventory->name : null;
        $label = $inventoryName
            ?? (is_string($position->inventory_name) && $position->inventory_name !== ''
                ? $position->inventory_name
                : null);

        $reason = [
            'code' => SpecialApprovalReasonCode::OaTkpBasisBelowMinimum->value,
            'label' => SpecialApprovalReasonCode::OaTkpBasisBelowMinimum->label(),
            'position_id' => (int) $position->id,
            'position_key' => 'id:'.$position->id,
            'position_label' => $label,
            'basis_tkp' => $basis,
            'minimum_tkp' => $minimum,
            $comparedKey => $compared,
        ];

        if ($usesEffectiveMinimumContract) {
            $reason['price_list_minimum_tkp'] = Decimal::roundPrice(
                (string) $position->price_list_minimum_tkp_snapshot,
            );
            $reason['final_tkp'] = $compared;
        }

        return [$reason];
    }

    private function isStoredOaTkpPosition(CalculationPosition $position): bool
    {
        return (string) ($position->engine_profile_key ?? '') === EngineProfileRegistry::PROFILE_OA_TKP
            && (string) ($position->calculation_method_key ?? '') === 'tkp';
    }

    private function isStoredOaTkpFixedPricePosition(CalculationPosition $position): bool
    {
        return $this->isStoredOaTkpPosition($position)
            && $position->pricing_settlement_mode === PricingSettlementMode::FixedPrice;
    }

    /**
     * BL-P5-02a Review: Produktionsrabatte aus gespeicherten Zeilen eigenständig prüfen.
     *
     * @return list<array<string, mixed>>
     */
    private function productionReasonsFromStoredPosition(
        CalculationPosition $position,
        string $orderDiscountPercent,
        ?string $limit,
    ): array {
        $lines = $position->relationLoaded('productionLines')
            ? $position->productionLines
            : $position->productionLines()->get();

        // Nur rabattfähige Zeilen: nicht rabattfähige verdünnen den effektiven Prozentsatz nicht.
        $discountableGross = '0';
        $positionDiscountAmount = '0';
        $orderDiscountAmount = '0';
        $hasDiscountable = false;
        foreach ($lines as $line) {
            if (! (bool) $line->is_discountable) {
                continue;
            }

            $hasDiscountable = true;
            $discountableGross = Decimal::add($discountableGross, (string) $line->line_gross, 2);
            $positionDiscountAmount = Decimal::add(
                $positionDiscountAmount,
                (string) $line->position_discount_amount,
                2,
            );
            $orderDiscountAmount = Decimal::add(
                $orderDiscountAmount,
                (string) $line->order_discount_amount,
                2,
            );
        }

        if (! $hasDiscountable) {
            return [];
        }

        $discounts = $position->relationLoaded('discounts')
            ? $position->discounts
            : $position->discounts()->get();
        /** @var list<string> $discountPercents */
        $discountPercents = array_values(
            $discounts->map(fn ($discount): string => (string) $discount->percent)->all(),
        );
        $positionPercent = $discountPercents === []
            ? (string) $position->position_discount_percent
            : $this->stackedPercent($discountPercents);

        $effective = $this->effectivePercentFromAmounts(
            Decimal::roundMoney($discountableGross),
            Decimal::roundMoney($positionDiscountAmount),
            Decimal::roundMoney($orderDiscountAmount),
        );

        return $this->reasonsForRates(
            $positionPercent,
            $orderDiscountPercent,
            $effective,
            $limit,
            (int) $position->id,
            'id:'.$position->id,
            $position->inventory?->name,
        );
    }

    /**
     * @param  list<ProductionLineResult>  $lines
     * @return list<array<string, mixed>>
     */
    public function productionOverrideReasonsFromResults(
        array $lines,
        ?string $positionKey,
        ?string $positionLabel,
    ): array {
        $reasons = [];
        foreach ($lines as $line) {
            if ($line->productionType !== 'spot_production') {
                continue;
            }
            if ($line->listUnitPrice === null || $line->listUnitPrice === '') {
                continue;
            }
            if (Decimal::cmp($line->unitPrice, $line->listUnitPrice, 2) === 0) {
                continue;
            }

            $reasons[] = [
                'code' => SpecialApprovalReasonCode::ProductionPriceOverride->value,
                'label' => SpecialApprovalReasonCode::ProductionPriceOverride->label(),
                'position_id' => null,
                'position_key' => $positionKey,
                'position_label' => $positionLabel,
                'list_unit_price' => $line->listUnitPrice,
                'unit_price' => $line->unitPrice,
                'override_reason' => $line->overrideReason,
            ];
        }

        return $reasons;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function productionOverrideReasonsFromStoredPosition(CalculationPosition $position): array
    {
        $lines = $position->relationLoaded('productionLines')
            ? $position->productionLines
            : $position->productionLines()->get();

        $reasons = [];
        foreach ($lines as $line) {
            if ((string) $line->production_type !== 'spot_production') {
                continue;
            }
            $list = $line->list_unit_price === null ? null : (string) $line->list_unit_price;
            if ($list === null || $list === '') {
                continue;
            }
            if (Decimal::cmp((string) $line->unit_price, $list, 2) === 0) {
                continue;
            }

            $reasons[] = [
                'code' => SpecialApprovalReasonCode::ProductionPriceOverride->value,
                'label' => SpecialApprovalReasonCode::ProductionPriceOverride->label(),
                'position_id' => (int) $position->id,
                'position_key' => 'id:'.$position->id,
                'position_label' => $position->inventory?->name,
                'list_unit_price' => $list,
                'unit_price' => (string) $line->unit_price,
                'override_reason' => $line->override_reason,
            ];
        }

        return $reasons;
    }

    /**
     * @param  list<array<string, mixed>>  $stored
     * @param  list<int>  $selectedIds
     * @param  list<int>  $allIds
     * @return list<array<string, mixed>>
     */
    private function inheritedUnattributableReasons(
        array $stored,
        array $selectedIds,
        array $allIds,
        bool $calculationRequiresSpecial,
        ?string $limit,
    ): array {
        $known = [
            SpecialApprovalReasonCode::PositionDiscountExceedsLimit->value,
            SpecialApprovalReasonCode::OrderDiscountExceedsLimit->value,
            SpecialApprovalReasonCode::EffectiveDiscountExceedsLimit->value,
            SpecialApprovalReasonCode::OaTkpBasisBelowMinimum->value,
            SpecialApprovalReasonCode::OaTkpFixedPrice->value,
            SpecialApprovalReasonCode::ProductionPriceOverride->value,
        ];

        $inherited = [];

        foreach ($stored as $row) {
            $code = (string) ($row['code'] ?? '');
            $positionId = isset($row['position_id']) ? (int) $row['position_id'] : null;

            if (in_array($code, $known, true)) {
                continue;
            }

            if ($positionId !== null && in_array($positionId, $selectedIds, true)) {
                $inherited[] = $row;

                continue;
            }

            if ($positionId !== null && in_array($positionId, $allIds, true)) {
                continue;
            }

            $inherited[] = [
                'code' => SpecialApprovalReasonCode::Unattributable->value,
                'label' => SpecialApprovalReasonCode::Unattributable->label(),
                'source_code' => $code !== '' ? $code : null,
            ];
        }

        if ($calculationRequiresSpecial && $stored === [] && $limit === null) {
            $inherited[] = [
                'code' => SpecialApprovalReasonCode::Unattributable->value,
                'label' => SpecialApprovalReasonCode::Unattributable->label(),
            ];
        }

        return $inherited;
    }

    /**
     * @return array<string, mixed>
     */
    private function reason(
        SpecialApprovalReasonCode $code,
        string $actualPercent,
        string $limitPercent,
        ?int $positionId,
        ?string $positionKey,
        ?string $positionLabel,
    ): array {
        return [
            'code' => $code->value,
            'label' => $code->label(),
            'position_id' => $positionId,
            'position_key' => $positionKey,
            'position_label' => $positionLabel,
            'actual_percent' => Decimal::roundPrice($actualPercent),
            'limit_percent' => Decimal::roundPrice($limitPercent),
        ];
    }
}
