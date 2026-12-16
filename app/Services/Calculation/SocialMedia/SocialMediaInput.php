<?php

namespace App\Services\Calculation\SocialMedia;

/**
 * WP-P2-03: Eingabe für die Social-Media-Positionsberechnung.
 *
 * @param  list<SocialMediaGroupInput>  $groups
 * @param  list<SocialMediaLineInput>  $lines
 * @param  numeric-string  $aePercent  immer 0 für Social-Medienpreis (SOC-005)
 */
final readonly class SocialMediaInput
{
    /**
     * @param  list<SocialMediaGroupInput>  $groups
     * @param  list<SocialMediaLineInput>  $lines
     */
    public function __construct(
        public array $groups,
        public array $lines,
        public SocialMediaBoosterInput $booster,
        public string $aePercent = '0',
        public bool $isDiscountable = false,
        public bool $isAeEligible = false,
        public ?string $positionKey = null,
        public ?string $inventoryName = null,
        /** @var 'legacy'|'per_line' */
        public string $boosterModel = 'legacy',
    ) {}
}
