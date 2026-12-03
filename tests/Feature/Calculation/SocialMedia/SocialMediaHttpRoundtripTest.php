<?php

namespace Tests\Feature\Calculation\SocialMedia;

use App\Models\Calculation;
use App\Models\CalculationPositionSocialLine;
use App\Services\Calculation\CalculationWriter;
use App\Support\Calculation\EngineProfileRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesSocialMediaCatalog;
use Tests\TestCase;

/**
 * WP-P2-03: Preview/Create/Update/Reload für Social Media.
 */
class SocialMediaHttpRoundtripTest extends TestCase
{
    use CreatesSocialMediaCatalog;
    use RefreshDatabase;

    protected function tearDown(): void
    {
        EngineProfileRegistry::clearSocialMediaPairFakeForTests();
        parent::tearDown();
    }

    #[Test]
    public function preview_create_reload_and_resave_preserve_social_structure(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();

        $preview = $this->actingAs($ctx['user'])->postJson(
            route('calculations.preview'),
            $this->payload([$this->socialPosition($ctx)]),
        );
        $preview->assertOk();
        $this->assertSame('500.00', $preview->json('totals.media_gross')); // 2 × 250
        $this->assertSame('100.00', $preview->json('totals.positions.0.method_result.social_media.booster_amount'));
        $this->assertSame('640.00', $preview->json('totals.nn_invest')); // 500 + 100 + 40
        $this->assertSame(0, Calculation::query()->count());

        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->payload([$this->socialPosition($ctx)]))
            ->assertRedirect();

        $calculation = Calculation::query()->firstOrFail();
        $position = $calculation->positions()->firstOrFail();
        $this->assertSame('social_media', $position->engine_profile_key);
        $this->assertSame('social_media', $position->calculation_method_key);
        $this->assertSame('500.00', (string) $position->media_gross);
        $this->assertSame('100.00', (string) $position->social_booster_amount);
        $this->assertSame('640.00', (string) $position->nn_invest);
        $this->assertSame(1, $position->socialGroups()->count());
        $this->assertSame(1, $position->socialLines()->count());
        $this->assertNotNull($position->socialBooster);
        $this->assertSame(1, $position->productionLines()->count());

        $line = $position->socialLines()->firstOrFail();
        $this->assertSame('admin_list', $line->price_source->value);
        $this->assertSame('250.00', (string) $line->unit_price);
        $this->assertSame('250.00', (string) $line->list_unit_price);

        $reloaded = app(CalculationWriter::class)->payloadFromCalculation($calculation->fresh());
        $this->assertCount(1, $reloaded['positions'][0]['social_lines']);
        $this->assertSame('2.0000', $reloaded['positions'][0]['social_lines'][0]['quantity']);
        $this->assertSame('100.00', $reloaded['positions'][0]['social_booster']['amount']);

        $update = $this->httpUpdatePayload($calculation);
        $update['positions'][0]['social_lines'][0]['quantity'] = '3';
        $update['positions'][0]['social_lines'][0]['unit_price'] = '250.00';
        $update['positions'][0]['social_booster']['amount'] = '50.00';

        $this->actingAs($ctx['user'])
            ->putJson(route('calculations.update', $calculation), $update)
            ->assertRedirect();

        $fresh = $calculation->fresh('positions');
        $this->assertSame('750.00', (string) $fresh->positions->firstOrFail()->media_gross);
        $this->assertSame('50.00', (string) $fresh->positions->firstOrFail()->social_booster_amount);
        $this->assertSame(1, CalculationPositionSocialLine::query()->count());

        // Unverändert erneut speichern
        $same = $this->httpUpdatePayload($fresh);
        $this->actingAs($ctx['user'])
            ->putJson(route('calculations.update', $fresh), $same)
            ->assertRedirect();
        $this->assertSame(1, CalculationPositionSocialLine::query()->count());
        $this->assertSame('750.00', (string) $fresh->fresh()->positions->firstOrFail()->media_gross);
    }

    #[Test]
    public function individual_price_without_list_and_discount_rejection(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();
        $ctx['priceList']->delete();

        $individual = $this->socialPosition($ctx, [
            'social_lines' => [[
                'client_key' => (string) str()->uuid(),
                'social_group_client_key' => null,
                'social_service_type_id' => (int) $ctx['serviceType']->id,
                'service_type_code' => $ctx['serviceType']->code,
                'description' => null,
                'quantity' => '1',
                'unit_price' => '333.00',
                'price_source' => 'individual',
                'planning_notes' => null,
                'sort' => 10,
            ]],
            'social_booster' => [
                'amount' => '0',
                'starts_on' => null,
                'ends_on' => null,
                'planning_notes' => null,
            ],
            'production_lines' => [],
        ]);

        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->payload([$individual]))
            ->assertRedirect();

        $position = Calculation::query()->firstOrFail()->positions()->firstOrFail();
        $this->assertSame('333.00', (string) $position->media_gross);
        $this->assertSame('individual', $position->socialLines()->firstOrFail()->price_source->value);

        $withAe = $this->socialPosition($ctx, [
            'ae_percent' => '15',
            'production_lines' => [],
            'social_booster' => [
                'amount' => '0',
                'starts_on' => null,
                'ends_on' => null,
                'planning_notes' => null,
            ],
        ]);
        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->payload([$withAe]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['positions.0.ae_percent']);
    }

    #[Test]
    public function edit_page_reload_props_include_social_structure(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();

        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->payload([$this->socialPosition($ctx)]))
            ->assertRedirect();

        $calculation = Calculation::query()->firstOrFail();

        $this->actingAs($ctx['user'])
            ->get(route('calculations.edit', $calculation))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('calculations/wizard')
                ->has('calculation.positions.0.social_lines', 1)
                ->where('calculation.positions.0.social_lines.0.quantity', '2.0000')
                ->where('calculation.positions.0.social_booster.amount', '100.00')
                ->where('calculation.positions.0.calculation_method_key', 'social_media'));
    }

    #[Test]
    public function add_remove_line_and_keep_single_child_count(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();

        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->payload([$this->socialPosition($ctx)]))
            ->assertRedirect();

        $calculation = Calculation::query()->firstOrFail();
        $update = $this->httpUpdatePayload($calculation);
        $extraKey = (string) str()->uuid();
        $update['positions'][0]['social_lines'][] = [
            'client_key' => $extraKey,
            'social_group_client_key' => null,
            'social_service_type_id' => (int) $ctx['serviceType']->id,
            'service_type_code' => $ctx['serviceType']->code,
            'description' => null,
            'quantity' => '1',
            'unit_price' => '250.00',
            'price_source' => 'admin_list',
            'planning_notes' => null,
            'sort' => 20,
        ];

        $this->actingAs($ctx['user'])
            ->putJson(route('calculations.update', $calculation), $update)
            ->assertRedirect();
        $this->assertSame(2, CalculationPositionSocialLine::query()->count());
        $this->assertSame('750.00', (string) $calculation->fresh()->positions->firstOrFail()->media_gross);

        $shrink = $this->httpUpdatePayload($calculation->fresh());
        $shrink['positions'][0]['social_lines'] = [array_values($shrink['positions'][0]['social_lines'])[0]];
        $this->actingAs($ctx['user'])
            ->putJson(route('calculations.update', $calculation), $shrink)
            ->assertRedirect();
        $this->assertSame(1, CalculationPositionSocialLine::query()->count());
    }

    #[Test]
    public function historical_agreed_price_survives_admin_list_change(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();

        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->payload([$this->socialPosition($ctx)]))
            ->assertRedirect();

        $calculation = Calculation::query()->firstOrFail();
        $this->assertSame('500.00', (string) $calculation->positions->firstOrFail()->media_gross);

        $ctx['priceList']->update(['unit_price' => '999.00']);

        $same = $this->httpUpdatePayload($calculation);
        $this->actingAs($ctx['user'])
            ->putJson(route('calculations.update', $calculation), $same)
            ->assertRedirect();

        $fresh = $calculation->fresh('positions');
        $line = $fresh->positions->firstOrFail()->socialLines()->firstOrFail();
        $this->assertSame('250.00', (string) $line->unit_price);
        $this->assertSame('500.00', (string) $fresh->positions->firstOrFail()->media_gross);
    }

    /**
     * @param  list<array<string, mixed>>  $positions
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $positions, array $overrides = []): array
    {
        return $this->withLiveSchemaFingerprint(array_merge([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'ae_enabled' => false,
            'positions' => $positions,
        ], $overrides));
    }

    /**
     * @return array<string, mixed>
     */
    private function httpUpdatePayload(Calculation $calculation): array
    {
        $payload = app(CalculationWriter::class)->payloadFromCalculation($calculation->fresh());
        $payload['lock_version'] = $calculation->lock_version;
        foreach ($payload['positions'] as $index => $position) {
            unset(
                $payload['positions'][$index]['engine_profile_key'],
                $payload['positions'][$index]['length_seconds'],
                $payload['positions'][$index]['total_spot_count'],
            );
            if (empty($payload['positions'][$index]['client_key'])) {
                $payload['positions'][$index]['client_key'] = (string) str()->uuid();
            }
        }
        $payload['positions'] = $this->withPositionSchemaFingerprints($calculation, $payload['positions']);

        return $payload;
    }
}
