<?php

namespace App\Services\Calculation\SocialMedia;

/**
 * WP-P2-03 / S03: Boosterbudget getrennt vom Medienpreis.
 *
 * SOCIAL-CONFIG-02: optionaler Preisquellen-Snapshot (admin_list|individual); null = historisch/kein Betrag.
 *
 * @param  numeric-string  $amount
 * @param  numeric-string|null  $listAmount
 */
final readonly class SocialMediaBoosterInput
{
    public function __construct(
        public string $amount,
        public ?string $startsOn,
        public ?string $endsOn,
        public ?string $planningNotes,
        public ?string $priceSource = null,
        public ?string $listAmount = null,
        public ?int $priceListId = null,
        public ?string $priceListVersion = null,
        public ?int $priceListYear = null,
        public ?int $priceListRevision = null,
        public ?string $priceListScope = null,
    ) {}
}
