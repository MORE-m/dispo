<?php

namespace App\Services\Calculation;

use App\Enums\ComponentCalculationStrategy;
use App\Enums\DiscountType;
use App\Enums\PricingSettlementMode;
use App\Enums\SpotCalculationMethod;

/**
 * GEN-002, SPT-001–SPT-004, SPT-009, SPT-014 (Hauptspot/Allonge), SPT-015, SPT-016,
 * CAL-005, COM-001, COM-002, COM-007, COM-008.
 * BL-P4-02c / AT-04: Spot-Komponenten (Hauptspot + Allonge).
 * BL-P4-02d: Preisabschluss normal|fixed_price (Festpreis-N/N unabhängig von spot_method).
 * BL-P4-02e / SPT-012: Tandem/Tridem über shared_total_length + component_profile (keine Formel-Duplikate).
 */
final class CalculationEngine
{
    /** BL-P5-01a: Längenindex-Faktor 100 = kein Indexeinfluss (Trailer / SWF-001). */
    private const NO_LENGTH_INDEX = '100.0000';

    public function __construct(
        private readonly SpecialApprovalAssessor $assessor = new SpecialApprovalAssessor,
    ) {}

    /**
     * @param  list<PositionInput>  $positions
     * @param  list<DiscountInput>  $orderDiscounts
     */
    public function calculate(
        array $positions,
        string $orderDiscountPercent,
        ?string $targetBudgetNn,
        ?string $personalDiscountLimitPercent,
        array $orderDiscounts = [],
        bool $aeEnabled = false,
    ): CalculationTotals {
        $resolvedOrderDiscounts = $this->resolveDiscountList($orderDiscounts, $orderDiscountPercent);
        $results = [];

        foreach ($positions as $position) {
            $results[] = $this->calculatePosition($position, $orderDiscountPercent, $resolvedOrderDiscounts);
        }

        $mediaGross = '0.00';
        $positionDiscountTotal = '0.00';
        $orderDiscountTotal = '0.00';
        $aeTotal = '0.00';
        $nnInvest = '0.00';
        $afterPositionTotal = '0.00';
        $afterOrderTotal = '0.00';
        $aeEligibleBase = '0';
        $specialApprovalReasons = [];

        $orderStackedPercent = $this->assessor->stackedPercent(
            array_map(fn (DiscountInput $discount): string => $discount->percent, $resolvedOrderDiscounts),
        );

        foreach ($results as $index => $result) {
            $mediaGross = Decimal::roundMoney(Decimal::add($mediaGross, $result->mediaGross));
            $positionDiscountTotal = Decimal::roundMoney(Decimal::add($positionDiscountTotal, $result->positionDiscountAmount));
            $orderDiscountTotal = Decimal::roundMoney(Decimal::add($orderDiscountTotal, $result->orderDiscountAmount));
            $aeTotal = Decimal::roundMoney(Decimal::add($aeTotal, $result->aeAmount));
            // BL-P5-02a: Produktionsbeiträge (Rabatt/AE/N/N) zählen zum Auftrag, mediaGross bleibt medienrein.
            $positionDiscountTotal = Decimal::roundMoney(Decimal::add($positionDiscountTotal, $result->productionPositionDiscountAmount));
            $orderDiscountTotal = Decimal::roundMoney(Decimal::add($orderDiscountTotal, $result->productionOrderDiscountAmount));
            $aeTotal = Decimal::roundMoney(Decimal::add($aeTotal, $result->productionAeAmount));
            $aeEligibleBase = Decimal::add($aeEligibleBase, $result->productionAeEligibleBase);
            $nnInvest = Decimal::roundMoney(Decimal::add($nnInvest, $result->nnInvest));
            $afterPositionTotal = Decimal::roundMoney(Decimal::add($afterPositionTotal, $result->afterPositionDiscount));
            $afterOrderTotal = Decimal::roundMoney(Decimal::add($afterOrderTotal, $result->afterOrderDiscount));

            $position = $positions[$index];
            $positionStackedPercent = $this->stackedPositionPercent($position);
            $appliedOrderPercent = $position->isDiscountable ? $orderStackedPercent : '0';

            $specialApprovalReasons = array_merge(
                $specialApprovalReasons,
                $this->assessor->reasonsForRates(
                    $positionStackedPercent,
                    $appliedOrderPercent,
                    $result->effectiveDiscountPercent,
                    $personalDiscountLimitPercent,
                    null,
                    $position->positionKey,
                    $position->inventoryName,
                ),
            );

            // BL-P5-02a Review: Produktionsrabatte eigenständig prüfen (eigene Zeilenflags).
            // Effektiver Rabatt nur über rabattfähige Zeilen – nicht rabattfähige verdünnen nicht.
            if ($this->hasDiscountableProduction($position)) {
                $productionStackedPercent = $this->stackedProductionPositionPercent($position);
                $discountableAmounts = $this->discountableProductionAmounts($result->productionLines);
                $productionEffective = $this->assessor->effectivePercentFromAmounts(
                    $discountableAmounts['gross'],
                    $discountableAmounts['position_discount'],
                    $discountableAmounts['order_discount'],
                );
                $specialApprovalReasons = array_merge(
                    $specialApprovalReasons,
                    $this->assessor->reasonsForRates(
                        $productionStackedPercent,
                        $orderStackedPercent,
                        $productionEffective,
                        $personalDiscountLimitPercent,
                        null,
                        $position->positionKey,
                        $position->inventoryName,
                    ),
                );
            }

            $specialApprovalReasons = array_merge(
                $specialApprovalReasons,
                $this->assessor->productionOverrideReasonsFromResults(
                    $result->productionLines,
                    $position->positionKey,
                    $position->inventoryName,
                ),
            );
        }

        foreach ($positions as $index => $position) {
            if ($position->isAeEligible) {
                $aeEligibleBase = Decimal::add($aeEligibleBase, $results[$index]->afterOrderDiscount);
            }
        }

        $orderDiscountBreakdown = $this->applyDiscountSequence($afterPositionTotal, $resolvedOrderDiscounts);
        $assessment = SpecialApprovalAssessment::fromReasons($specialApprovalReasons);

        $budgetDelta = null;
        $roundedTarget = $targetBudgetNn === null || $targetBudgetNn === ''
            ? null
            : Decimal::roundMoney($targetBudgetNn);

        if ($roundedTarget !== null) {
            $budgetDelta = Decimal::roundMoney(Decimal::sub($roundedTarget, $nnInvest));
        }

        return new CalculationTotals(
            mediaGross: $mediaGross,
            positionDiscountTotal: $positionDiscountTotal,
            orderDiscountTotal: $orderDiscountTotal,
            aeTotal: $aeTotal,
            nnInvest: $nnInvest,
            targetBudgetNn: $roundedTarget,
            budgetDelta: $budgetDelta,
            requiresSpecialApproval: $assessment->requiresSpecialApproval,
            positions: $results,
            aeEnabled: $aeEnabled,
            orderDiscounts: $orderDiscountBreakdown,
            afterPositionDiscountTotal: $afterPositionTotal,
            afterOrderDiscountTotal: $afterOrderTotal,
            aeEligibleBase: Decimal::roundMoney($aeEligibleBase),
            specialApprovalReasons: $assessment->reasons,
        );
    }

    /**
     * @param  list<DiscountInput>  $orderDiscounts
     */
    public function calculatePosition(
        PositionInput $position,
        string $orderDiscountPercent,
        array $orderDiscounts = [],
    ): PositionResult {
        // PO-SWF-SETTLEMENT-1: SWF-Längenprofile Average|Calendar + Normal|Fixed Settlement.
        // Method-Key fixed_price bleibt OUT (Match unten). Kein Medium-Hardcoding.
        if ($position->usesAverageLengthWithoutIndex()) {
            $methodAllowed = in_array(
                $position->spotMethod,
                [SpotCalculationMethod::Average, SpotCalculationMethod::Calendar],
                true,
            );
            $settlementAllowed = in_array(
                $position->pricingSettlementMode,
                [PricingSettlementMode::Normal, PricingSettlementMode::FixedPrice],
                true,
            );
            if (! $methodAllowed || ! $settlementAllowed) {
                throw new \InvalidArgumentException(
                    'SWF-Längenmedien unterstützen nur Durchschnitt und Kalender mit normalem oder Festpreis-Abschluss.',
                );
            }
        }

        return match ($position->spotMethod) {
            SpotCalculationMethod::Average => $this->calculateAveragePosition(
                $position,
                $orderDiscountPercent,
                $this->resolveDiscountList($orderDiscounts, $orderDiscountPercent),
            ),
            SpotCalculationMethod::Calendar => $this->calculateCalendarPosition(
                $position,
                $orderDiscountPercent,
                $this->resolveDiscountList($orderDiscounts, $orderDiscountPercent),
            ),
            SpotCalculationMethod::FixedPrice => throw new \InvalidArgumentException(
                'Kalkulationsart '.$position->spotMethod->value.' ist in UX-GATE-B noch nicht implementiert.',
            ),
            // PO-CALC-TKP-1B: eigener Rechenkern OaTkpNormalEngine — Spot-Engine bleibt fail-closed.
            SpotCalculationMethod::Tkp => throw new \InvalidArgumentException(
                'Kalkulationsart tkp gehört zur OA-TKP-Engine (OaTkpNormalEngine), nicht zur Spot-CalculationEngine.',
            ),
            // NATIVE-1: eigener Rechenkern FreePositionEngine — Spot-Engine bleibt fail-closed.
            SpotCalculationMethod::FreePosition => throw new \InvalidArgumentException(
                'Kalkulationsart free_position gehört zur FreePositionEngine, nicht zur Spot-CalculationEngine.',
            ),
            // WP-P2-03: eigener Rechenkern SocialMediaEngine — Spot-Engine bleibt fail-closed.
            SpotCalculationMethod::SocialMedia => throw new \InvalidArgumentException(
                'Kalkulationsart social_media gehört zur SocialMediaEngine, nicht zur Spot-CalculationEngine.',
            ),
        };
    }

    /**
     * @param  list<DiscountInput>  $orderDiscounts
     */
    private function calculateCalendarPosition(
        PositionInput $position,
        string $orderDiscountPercent,
        array $orderDiscounts,
    ): PositionResult {
        $resolved = $this->resolveComponentPlan($position);
        $index = $resolved['position_index'];
        $mediaGrossInternal = '0';
        $totalSpots = 0;
        $plannerResults = [];
        $priceSum = '0';
        $entryCount = 0;
        $componentGrosses = [];
        foreach ($resolved['components'] as $_) {
            $componentGrosses[] = '0';
        }

        foreach ($position->plannerEntries as $entry) {
            if ($entry->spotCount < 1) {
                continue;
            }

            $lineGrossInternal = '0';
            foreach ($resolved['components'] as $componentOffset => $component) {
                $part = $this->lengthSpotPrice(
                    $entry->secondPrice,
                    $component['length_seconds'],
                    $component['length_index'],
                    $position->surchargePercent,
                    $entry->spotCount,
                );
                $lineGrossInternal = Decimal::add($lineGrossInternal, $part);
                $componentGrosses[$componentOffset] = Decimal::add($componentGrosses[$componentOffset], $part);
            }

            $mediaGrossInternal = Decimal::add($mediaGrossInternal, $lineGrossInternal);
            $totalSpots += $entry->spotCount;
            $priceSum = Decimal::add($priceSum, $entry->secondPrice);
            $entryCount++;

            $plannerResults[] = [
                'date' => $entry->date,
                'hour' => $entry->hour,
                'end_hour_exclusive' => $entry->endHourExclusive,
                'day_group' => $entry->dayGroup->value,
                'spot_count' => $entry->spotCount,
                'second_price' => Decimal::roundPrice($entry->secondPrice),
                'line_gross' => Decimal::roundMoney($lineGrossInternal),
                'swf_schedule_id' => $entry->swfScheduleId,
                'swf_schedule_name' => $entry->swfScheduleName,
                'swf_schedule_deviates' => $entry->swfScheduleDeviates,
            ];
        }

        if ($plannerResults === []) {
            return $this->emptyPositionResult($position, $orderDiscountPercent, $orderDiscounts);
        }

        $displayAverage = $this->spotWeightedAverageSecondPrice(
            array_map(
                fn (array $entry): array => [
                    'spot_count' => (int) $entry['spot_count'],
                    'second_price' => (string) $entry['second_price'],
                ],
                $plannerResults,
            ),
        );
        if ($displayAverage === null && $entryCount > 0) {
            $displayAverage = Decimal::roundPrice(Decimal::div($priceSum, (string) $entryCount, 4));
        }

        return $this->finalizePosition(
            $position,
            $orderDiscountPercent,
            $orderDiscounts,
            $mediaGrossInternal,
            $totalSpots,
            $index,
            [],
            $displayAverage ?? '0',
            [],
            $plannerResults,
            $this->componentResults($resolved, array_values($componentGrosses)),
        );
    }

    /**
     * @param  list<DiscountInput>  $orderDiscounts
     */
    private function calculateAveragePosition(
        PositionInput $position,
        string $orderDiscountPercent,
        array $orderDiscounts,
    ): PositionResult {
        if ($position->timeRanges !== []) {
            return $this->calculateTimeRangePosition($position, $orderDiscountPercent, $orderDiscounts);
        }

        $uniqueRows = $this->uniqueHourRows($position->rows);

        if ($uniqueRows === []) {
            return $this->emptyPositionResult($position, $orderDiscountPercent, $orderDiscounts);
        }

        $averageSecondPrice = $this->averageSecondPrice($uniqueRows);
        $resolved = $this->resolveComponentPlan($position);
        $index = $resolved['position_index'];
        $spotCount = max(0, $position->totalSpotCount);
        $mediaGrossInternal = '0';
        $componentGrosses = [];

        foreach ($resolved['components'] as $component) {
            $part = $this->lengthSpotPrice(
                $averageSecondPrice,
                $component['length_seconds'],
                $component['length_index'],
                $position->surchargePercent,
                $spotCount,
            );
            $mediaGrossInternal = Decimal::add($mediaGrossInternal, $part);
            $componentGrosses[] = $part;
        }

        $rowResults = [];
        foreach ($uniqueRows as $row) {
            $rowResults[] = [
                'hour' => $row->hour,
                'day_group' => $row->dayGroup->value,
                'spot_count' => 0,
                'second_price' => Decimal::roundPrice($row->secondPrice),
                'line_gross' => '0.00',
            ];
        }

        return $this->finalizePosition(
            $position,
            $orderDiscountPercent,
            $orderDiscounts,
            $mediaGrossInternal,
            $spotCount,
            $index,
            $rowResults,
            $averageSecondPrice,
            [],
            [],
            $this->componentResults($resolved, $componentGrosses),
        );
    }

    /**
     * Jeder Zeitraum wird separat gerechnet und anschließend addiert.
     *
     * @param  list<DiscountInput>  $orderDiscounts
     */
    private function calculateTimeRangePosition(
        PositionInput $position,
        string $orderDiscountPercent,
        array $orderDiscounts,
    ): PositionResult {
        $resolved = $this->resolveComponentPlan($position);
        $index = $resolved['position_index'];
        $mediaGrossInternal = '0';
        $totalSpots = 0;
        $rangeResults = [];
        $rowResults = [];
        $priceSum = '0';
        $hourCount = 0;
        $componentGrosses = [];
        foreach ($resolved['components'] as $_) {
            $componentGrosses[] = '0';
        }

        foreach ($position->timeRanges as $range) {
            if ($range->hours === [] || $range->spotCount < 1) {
                continue;
            }

            $averageSecondPrice = $this->averageSecondPrice($range->hours);
            $rangeGross = '0';
            foreach ($resolved['components'] as $componentOffset => $component) {
                $part = $this->lengthSpotPrice(
                    $averageSecondPrice,
                    $component['length_seconds'],
                    $component['length_index'],
                    $position->surchargePercent,
                    $range->spotCount,
                );
                $rangeGross = Decimal::add($rangeGross, $part);
                $componentGrosses[$componentOffset] = Decimal::add($componentGrosses[$componentOffset], $part);
            }
            $mediaGrossInternal = Decimal::add($mediaGrossInternal, $rangeGross);
            $totalSpots += $range->spotCount;

            $hours = [];
            foreach ($range->hours as $row) {
                $hours[] = $row->hour;
                $priceSum = Decimal::add($priceSum, $row->secondPrice);
                $hourCount++;
                $rowResults[] = [
                    'hour' => $row->hour,
                    'day_group' => $row->dayGroup->value,
                    'spot_count' => 0,
                    'second_price' => Decimal::roundPrice($row->secondPrice),
                    'line_gross' => '0.00',
                ];
            }

            $rangeResults[] = [
                'start_hour' => $range->startHour,
                'end_hour_exclusive' => $range->endHourExclusive,
                'day_group' => $range->dayGroup->value,
                'spot_count' => $range->spotCount,
                'average_second_price' => Decimal::roundPrice($averageSecondPrice),
                'range_gross' => Decimal::roundMoney($rangeGross),
                'hours' => $hours,
            ] + ($range->swfScheduleId === null ? [] : [
                // SWF-SCHEDULE-01: rein informativer Verweis; beeinflusst keine Preisberechnung.
                'swf_schedule_id' => $range->swfScheduleId,
                'swf_schedule_name' => $range->swfScheduleName,
                'swf_schedule_deviates' => $range->swfScheduleDeviates,
            ]);
        }

        if ($rangeResults === []) {
            return $this->emptyPositionResult($position, $orderDiscountPercent, $orderDiscounts);
        }

        $displayAverage = $this->spotWeightedAverageSecondPrice(
            array_map(
                fn (array $range): array => [
                    'spot_count' => (int) $range['spot_count'],
                    'second_price' => (string) $range['average_second_price'],
                ],
                $rangeResults,
            ),
        );
        if ($displayAverage === null && $hourCount > 0) {
            $displayAverage = Decimal::roundPrice(Decimal::div($priceSum, (string) $hourCount, 4));
        }

        return $this->finalizePosition(
            $position,
            $orderDiscountPercent,
            $orderDiscounts,
            $mediaGrossInternal,
            $totalSpots,
            $index,
            $rowResults,
            $displayAverage ?? '0',
            $rangeResults,
            [],
            $this->componentResults($resolved, array_values($componentGrosses)),
        );
    }

    /**
     * SPT-009 Spotlängenindex nur für Spot Classic.
     * SWF-Längenprofile (Average + Calendar): nie Index, immer 100 (PO-SWF-CALENDAR-1).
     * Operative Indexwerte kommen ausschließlich aus der gebundenen Staffel (PO-SPOT-INDEX-1).
     */
    private function lengthIndexFor(PositionInput $position, int $lengthSeconds): string
    {
        if ($position->usesAverageLengthWithoutIndex()) {
            return self::NO_LENGTH_INDEX;
        }

        if ($position->lengthIndex === null) {
            throw new \InvalidArgumentException(
                'Für indexpflichtige Spotpositionen muss der Spotlängenindex serverseitig aufgelöst sein.',
            );
        }

        return LengthIndexValue::normalize($position->lengthIndex);
    }

    private function lengthSpotPrice(
        string $secondPrice,
        int $lengthSeconds,
        int|string $index,
        string $surchargePercent,
        int $spotCount,
    ): string {
        $lengthFactor = Decimal::div(LengthIndexValue::normalize($index), '100');
        $surchargeFactor = Decimal::add('1', Decimal::percentFactor($surchargePercent));

        return Decimal::mulMany([
            $secondPrice,
            (string) $lengthSeconds,
            $lengthFactor,
            $surchargeFactor,
            (string) max(0, $spotCount),
        ]);
    }

    /**
     * Spotgewichteter durchschnittlicher Sekundenpreis aus den bepreisten Buckets.
     * Unabhängig von Komponentenlängen/-indizes und Aufschlag (gemeinsamer Vertrag für
     * Legacy, shared_total_length und individual).
     *
     * @param  list<array{spot_count: int, second_price: string}>  $buckets
     */
    private function spotWeightedAverageSecondPrice(array $buckets): ?string
    {
        $weighted = '0';
        $totalSpots = 0;

        foreach ($buckets as $bucket) {
            $spots = max(0, (int) $bucket['spot_count']);
            if ($spots < 1) {
                continue;
            }
            $weighted = Decimal::add(
                $weighted,
                Decimal::mul((string) $bucket['second_price'], (string) $spots),
            );
            $totalSpots += $spots;
        }

        if ($totalSpots < 1) {
            return null;
        }

        return Decimal::roundPrice(Decimal::div($weighted, (string) $totalSpots, 4));
    }

    /**
     * @return array{
     *     strategy: ComponentCalculationStrategy|null,
     *     position_index: string,
     *     components: list<array{role: string, label: string, length_seconds: int, sort: int, length_index: string}>
     * }
     */
    private function resolveComponentPlan(PositionInput $position): array
    {
        if (! $position->hasComponents()) {
            $index = $this->lengthIndexFor($position, $position->lengthSeconds);

            return [
                'strategy' => null,
                'position_index' => $index,
                'components' => [[
                    'role' => 'legacy',
                    'label' => 'Spot',
                    'length_seconds' => $position->lengthSeconds,
                    'sort' => 0,
                    'length_index' => $index,
                ]],
            ];
        }

        $strategy = $position->componentCalculationStrategy
            ?? ComponentCalculationStrategy::SharedTotalLength;

        if ($strategy === ComponentCalculationStrategy::SharedTotalLength) {
            $totalLength = array_sum(array_map(
                fn (ComponentInput $component): int => $component->lengthSeconds,
                $position->components,
            ));
            $index = $this->lengthIndexFor($position, $totalLength);
            $components = [];
            foreach ($position->components as $component) {
                $components[] = [
                    'role' => $component->role->value,
                    'label' => $component->label,
                    'length_seconds' => $component->lengthSeconds,
                    'sort' => $component->sort,
                    'length_index' => $index,
                ];
            }

            return [
                'strategy' => $strategy,
                'position_index' => $index,
                'components' => [[
                    'role' => 'shared',
                    'label' => 'Gesamtlänge',
                    'length_seconds' => $totalLength,
                    'sort' => 0,
                    'length_index' => $index,
                    '_display' => $components,
                ]],
            ];
        }

        $components = [];
        foreach ($position->components as $component) {
            if ($position->usesAverageLengthWithoutIndex()) {
                $componentIndex = self::NO_LENGTH_INDEX;
            } elseif ($component->lengthIndex !== null) {
                $componentIndex = LengthIndexValue::normalize($component->lengthIndex);
            } else {
                throw new \InvalidArgumentException(
                    'Für indexpflichtige Spotkomponenten muss der Spotlängenindex serverseitig aufgelöst sein.',
                );
            }
            $components[] = [
                'role' => $component->role->value,
                'label' => $component->label,
                'length_seconds' => $component->lengthSeconds,
                'sort' => $component->sort,
                'length_index' => $componentIndex,
            ];
        }

        $totalLength = array_sum(array_column($components, 'length_seconds'));
        $positionIndex = $this->lengthIndexFor($position, max(1, $totalLength));

        return [
            'strategy' => $strategy,
            'position_index' => $positionIndex,
            'components' => $components,
        ];
    }

    /**
     * @param  array{
     *     strategy: ComponentCalculationStrategy|null,
     *     position_index: int|string,
     *     components: list<array<string, mixed>>
     * }  $resolved
     * @param  array<int, string>  $componentGrosses
     * @return list<array{role: string, label: string, length_seconds: int, sort: int, length_index: int|string, media_gross: string}>
     */
    private function componentResults(array $resolved, array $componentGrosses): array
    {
        if ($resolved['strategy'] === null) {
            return [];
        }

        if ($resolved['strategy'] === ComponentCalculationStrategy::SharedTotalLength) {
            $display = $resolved['components'][0]['_display'] ?? [];
            $rows = [];
            foreach ($display as $component) {
                $rows[] = [
                    'role' => (string) $component['role'],
                    'label' => (string) $component['label'],
                    'length_seconds' => (int) $component['length_seconds'],
                    'sort' => (int) $component['sort'],
                    'length_index' => LengthIndexValue::expose($component['length_index']) ?? 100,
                    // Gemeinsames Brutto liegt am Positionsbrutto; Komponenten zeigen keine Einzelbeträge.
                    'media_gross' => '',
                ];
            }

            return $rows;
        }

        $rows = [];
        foreach ($resolved['components'] as $offset => $component) {
            $rows[] = [
                'role' => (string) $component['role'],
                'label' => (string) $component['label'],
                'length_seconds' => (int) $component['length_seconds'],
                'sort' => (int) $component['sort'],
                'length_index' => LengthIndexValue::expose($component['length_index']) ?? 100,
                'media_gross' => Decimal::roundMoney($componentGrosses[$offset] ?? '0'),
            ];
        }

        return $rows;
    }

    /**
     * @param  list<PlanRowInput>  $rows
     * @return list<PlanRowInput>
     */
    public function uniqueHourRows(array $rows): array
    {
        $seen = [];
        $unique = [];

        foreach ($rows as $row) {
            $key = $row->hour.'|'.$row->dayGroup->value;
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $unique[] = $row;
        }

        usort($unique, fn (PlanRowInput $a, PlanRowInput $b): int => $a->hour <=> $b->hour
            ?: strcmp($a->dayGroup->value, $b->dayGroup->value));

        return $unique;
    }

    /**
     * @param  list<PlanRowInput>  $rows
     */
    public function averageSecondPrice(array $rows): string
    {
        if ($rows === []) {
            return '0';
        }

        $sum = '0';
        foreach ($rows as $row) {
            $sum = Decimal::add($sum, $row->secondPrice);
        }

        return Decimal::roundPrice(Decimal::div($sum, (string) count($rows), 4));
    }

    public function nnPerSpotFromAverage(PositionInput $position, string $orderDiscountPercent): string
    {
        if ($position->timeRanges !== []) {
            $totalSpots = 0;
            foreach ($position->timeRanges as $range) {
                $totalSpots += max(0, $range->spotCount);
            }

            if ($totalSpots < 1) {
                return '0';
            }

            $result = $this->calculatePosition($position, $orderDiscountPercent);

            return Decimal::div($result->nnInvest, (string) $totalSpots);
        }

        $uniqueRows = $this->uniqueHourRows($position->rows);

        if ($uniqueRows === []) {
            return '0';
        }

        $averagePosition = new PositionInput(
            inventoryId: $position->inventoryId,
            inventoryName: $position->inventoryName,
            positionKey: $position->positionKey,
            lengthSeconds: $position->lengthSeconds,
            surchargePercent: $position->surchargePercent,
            positionDiscountPercent: $position->positionDiscountPercent,
            aePercent: $position->aePercent,
            isDiscountable: $position->isDiscountable,
            isAeEligible: $position->isAeEligible,
            totalSpotCount: 1,
            spotMethod: SpotCalculationMethod::Average,
            rows: $uniqueRows,
            lengthIndex: $position->lengthIndex,
            timeRanges: [],
            positionDiscounts: $position->positionDiscounts,
            components: $position->components,
            componentCalculationStrategy: $position->componentCalculationStrategy,
            engineProfileKey: $position->engineProfileKey,
        );

        return $this->calculateAveragePosition(
            $averagePosition,
            $orderDiscountPercent,
            $this->resolveDiscountList([], $orderDiscountPercent),
        )->nnInvest;
    }

    public function nnPerSpot(PositionInput $position, string $orderDiscountPercent, PlanRowInput $row): string
    {
        $averagePosition = new PositionInput(
            inventoryId: $position->inventoryId,
            inventoryName: $position->inventoryName,
            positionKey: $position->positionKey,
            lengthSeconds: $position->lengthSeconds,
            surchargePercent: $position->surchargePercent,
            positionDiscountPercent: $position->positionDiscountPercent,
            aePercent: $position->aePercent,
            isDiscountable: $position->isDiscountable,
            isAeEligible: $position->isAeEligible,
            totalSpotCount: 1,
            spotMethod: SpotCalculationMethod::Average,
            rows: [$row],
            lengthIndex: $position->lengthIndex,
            timeRanges: [],
            positionDiscounts: $position->positionDiscounts,
            components: $position->components,
            componentCalculationStrategy: $position->componentCalculationStrategy,
            engineProfileKey: $position->engineProfileKey,
        );

        return $this->calculateAveragePosition(
            $averagePosition,
            $orderDiscountPercent,
            $this->resolveDiscountList([], $orderDiscountPercent),
        )->nnInvest;
    }

    /**
     * @param  list<DiscountInput>  $orderDiscounts
     * @param  list<array{hour: int, day_group: string, spot_count: int, second_price: string, line_gross: string}>  $rowResults
     * @param  list<array{start_hour: int, end_hour_exclusive: int, day_group: string, spot_count: int, average_second_price: string, range_gross: string, hours: list<int>, swf_schedule_id?: int, swf_schedule_name?: string|null, swf_schedule_deviates?: bool}>  $timeRanges
     * @param  list<array{date: string, hour: int, end_hour_exclusive?: int|null, day_group: string, spot_count: int, second_price: string, line_gross: string, swf_schedule_id?: int|null, swf_schedule_name?: string|null, swf_schedule_deviates?: bool}>  $plannerEntries
     * @param  list<array{role: string, label: string, length_seconds: int, sort: int, length_index: int|string, media_gross: string}>  $components
     */
    private function finalizePosition(
        PositionInput $position,
        string $orderDiscountPercent,
        array $orderDiscounts,
        string $mediaGrossInternal,
        int $spotCount,
        int|string $index,
        array $rowResults,
        string $averageSecondPrice,
        array $timeRanges = [],
        array $plannerEntries = [],
        array $components = [],
    ): PositionResult {
        $mediaGrossRounded = Decimal::roundMoney($mediaGrossInternal);
        $production = $this->calculateProduction($position, $orderDiscounts);

        if ($position->pricingSettlementMode === PricingSettlementMode::FixedPrice) {
            if (Decimal::cmp($mediaGrossInternal, '0') === 0) {
                throw new \InvalidArgumentException(
                    'Festpreis erfordert ein berechenbares Mediabrutto größer 0.',
                );
            }

            $fixedNnRaw = $position->fixedPriceNn ?? '0';
            if (Decimal::cmp($fixedNnRaw, '0') <= 0) {
                throw new \InvalidArgumentException(
                    'Festpreis erfordert einen N/N-Endbetrag größer 0.',
                );
            }

            $nnInvest = Decimal::roundMoney($fixedNnRaw);
            $aeSettlement = $this->deriveFixedPriceAe($nnInvest, $position);
            $factors = $this->deriveSettlementFactors($mediaGrossInternal, $nnInvest);
            $discountBeforeAe = $this->deriveSettlementFactors(
                $mediaGrossInternal,
                $aeSettlement['net_before_ae'],
            )['effectiveDiscountPercent'];

            return new PositionResult(
                mediaGross: $mediaGrossRounded,
                positionDiscountAmount: '0.00',
                afterPositionDiscount: $mediaGrossRounded,
                orderDiscountAmount: '0.00',
                afterOrderDiscount: $aeSettlement['net_before_ae'],
                aeAmount: $aeSettlement['ae_amount'],
                nnInvest: Decimal::roundMoney(Decimal::add($nnInvest, $production['nn'])),
                effectiveDiscountPercent: $factors['effectiveDiscountPercent'],
                spotCount: $spotCount,
                lengthIndex: LengthIndexValue::expose($index) ?? 100,
                rows: $rowResults,
                averageSecondPrice: Decimal::roundPrice($averageSecondPrice),
                timeRanges: $timeRanges,
                plannerEntries: $plannerEntries,
                positionDiscounts: [],
                orderDiscounts: [],
                needsSpotRedistribution: $position->needsSpotRedistribution,
                legacyTotalSpotCount: $position->needsSpotRedistribution ? $position->totalSpotCount : null,
                components: $components,
                componentCalculationStrategy: $position->hasComponents()
                    ? ($position->componentCalculationStrategy ?? ComponentCalculationStrategy::SharedTotalLength)
                    : null,
                pricingSettlementMode: PricingSettlementMode::FixedPrice,
                fixedPriceNn: $nnInvest,
                effectivePayFactorPercent: $factors['effectivePayFactorPercent'],
                effectiveDiscountBeforeAePercent: $discountBeforeAe,
                productionGross: $production['gross'],
                productionNnInvest: $production['nn'],
                productionLines: $production['lines'],
                productionPositionDiscountAmount: $production['position_discount'],
                productionOrderDiscountAmount: $production['order_discount'],
                productionAeAmount: $production['ae'],
                productionAeEligibleBase: $production['ae_base'],
            );
        }

        $positionDiscounts = $position->isDiscountable
            ? $this->resolveDiscountList($position->positionDiscounts, $position->positionDiscountPercent)
            : [];
        $appliedOrderDiscounts = $position->isDiscountable
            ? $orderDiscounts
            : [];

        $positionSequence = $this->applyDiscountSequence($mediaGrossInternal, $positionDiscounts);
        $afterPosition = $positionSequence === []
            ? $mediaGrossInternal
            : $positionSequence[array_key_last($positionSequence)]['remaining'];
        $orderSequence = $this->applyDiscountSequence($afterPosition, $appliedOrderDiscounts);
        $afterOrder = $orderSequence === []
            ? $afterPosition
            : $orderSequence[array_key_last($orderSequence)]['remaining'];

        $aeAmountInternal = $position->isAeEligible
            ? Decimal::mul($afterOrder, Decimal::percentFactor($position->aePercent))
            : '0';
        $nnInternal = Decimal::sub($afterOrder, $aeAmountInternal);

        $effectiveDiscount = '0';
        if (Decimal::cmp($mediaGrossInternal, '0') !== 0) {
            $effectiveDiscount = Decimal::mul(
                Decimal::sub('1', Decimal::div($afterOrder, $mediaGrossInternal)),
                '100',
            );
        }

        $effectivePayFactor = null;
        if (Decimal::cmp($mediaGrossInternal, '0') !== 0) {
            $effectivePayFactor = Decimal::roundPrice(
                Decimal::mul(Decimal::div($nnInternal, $mediaGrossInternal), '100'),
            );
        }

        return new PositionResult(
            mediaGross: Decimal::roundMoney($mediaGrossInternal),
            positionDiscountAmount: Decimal::roundMoney(Decimal::sub($mediaGrossInternal, $afterPosition)),
            afterPositionDiscount: Decimal::roundMoney($afterPosition),
            orderDiscountAmount: Decimal::roundMoney(Decimal::sub($afterPosition, $afterOrder)),
            afterOrderDiscount: Decimal::roundMoney($afterOrder),
            aeAmount: Decimal::roundMoney($aeAmountInternal),
            nnInvest: Decimal::roundMoney(Decimal::add($nnInternal, $production['nn'])),
            effectiveDiscountPercent: Decimal::roundPrice($effectiveDiscount),
            spotCount: $spotCount,
            lengthIndex: LengthIndexValue::expose($index) ?? 100,
            rows: $rowResults,
            averageSecondPrice: Decimal::roundPrice($averageSecondPrice),
            timeRanges: $timeRanges,
            plannerEntries: $plannerEntries,
            positionDiscounts: $positionSequence,
            orderDiscounts: $orderSequence,
            needsSpotRedistribution: $position->needsSpotRedistribution,
            legacyTotalSpotCount: $position->needsSpotRedistribution ? $position->totalSpotCount : null,
            components: $components,
            componentCalculationStrategy: $position->hasComponents()
                ? ($position->componentCalculationStrategy ?? ComponentCalculationStrategy::SharedTotalLength)
                : null,
            pricingSettlementMode: PricingSettlementMode::Normal,
            fixedPriceNn: null,
            effectivePayFactorPercent: $effectivePayFactor,
            productionGross: $production['gross'],
            productionNnInvest: $production['nn'],
            productionLines: $production['lines'],
            productionPositionDiscountAmount: $production['position_discount'],
            productionOrderDiscountAmount: $production['order_discount'],
            productionAeAmount: $production['ae'],
            productionAeEligibleBase: $production['ae_base'],
        );
    }

    /**
     * BL-P5-02a: Produktionszeilen rechnen nach denselben Rabatt-/AE-Regeln wie die Medienleistung,
     * aber nur nach ihren eigenen eingefrorenen Flags (Initial: nicht rabattfähig, nicht AE-fähig).
     * Menge 0 ergibt Brutto 0 und bleibt speicherbar.
     * Wiederverwendbar für Spot/SWF sowie OA/Free-Adapter.
     *
     * @param  list<ProductionLineInput>  $productionLines
     * @param  list<DiscountInput>  $positionDiscounts
     * @param  list<DiscountInput>  $orderDiscounts
     * @return array{
     *     lines: list<ProductionLineResult>,
     *     gross: string,
     *     position_discount: string,
     *     order_discount: string,
     *     ae: string,
     *     ae_base: string,
     *     nn: string
     * }
     */
    public function calculateProductionTotals(
        array $productionLines,
        array $positionDiscounts,
        string $positionDiscountPercent,
        array $orderDiscounts,
        string $productionAePercent,
    ): array {
        $totals = [
            'lines' => [],
            'gross' => '0.00',
            'position_discount' => '0.00',
            'order_discount' => '0.00',
            'ae' => '0.00',
            'ae_base' => '0.00',
            'nn' => '0.00',
        ];

        if ($productionLines === []) {
            return $totals;
        }

        $positionDiscounts = $this->resolveDiscountList($positionDiscounts, $positionDiscountPercent);
        $appliedPositionPercent = $this->assessor->stackedPercent(
            array_map(fn (DiscountInput $discount): string => $discount->percent, $positionDiscounts),
        );
        /** @var list<array{type: string, custom_label: string|null, percent: string}> $appliedDiscountsSnapshot */
        $appliedDiscountsSnapshot = array_map(
            fn (DiscountInput $discount): array => [
                'type' => $discount->type->value,
                'custom_label' => $discount->customLabel,
                'percent' => Decimal::roundPrice($discount->percent),
            ],
            $positionDiscounts,
        );

        foreach ($productionLines as $line) {
            $gross = Decimal::mul($line->quantity, $line->unitPrice);

            $positionSequence = $line->isDiscountable
                ? $this->applyDiscountSequence($gross, $positionDiscounts)
                : [];
            $afterPosition = $positionSequence === []
                ? $gross
                : $positionSequence[array_key_last($positionSequence)]['remaining'];
            $orderSequence = $line->isDiscountable
                ? $this->applyDiscountSequence($afterPosition, $orderDiscounts)
                : [];
            $afterOrder = $orderSequence === []
                ? $afterPosition
                : $orderSequence[array_key_last($orderSequence)]['remaining'];

            $appliedAePercent = $line->isAeEligible
                ? Decimal::roundPrice($productionAePercent)
                : '0';
            $ae = $line->isAeEligible
                ? Decimal::mul($afterOrder, Decimal::percentFactor($productionAePercent))
                : '0';
            $nn = Decimal::sub($afterOrder, $ae);

            $result = new ProductionLineResult(
                clientKey: $line->clientKey,
                productionType: $line->productionType,
                label: $line->label,
                quantity: $line->quantity,
                unitPrice: Decimal::roundMoney($line->unitPrice),
                lineGross: Decimal::roundMoney($gross),
                isDiscountable: $line->isDiscountable,
                isAeEligible: $line->isAeEligible,
                remark: $line->remark,
                productionPriceListId: $line->productionPriceListId,
                productionPriceListVersion: $line->productionPriceListVersion,
                listUnitPrice: $line->listUnitPrice,
                overrideReason: $line->overrideReason,
                priceSource: $line->priceSource,
                requiresAdoptionConfirmation: $line->requiresAdoptionConfirmation,
                positionDiscountAmount: Decimal::roundMoney(Decimal::sub($gross, $afterPosition)),
                afterPositionDiscount: Decimal::roundMoney($afterPosition),
                orderDiscountAmount: Decimal::roundMoney(Decimal::sub($afterPosition, $afterOrder)),
                afterOrderDiscount: Decimal::roundMoney($afterOrder),
                positionDiscountPercent: $line->isDiscountable
                    ? $appliedPositionPercent
                    : Decimal::roundPrice('0'),
                positionDiscountsSnapshot: $line->isDiscountable ? $appliedDiscountsSnapshot : [],
                aePercent: $appliedAePercent,
                aeAmount: Decimal::roundMoney($ae),
                nnInvest: Decimal::roundMoney($nn),
                sort: $line->sort,
            );

            $totals['lines'][] = $result;
            $totals['gross'] = Decimal::roundMoney(Decimal::add($totals['gross'], $result->lineGross));
            $totals['position_discount'] = Decimal::roundMoney(Decimal::add($totals['position_discount'], $result->positionDiscountAmount));
            $totals['order_discount'] = Decimal::roundMoney(Decimal::add($totals['order_discount'], $result->orderDiscountAmount));
            $totals['ae'] = Decimal::roundMoney(Decimal::add($totals['ae'], $result->aeAmount));
            $totals['nn'] = Decimal::roundMoney(Decimal::add($totals['nn'], $result->nnInvest));
            if ($line->isAeEligible) {
                $totals['ae_base'] = Decimal::roundMoney(Decimal::add($totals['ae_base'], $result->afterOrderDiscount));
            }
        }

        return $totals;
    }

    /**
     * @param  list<DiscountInput>  $orderDiscounts
     * @return array{
     *     lines: list<ProductionLineResult>,
     *     gross: string,
     *     position_discount: string,
     *     order_discount: string,
     *     ae: string,
     *     ae_base: string,
     *     nn: string
     * }
     */
    private function calculateProduction(PositionInput $position, array $orderDiscounts): array
    {
        return $this->calculateProductionTotals(
            $position->productionLines,
            $position->positionDiscounts,
            $position->positionDiscountPercent,
            $orderDiscounts,
            $position->productionAePercent,
        );
    }

    /**
     * @param  list<DiscountInput>  $orderDiscounts
     */
    private function emptyPositionResult(PositionInput $position, string $orderDiscountPercent, array $orderDiscounts): PositionResult
    {
        $index = $this->lengthIndexFor($position, $position->lengthSeconds);

        if ($position->pricingSettlementMode === PricingSettlementMode::FixedPrice
            && $position->fixedPriceNn !== null
            && $position->fixedPriceNn !== ''
            && Decimal::cmp($position->fixedPriceNn, '0') > 0
        ) {
            throw new \InvalidArgumentException(
                'Festpreis erfordert ein berechenbares Mediabrutto größer 0.',
            );
        }

        return $this->finalizePosition(
            $position,
            $orderDiscountPercent,
            $orderDiscounts,
            '0',
            0,
            $index,
            [],
            '0',
        );
    }

    /**
     * BL-P4-02d: AE wird aus dem N/N-Festpreis rückwärts ausgewiesen, ohne ihn zu ändern.
     *
     * @return array{net_before_ae: string, ae_amount: string}
     */
    private function deriveFixedPriceAe(string $fixedNn, PositionInput $position): array
    {
        if (! $position->isAeEligible) {
            return [
                'net_before_ae' => $fixedNn,
                'ae_amount' => '0.00',
            ];
        }

        if (Decimal::cmp($position->aePercent, '0') < 0) {
            throw new \InvalidArgumentException('AE-Satz darf nicht negativ sein.');
        }

        if (Decimal::cmp($position->aePercent, '0') === 0) {
            return [
                'net_before_ae' => $fixedNn,
                'ae_amount' => '0.00',
            ];
        }

        if (Decimal::cmp($position->aePercent, '100') >= 0) {
            throw new \InvalidArgumentException(
                'AE-Satz muss kleiner als 100 % sein (Festpreis-Rückrechnung).',
            );
        }

        $netBeforeAe = Decimal::roundMoney(
            Decimal::div($fixedNn, Decimal::oneMinusPercent($position->aePercent)),
        );
        $aeAmount = Decimal::roundMoney(Decimal::sub($netBeforeAe, $fixedNn));

        return [
            'net_before_ae' => $netBeforeAe,
            'ae_amount' => $aeAmount,
        ];
    }

    /**
     * @return array{effectiveDiscountPercent: string, effectivePayFactorPercent: string}
     */
    private function deriveSettlementFactors(string $mediaGrossInternal, string $nnInternal): array
    {
        return [
            'effectiveDiscountPercent' => Decimal::roundPrice(
                Decimal::mul(
                    Decimal::sub('1', Decimal::div($nnInternal, $mediaGrossInternal)),
                    '100',
                ),
            ),
            'effectivePayFactorPercent' => Decimal::roundPrice(
                Decimal::mul(Decimal::div($nnInternal, $mediaGrossInternal), '100'),
            ),
        ];
    }

    /**
     * @param  list<DiscountInput>  $discounts
     * @return list<DiscountInput>
     */
    private function resolveDiscountList(array $discounts, string $legacyPercent): array
    {
        if ($discounts !== []) {
            return $discounts;
        }

        if (Decimal::cmp($legacyPercent, '0') <= 0) {
            return [];
        }

        return [new DiscountInput(DiscountType::Quantity, $legacyPercent)];
    }

    /**
     * @param  list<DiscountInput>  $discounts
     * @return list<array{type: string, label: string, percent: string, amount: string, remaining: string}>
     */
    private function applyDiscountSequence(string $startAmount, array $discounts): array
    {
        $remaining = $startAmount;
        $rows = [];

        foreach ($discounts as $discount) {
            $next = Decimal::mul($remaining, Decimal::oneMinusPercent($discount->percent));
            $amount = Decimal::sub($remaining, $next);
            $rows[] = [
                'type' => $discount->type->value,
                'label' => $discount->displayName(),
                'percent' => Decimal::roundPrice($discount->percent),
                'amount' => Decimal::roundMoney($amount),
                'remaining' => Decimal::roundMoney($next),
            ];
            $remaining = $next;
        }

        return $rows;
    }

    private function stackedPositionPercent(PositionInput $position): string
    {
        if (! $position->isDiscountable) {
            return '0';
        }

        $discounts = $this->resolveDiscountList($position->positionDiscounts, $position->positionDiscountPercent);

        return $this->assessor->stackedPercent(
            array_map(fn (DiscountInput $discount): string => $discount->percent, $discounts),
        );
    }

    private function hasDiscountableProduction(PositionInput $position): bool
    {
        foreach ($position->productionLines as $line) {
            if ($line->isDiscountable) {
                return true;
            }
        }

        return false;
    }

    /**
     * Gestapelter Positionsrabatt für rabattfähige Produktionsleistung (unabhängig vom Trägerflag).
     */
    private function stackedProductionPositionPercent(PositionInput $position): string
    {
        if (! $this->hasDiscountableProduction($position)) {
            return '0';
        }

        $discounts = $this->resolveDiscountList($position->positionDiscounts, $position->positionDiscountPercent);

        return $this->assessor->stackedPercent(
            array_map(fn (DiscountInput $discount): string => $discount->percent, $discounts),
        );
    }

    /**
     * Nur rabattfähige Produktionszeilen für die effektive Sonderfreigabe-Prüfung (COM-002).
     *
     * @param  list<ProductionLineResult>  $lines
     * @return array{gross: string, position_discount: string, order_discount: string}
     */
    private function discountableProductionAmounts(array $lines): array
    {
        $gross = '0.00';
        $positionDiscount = '0.00';
        $orderDiscount = '0.00';

        foreach ($lines as $line) {
            if (! $line->isDiscountable) {
                continue;
            }

            $gross = Decimal::roundMoney(Decimal::add($gross, $line->lineGross));
            $positionDiscount = Decimal::roundMoney(Decimal::add($positionDiscount, $line->positionDiscountAmount));
            $orderDiscount = Decimal::roundMoney(Decimal::add($orderDiscount, $line->orderDiscountAmount));
        }

        return [
            'gross' => $gross,
            'position_discount' => $positionDiscount,
            'order_discount' => $orderDiscount,
        ];
    }
}
