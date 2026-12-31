<?php

namespace App\Services\Calculation;

use App\Enums\ComponentCalculationStrategy;
use App\Enums\PricingSettlementMode;

final readonly class PositionResult
{
    /**
     * @param  list<array{hour: int, day_group: string, spot_count: int, second_price: string, line_gross: string}>  $rows
     * @param  list<array{start_hour: int, end_hour_exclusive: int, day_group: string, spot_count: int, average_second_price: string, range_gross: string, hours: list<int>, swf_schedule_id?: int, swf_schedule_name?: string|null, swf_schedule_deviates?: bool}>  $timeRanges
     * @param  list<array{date: string, hour: int, end_hour_exclusive?: int|null, day_group: string, spot_count: int, second_price: string, line_gross: string, swf_schedule_id?: int|null, swf_schedule_name?: string|null, swf_schedule_deviates?: bool}>  $plannerEntries
     * @param  list<array{type: string, label: string, percent: string, amount: string, remaining: string}>  $positionDiscounts
     * @param  list<array{type: string, label: string, percent: string, amount: string, remaining: string}>  $orderDiscounts
     * @param  list<array{role: string, label: string, length_seconds: int, sort: int, length_index: int|string, media_gross: string}>  $components
     * @param  list<ProductionLineResult>  $productionLines  BL-P5-02a: Produktionszeilen; `nnInvest` enthält deren N/N, `mediaGross` und die Medien-Rabattfelder bleiben medienrein.
     */
    public function __construct(
        public string $mediaGross,
        public string $positionDiscountAmount,
        public string $afterPositionDiscount,
        public string $orderDiscountAmount,
        public string $afterOrderDiscount,
        public string $aeAmount,
        public string $nnInvest,
        public string $effectiveDiscountPercent,
        public int $spotCount,
        public int|string $lengthIndex,
        public array $rows,
        public ?string $averageSecondPrice = null,
        public array $timeRanges = [],
        public array $plannerEntries = [],
        public array $positionDiscounts = [],
        public array $orderDiscounts = [],
        public bool $needsSpotRedistribution = false,
        public ?int $legacyTotalSpotCount = null,
        public array $components = [],
        public ?ComponentCalculationStrategy $componentCalculationStrategy = null,
        public PricingSettlementMode $pricingSettlementMode = PricingSettlementMode::Normal,
        public ?string $fixedPriceNn = null,
        public ?string $effectivePayFactorPercent = null,
        public ?string $effectiveDiscountBeforeAePercent = null,
        public string $productionGross = '0.00',
        public string $productionNnInvest = '0.00',
        public array $productionLines = [],
        public string $productionPositionDiscountAmount = '0.00',
        public string $productionOrderDiscountAmount = '0.00',
        public string $productionAeAmount = '0.00',
        public string $productionAeEligibleBase = '0.00',
        /**
         * PO-CALC-TKP-1D2a: additive methodenspezifische Preview-Details.
         * Spot/SWF: null. OA-TKP: { method: 'tkp', tkp: {...} }.
         *
         * @var array{method: string, tkp?: array<string, mixed>}|null
         */
        public ?array $methodResult = null,
        /** @var array<string, mixed>|null */
        public ?array $lengthIndexMeta = null,
    ) {}

    /**
     * N/N der Medienleistung ohne Produktion (Dispo-Trägerzeile).
     */
    public function mediaNnInvest(): string
    {
        return Decimal::roundMoney(Decimal::sub($this->nnInvest, $this->productionNnInvest));
    }

    /**
     * Ergänzt eine medienreine Position um Produktionskosten. TKP, Sekundenpreis,
     * Längenindex und Media-Festpreis bleiben unverändert.
     *
     * @param  list<ProductionLineResult>  $productionLines
     */
    public function withAddedProduction(
        string $productionGross,
        string $productionNnInvest,
        array $productionLines,
        string $productionPositionDiscountAmount = '0.00',
        string $productionOrderDiscountAmount = '0.00',
        string $productionAeAmount = '0.00',
        string $productionAeEligibleBase = '0.00',
    ): self {
        return new self(
            mediaGross: $this->mediaGross,
            positionDiscountAmount: $this->positionDiscountAmount,
            afterPositionDiscount: $this->afterPositionDiscount,
            orderDiscountAmount: $this->orderDiscountAmount,
            afterOrderDiscount: $this->afterOrderDiscount,
            aeAmount: $this->aeAmount,
            nnInvest: Decimal::roundMoney(Decimal::add($this->nnInvest, $productionNnInvest)),
            effectiveDiscountPercent: $this->effectiveDiscountPercent,
            spotCount: $this->spotCount,
            lengthIndex: $this->lengthIndex,
            rows: $this->rows,
            averageSecondPrice: $this->averageSecondPrice,
            timeRanges: $this->timeRanges,
            plannerEntries: $this->plannerEntries,
            positionDiscounts: $this->positionDiscounts,
            orderDiscounts: $this->orderDiscounts,
            needsSpotRedistribution: $this->needsSpotRedistribution,
            legacyTotalSpotCount: $this->legacyTotalSpotCount,
            components: $this->components,
            componentCalculationStrategy: $this->componentCalculationStrategy,
            pricingSettlementMode: $this->pricingSettlementMode,
            fixedPriceNn: $this->fixedPriceNn,
            effectivePayFactorPercent: $this->effectivePayFactorPercent,
            effectiveDiscountBeforeAePercent: $this->effectiveDiscountBeforeAePercent,
            productionGross: $productionGross,
            productionNnInvest: $productionNnInvest,
            productionLines: $productionLines,
            productionPositionDiscountAmount: $productionPositionDiscountAmount,
            productionOrderDiscountAmount: $productionOrderDiscountAmount,
            productionAeAmount: $productionAeAmount,
            productionAeEligibleBase: $productionAeEligibleBase,
            methodResult: $this->methodResult,
            lengthIndexMeta: $this->lengthIndexMeta,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'media_gross' => $this->mediaGross,
            'position_discount_amount' => $this->positionDiscountAmount,
            'after_position_discount' => $this->afterPositionDiscount,
            'order_discount_amount' => $this->orderDiscountAmount,
            'after_order_discount' => $this->afterOrderDiscount,
            'ae_amount' => $this->aeAmount,
            'nn_invest' => $this->nnInvest,
            'effective_discount_percent' => $this->effectiveDiscountPercent,
            'spot_count' => $this->spotCount,
            'length_index' => LengthIndexValue::expose($this->lengthIndex),
            'average_second_price' => $this->averageSecondPrice,
            'rows' => $this->rows,
            'time_ranges' => $this->timeRanges,
            'planner_entries' => $this->plannerEntries,
            'position_discounts' => $this->positionDiscounts,
            'order_discounts' => $this->orderDiscounts,
            'needs_spot_redistribution' => $this->needsSpotRedistribution,
            'legacy_total_spot_count' => $this->legacyTotalSpotCount,
            'components' => $this->components,
            'component_calculation_strategy' => $this->componentCalculationStrategy?->value,
            'pricing_settlement_mode' => $this->pricingSettlementMode->value,
            'fixed_price_nn' => $this->fixedPriceNn,
            'effective_pay_factor_percent' => $this->effectivePayFactorPercent,
            'effective_discount_before_ae_percent' => $this->effectiveDiscountBeforeAePercent,
            'production_gross' => $this->productionGross,
            'production_nn_invest' => $this->productionNnInvest,
            'media_nn_invest' => $this->mediaNnInvest(),
            'production_lines' => array_map(
                static fn (ProductionLineResult $line): array => $line->toArray(),
                $this->productionLines,
            ),
            // Additive; bestehende Clients ignorieren unbekannte Keys.
            'method_result' => $this->methodResult,
            'length_index_meta' => $this->lengthIndexMeta,
        ];
    }
}
