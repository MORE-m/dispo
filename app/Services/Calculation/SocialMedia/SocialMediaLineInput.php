<?php

namespace App\Services\Calculation\SocialMedia;

use App\Enums\SocialPriceSource;

/**
 * WP-P2-03 / SOCIAL-V2: normalisierte Social-Leistungszeile vor Persistenz.
 *
 * Boosterbudget ist der Gesamtbetrag der Leistungszeile (keine Mengenmultiplikation).
 */
final readonly class SocialMediaLineInput
{
    /**
     * @param  numeric-string  $quantity
     * @param  numeric-string  $unitPrice
     * @param  numeric-string|null  $listUnitPrice
     * @param  numeric-string  $lineTotal
     * @param  numeric-string  $boosterAmount
     * @param  numeric-string|null  $boosterListAmount
     */
    public function __construct(
        public string $clientKey,
        public ?int $socialGroupSortKey,
        public ?int $serviceTypeId,
        public string $serviceTypeCode,
        public string $serviceTypeName,
        public ?string $description,
        public string $quantity,
        public string $unit,
        public string $unitPrice,
        public ?string $listUnitPrice,
        public SocialPriceSource $priceSource,
        public ?int $socialPriceListId,
        public ?string $socialPriceListVersion,
        public ?int $socialPriceListYear,
        public ?int $socialPriceListRevision,
        public string $lineTotal,
        public ?string $planningNotes,
        public int $sort,
        public string $boosterAmount = '0.00',
        public ?string $boosterStartsOn = null,
        public ?string $boosterEndsOn = null,
        public ?string $boosterPlanningNotes = null,
        public ?string $boosterPriceSource = null,
        public ?string $boosterListAmount = null,
        public ?int $socialBoosterPriceListId = null,
        public ?string $boosterPriceListVersion = null,
        public ?int $boosterPriceListYear = null,
        public ?int $boosterPriceListRevision = null,
        public ?string $boosterPriceListScope = null,
    ) {}
}
