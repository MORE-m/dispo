<?php

namespace App\Enums;

/**
 * SOCIAL-CONFIG-01: steuerbare Social-Zusatzbereiche (S03/S04, SOC-003).
 *
 * Zusatzkostenarten verwenden bewusst die bestehenden ProductionType-Werte
 * (kein neues Vokabular). Spotproduktion ist in Social nicht vorgesehen.
 */
enum SocialAddonKey: string
{
    case Booster = 'booster';
    case InfluencerGroups = 'influencer_groups';
    case SocialMediaProduction = 'social_media_production';
    case InfluencerProduction = 'influencer_production';
    case ExternalCosts = 'external_costs';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Booster => 'Booster',
            self::InfluencerGroups => 'Influencer-Unterpositionen',
            self::SocialMediaProduction => 'Social-Media-Produktion',
            self::InfluencerProduction => 'Influencer-Kosten',
            self::ExternalCosts => 'Fremdkosten',
            self::Other => 'Sonstige Zusatzkosten',
        };
    }

    public function productionType(): ?ProductionType
    {
        return match ($this) {
            self::SocialMediaProduction => ProductionType::SocialMediaProduction,
            self::InfluencerProduction => ProductionType::InfluencerProduction,
            self::ExternalCosts => ProductionType::ExternalCosts,
            self::Other => ProductionType::Other,
            default => null,
        };
    }

    public static function forProductionType(ProductionType $type): ?self
    {
        return match ($type) {
            ProductionType::SocialMediaProduction => self::SocialMediaProduction,
            ProductionType::InfluencerProduction => self::InfluencerProduction,
            ProductionType::ExternalCosts => self::ExternalCosts,
            ProductionType::Other => self::Other,
            ProductionType::SpotProduction => null,
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
