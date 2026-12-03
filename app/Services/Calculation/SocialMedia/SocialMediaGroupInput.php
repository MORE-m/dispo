<?php

namespace App\Services\Calculation\SocialMedia;

/**
 * WP-P2-03 / SOC-003: Influencer-Unterposition (Gruppe).
 */
final readonly class SocialMediaGroupInput
{
    public function __construct(
        public string $clientKey,
        public string $label,
        public int $sort,
        public int $sortKey,
    ) {}
}
