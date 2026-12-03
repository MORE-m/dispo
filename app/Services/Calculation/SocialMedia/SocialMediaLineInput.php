<?php

namespace App\Services\Calculation\SocialMedia;

use App\Enums\SocialPriceSource;

/**
 * WP-P2-03: eine normalisierte Social-Leistungszeile vor Persistenz.
 */
final readonly class SocialMediaLineInput
{
    /**
     * @param  numeric-string  $quantity
     * @param  numeric-string  $unitPrice
     * @param  numeric-string|null  $listUnitPrice
     * @param  numeric-string  $lineTotal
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
    ) {}
}
