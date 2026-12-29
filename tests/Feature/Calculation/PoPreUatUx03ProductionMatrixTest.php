<?php

namespace Tests\Feature\Calculation;

use App\Enums\ComponentCalculationStrategy;
use App\Enums\Role;
use App\Models\AdvertisingMedium;
use App\Models\Calculation;
use App\Models\InventoryMediumRule;
use App\Models\ProductionPriceList;
use App\Models\StandardOffer;
use App\Models\User;
use App\Services\Calculation\CalculationWriter;
use App\Services\DispoOrder\DispoOrderWriter;
use App\Services\StandardOffer\StandardOfferWriter;
use App\Support\Calculation\EngineProfileRegistry;
use App\Support\PriceList\PriceListCalendar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesAllongeAverageCatalog;
use Tests\Concerns\CreatesBarterSpotCatalog;
use Tests\Concerns\CreatesContestAverageCatalog;
use Tests\Concerns\CreatesFreePositionCatalog;
use Tests\Concerns\CreatesProductionPriceLists;
use Tests\Concerns\CreatesPromoAverageCatalog;
use Tests\Concerns\CreatesSocialMediaCatalog;
use Tests\Concerns\CreatesSpotClassicCatalog;
use Tests\Concerns\CreatesSpotSingleCatalog;
use Tests\Concerns\CreatesTrailerAverageCatalog;
use Tests\TestCase;

/**
 * PO-PRE-UAT-UX-03 Ergänzung: Produktionskosten optional für alle freigegebenen Profile.
 */
class PoPreUatUx03ProductionMatrixTest extends TestCase
{
    use CreatesAllongeAverageCatalog;
    use CreatesBarterSpotCatalog;
    use CreatesContestAverageCatalog;
    use CreatesFreePositionCatalog;
    use CreatesProductionPriceLists;
    use CreatesPromoAverageCatalog;
    use CreatesSocialMediaCatalog;
    use CreatesSpotClassicCatalog;
    use CreatesSpotSingleCatalog;
    use CreatesTrailerAverageCatalog;
    use RefreshDatabase;

    public function test_missing_production_list_does_not_block_media_calculation(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $user = $this->sales();
        $payload = $this->trailerPayload([
            $this->spotLike($catalog['a']->id, $catalog['spot']->id, 10),
        ]);

        $preview = $this->actingAs($user)->postJson(route('calculations.preview'), $payload);
        $preview->assertOk();
        $this->assertSame('600.00', $preview->json('totals.media_gross'));
        $this->assertSame('0.00', $preview->json('totals.positions.0.production_nn_invest'));
        $this->assertSame('600.00', $preview->json('totals.nn_invest'));
    }

    public function test_spot_classic_one_and_multiple_lines_save_reopen_and_dispo_without_double_counting(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $this->createActiveProductionPriceList($catalog['a'], '150.00');
        $user = $this->sales();
        $payload = $this->trailerPayload([
            $this->spotLike($catalog['a']->id, $catalog['spot']->id, 10, [
                $this->spotLine('11111111-1111-4111-8111-111111111111', '1', 'Spotproduktion A'),
                $this->spotLine('11111111-1111-4111-8111-111111111112', '2', 'Spotproduktion B'),
            ]),
        ]);

        $preview = $this->actingAs($user)->postJson(route('calculations.preview'), $payload);
        $preview->assertOk();
        $this->assertSame('600.00', $preview->json('totals.positions.0.media_gross'));
        $this->assertSame('450.00', $preview->json('totals.positions.0.production_nn_invest'));
        $this->assertSame('600.00', $preview->json('totals.positions.0.media_nn_invest'));
        $this->assertSame('1050.00', $preview->json('totals.nn_invest'));
        $this->assertCount(2, $preview->json('totals.positions.0.production_lines'));

        $this->actingAs($user)->post(route('calculations.store'), $payload)->assertRedirect();
        $calculation = Calculation::query()->firstOrFail()->load('positions.productionLines');
        $this->assertSame('1050.00', (string) $calculation->nn_invest);
        $this->assertCount(2, $calculation->positions[0]->productionLines);

        $reopen = $this->actingAs($user)->postJson(route('calculations.preview'), array_merge(
            app(CalculationWriter::class)->payloadFromCalculation($calculation),
            ['calculation_id' => $calculation->id],
        ));
        $reopen->assertOk();
        $this->assertSame('1050.00', $reopen->json('totals.nn_invest'));
        $this->assertSame('450.00', $reopen->json('totals.positions.0.production_nn_invest'));

        $order = app(DispoOrderWriter::class)->createFromCalculation(
            $calculation,
            $calculation->positions->pluck('id')->all(),
            $user,
        )->order->fresh(['positions', 'productionLines']);

        $this->assertSame('600.00', (string) $order->positions->first()->nn_invest);
        $this->assertCount(2, $order->productionLines);
        $this->assertSame('1050.00', (string) $order->nn_invest);
    }

    public function test_trailer_calendar_and_festpreis_keep_production_additive(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $this->createActiveProductionPriceList($catalog['a'], '200.00');
        $user = $this->sales();

        $trailer = $this->actingAs($user)->postJson(route('calculations.preview'), $this->trailerPayload([
            $this->spotLike($catalog['a']->id, $catalog['trailer']->id, 10, [
                $this->spotLine('21111111-1111-4111-8111-111111111111', '1'),
            ], ['length_seconds' => 20]),
        ]));
        $trailer->assertOk();
        $this->assertSame('200.00', $trailer->json('totals.positions.0.production_nn_invest'));
        $this->assertSame(
            $trailer->json('totals.positions.0.media_nn_invest'),
            $trailer->json('totals.positions.0.media_gross'),
        );

        $calendar = $this->actingAs($user)->postJson(route('calculations.preview'), $this->trailerPayload([
            $this->spotLike($catalog['a']->id, $catalog['spot']->id, 2, [
                $this->spotLine('21111111-1111-4111-8111-111111111112', '1'),
            ], [
                'spot_method' => 'calendar',
                'calculation_method_key' => 'calendar',
                'time_ranges' => [],
                'planner_entries' => [['date' => now()->toDateString(), 'hour' => 8, 'spot_count' => 2]],
            ]),
        ]));
        $calendar->assertOk();
        $this->assertSame('200.00', $calendar->json('totals.positions.0.production_nn_invest'));
        $this->assertSame(
            bcadd((string) $calendar->json('totals.positions.0.media_nn_invest'), '200.00', 2),
            $calendar->json('totals.positions.0.nn_invest'),
        );

        $fixed = $this->actingAs($user)->postJson(route('calculations.preview'), $this->trailerPayload([
            $this->spotLike($catalog['a']->id, $catalog['spot']->id, 10, [
                $this->spotLine('21111111-1111-4111-8111-111111111113', '1'),
            ], [
                'pricing_settlement_mode' => 'fixed_price',
                'fixed_price_nn' => '5000.00',
            ]),
        ]));
        $fixed->assertOk();
        $this->assertSame('5000.00', $fixed->json('totals.positions.0.media_nn_invest'));
        $this->assertSame('200.00', $fixed->json('totals.positions.0.production_nn_invest'));
        $this->assertSame('5200.00', $fixed->json('totals.nn_invest'));
        $this->assertSame('600.00', $fixed->json('totals.positions.0.media_gross'));
    }

    public function test_first_last_single_and_barter_accept_production(): void
    {
        $single = $this->createSpotSingleCatalog();
        $this->createActiveProductionPriceList($single['hamburg'], '150.00');
        $user = $this->sales();

        foreach ([$single['first'], $single['last'], $single['single']] as $medium) {
            $preview = $this->actingAs($user)->postJson(route('calculations.preview'), $this->withLiveSchemaFingerprint([
                'planning_mode' => 'manual',
                'order_discount_percent' => '0',
                'positions' => [[
                    'inventory_id' => $single['hamburg']->id,
                    'advertising_medium_id' => $medium->id,
                    'spot_method' => 'average',
                    'length_seconds' => 30,
                    'position_discount_percent' => '0',
                    'ae_percent' => '0',
                    'production_lines' => [$this->spotLine('31111111-1111-4111-8111-111111111111', '1')],
                    'time_ranges' => [[
                        'start_hour' => 8,
                        'end_hour_exclusive' => 9,
                        'day_group' => 'mo_fr',
                        'spot_count' => 10,
                        'sort' => 0,
                    ]],
                ]],
            ]));
            $preview->assertOk();
            $this->assertSame('150.00', $preview->json('totals.positions.0.production_nn_invest'));
        }

        $barter = $this->createBarterSpotCatalog();
        $this->createActiveProductionPriceList($barter['inventory'], '90.00');
        $barterPreview = $this->actingAs($user)->postJson(
            route('calculations.preview'),
            $this->barterPayload([
                array_merge(
                    $this->barterAveragePosition($barter['inventory'], $barter['barter'], 10),
                    ['production_lines' => [$this->spotLine('31111111-1111-4111-8111-111111111112', '1')]],
                ),
            ]),
        );
        $barterPreview->assertOk();
        $this->assertSame('90.00', $barterPreview->json('totals.positions.0.production_nn_invest'));
        $this->assertSame(
            bcadd((string) $barterPreview->json('totals.positions.0.media_nn_invest'), '90.00', 2),
            $barterPreview->json('totals.nn_invest'),
        );
    }

    public function test_jobspot_accepts_optional_production_without_changing_media_metrics(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $jobspot = AdvertisingMedium::factory()->create([
            'name' => 'Jobspot',
            'code' => 'jobspot',
        ]);
        InventoryMediumRule::factory()->create([
            'inventory_id' => $catalog['hamburg']->id,
            'advertising_medium_id' => $jobspot->id,
        ]);
        $this->createActiveProductionPriceList($catalog['hamburg'], '70.00');
        $user = $this->sales();

        $without = $this->actingAs($user)->postJson(route('calculations.preview'), $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'positions' => [$this->spotLike($catalog['hamburg']->id, $jobspot->id, 10)],
        ]));
        $without->assertOk();

        $with = $this->actingAs($user)->postJson(route('calculations.preview'), $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'positions' => [$this->spotLike($catalog['hamburg']->id, $jobspot->id, 10, [
                $this->spotLine('31111111-1111-4111-8111-111111111113', '1'),
            ])],
        ]));
        $with->assertOk();
        $this->assertSame($without->json('totals.positions.0.media_gross'), $with->json('totals.positions.0.media_gross'));
        $this->assertSame($without->json('totals.positions.0.length_index'), $with->json('totals.positions.0.length_index'));
        $this->assertSame('70.00', $with->json('totals.positions.0.production_nn_invest'));
        $this->assertSame(
            bcadd((string) $with->json('totals.positions.0.media_nn_invest'), '70.00', 2),
            $with->json('totals.nn_invest'),
        );
    }

    public function test_tandem_accepts_production_without_changing_media_gross(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $tandem = AdvertisingMedium::factory()->tandem()->create(['code' => 'tandem_'.uniqid()]);
        InventoryMediumRule::factory()->create([
            'inventory_id' => $catalog['hamburg']->id,
            'advertising_medium_id' => $tandem->id,
            'component_calculation_strategy' => ComponentCalculationStrategy::SharedTotalLength,
        ]);
        $this->createActiveProductionPriceList($catalog['hamburg'], '120.00');
        $user = $this->sales();

        $without = $this->actingAs($user)->postJson(route('calculations.preview'), $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'positions' => [$this->tandemPosition($catalog, $tandem)],
        ]));
        $without->assertOk();

        $with = $this->actingAs($user)->postJson(route('calculations.preview'), $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'positions' => [array_merge($this->tandemPosition($catalog, $tandem), [
                'production_lines' => [$this->spotLine('41111111-1111-4111-8111-111111111111', '1')],
            ])],
        ]));
        $with->assertOk();
        $this->assertSame($without->json('totals.positions.0.media_gross'), $with->json('totals.positions.0.media_gross'));
        $this->assertSame('120.00', $with->json('totals.positions.0.production_nn_invest'));
        $this->assertSame(
            bcadd((string) $with->json('totals.positions.0.media_nn_invest'), '120.00', 2),
            $with->json('totals.nn_invest'),
        );
    }

    public function test_online_audio_and_free_position_support_optional_production_and_keep_tkp(): void
    {
        $free = $this->seedFreeContext();
        $oa = $this->seedFreeOaContext();
        $user = $free['user'];

        $oaWithout = $this->actingAs($user)->postJson(route('calculations.preview'), $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'ae_enabled' => false,
            'positions' => [$this->freeOaPosition($oa, ['ae_percent' => '0'])],
        ]));
        $oaWithout->assertOk();

        $oaWith = $this->actingAs($user)->postJson(route('calculations.preview'), $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'ae_enabled' => false,
            'positions' => [$this->freeOaPosition($oa, [
                'ae_percent' => '0',
                'production_lines' => [$this->otherLine('51111111-1111-4111-8111-111111111111', '2', '75.00')],
            ])],
        ]));
        $oaWith->assertOk();
        $this->assertSame($oaWithout->json('totals.positions.0.method_result.tkp.final_tkp'), $oaWith->json('totals.positions.0.method_result.tkp.final_tkp'));
        $this->assertSame($oaWithout->json('totals.positions.0.media_gross'), $oaWith->json('totals.positions.0.media_gross'));
        $this->assertSame('150.00', $oaWith->json('totals.positions.0.production_nn_invest'));
        $this->assertSame(
            bcadd((string) $oaWithout->json('totals.nn_invest'), '150.00', 2),
            $oaWith->json('totals.nn_invest'),
        );

        $oaFixed = $this->actingAs($user)->postJson(route('calculations.preview'), $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'ae_enabled' => false,
            'positions' => [$this->freeOaPosition($oa, [
                'ae_percent' => '0',
                'pricing_settlement_mode' => 'fixed_price',
                'fixed_price_nn' => '5000.00',
                'production_lines' => [$this->otherLine('51111111-1111-4111-8111-111111111112', '1', '80.00')],
            ])],
        ]));
        $oaFixed->assertOk();
        $this->assertSame('5000.00', $oaFixed->json('totals.positions.0.media_nn_invest'));
        $this->assertSame('80.00', $oaFixed->json('totals.positions.0.production_nn_invest'));
        $this->assertSame('5080.00', $oaFixed->json('totals.nn_invest'));

        $freePreview = $this->actingAs($user)->postJson(route('calculations.preview'), $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'ae_enabled' => false,
            'positions' => [$this->freePosition($free, [
                'ae_percent' => '0',
                'production_lines' => [$this->otherLine('51111111-1111-4111-8111-111111111113', '1', '40.00')],
            ])],
        ]));
        $freePreview->assertOk();
        $this->assertSame('5000.00', $freePreview->json('totals.positions.0.media_gross'));
        $this->assertSame('40.00', $freePreview->json('totals.positions.0.production_nn_invest'));
        $this->assertSame('5040.00', $freePreview->json('totals.nn_invest'));

        $this->actingAs($user)->post(route('calculations.store'), $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'positions' => [$this->freePosition($free, [
                'ae_percent' => '0',
                'production_lines' => [$this->otherLine('51111111-1111-4111-8111-111111111114', '1', '40.00')],
            ])],
        ]))->assertRedirect();

        $calculation = Calculation::query()->latest('id')->firstOrFail()->load('positions.productionLines');
        $this->assertSame('5040.00', (string) $calculation->nn_invest);
        $this->assertCount(1, $calculation->positions[0]->productionLines);

        $order = app(DispoOrderWriter::class)->createFromCalculation(
            $calculation,
            $calculation->positions->pluck('id')->all(),
            $user,
        )->order->fresh(['positions', 'productionLines']);
        $this->assertSame('5000.00', (string) $order->positions->first()->nn_invest);
        $this->assertSame('40.00', (string) $order->productionLines->first()->nn_invest);
        $this->assertSame('5040.00', (string) $order->nn_invest);
    }

    public function test_social_keeps_existing_addon_path_without_double_counting(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();

        $preview = $this->actingAs($ctx['user'])->postJson(
            route('calculations.preview'),
            $this->withLiveSchemaFingerprint([
                'planning_mode' => 'manual',
                'order_discount_percent' => '0',
                'positions' => [$this->socialPosition($ctx)],
            ]),
        );
        $preview->assertOk();
        $this->assertSame('500.00', $preview->json('totals.media_gross'));
        $this->assertSame('40.00', $preview->json('totals.positions.0.production_nn_invest'));
        $this->assertSame('640.00', $preview->json('totals.nn_invest'));
        EngineProfileRegistry::clearSocialMediaPairFakeForTests();
    }

    public function test_individual_other_price_works_without_production_list(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $user = $this->sales();
        $preview = $this->actingAs($user)->postJson(route('calculations.preview'), $this->trailerPayload([
            $this->spotLike($catalog['a']->id, $catalog['spot']->id, 10, [
                $this->otherLine('61111111-1111-4111-8111-111111111111', '1', '42.50'),
            ]),
        ]));
        $preview->assertOk();
        $this->assertSame('42.50', $preview->json('totals.positions.0.production_nn_invest'));
        $this->assertSame('642.50', $preview->json('totals.nn_invest'));
    }

    public function test_swf_promo_accepts_optional_production(): void
    {
        $promo = $this->createPromoAverageCatalog();
        $this->createActiveProductionPriceList($promo['a'], '55.00');
        $preview = $this->actingAs($this->sales())->postJson(
            route('calculations.preview'),
            $this->promoPayload([
                array_merge($this->promoPosition($promo['a'], $promo['promo'], 10), [
                    'production_lines' => [$this->spotLine('71111111-1111-4111-8111-111111111111', '1')],
                ]),
            ]),
        );
        $preview->assertOk();
        $this->assertSame('55.00', $preview->json('totals.positions.0.production_nn_invest'));
        $this->assertSame(
            bcadd((string) $preview->json('totals.positions.0.media_nn_invest'), '55.00', 2),
            $preview->json('totals.nn_invest'),
        );
    }

    public function test_swf_allonge_accepts_optional_production(): void
    {
        $allonge = $this->createAllongeAverageCatalog();
        $this->createActiveProductionPriceList($allonge['a'], '33.00');
        $preview = $this->actingAs($this->sales())->postJson(
            route('calculations.preview'),
            $this->allongePayload([
                array_merge($this->allongePosition($allonge['a'], $allonge['allonge'], 10), [
                    'production_lines' => [$this->spotLine('71111111-1111-4111-8111-111111111112', '1')],
                ]),
            ]),
        );
        $preview->assertOk();
        $this->assertSame('33.00', $preview->json('totals.positions.0.production_nn_invest'));
    }

    public function test_swf_contest_accepts_optional_production(): void
    {
        $contest = $this->createContestAverageCatalog();
        $this->createActiveProductionPriceList($contest['a'], '44.00');
        $preview = $this->actingAs($this->sales())->postJson(
            route('calculations.preview'),
            $this->contestPayload([
                array_merge($this->contestPosition($contest['a'], $contest['contest'], 10), [
                    'production_lines' => [$this->spotLine('71111111-1111-4111-8111-111111111113', '1')],
                ]),
            ]),
        );
        $preview->assertOk();
        $this->assertSame('44.00', $preview->json('totals.positions.0.production_nn_invest'));
        $this->assertSame(
            $preview->json('totals.positions.0.media_gross'),
            $preview->json('totals.positions.0.media_nn_invest'),
        );
    }

    public function test_swf_calendar_and_festpreis_keep_production_additive(): void
    {
        $promo = $this->createPromoAverageCatalog();
        $this->createActiveProductionPriceList($promo['a'], '55.00');
        $user = $this->sales();
        $year = PriceListCalendar::currentYear();

        $calendar = $this->actingAs($user)->postJson(route('calculations.preview'), $this->promoPayload([
            array_merge($this->promoPosition($promo['a'], $promo['promo'], 10), [
                'spot_method' => 'calendar',
                'calculation_method_key' => 'calendar',
                'time_ranges' => [],
                'planner_entries' => [['date' => sprintf('%04d-09-14', $year), 'hour' => 8, 'spot_count' => 10]],
                'production_lines' => [$this->spotLine('71111111-1111-4111-8111-111111111114', '1')],
            ]),
        ]));
        $calendar->assertOk();
        $this->assertSame('55.00', $calendar->json('totals.positions.0.production_nn_invest'));
        $this->assertSame(
            bcadd((string) $calendar->json('totals.positions.0.media_nn_invest'), '55.00', 2),
            $calendar->json('totals.nn_invest'),
        );

        $payload = $this->promoPayload([
            array_merge($this->promoPosition($promo['a'], $promo['promo'], 10), [
                'pricing_settlement_mode' => 'fixed_price',
                'fixed_price_nn' => '450.00',
                'production_lines' => [$this->spotLine('71111111-1111-4111-8111-111111111115', '1')],
            ]),
        ]);
        $fixed = $this->actingAs($user)->postJson(route('calculations.preview'), $payload);
        $fixed->assertOk();
        $this->assertSame('450.00', $fixed->json('totals.positions.0.media_nn_invest'));
        $this->assertSame('55.00', $fixed->json('totals.positions.0.production_nn_invest'));
        $this->assertSame('505.00', $fixed->json('totals.nn_invest'));

        $this->actingAs($user)->post(route('calculations.store'), $payload)->assertRedirect();
        $calculation = Calculation::query()->latest('id')->firstOrFail()->load('positions.productionLines');
        $this->assertSame('505.00', (string) $calculation->nn_invest);
        $this->assertCount(1, $calculation->positions[0]->productionLines);
    }

    public function test_tridem_accepts_production_without_changing_media_gross(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $tridem = AdvertisingMedium::factory()->tridem()->create(['code' => 'tridem_'.uniqid()]);
        InventoryMediumRule::factory()->create([
            'inventory_id' => $catalog['hamburg']->id,
            'advertising_medium_id' => $tridem->id,
            'component_calculation_strategy' => ComponentCalculationStrategy::SharedTotalLength,
        ]);
        $this->createActiveProductionPriceList($catalog['hamburg'], '80.00');
        $user = $this->sales();

        $position = [
            'inventory_id' => $catalog['hamburg']->id,
            'advertising_medium_id' => $tridem->id,
            'spot_method' => 'average',
            'length_seconds' => 40,
            'total_spot_count' => 10,
            'position_discount_percent' => '0',
            'ae_percent' => '0',
            'component_calculation_strategy' => 'shared_total_length',
            'time_ranges' => [[
                'start_hour' => 8,
                'end_hour_exclusive' => 9,
                'day_group' => 'mo_fr',
                'spot_count' => 10,
            ]],
            'components' => [
                ['role' => 'main_spot', 'label' => 'Hauptspot', 'length_seconds' => 20, 'sort' => 1],
                ['role' => 'reminder', 'label' => 'Reminder', 'length_seconds' => 10, 'sort' => 2],
                ['role' => 'reminder', 'label' => 'Reminder', 'length_seconds' => 10, 'sort' => 3],
            ],
        ];

        $without = $this->actingAs($user)->postJson(route('calculations.preview'), $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'positions' => [$position],
        ]));
        $without->assertOk();

        $with = $this->actingAs($user)->postJson(route('calculations.preview'), $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'positions' => [array_merge($position, [
                'production_lines' => [$this->spotLine('81111111-1111-4111-8111-111111111111', '1')],
            ])],
        ]));
        $with->assertOk();
        $this->assertSame($without->json('totals.positions.0.media_gross'), $with->json('totals.positions.0.media_gross'));
        $this->assertSame('80.00', $with->json('totals.positions.0.production_nn_invest'));
        $this->assertSame(
            bcadd((string) $with->json('totals.positions.0.media_nn_invest'), '80.00', 2),
            $with->json('totals.nn_invest'),
        );
    }

    public function test_method_switch_keeps_production_and_pin_stays_stable_after_list_change(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $list = $this->createActiveProductionPriceList($catalog['a'], '150.00');
        $user = $this->sales();
        $payload = $this->trailerPayload([
            $this->spotLike($catalog['a']->id, $catalog['spot']->id, 10, [
                $this->spotLine('91111111-1111-4111-8111-111111111111', '1'),
            ]),
        ]);

        $this->actingAs($user)->post(route('calculations.store'), $payload)->assertRedirect();
        $calculation = Calculation::query()->firstOrFail()->load('positions.productionLines');
        $this->assertSame('150.00', (string) $calculation->positions[0]->productionLines[0]->unit_price);

        $switched = app(CalculationWriter::class)->payloadFromCalculation($calculation);
        $switched['lock_version'] = $calculation->lock_version;
        $switched['positions'][0]['spot_method'] = 'calendar';
        $switched['positions'][0]['calculation_method_key'] = 'calendar';
        $switched['positions'][0]['time_ranges'] = [];
        $switched['positions'][0]['plan_rows'] = [];
        $switched['positions'][0]['planner_entries'] = [[
            'date' => now()->toDateString(),
            'hour' => 8,
            'spot_count' => 10,
        ]];

        $updated = app(CalculationWriter::class)->update($calculation, $switched, $user);
        $updated->load('positions.productionLines');
        $this->assertSame('calendar', $updated->positions[0]->calculation_method_key);
        $this->assertCount(1, $updated->positions[0]->productionLines);
        $this->assertSame('150.00', (string) $updated->positions[0]->productionLines[0]->unit_price);

        ProductionPriceList::query()->whereKey($list->id)->update(['unit_price' => '999.00']);
        $reopen = $this->actingAs($user)->postJson(route('calculations.preview'), array_merge(
            app(CalculationWriter::class)->payloadFromCalculation($updated),
            ['calculation_id' => $updated->id],
        ));
        $reopen->assertOk();
        $this->assertSame('150.00', $reopen->json('totals.positions.0.production_lines.0.unit_price'));
        $this->assertSame('150.00', $reopen->json('totals.positions.0.production_nn_invest'));
    }

    public function test_override_requires_reason_and_standard_offer_still_rejects_production(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $this->createActiveProductionPriceList($catalog['a'], '150.00');
        $user = $this->sales();

        $withoutReason = $this->actingAs($user)->postJson(route('calculations.preview'), $this->trailerPayload([
            $this->spotLike($catalog['a']->id, $catalog['spot']->id, 10, [[
                'client_key' => 'a1111111-1111-4111-8111-111111111111',
                'production_type' => 'spot_production',
                'quantity' => '1',
                'unit_price' => '90.00',
            ]]),
        ]));
        $withoutReason->assertStatus(422);

        $withReason = $this->actingAs($user)->postJson(route('calculations.preview'), $this->trailerPayload([
            $this->spotLike($catalog['a']->id, $catalog['spot']->id, 10, [[
                'client_key' => 'a1111111-1111-4111-8111-111111111112',
                'production_type' => 'spot_production',
                'quantity' => '1',
                'unit_price' => '90.00',
                'override_reason' => 'Kundenvereinbarung',
            ]]),
        ]));
        $withReason->assertOk();
        $this->assertSame('90.00', $withReason->json('totals.positions.0.production_nn_invest'));
        $this->assertTrue((bool) $withReason->json('totals.requires_special_approval'));

        $this->actingAs($user)->post(route('calculations.store'), $this->trailerPayload([
            $this->spotLike($catalog['a']->id, $catalog['spot']->id, 10, [
                $this->spotLine('a1111111-1111-4111-8111-111111111113', '1'),
            ]),
        ]))->assertRedirect();
        $calculation = Calculation::query()->latest('id')->firstOrFail();
        $offersBefore = StandardOffer::query()->count();

        try {
            app(StandardOfferWriter::class)->createFromCalculation($calculation, $user);
            $this->fail('Standardangebote dürfen Produktionszeilen nicht still übernehmen.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('positions.0.production_lines', $exception->errors());
        }
        $this->assertSame($offersBefore, StandardOffer::query()->count());
    }

    public function test_online_audio_save_reopen_and_dispo_keep_media_metrics_and_production_separate(): void
    {
        $free = $this->seedFreeContext();
        $oa = $this->seedFreeOaContext();
        $user = $free['user'];
        $payload = $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'ae_enabled' => false,
            'positions' => [$this->freeOaPosition($oa, [
                'ae_percent' => '0',
                'production_lines' => [$this->otherLine('b1111111-1111-4111-8111-111111111111', '1', '70.00')],
            ])],
        ]);

        $this->actingAs($user)->post(route('calculations.store'), $payload)->assertRedirect();
        $calculation = Calculation::query()->latest('id')->firstOrFail()->load('positions.productionLines');
        $position = $calculation->positions[0];
        $this->assertSame('70.00', (string) $position->production_nn_invest);
        $this->assertSame(
            bcsub((string) $position->nn_invest, '70.00', 2),
            bcsub((string) $calculation->nn_invest, '70.00', 2),
        );

        $reopen = app(CalculationWriter::class)->preview(
            app(CalculationWriter::class)->payloadFromCalculation($calculation),
            $user,
            $calculation,
        )->toArray();
        $this->assertSame('70.00', $reopen['positions'][0]['production_nn_invest']);
        $mediaNn = (string) $reopen['positions'][0]['media_nn_invest'];
        $this->assertSame(bcadd($mediaNn, '70.00', 2), $reopen['nn_invest']);
        $this->assertNotNull($reopen['positions'][0]['method_result']['tkp']['final_tkp'] ?? null);

        $order = app(DispoOrderWriter::class)->createFromCalculation(
            $calculation,
            $calculation->positions->pluck('id')->all(),
            $user,
        )->order->fresh(['positions', 'productionLines']);
        $this->assertSame($mediaNn, (string) $order->positions->first()->nn_invest);
        $this->assertSame('70.00', (string) $order->productionLines->first()->nn_invest);
        $this->assertSame(bcadd($mediaNn, '70.00', 2), (string) $order->nn_invest);
        $this->assertSame(
            (string) $reopen['positions'][0]['method_result']['tkp']['final_tkp'],
            (string) $order->positions->first()->final_tkp,
        );
    }

    public function test_social_dispo_keeps_addon_path_without_double_counting(): void
    {
        EngineProfileRegistry::fakeSocialMediaPairReleasedForTests();
        $ctx = $this->seedSocialContext();

        $this->actingAs($ctx['user'])->post(route('calculations.store'), $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'positions' => [$this->socialPosition($ctx)],
        ]))->assertRedirect();

        $calculation = Calculation::query()->latest('id')->firstOrFail()->load('positions.productionLines');
        $this->assertSame('640.00', (string) $calculation->nn_invest);
        $this->assertSame('40.00', (string) $calculation->positions[0]->production_nn_invest);

        $order = app(DispoOrderWriter::class)->createFromCalculation(
            $calculation,
            $calculation->positions->pluck('id')->all(),
            $ctx['user'],
        )->order->fresh(['positions', 'productionLines']);
        $this->assertSame('600.00', (string) $order->positions->first()->nn_invest);
        $this->assertSame('40.00', (string) $order->productionLines->first()->nn_invest);
        $this->assertSame('640.00', (string) $order->nn_invest);
        EngineProfileRegistry::clearSocialMediaPairFakeForTests();
    }

    private function sales(): User
    {
        return User::factory()->role(Role::Sales)->create();
    }

    /**
     * @param  list<array<string, mixed>>|null  $lines
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function spotLike(int $inventoryId, int $mediumId, int $spots, ?array $lines = null, array $overrides = []): array
    {
        $position = array_merge([
            'inventory_id' => $inventoryId,
            'advertising_medium_id' => $mediumId,
            'spot_method' => 'average',
            'length_seconds' => 30,
            'position_discount_percent' => '0',
            'ae_percent' => '0',
            'time_ranges' => [[
                'start_hour' => 8,
                'end_hour_exclusive' => 9,
                'day_group' => 'mo_fr',
                'spot_count' => $spots,
                'sort' => 0,
            ]],
        ], $overrides);

        if ($lines !== null) {
            $position['production_lines'] = $lines;
        }

        return $position;
    }

    /**
     * @return array<string, mixed>
     */
    private function spotLine(string $key, string $quantity, ?string $label = null): array
    {
        $line = [
            'client_key' => $key,
            'production_type' => 'spot_production',
            'quantity' => $quantity,
        ];
        if ($label !== null) {
            $line['label'] = $label;
        }

        return $line;
    }

    /**
     * @return array<string, mixed>
     */
    private function otherLine(string $key, string $quantity, string $unitPrice): array
    {
        return [
            'client_key' => $key,
            'production_type' => 'other',
            'label' => 'Sonstiges',
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
        ];
    }

    /**
     * @param  array{hamburg: mixed}  $catalog
     * @return array<string, mixed>
     */
    private function tandemPosition(array $catalog, AdvertisingMedium $tandem): array
    {
        return [
            'inventory_id' => $catalog['hamburg']->id,
            'advertising_medium_id' => $tandem->id,
            'spot_method' => 'average',
            'length_seconds' => 30,
            'total_spot_count' => 10,
            'position_discount_percent' => '0',
            'ae_percent' => '0',
            'component_calculation_strategy' => 'shared_total_length',
            'time_ranges' => [[
                'start_hour' => 8,
                'end_hour_exclusive' => 9,
                'day_group' => 'mo_fr',
                'spot_count' => 10,
            ]],
            'components' => [
                ['role' => 'main_spot', 'label' => 'Hauptspot', 'length_seconds' => 20, 'sort' => 1],
                ['role' => 'reminder', 'label' => 'Reminder', 'length_seconds' => 10, 'sort' => 2],
            ],
        ];
    }
}
