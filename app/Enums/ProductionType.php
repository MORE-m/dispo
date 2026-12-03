<?php

namespace App\Enums;

/**
 * BL-P5-02a + WP-P2-03 / PRO-003: Produktions- und Zusatzkostentypen.
 *
 * Spotproduktion bleibt der historische Slice-Kern.
 * Social-Zusatzkosten (S04) erweitern denselben production_lines-Pfad.
 */
enum ProductionType: string
{
    case SpotProduction = 'spot_production';

    /** PRO-003 / S04: Social-Media-Produktion */
    case SocialMediaProduction = 'social_media_production';

    /** PRO-003 / S04: Influencer-Produktion bzw. Influencer-Kosten */
    case InfluencerProduction = 'influencer_production';

    /** PRO-003 / S04: Fremdkosten */
    case ExternalCosts = 'external_costs';

    /** PRO-003: Sonstiges (freier Preis laut PRO-005) */
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::SpotProduction => 'Spotproduktion',
            self::SocialMediaProduction => 'Social-Media-Produktion',
            self::InfluencerProduction => 'Influencer-Kosten',
            self::ExternalCosts => 'Fremdkosten',
            self::Other => 'Sonstiges',
        };
    }

    public function isSupportedInSlice(): bool
    {
        return true;
    }

    public function allowsFreeUnitPrice(): bool
    {
        return match ($this) {
            self::Other, self::ExternalCosts, self::InfluencerProduction, self::SocialMediaProduction => true,
            self::SpotProduction => false,
        };
    }
}
