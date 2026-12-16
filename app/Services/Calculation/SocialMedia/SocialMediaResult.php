<?php

namespace App\Services\Calculation\SocialMedia;

use App\Enums\PricingSettlementMode;
use App\Services\Calculation\ProductionLineResult;

/**
 * WP-P2-03: Ergebnis der Social-Media-Positionsberechnung.
 *
 * @param  list<SocialMediaGroupInput>  $groups
 * @param  list<SocialMediaLineInput>  $lines
 * @param  list<ProductionLineResult>  $productionLines
 */
final readonly class SocialMediaResult
{
    /**
     * @param  list<SocialMediaGroupInput>  $groups
     * @param  list<SocialMediaLineInput>  $lines
     * @param  list<ProductionLineResult>  $productionLines
     * @param  numeric-string  $mediaGross
     * @param  numeric-string  $boosterAmount
     * @param  numeric-string  $nnInvest  Medien-N/N + Booster + Produktion-N/N
     */
    public function __construct(
        public array $groups,
        public array $lines,
        public SocialMediaBoosterInput $booster,
        public string $mediaGross,
        public string $boosterAmount,
        public string $positionDiscountAmount,
        public string $afterPositionDiscount,
        public string $orderDiscountAmount,
        public string $afterOrderDiscount,
        public string $aeAmount,
        public string $mediaNnInvest,
        public string $productionGross,
        public string $productionNnInvest,
        public array $productionLines,
        public string $nnInvest,
        public string $effectiveDiscountPercent,
        public ?string $effectivePayFactorPercent,
        public string $aePercent = '0',
        public bool $isDiscountable = false,
        public bool $isAeEligible = false,
        public PricingSettlementMode $pricingSettlementMode = PricingSettlementMode::Normal,
        /** @var 'legacy'|'per_line' */
        public string $boosterModel = 'legacy',
    ) {}
}
