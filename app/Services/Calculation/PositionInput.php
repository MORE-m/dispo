<?php

namespace App\Services\Calculation;

use App\Enums\ComponentCalculationStrategy;
use App\Enums\PricingSettlementMode;
use App\Enums\SpotCalculationMethod;
use App\Support\Calculation\EngineProfileRegistry;

final readonly class PositionInput
{
    /**
     * @param  list<PlanRowInput>  $rows
     * @param  list<TimeRangeInput>  $timeRanges
     * @param  list<PlannerEntryInput>  $plannerEntries
     * @param  list<DiscountInput>  $positionDiscounts
     * @param  list<ComponentInput>  $components
     * @param  list<ProductionLineInput>  $productionLines
     */
    public function __construct(
        public int $inventoryId,
        public string $inventoryName,
        public ?string $positionKey,
        public int $lengthSeconds,
        public string $surchargePercent,
        public string $positionDiscountPercent,
        public string $aePercent,
        public bool $isDiscountable,
        public bool $isAeEligible,
        public int $totalSpotCount,
        public SpotCalculationMethod $spotMethod,
        public array $rows,
        public int|string|null $lengthIndex = null,
        public array $timeRanges = [],
        public array $plannerEntries = [],
        public array $positionDiscounts = [],
        public bool $needsSpotRedistribution = false,
        public array $components = [],
        public ?ComponentCalculationStrategy $componentCalculationStrategy = null,
        public PricingSettlementMode $pricingSettlementMode = PricingSettlementMode::Normal,
        public ?string $fixedPriceNn = null,
        /** BL-P5-01a / PO-ALLONGE-1 / PO-SWF-PROMO-1 / PO-SWF-CALENDAR-1: SWF ohne Spotlängenindex (Index fest 100). */
        public ?string $engineProfileKey = null,
        /** BL-P5-02a / PO-PRE-UAT-UX-03: gepinnte Produktionszeilen für freigegebene Profile. */
        public array $productionLines = [],
        /** BL-P5-02a: AE-Satz für AE-fähige Produktionszeilen (0 ohne Auftrags-AE). */
        public string $productionAePercent = '0',
    ) {}

    public function hasProductionLines(): bool
    {
        return $this->productionLines !== [];
    }

    public function isSwfTrailer(): bool
    {
        return $this->engineProfileKey === EngineProfileRegistry::PROFILE_SWF_TRAILER;
    }

    public function isSwfAllonge(): bool
    {
        return $this->engineProfileKey === EngineProfileRegistry::PROFILE_SWF_ALLONGE;
    }

    public function isSwfPromo(): bool
    {
        return $this->engineProfileKey === EngineProfileRegistry::PROFILE_SWF_PROMO;
    }

    public function isSwfContest(): bool
    {
        return $this->engineProfileKey === EngineProfileRegistry::PROFILE_SWF_CONTEST;
    }

    public function usesAverageLengthWithoutIndex(): bool
    {
        return EngineProfileRegistry::usesLengthWithoutIndex((string) $this->engineProfileKey);
    }

    public function usesLengthWithoutIndex(): bool
    {
        return EngineProfileRegistry::usesLengthWithoutIndex((string) $this->engineProfileKey);
    }

    public function hasComponents(): bool
    {
        return $this->components !== [];
    }
}
