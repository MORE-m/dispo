<?php

namespace App\Services\Calculation\SocialMedia;

/**
 * WP-P2-03 / SOCIAL-V2: Influencer-Unterposition (Gruppe).
 *
 * Historisch: freies `label`. Neu: optional `influencerId` + eingefrorener Anzeigename.
 */
final readonly class SocialMediaGroupInput
{
    public function __construct(
        public string $clientKey,
        public string $label,
        public int $sort,
        public int $sortKey,
        public ?int $influencerId = null,
        public ?string $influencerDisplayName = null,
    ) {}
}
