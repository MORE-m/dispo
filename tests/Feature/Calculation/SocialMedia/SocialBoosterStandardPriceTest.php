<?php

namespace Tests\Feature\Calculation\SocialMedia;

use App\Enums\PriceListStatus;
use App\Enums\SocialAddonKey;
use App\Enums\SocialAddonState;
use App\Models\Calculation;
use App\Services\Calculation\CalculationWriter;
use App\Services\DispoOrder\DispoOrderWriter;
use App\Support\Calculation\EngineProfileRegistry;
use App\Support\PriceList\PriceListCalendar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesSocialAddonConfig;
use Tests\Concerns\CreatesSocialMediaCatalog;
use Tests\TestCase;

/**
 * SOCIAL-CONFIG-02: Booster-Standardbetrag (einmaliger Gesamtbetrag je Position) und Social-S4-Regression.
 */
class SocialBoosterStandardPriceTest extends TestCase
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
    public function without_default_free_entry_is_individual_and_zero_has_no_source(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();

        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->socialPayload([$this->noAddonPosition($ctx, '120.00')]))
            ->assertRedirect();
        $booster = Calculation::query()->firstOrFail()->positions()->firstOrFail()->socialBooster;
        $this->assertSame('120.00', (string) $booster->amount);
        $this->assertSame('individual', $booster->price_source);
        $this->assertNull($booster->list_amount);
        $this->assertNull($booster->social_booster_price_list_id);

        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->socialPayload([$this->noAddonPosition($ctx, '0')]))
            ->assertRedirect();
        $zero = Calculation::query()->latest('id')->firstOrFail()->positions()->firstOrFail()->socialBooster;
        $this->assertNull($zero->price_source);
    }

    #[Test]
    public function standard_amount_is_marked_and_deviation_is_individual_with_list_reference(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();
        $list = $this->boosterPrice($ctx, '150.00');

        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->socialPayload([$this->noAddonPosition($ctx, '150.00')]))
            ->assertRedirect();
        $standard = Calculation::query()->firstOrFail()->positions()->firstOrFail()->socialBooster;
        $this->assertSame('admin_list', $standard->price_source);
        $this->assertSame('150.00', (string) $standard->list_amount);
        $this->assertSame((int) $list->id, (int) $standard->social_booster_price_list_id);
        $this->assertSame('1', $standard->price_list_version);

        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->socialPayload([$this->noAddonPosition($ctx, '175.00')]))
            ->assertRedirect();
        $override = Calculation::query()->latest('id')->firstOrFail()->positions()->firstOrFail()->socialBooster;
        $this->assertSame('175.00', (string) $override->amount);
        $this->assertSame('individual', $override->price_source);
        $this->assertSame('150.00', (string) $override->list_amount);
    }

    #[Test]
    public function leistungsart_specific_amount_wins_over_general_and_draft_or_other_year_is_ignored(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();
        $this->boosterPrice($ctx, '150.00');
        $this->boosterPrice($ctx, '220.00', $ctx['serviceType']);
        $this->boosterPrice($ctx, '999.00', null, PriceListStatus::Draft, revision: 2);
        $this->boosterPrice($ctx, '888.00', null, PriceListStatus::Active, PriceListCalendar::currentYear() + 1);

        $json = $this->actingAs($ctx['user'])
            ->getJson(route('calculations.social.pricing-metadata', [
                'inventory_id' => $ctx['inventory']->id,
                'advertising_medium_id' => $ctx['medium']->id,
                'year' => PriceListCalendar::currentYear(),
            ]))
            ->assertOk()
            ->json();
        $this->assertSame('150.00', $json['booster_prices']['general']['amount']);
        $this->assertSame('220.00', $json['booster_prices']['by_service_type_id'][(string) $ctx['serviceType']->id]['amount']);

        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->socialPayload([$this->noAddonPosition($ctx, '220.00')]))
            ->assertRedirect();
        $booster = Calculation::query()->firstOrFail()->positions()->firstOrFail()->socialBooster;
        $this->assertSame('admin_list', $booster->price_source);
        $this->assertSame('220.00', (string) $booster->list_amount);
    }

    #[Test]
    public function stored_booster_keeps_original_snapshot_when_admin_changes_default_later(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();
        $first = $this->boosterPrice($ctx, '150.00');

        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->socialPayload([$this->noAddonPosition($ctx, '150.00')]))
            ->assertRedirect();
        $calculation = Calculation::query()->firstOrFail();

        // Admin aktiviert neue Revision mit anderem Betrag.
        $first->update(['status' => PriceListStatus::Archived]);
        $this->boosterPrice($ctx, '300.00', revision: 2);

        $this->actingAs($ctx['user'])
            ->putJson(route('calculations.update', $calculation), $this->socialUpdatePayload($calculation))
            ->assertRedirect();

        $booster = $calculation->fresh()->positions()->firstOrFail()->socialBooster;
        $this->assertSame('150.00', (string) $booster->amount);
        $this->assertSame('admin_list', $booster->price_source);
        $this->assertSame('150.00', (string) $booster->list_amount);
        $this->assertSame('1', $booster->price_list_version);

        // Reload-Payload kennzeichnet Standard (Kalkulator zeigt "Standard").
        $reloaded = app(CalculationWriter::class)->payloadFromCalculation($calculation->fresh());
        $this->assertSame('admin_list', $reloaded['positions'][0]['social_booster']['price_source']);
        $this->assertSame('150.00', $reloaded['positions'][0]['social_booster']['list_amount']);
    }

    #[Test]
    public function historical_booster_without_snapshot_is_not_rewritten_on_resave(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();

        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->socialPayload([$this->noAddonPosition($ctx, '100.00')]))
            ->assertRedirect();
        $calculation = Calculation::query()->firstOrFail();
        // Historischer Zustand (vor SOCIAL-CONFIG-02): kein Preisquellen-Snapshot.
        $calculation->positions()->firstOrFail()->socialBooster->update(['price_source' => null]);
        $this->boosterPrice($ctx, '100.00');

        $this->actingAs($ctx['user'])
            ->putJson(route('calculations.update', $calculation), $this->socialUpdatePayload($calculation))
            ->assertRedirect();
        $this->assertNull($calculation->fresh()->positions()->firstOrFail()->socialBooster->price_source);
    }

    #[Test]
    public function dispo_takeover_copies_booster_price_snapshot(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();
        $this->boosterPrice($ctx, '150.00');

        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->socialPayload([$this->noAddonPosition($ctx, '150.00')]))
            ->assertRedirect();
        $calc = Calculation::query()->firstOrFail();
        $position = $calc->positions()->firstOrFail();

        $order = app(DispoOrderWriter::class)
            ->createFromCalculation($calc, [(int) $position->id], $ctx['user'])
            ->order;

        $booster = $order->positions()->where('line_role', 'media')->firstOrFail()->socialBooster;
        $this->assertSame('150.00', (string) $booster->amount);
        $this->assertSame('admin_list', $booster->price_source);
        $this->assertSame('150.00', (string) $booster->list_amount);
        $this->assertSame('1', $booster->price_list_version);
    }

    #[Test]
    public function booster_amount_semantics_is_one_time_total_not_multiplied_by_lines(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();
        $this->boosterPrice($ctx, '150.00');

        $position = $this->noAddonPosition($ctx, '150.00');
        $position['social_lines'][0]['quantity'] = '10'; // 10 Stück, Booster bleibt einmalig 150

        $json = $this->actingAs($ctx['user'])
            ->postJson(route('calculations.preview'), $this->socialPayload([$position]))
            ->assertOk()
            ->json();
        $this->assertSame('2500.00', $json['totals']['media_gross']);
        $this->assertSame('150.00', $json['totals']['positions'][0]['method_result']['social_media']['booster_amount']);
        $this->assertSame('2650.00', $json['totals']['nn_invest']);
    }

    /**
     * Social S4 (PO-ABNAHME 06.12.2026): 800 Medien + 150 Booster + 200 Produktion + 100 Fremd + 250 Influencer = 1.500.
     * Muss unabhängig von Zusatzbereich-Konfiguration und Booster-Standardbetrag unverändert PASS sein.
     *
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function s4Scenarios(): iterable
    {
        yield 'ohne Konfiguration' => ['none', '1500.00'];
        yield 'alle Zusatzbereiche optional konfiguriert' => ['optional', '1500.00'];
        yield 'alle Zusatzbereiche Pflicht konfiguriert' => ['required', '1500.00'];
        yield 'Booster-Standardbetrag abweichend aktiv' => ['booster_default_other', '1500.00'];
        yield 'Booster-Standardbetrag identisch aktiv' => ['booster_default_same', '1500.00'];
    }

    #[Test]
    #[DataProvider('s4Scenarios')]
    public function social_s4_reference_case_stays_1500_with_media_gross_800(string $scenario, string $expectedNn): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();
        $ctx['priceList']->delete(); // S4: keine Standardpreisliste, nur Individualpreise
        $line = static fn (string $price, int $sort) => [
            'client_key' => (string) str()->uuid(),
            'social_group_client_key' => null,
            'social_service_type_id' => null,
            'service_type_code' => 'story_post',
            'description' => null,
            'quantity' => '1',
            'unit_price' => $price,
            'price_source' => 'individual',
            'planning_notes' => null,
            'sort' => $sort,
        ];
        $prod = static fn (string $type, string $price, int $sort) => [
            'client_key' => (string) str()->uuid(),
            'production_type' => $type,
            'label' => $type,
            'quantity' => '1',
            'unit_price' => $price,
            'remark' => null,
            'sort' => $sort,
        ];
        $position = $this->socialPosition($ctx, [
            'social_groups' => [],
            'social_lines' => [$line('250.00', 10), $line('250.00', 20), $line('300.00', 30)],
            'social_booster' => ['amount' => '150.00', 'starts_on' => null, 'ends_on' => null, 'planning_notes' => null],
            'production_lines' => [
                $prod('social_media_production', '200.00', 10),
                $prod('external_costs', '100.00', 20),
                $prod('influencer_production', '250.00', 30),
            ],
        ]);

        match ($scenario) {
            'optional' => array_map(
                fn (SocialAddonKey $k) => $this->addonPolicy($ctx, $k, SocialAddonState::Optional),
                SocialAddonKey::cases(),
            ),
            'required' => array_map(
                fn (SocialAddonKey $k) => $k === SocialAddonKey::InfluencerGroups || $k === SocialAddonKey::Other
                    ? null
                    : $this->addonPolicy($ctx, $k, SocialAddonState::Required),
                SocialAddonKey::cases(),
            ),
            'booster_default_other' => $this->boosterPrice($ctx, '99.00'),
            'booster_default_same' => $this->boosterPrice($ctx, '150.00'),
            default => null,
        };

        $typeId = (int) $ctx['serviceType']->id;
        foreach ($position['social_lines'] as $i => $row) {
            $position['social_lines'][$i]['social_service_type_id'] = $typeId;
        }

        $preview = $this->actingAs($ctx['user'])
            ->postJson(route('calculations.preview'), $this->socialPayload([$position]))
            ->assertOk();
        $this->assertSame('800.00', $preview->json('totals.media_gross'), 'media_gross = nur Medienleistungen');
        $this->assertSame($expectedNn, $preview->json('totals.nn_invest'));
        $this->assertSame('150.00', $preview->json('totals.positions.0.method_result.social_media.booster_amount'));

        // Rabatt bleibt abgewiesen (S07/SOC-005).
        $discounted = $position;
        $discounted['position_discount_percent'] = '10';
        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.preview'), $this->socialPayload([$discounted]))
            ->assertStatus(422);

        // Persistenz + Dispo-Übernahme.
        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->socialPayload([$position]))
            ->assertRedirect();
        $calc = Calculation::query()->firstOrFail();
        $stored = $calc->positions()->firstOrFail();
        $this->assertSame('800.00', (string) $stored->media_gross);
        $this->assertSame($expectedNn, (string) $stored->nn_invest);
        $order = app(DispoOrderWriter::class)->createFromCalculation($calc, [(int) $stored->id], $ctx['user'])->order;
        $snap = $order->positions()->where('line_role', 'media')->firstOrFail();
        $this->assertSame('800.00', (string) $snap->media_gross);
        // Trägerzeile bleibt medienrein; Produktion 200+100+250 steht auf den S-Zeilen.
        $this->assertSame('950.00', (string) $snap->nn_invest);
        $productionNn = $order->productionLines()->orderBy('sort')->pluck('nn_invest')->map(fn ($value): string => (string) $value)->all();
        $this->assertSame(['200.00', '100.00', '250.00'], $productionNn);
        $this->assertSame($expectedNn, (string) $order->nn_invest);
    }
}
