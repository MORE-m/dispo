<?php

namespace App\Services\Calculation\SocialMedia;

/**
 * WP-P2-03 / S03: Boosterbudget getrennt vom Medienpreis.
 *
 * @param  numeric-string  $amount
 */
final readonly class SocialMediaBoosterInput
{
    public function __construct(
        public string $amount,
        public ?string $startsOn,
        public ?string $endsOn,
        public ?string $planningNotes,
    ) {}
}
