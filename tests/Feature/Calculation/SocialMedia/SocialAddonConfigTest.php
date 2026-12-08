<?php

namespace Tests\Feature\Calculation\SocialMedia;

use App\Enums\SocialAddonKey;
use App\Enums\SocialAddonState;
use App\Enums\SocialServiceUnit;
use App\Models\Calculation;
use App\Models\SocialServiceType;
use App\Services\Calculation\SocialMedia\SocialAddonPolicyService;
use App\Support\Calculation\EngineProfileRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesSocialAddonConfig;
use Tests\Concerns\CreatesSocialMediaCatalog;
use Tests\TestCase;

/**
 * SOCIAL-CONFIG-01: Sichtbarkeit/Pflicht der Social-Zusatzbereiche (Admin-Konfiguration, serverseitig geprüft).
 */
class SocialAddonConfigTest extends TestCase
{
    use CreatesSocialAddonConfig;
    use CreatesSocialMediaCatalog;
    use RefreshDatabase;

    protected function tearDown(): void
    {
        EngineProfileRegistry::clearSocialMediaPairFakeForTests();
        parent::tearDown();
    }

    #[Test]
    public function without_configuration_everything_is_offered_as_today(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();

        $states = app(SocialAddonPolicyService::class)->resolveForPosition(
            (int) $ctx['medium']->id,
            (int) $ctx['inventory']->id,
            [(int) $ctx['serviceType']->id],
        );
        foreach (SocialAddonKey::cases() as $addon) {
            $this->assertSame('optional', $states[$addon->value], $addon->value);
        }

        // Voll belegte Position (Gruppe, Booster, Zusatzkosten) wie bisher speicherbar.
        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->socialPayload([$this->socialPosition($ctx)]))
            ->assertRedirect();
        $this->assertSame('640.00', (string) Calculation::query()->firstOrFail()->nn_invest);
    }

    #[Test]
    public function hidden_booster_cannot_be_added_to_new_position_but_zero_booster_is_fine(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();
        $this->addonPolicy($ctx, SocialAddonKey::Booster, SocialAddonState::Hidden);

        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->socialPayload([$this->noAddonPosition($ctx, '100.00')]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['positions.0.social_booster.amount']);
        $this->assertSame(0, Calculation::query()->count());

        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->socialPayload([$this->noAddonPosition($ctx, '0')]))
            ->assertRedirect();
        $this->assertSame(1, Calculation::query()->count());
    }

    #[Test]
    public function hidden_state_applies_per_addon_for_groups_and_production_kinds(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();
        $this->addonPolicy($ctx, SocialAddonKey::InfluencerGroups, SocialAddonState::Hidden);
        $this->addonPolicy($ctx, SocialAddonKey::ExternalCosts, SocialAddonState::Hidden);

        // Default-Position enthält Influencer-Gruppe → abgelehnt.
        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->socialPayload([$this->socialPosition($ctx)]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['positions.0.social_groups']);

        $withExternal = $this->noAddonPosition($ctx);
        $withExternal['production_lines'] = [[
            'client_key' => (string) str()->uuid(),
            'production_type' => 'external_costs',
            'label' => 'Fremd',
            'quantity' => '1',
            'unit_price' => '100.00',
            'remark' => null,
            'sort' => 10,
        ]];
        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->socialPayload([$withExternal]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['positions.0.production_lines']);

        // Andere Zusatzkostenart bleibt optional und damit zulässig.
        $withProduction = $this->noAddonPosition($ctx);
        $withProduction['production_lines'] = [[
            'client_key' => (string) str()->uuid(),
            'production_type' => 'social_media_production',
            'label' => 'Schnitt',
            'quantity' => '1',
            'unit_price' => '40.00',
            'remark' => null,
            'sort' => 10,
        ]];
        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->socialPayload([$withProduction]))
            ->assertRedirect();
    }

    #[Test]
    public function required_addons_must_be_present_on_new_positions(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();
        $this->addonPolicy($ctx, SocialAddonKey::Booster, SocialAddonState::Required);
        $this->addonPolicy($ctx, SocialAddonKey::ExternalCosts, SocialAddonState::Required);

        $response = $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->socialPayload([$this->noAddonPosition($ctx)]))
            ->assertStatus(422);
        $response->assertJsonValidationErrors([
            'positions.0.social_booster.amount',
            'positions.0.production_lines',
        ]);

        $complete = $this->noAddonPosition($ctx, '80.00');
        $complete['production_lines'] = [[
            'client_key' => (string) str()->uuid(),
            'production_type' => 'external_costs',
            'label' => 'Fremd',
            'quantity' => '1',
            'unit_price' => '10.00',
            'remark' => null,
            'sort' => 10,
        ]];
        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->socialPayload([$complete]))
            ->assertRedirect();
        $this->assertSame('590.00', (string) Calculation::query()->firstOrFail()->nn_invest); // 500 + 80 + 10
    }

    #[Test]
    public function most_specific_level_wins_leistungsart_over_inventory_over_medium(): void
    {
        $ctx = $this->seedSocialContext();
        $other = SocialServiceType::factory()->create([
            'advertising_medium_id' => $ctx['medium']->id,
            'unit' => SocialServiceUnit::Piece,
        ]);
        $service = app(SocialAddonPolicyService::class);
        $mediumId = (int) $ctx['medium']->id;
        $inventoryId = (int) $ctx['inventory']->id;

        $this->addonPolicy($ctx, SocialAddonKey::Booster, SocialAddonState::Hidden); // Medium-Default
        $this->assertSame('hidden', $service->resolveDefault($mediumId, $inventoryId)['booster']);

        $this->addonPolicy($ctx, SocialAddonKey::Booster, SocialAddonState::Required, forInventory: true);
        $this->assertSame('required', $service->resolveDefault($mediumId, $inventoryId)['booster']);
        // anderes Inventar bleibt beim Medium-Default
        $this->assertSame('hidden', $service->resolveDefault($mediumId, $inventoryId + 999)['booster']);

        $this->addonPolicy($ctx, SocialAddonKey::Booster, SocialAddonState::Optional, type: $ctx['serviceType']);
        $this->assertSame('optional', $service->resolveForPosition($mediumId, $inventoryId, [(int) $ctx['serviceType']->id])['booster']);
        // andere Leistungsart: erbt Inventar-Ebene
        $this->assertSame('required', $service->resolveForPosition($mediumId, $inventoryId, [(int) $other->id])['booster']);
        // Mischposition: stärkster Zustand (Pflicht > Optional)
        $this->assertSame('required', $service->resolveForPosition($mediumId, $inventoryId, [(int) $ctx['serviceType']->id, (int) $other->id])['booster']);

        $byType = $service->resolveByServiceType($mediumId, $inventoryId, [(int) $ctx['serviceType']->id, (int) $other->id]);
        $this->assertSame('optional', $byType[(int) $ctx['serviceType']->id]['booster']);
        $this->assertSame('required', $byType[(int) $other->id]['booster']);
    }

    #[Test]
    public function already_captured_costs_survive_policy_change_and_leistungsart_change(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();
        $typeB = SocialServiceType::factory()->create([
            'code' => 'reel_post',
            'name' => 'Reel',
            'advertising_medium_id' => $ctx['medium']->id,
            'unit' => SocialServiceUnit::Piece,
        ]);

        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->socialPayload([$this->socialPosition($ctx)]))
            ->assertRedirect();
        $calculation = Calculation::query()->firstOrFail();
        $this->assertSame('640.00', (string) $calculation->nn_invest);

        // Admin blendet danach alles aus.
        foreach ([SocialAddonKey::Booster, SocialAddonKey::InfluencerGroups, SocialAddonKey::SocialMediaProduction] as $addon) {
            $this->addonPolicy($ctx, $addon, SocialAddonState::Hidden);
        }

        // Unverändert speichern: nichts wird still verworfen.
        $this->actingAs($ctx['user'])
            ->putJson(route('calculations.update', $calculation), $this->socialUpdatePayload($calculation))
            ->assertRedirect();
        $position = $calculation->fresh()->positions()->firstOrFail();
        $this->assertSame('100.00', (string) $position->social_booster_amount);
        $this->assertSame(1, $position->socialGroups()->count());
        $this->assertSame(1, $position->productionLines()->count());
        $this->assertSame('640.00', (string) $calculation->fresh()->nn_invest);

        // Leistungsart wechseln (Typ B, Einzelpreis individuell): Zusatzkosten bleiben erhalten.
        $update = $this->socialUpdatePayload($calculation->fresh());
        $update['positions'][0]['social_lines'][0]['social_service_type_id'] = (int) $typeB->id;
        $update['positions'][0]['social_lines'][0]['service_type_code'] = $typeB->code;
        $update['positions'][0]['social_lines'][0]['price_source'] = 'individual';
        $this->actingAs($ctx['user'])
            ->putJson(route('calculations.update', $calculation), $update)
            ->assertRedirect();
        $position = $calculation->fresh()->positions()->firstOrFail();
        $this->assertSame('100.00', (string) $position->social_booster_amount);
        $this->assertSame(1, $position->socialGroups()->count());

        // Aber: zweite Gruppe (Zuwachs bei ausgeblendetem Bereich) wird abgelehnt.
        $grow = $this->socialUpdatePayload($calculation->fresh());
        $grow['positions'][0]['social_groups'][] = [
            'client_key' => (string) str()->uuid(),
            'label' => 'Zweiter Influencer',
            'sort' => 20,
        ];
        $this->actingAs($ctx['user'])
            ->putJson(route('calculations.update', $calculation), $grow)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['positions.0.social_groups']);

        // Bewusst entfernt (Nutzeraktion) ist erlaubt, Wiederhinzufügen nicht.
        $remove = $this->socialUpdatePayload($calculation->fresh());
        $remove['positions'][0]['social_booster']['amount'] = '0';
        $remove['positions'][0]['social_booster']['starts_on'] = null;
        $remove['positions'][0]['social_booster']['ends_on'] = null;
        $remove['positions'][0]['social_booster']['planning_notes'] = null;
        $this->actingAs($ctx['user'])
            ->putJson(route('calculations.update', $calculation), $remove)
            ->assertRedirect();
        $this->assertSame('0.00', (string) $calculation->fresh()->positions()->firstOrFail()->social_booster_amount);

        $readd = $this->socialUpdatePayload($calculation->fresh());
        $readd['positions'][0]['social_booster']['amount'] = '50.00';
        $this->actingAs($ctx['user'])
            ->putJson(route('calculations.update', $calculation), $readd)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['positions.0.social_booster.amount']);
    }

    #[Test]
    public function required_is_not_retroactive_for_existing_positions_without_the_addon(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();

        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->socialPayload([$this->noAddonPosition($ctx)]))
            ->assertRedirect();
        $calculation = Calculation::query()->firstOrFail();

        $this->addonPolicy($ctx, SocialAddonKey::Booster, SocialAddonState::Required);

        // Historische Position ohne Booster bleibt änderbar.
        $this->actingAs($ctx['user'])
            ->putJson(route('calculations.update', $calculation), $this->socialUpdatePayload($calculation))
            ->assertRedirect();

        // Neue Position unterliegt der Pflicht.
        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->socialPayload([$this->noAddonPosition($ctx)]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['positions.0.social_booster.amount']);
    }

    #[Test]
    public function pricing_metadata_exposes_resolved_addon_policies(): void
    {
        $ctx = $this->seedSocialContext();
        $this->addonPolicy($ctx, SocialAddonKey::Booster, SocialAddonState::Hidden);
        $this->addonPolicy($ctx, SocialAddonKey::Booster, SocialAddonState::Required, type: $ctx['serviceType']);

        $json = $this->actingAs($ctx['user'])
            ->getJson(route('calculations.social.pricing-metadata', [
                'inventory_id' => $ctx['inventory']->id,
                'advertising_medium_id' => $ctx['medium']->id,
                'year' => (int) date('Y'),
            ]))
            ->assertOk()
            ->json();

        $this->assertSame('hidden', $json['addon_policies']['default']['booster']);
        $this->assertSame('optional', $json['addon_policies']['default']['influencer_groups']);
        $this->assertSame(
            'required',
            $json['addon_policies']['by_service_type_id'][(string) $ctx['serviceType']->id]['booster'],
        );
        $this->assertNull($json['booster_prices']['general']);
    }
}
