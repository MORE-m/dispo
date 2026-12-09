<?php

namespace Tests\Unit\Calculation\SocialMedia;

use App\Services\Calculation\SocialMedia\SocialAddonPolicyService;
use App\Services\Calculation\SocialMedia\SocialBoosterPricingService;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * SOCIAL-CONFIG-01/02: reine Merge-/Auswahllogik ohne Datenbank.
 */
class SocialAddonConfigPureLogicTest extends TestCase
{
    #[Test]
    public function combine_without_sets_returns_compatible_default_optional(): void
    {
        $combined = SocialAddonPolicyService::combine([]);

        $this->assertSame('optional', $combined['booster']);
        $this->assertSame('optional', $combined['influencer_groups']);
        $this->assertSame('optional', $combined['external_costs']);
        $this->assertCount(6, $combined);
    }

    #[Test]
    public function combine_strongest_state_wins_and_hidden_only_if_all_hidden(): void
    {
        $combined = SocialAddonPolicyService::combine([
            ['booster' => 'hidden', 'external_costs' => 'hidden', 'other' => 'required'],
            ['booster' => 'hidden', 'external_costs' => 'optional'],
        ]);

        $this->assertSame('hidden', $combined['booster']);
        $this->assertSame('optional', $combined['external_costs']);
        $this->assertSame('required', $combined['other']);
        $this->assertSame('optional', $combined['influencer_groups']);
    }

    #[Test]
    public function booster_pick_prefers_specific_amount_and_falls_back_to_general_on_conflict(): void
    {
        $row = static fn (int $id, string $amount): array => [
            'social_booster_price_list_id' => $id,
            'amount' => $amount,
            'version' => '1',
            'year' => 2027,
            'revision_number' => 1,
        ];
        $metadata = [
            'general' => $row(1, '100.00'),
            'by_service_type_id' => [10 => $row(2, '200.00'), 11 => $row(3, '200.00'), 12 => $row(4, '300.00')],
        ];

        $this->assertSame(2, SocialBoosterPricingService::pick($metadata, [10])['social_booster_price_list_id']);
        $this->assertSame(2, SocialBoosterPricingService::pick($metadata, [10, 11])['social_booster_price_list_id']);
        // Konflikt 200 vs. 300 → allgemeiner Betrag
        $this->assertSame(1, SocialBoosterPricingService::pick($metadata, [10, 12])['social_booster_price_list_id']);
        // Leistungsart ohne Spezialbetrag → allgemeiner Betrag
        $this->assertSame(1, SocialBoosterPricingService::pick($metadata, [99])['social_booster_price_list_id']);
        $this->assertSame(1, SocialBoosterPricingService::pick($metadata, [])['social_booster_price_list_id']);
    }

    #[Test]
    public function booster_pick_without_any_price_returns_null_no_invented_default(): void
    {
        $this->assertNull(SocialBoosterPricingService::pick(['general' => null, 'by_service_type_id' => []], [10]));
    }
}
