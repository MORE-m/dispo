<?php

namespace Tests\Feature\Calculation\SocialMedia;

use App\Models\Calculation;
use App\Models\DispoOrderPosition;
use App\Models\DispoOrderPositionSocialBooster;
use App\Models\DispoOrderPositionSocialLine;
use App\Services\DispoOrder\DispoOrderWriter;
use App\Support\Calculation\EngineProfileRegistry;
use App\Support\DispoOrder\DispoPositionMethodClassifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesSocialMediaCatalog;
use Tests\TestCase;

/**
 * WP-P2-03: Social-Kalkulation → Dispo-Übernahme inkl. Spiegelkinder.
 */
class SocialMediaDispoIntegrationTest extends TestCase
{
    use CreatesSocialMediaCatalog;
    use RefreshDatabase;

    protected function tearDown(): void
    {
        EngineProfileRegistry::clearSocialMediaPairFakeForTests();
        parent::tearDown();
    }

    #[Test]
    public function dispo_takeover_copies_social_children_and_money(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();

        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->withLiveSchemaFingerprint([
                'planning_mode' => 'manual',
                'order_discount_percent' => '0',
                'ae_enabled' => false,
                'positions' => [$this->socialPosition($ctx)],
            ]))
            ->assertRedirect();

        $calc = Calculation::query()->firstOrFail();
        $position = $calc->positions()->firstOrFail();

        $order = app(DispoOrderWriter::class)
            ->createFromCalculation($calc, [(int) $position->id], $ctx['user'])
            ->order;

        $snap = $order->positions()
            ->where('line_role', DispoOrderPosition::LINE_ROLE_MEDIA)
            ->firstOrFail();

        $this->assertSame(
            DispoPositionMethodClassifier::KIND_SOCIAL_MEDIA,
            DispoPositionMethodClassifier::classifyPosition($snap),
        );
        $this->assertSame('social_media', $snap->engine_profile_key);
        $this->assertSame('social_media', $snap->calculation_method_key);
        $this->assertSame('500.00', (string) $snap->media_gross);
        $this->assertSame('640.00', (string) $snap->nn_invest);
        // Buchungskennzeichen nur wenn Rule vollständig operativ eingefroren ist.
        if ($snap->booking_code !== null) {
            $this->assertSame('US', $snap->booking_code);
        }

        $this->assertSame(1, $snap->socialGroups()->count());
        $this->assertSame(1, DispoOrderPositionSocialLine::query()->where('dispo_order_position_id', $snap->id)->count());
        $this->assertSame(1, DispoOrderPositionSocialBooster::query()->where('dispo_order_position_id', $snap->id)->count());

        $line = $snap->socialLines()->firstOrFail();
        $this->assertSame('Story', $line->service_type_name);
        $this->assertSame('2.0000', (string) $line->quantity);
        $this->assertSame('admin_list', $line->price_source->value);

        $booster = $snap->socialBooster;
        $this->assertNotNull($booster);
        $this->assertSame('100.00', (string) $booster->amount);
        $this->assertSame('Booster-Plan', $booster->planning_notes);

        $this->assertSame(1, $position->productionLines()->count());
        $this->assertSame('40.00', (string) $position->productionLines()->firstOrFail()->nn_invest);

        // BL-P5-02a: Produktionszeilen liegen in productionLines(), nicht in positions().
        $this->assertSame(1, $order->productionLines()->count());
        $prod = $order->productionLines()->firstOrFail();
        $this->assertSame(DispoOrderPosition::LINE_ROLE_PRODUCTION, $prod->line_role);
        $this->assertSame('40.00', (string) $prod->nn_invest);
        $this->assertSame('social_media_production', $prod->production_type);
        $this->assertSame('Schnitt', $prod->production_label);
        $this->assertSame('S', $prod->booking_code);
    }
}
