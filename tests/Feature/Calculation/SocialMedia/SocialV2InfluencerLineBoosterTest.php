<?php

namespace Tests\Feature\Calculation\SocialMedia;

use App\Enums\Role;
use App\Models\AdvertisingCategory;
use App\Models\Calculation;
use App\Models\DispoOrderPositionSocialLine;
use App\Models\Influencer;
use App\Models\User;
use App\Services\Calculation\CalculationWriter;
use App\Services\DispoOrder\DispoOrderWriter;
use App\Support\Advertising\CanonicalAdvertisingCategories;
use App\Support\Calculation\EngineProfileRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesSocialMediaCatalog;
use Tests\TestCase;

/**
 * SOCIAL-V2: Influencer-Stamm, Line-Booster, S4 und Dispo-Spiegel.
 */
class SocialV2InfluencerLineBoosterTest extends TestCase
{
    use CreatesSocialMediaCatalog;
    use RefreshDatabase;

    protected function tearDown(): void
    {
        EngineProfileRegistry::clearSocialMediaPairFakeForTests();
        parent::tearDown();
    }

    #[Test]
    public function admin_can_create_assign_and_deactivate_influencer(): void
    {
        $admin = User::factory()->role(Role::Admin)->create();
        $ctx = $this->seedSocialContext();
        $this->ensureMediumIsCanonicalSocialOnline($ctx['medium']);

        $this->actingAs($admin)
            ->get(route('administration.influencers.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('administration/influencers/index')
                ->has('influencers')
                ->has('inventories')
                ->has('media'));

        $this->actingAs($admin)
            ->post(route('administration.influencers.store'), [
                'display_name' => 'Test Influencer A',
                'is_active' => true,
                'inventory_ids' => [(int) $ctx['inventory']->id],
                'advertising_medium_ids' => [(int) $ctx['medium']->id],
            ])
            ->assertRedirect(route('administration.influencers.index'));

        $influencer = Influencer::query()->where('display_name', 'Test Influencer A')->firstOrFail();
        $this->assertTrue($influencer->is_active);
        $this->assertSame([(int) $ctx['inventory']->id], $influencer->inventories()->pluck('inventories.id')->map(fn ($id) => (int) $id)->all());
        $this->assertSame([(int) $ctx['medium']->id], $influencer->advertisingMedia()->pluck('advertising_media.id')->map(fn ($id) => (int) $id)->all());

        $this->actingAs($admin)
            ->post(route('administration.influencers.deactivate', $influencer), [
                'lock_version' => $influencer->lock_version,
            ])
            ->assertRedirect(route('administration.influencers.index'));

        $this->assertFalse($influencer->fresh()->is_active);
    }

    #[Test]
    public function line_boosters_drive_s4_totals_and_dispo_mirror(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();
        $this->ensureMediumIsCanonicalSocialOnline($ctx['medium']);

        $influencer = Influencer::query()->create([
            'display_name' => 'Fixture Influencer',
            'is_active' => true,
            'lock_version' => 1,
        ]);
        $influencer->inventories()->sync([(int) $ctx['inventory']->id]);
        $influencer->advertisingMedia()->sync([(int) $ctx['medium']->id]);

        $groupKey = (string) str()->uuid();
        $lineA = (string) str()->uuid();
        $lineB = (string) str()->uuid();

        $position = $this->socialPosition($ctx, [
            'social_booster_model' => 'per_line',
            'social_groups' => [[
                'client_key' => $groupKey,
                'label' => 'Fixture Influencer',
                'influencer_id' => (int) $influencer->id,
                'influencer_display_name' => 'Fixture Influencer',
                'sort' => 10,
            ]],
            'social_lines' => [
                [
                    'client_key' => $lineA,
                    'social_group_client_key' => $groupKey,
                    'social_service_type_id' => (int) $ctx['serviceType']->id,
                    'service_type_code' => $ctx['serviceType']->code,
                    'quantity' => '1',
                    'unit_price' => '400.00',
                    'price_source' => 'individual',
                    'booster_amount' => '100.00',
                    'sort' => 10,
                ],
                [
                    'client_key' => $lineB,
                    'social_group_client_key' => $groupKey,
                    'social_service_type_id' => (int) $ctx['serviceType']->id,
                    'service_type_code' => $ctx['serviceType']->code,
                    'quantity' => '1',
                    'unit_price' => '400.00',
                    'price_source' => 'individual',
                    'booster_amount' => '50.00',
                    'sort' => 20,
                ],
            ],
            'social_booster' => [
                'amount' => '150.00',
                'starts_on' => null,
                'ends_on' => null,
                'planning_notes' => null,
            ],
            'production_lines' => [
                [
                    'client_key' => (string) str()->uuid(),
                    'production_type' => 'social_media_production',
                    'label' => 'Produktion',
                    'quantity' => '1',
                    'unit_price' => '200.00',
                    'remark' => null,
                    'sort' => 10,
                ],
                [
                    'client_key' => (string) str()->uuid(),
                    'production_type' => 'external_costs',
                    'label' => 'Fremd',
                    'quantity' => '1',
                    'unit_price' => '100.00',
                    'remark' => null,
                    'sort' => 20,
                ],
                [
                    'client_key' => (string) str()->uuid(),
                    'production_type' => 'influencer_production',
                    'label' => 'Influencer-Kosten',
                    'quantity' => '1',
                    'unit_price' => '250.00',
                    'remark' => null,
                    'sort' => 30,
                ],
            ],
        ]);

        $preview = $this->actingAs($ctx['user'])->postJson(
            route('calculations.preview'),
            $this->withLiveSchemaFingerprint([
                'planning_mode' => 'manual',
                'order_discount_percent' => '0',
                'ae_enabled' => false,
                'positions' => [$position],
            ]),
        );
        $preview->assertOk();
        $this->assertSame('800.00', $preview->json('totals.media_gross'));
        $this->assertSame('150.00', $preview->json('totals.positions.0.method_result.social_media.booster_amount'));
        $this->assertSame('1500.00', $preview->json('totals.nn_invest'));

        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->withLiveSchemaFingerprint([
                'planning_mode' => 'manual',
                'order_discount_percent' => '0',
                'ae_enabled' => false,
                'positions' => [$position],
            ]))
            ->assertRedirect();

        $calc = Calculation::query()->firstOrFail();
        $calcPosition = $calc->positions()->firstOrFail();
        $this->assertSame('800.00', (string) $calcPosition->media_gross);
        $this->assertSame('150.00', (string) $calcPosition->social_booster_amount);
        $this->assertSame('1500.00', (string) $calcPosition->nn_invest);

        $group = $calcPosition->socialGroups()->firstOrFail();
        $this->assertSame((int) $influencer->id, (int) $group->influencer_id);
        $this->assertSame('Fixture Influencer', $group->influencer_display_name);

        $lines = $calcPosition->socialLines()->orderBy('sort')->get();
        $this->assertCount(2, $lines);
        $this->assertSame('100.00', (string) $lines[0]->booster_amount);
        $this->assertSame('50.00', (string) $lines[1]->booster_amount);

        $order = app(DispoOrderWriter::class)
            ->createFromCalculation($calc, [(int) $calcPosition->id], $ctx['user'])
            ->order;
        $snap = $order->positions()->firstOrFail();
        $dispoGroup = $snap->socialGroups()->firstOrFail();
        $this->assertSame((int) $influencer->id, (int) $dispoGroup->influencer_id);
        $this->assertSame('Fixture Influencer', $dispoGroup->influencer_display_name);

        $dispoLines = DispoOrderPositionSocialLine::query()
            ->where('dispo_order_position_id', $snap->id)
            ->orderBy('sort')
            ->get();
        $this->assertCount(2, $dispoLines);
        $this->assertSame('100.00', (string) $dispoLines[0]->booster_amount);
        $this->assertSame('50.00', (string) $dispoLines[1]->booster_amount);
        $this->assertSame('per_line', (string) $calcPosition->social_booster_model);
    }

    #[Test]
    public function rev03_removing_line_boosters_does_not_resurrect_aggregate(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();
        $groupKey = (string) str()->uuid();
        $lineA = (string) str()->uuid();
        $lineB = (string) str()->uuid();

        $base = [
            'social_booster_model' => 'per_line',
            'social_groups' => [[
                'client_key' => $groupKey,
                'label' => 'Ohne',
                'sort' => 10,
            ]],
            'social_lines' => [
                [
                    'client_key' => $lineA,
                    'social_group_client_key' => $groupKey,
                    'social_service_type_id' => (int) $ctx['serviceType']->id,
                    'service_type_code' => $ctx['serviceType']->code,
                    'quantity' => '1',
                    'unit_price' => '400.00',
                    'price_source' => 'individual',
                    'booster_amount' => '100.00',
                    'sort' => 10,
                ],
                [
                    'client_key' => $lineB,
                    'social_group_client_key' => $groupKey,
                    'social_service_type_id' => (int) $ctx['serviceType']->id,
                    'service_type_code' => $ctx['serviceType']->code,
                    'quantity' => '1',
                    'unit_price' => '400.00',
                    'price_source' => 'individual',
                    'booster_amount' => '50.00',
                    'sort' => 20,
                ],
            ],
            'social_booster' => ['amount' => '150.00', 'starts_on' => null, 'ends_on' => null, 'planning_notes' => null],
            'production_lines' => [],
        ];

        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.store'), $this->withLiveSchemaFingerprint([
                'planning_mode' => 'manual',
                'order_discount_percent' => '0',
                'ae_enabled' => false,
                'positions' => [$this->socialPosition($ctx, $base)],
            ]))
            ->assertRedirect();

        $calc = Calculation::query()->firstOrFail();
        $position = $calc->positions()->firstOrFail();
        $this->assertSame('150.00', (string) $position->social_booster_amount);
        $this->assertSame('950.00', (string) $position->nn_invest);

        $calc = $calc->fresh();
        $update = app(CalculationWriter::class)->payloadFromCalculation($calc);
        $update['lock_version'] = $calc->lock_version;
        foreach ($update['positions'] as $index => $_) {
            unset(
                $update['positions'][$index]['engine_profile_key'],
                $update['positions'][$index]['length_seconds'],
                $update['positions'][$index]['total_spot_count'],
            );
            if (empty($update['positions'][$index]['client_key'])) {
                $update['positions'][$index]['client_key'] = (string) str()->uuid();
            }
        }
        $update['positions'] = $this->withPositionSchemaFingerprints($calc, $update['positions']);
        $update['positions'][0]['social_booster_model'] = 'per_line';
        $update['positions'][0]['social_lines'][0]['booster_amount'] = '0';
        $update['positions'][0]['social_lines'][1]['booster_amount'] = '0';
        $update['positions'][0]['social_booster']['amount'] = '150.00'; // absichtlich altes Aggregat

        $this->actingAs($ctx['user'])
            ->putJson(route('calculations.update', $calc), $update)
            ->assertRedirect();

        $fresh = $calc->fresh('positions')->positions->firstOrFail();
        $this->assertSame('0.00', (string) $fresh->social_booster_amount);
        $this->assertSame('800.00', (string) $fresh->nn_invest);
        $this->assertSame('per_line', (string) $fresh->social_booster_model);

        $order = app(DispoOrderWriter::class)
            ->createFromCalculation($calc->fresh(), [(int) $fresh->id], $ctx['user'])
            ->order;
        $snap = $order->positions()->firstOrFail();
        $this->assertSame('800.00', (string) $snap->nn_invest);
        $this->assertSame('0.00', number_format((float) $snap->socialLines()->sum('booster_amount'), 2, '.', ''));
    }

    #[Test]
    public function inactive_influencer_rejected_on_new_calculation(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();
        $influencer = Influencer::query()->create([
            'display_name' => 'Inactive Fixture',
            'is_active' => false,
            'lock_version' => 1,
        ]);
        $influencer->inventories()->sync([(int) $ctx['inventory']->id]);
        $influencer->advertisingMedia()->sync([(int) $ctx['medium']->id]);

        $groupKey = (string) str()->uuid();
        $position = $this->socialPosition($ctx, [
            'social_groups' => [[
                'client_key' => $groupKey,
                'label' => 'Inactive Fixture',
                'influencer_id' => (int) $influencer->id,
                'influencer_display_name' => 'Inactive Fixture',
                'sort' => 10,
            ]],
            'social_lines' => [[
                'client_key' => (string) str()->uuid(),
                'social_group_client_key' => $groupKey,
                'social_service_type_id' => (int) $ctx['serviceType']->id,
                'service_type_code' => $ctx['serviceType']->code,
                'quantity' => '1',
                'unit_price' => '250.00',
                'price_source' => 'admin_list',
                'booster_amount' => '0',
                'sort' => 10,
            ]],
            'social_booster' => ['amount' => '0', 'starts_on' => null, 'ends_on' => null, 'planning_notes' => null],
            'production_lines' => [],
        ]);

        $this->actingAs($ctx['user'])
            ->postJson(route('calculations.preview'), $this->withLiveSchemaFingerprint([
                'planning_mode' => 'manual',
                'order_discount_percent' => '0',
                'ae_enabled' => false,
                'positions' => [$position],
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['positions.0.social_groups.0.influencer_id']);
    }

    private function ensureMediumIsCanonicalSocialOnline($medium): void
    {
        $category = AdvertisingCategory::query()->firstOrCreate(
            ['key' => CanonicalAdvertisingCategories::SOCIAL_ONLINE],
            ['name' => 'Social Media / Online', 'is_active' => true, 'sort' => 40, 'lock_version' => 1],
        );
        $medium->category_id = $category->id;
        $medium->save();
    }
}
