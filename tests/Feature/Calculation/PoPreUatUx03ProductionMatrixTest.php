<?php

namespace Tests\Feature\Calculation;

use App\Enums\ComponentCalculationStrategy;
use App\Enums\DayGroup;
use App\Enums\PriceListStatus;
use App\Enums\Role;
use App\Models\AdvertisingMedium;
use App\Models\Calculation;
use App\Models\Inventory;
use App\Models\InventoryMediumRule;
use App\Models\PriceList;
use App\Models\PriceListItem;
use App\Models\ProductionPriceList;
use App\Models\StandardOffer;
use App\Models\User;
use App\Services\Calculation\CalculationWriter;
use App\Services\DispoOrder\DispoOrderWriter;
use App\Services\StandardOffer\StandardOfferWriter;
use App\Support\Calculation\EngineProfileRegistry;
use App\Support\PriceList\PriceListCalendar;
use Database\Seeders\InitialCatalogMatCoreSeeder;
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
        $year = PriceListCalendar::currentYear();
        foreach ($order->productionLines as $productionLine) {
            $this->assertSame($year, (int) $productionLine->price_year);
        }
    }

    public function test_spot_dispo_production_lines_keep_used_price_year_for_list_and_individual(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $this->createActiveProductionPriceList($catalog['hamburg'], '600.00');
        $user = $this->sales();
        $year = PriceListCalendar::currentYear();

        $this->actingAs($user)->post(route('calculations.store'), $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'positions' => [[
                'inventory_id' => $catalog['hamburg']->id,
                'advertising_medium_id' => $catalog['medium']->id,
                'spot_method' => 'average',
                'length_seconds' => 30,
                'position_discount_percent' => '0',
                'ae_percent' => '0',
                'time_ranges' => [[
                    'start_hour' => 8,
                    'end_hour_exclusive' => 9,
                    'day_group' => 'mo_fr',
                    'spot_count' => 10,
                    'sort' => 0,
                ]],
                'production_lines' => [
                    $this->spotLine('a1111111-1111-4111-8111-111111111111', '1', 'Listenproduktion'),
                    [
                        'client_key' => 'a1111111-1111-4111-8111-111111111112',
                        'production_type' => 'other',
                        'label' => 'Sonstiges',
                        'quantity' => '1',
                        'unit_price' => '40.00',
                    ],
                ],
            ]],
        ]))->assertRedirect();

        $calculation = Calculation::query()->latest('id')->firstOrFail()->load('positions.productionLines');
        $this->assertNull($calculation->positions[0]->price_year);
        $this->assertSame($year, (int) $calculation->positions[0]->priceList?->year);

        $order = app(DispoOrderWriter::class)->createFromCalculation(
            $calculation,
            $calculation->positions->pluck('id')->all(),
            $user,
        )->order->fresh(['positions', 'productionLines']);

        $this->assertCount(2, $order->productionLines);
        foreach ($order->productionLines as $productionLine) {
            $this->assertSame($year, (int) $productionLine->price_year);
        }
        $this->assertSame('list', (string) $order->productionLines->firstWhere('production_label', 'Listenproduktion')?->production_price_source);
        $this->assertSame('individual', (string) $order->productionLines->firstWhere('production_label', 'Sonstiges')?->production_price_source);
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

    public function test_override_requires_reason_and_standard_offer_accepts_production(): void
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

        $offer = app(StandardOfferWriter::class)->createFromCalculation($calculation, $user);
        $offer->load('draftVersion');
        $this->assertSame($offersBefore + 1, StandardOffer::query()->count());
        $this->assertNotEmpty($offer->draftVersion?->draft_payload['positions'][0]['production_lines'] ?? []);
    }

    public function test_spot_production_without_list_can_be_individually_priced_and_flags_are_server_side(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $user = $this->sales();
        $payload = $this->trailerPayload([
            $this->spotLike($catalog['a']->id, $catalog['spot']->id, 10, [[
                'client_key' => 'c1111111-1111-4111-8111-111111111111',
                'production_type' => 'spot_production',
                'quantity' => '1',
                'unit_price' => '75.00',
                'is_discountable' => true,
                'is_ae_eligible' => true,
            ]]),
        ]);

        $this->actingAs($user)->postJson(route('calculations.preview'), $payload)
            ->assertStatus(422);

        unset($payload['positions'][0]['production_lines'][0]['is_discountable'], $payload['positions'][0]['production_lines'][0]['is_ae_eligible']);
        $preview = $this->actingAs($user)->postJson(route('calculations.preview'), $payload);
        $preview->assertOk();
        $this->assertSame('75.00', $preview->json('totals.positions.0.production_nn_invest'));
        $this->assertSame('individual', $preview->json('totals.positions.0.production_lines.0.price_source'));
        $this->assertFalse((bool) $preview->json('totals.positions.0.production_lines.0.is_discountable'));
        $this->assertFalse((bool) $preview->json('totals.positions.0.production_lines.0.is_ae_eligible'));
        $this->assertFalse((bool) $preview->json('totals.requires_special_approval'));
        $this->assertSame('600.00', $preview->json('totals.positions.0.media_gross'));
        $this->assertSame('675.00', $preview->json('totals.nn_invest'));
    }

    public function test_existing_list_cannot_be_bypassed_by_individual_price_source(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $this->createActiveProductionPriceList($catalog['a'], '150.00');
        $user = $this->sales();

        $preview = $this->actingAs($user)->postJson(route('calculations.preview'), $this->trailerPayload([
            $this->spotLike($catalog['a']->id, $catalog['spot']->id, 10, [[
                'client_key' => 'c1111111-1111-4111-8111-111111111112',
                'production_type' => 'spot_production',
                'quantity' => '1',
                'unit_price' => '90.00',
            ]]),
        ]));
        $preview->assertStatus(422);

        $this->createActiveProductionPriceList($catalog['a'], '160.00');
        $this->actingAs($user)->postJson(route('calculations.preview'), $this->trailerPayload([
            $this->spotLike($catalog['a']->id, $catalog['spot']->id, 10, [[
                'client_key' => 'c1111111-1111-4111-8111-111111111113',
                'production_type' => 'spot_production',
                'quantity' => '1',
                'unit_price' => '90.00',
            ]]),
        ]))->assertStatus(422);
    }

    public function test_free_position_persists_explicit_price_year_and_does_not_redetermine_on_reopen(): void
    {
        $free = $this->seedFreeContext();
        $user = $free['user'];
        $year = PriceListCalendar::currentYear();

        $this->actingAs($user)->post(route('calculations.store'), $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'positions' => [$this->freePosition($free, [
                'price_year' => $year,
                'production_lines' => [$this->otherLine('d1111111-1111-4111-8111-111111111111', '1', '40.00')],
            ])],
        ]))->assertRedirect();

        $calculation = Calculation::query()->latest('id')->firstOrFail()->load('positions');
        $this->assertSame($year, (int) $calculation->positions[0]->price_year);

        $edit = $this->actingAs($user)->get(route('calculations.edit', $calculation));
        $edit->assertOk();
        $edit->assertInertia(fn ($page) => $page->where('calculation.positions.0.price_year', $year));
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

    public function test_podcast_individual_spot_production_persists_and_dispo_without_invented_list(): void
    {
        $this->seed(InitialCatalogMatCoreSeeder::class);
        $user = $this->sales();
        $podcast = Inventory::query()->where('code', 'inv_more_kombi_podcast')->firstOrFail();
        $native = AdvertisingMedium::query()->where('code', 'native_ad')->firstOrFail();
        $year = PriceListCalendar::currentYear();

        $this->assertSame(0, ProductionPriceList::query()->where('inventory_id', $podcast->id)->count());

        $payload = $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'ae_enabled' => false,
            'positions' => [[
                'client_key' => (string) str()->uuid(),
                'inventory_id' => $podcast->id,
                'advertising_medium_id' => $native->id,
                'calculation_method_key' => 'free_position',
                'price_year' => $year,
                'free_price' => '2500.00',
                'position_discount_percent' => '0',
                'ae_percent' => '0',
                'production_lines' => [[
                    'client_key' => 'e1111111-1111-4111-8111-111111111111',
                    'production_type' => 'spot_production',
                    'quantity' => '1',
                    'unit_price' => '85.00',
                ]],
            ]],
        ]);

        $preview = $this->actingAs($user)->postJson(route('calculations.preview'), $payload);
        $preview->assertOk();
        $this->assertSame('2500.00', $preview->json('totals.positions.0.media_gross'));
        $this->assertSame('85.00', $preview->json('totals.positions.0.production_nn_invest'));
        $this->assertSame('2585.00', $preview->json('totals.nn_invest'));
        $this->assertSame('individual', $preview->json('totals.positions.0.production_lines.0.price_source'));
        $this->assertFalse((bool) $preview->json('totals.positions.0.production_lines.0.is_discountable'));
        $this->assertFalse((bool) $preview->json('totals.positions.0.production_lines.0.is_ae_eligible'));

        $this->actingAs($user)->post(route('calculations.store'), $payload)->assertRedirect();
        $calculation = Calculation::query()->latest('id')->firstOrFail()->load('positions.productionLines');
        $this->assertSame($year, (int) $calculation->positions[0]->price_year);
        $this->assertSame('individual', (string) $calculation->positions[0]->productionLines[0]->price_source);

        $reopen = $this->actingAs($user)->get(route('calculations.edit', $calculation));
        $reopen->assertOk();
        $reopen->assertInertia(fn ($page) => $page
            ->where('calculation.positions.0.price_year', $year)
            ->where('calculation.positions.0.production_lines.0.price_source', 'individual'));

        $order = app(DispoOrderWriter::class)->createFromCalculation(
            $calculation,
            $calculation->positions->pluck('id')->all(),
            $user,
        )->order->fresh(['positions', 'productionLines']);
        $this->assertSame('2500.00', (string) $order->positions->first()->nn_invest);
        $this->assertSame('85.00', (string) $order->productionLines->first()->nn_invest);
        $this->assertSame('2585.00', (string) $order->nn_invest);
        $this->assertSame('individual', (string) $order->productionLines->first()->production_price_source);
        $this->assertSame($year, (int) $order->positions->first()->price_year);
        $this->assertSame($year, (int) $order->productionLines->first()->price_year);
        $this->assertSame(0, ProductionPriceList::query()->where('inventory_id', $podcast->id)->count());
    }

    public function test_legacy_free_position_without_price_year_can_be_saved_after_explicit_year_choice(): void
    {
        $free = $this->seedFreeContext();
        $user = $free['user'];
        $year = PriceListCalendar::currentYear();

        $this->actingAs($user)->post(route('calculations.store'), $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'positions' => [$this->freePosition($free, [
                'price_year' => $year,
                'production_lines' => [$this->otherLine('d2111111-1111-4111-8111-111111111111', '1', '40.00')],
            ])],
        ]))->assertRedirect();

        $calculation = Calculation::query()->latest('id')->firstOrFail()->load('positions');
        $calculation->positions[0]->forceFill(['price_year' => null])->save();

        $reopenMissing = $this->actingAs($user)->get(route('calculations.edit', $calculation));
        $reopenMissing->assertOk();
        $reopenMissing->assertInertia(fn ($page) => $page->where('calculation.positions.0.price_year', null));

        $writer = app(CalculationWriter::class);
        $payload = $writer->payloadFromCalculation($calculation->fresh(['positions.productionLines']));
        $payload['lock_version'] = $calculation->fresh()->lock_version;
        $payload['positions'][0]['price_year'] = 0;
        try {
            $writer->update($calculation->fresh(), $payload, $user);
            $this->fail('Speichern einer historischen freien Position mit Preisjahr 0 muss scheitern.');
        } catch (ValidationException $exception) {
            $this->assertTrue(
                collect($exception->errors())->keys()->contains(
                    fn (string $key): bool => str_contains($key, 'price_year'),
                ),
            );
        }

        $payload['positions'][0]['price_year'] = $year;
        $payload['lock_version'] = $calculation->fresh()->lock_version;
        $writer->update($calculation->fresh(), $payload, $user);

        $saved = $calculation->fresh('positions');
        $this->assertSame($year, (int) $saved->positions[0]->price_year);

        $reopen = $this->actingAs($user)->get(route('calculations.edit', $saved));
        $reopen->assertOk();
        $reopen->assertInertia(fn ($page) => $page->where('calculation.positions.0.price_year', $year));
    }

    public function test_standard_offer_adopt_re_resolves_list_price_and_requires_confirmation_for_individual(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $list = $this->createActiveProductionPriceList($catalog['hamburg'], '150.00');
        $sales = $this->sales();
        $pm = User::factory()->role(Role::ProductManagement)->create();

        $this->actingAs($sales)->post(route('calculations.store'), $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'positions' => [[
                'inventory_id' => $catalog['hamburg']->id,
                'advertising_medium_id' => $catalog['medium']->id,
                'spot_method' => 'average',
                'length_seconds' => 30,
                'position_discount_percent' => '0',
                'ae_percent' => '0',
                'time_ranges' => [[
                    'start_hour' => 8,
                    'end_hour_exclusive' => 9,
                    'day_group' => 'mo_fr',
                    'spot_count' => 10,
                    'sort' => 0,
                ]],
                'production_lines' => [
                    $this->spotLine('f1111111-1111-4111-8111-111111111111', '1', 'Listenproduktion'),
                    [
                        'client_key' => 'f1111111-1111-4111-8111-111111111112',
                        'production_type' => 'other',
                        'label' => 'Individuelle Produktion',
                        'quantity' => '1',
                        'unit_price' => '40.00',
                    ],
                ],
            ]],
        ]))->assertRedirect();

        $calculation = Calculation::query()->latest('id')->firstOrFail();
        $offer = app(StandardOfferWriter::class)->createFromCalculation($calculation, $sales);
        $draft = $offer->draftVersion;
        $this->assertNotNull($draft);
        if ((bool) ($draft->proposal_review['review_required'] ?? false)) {
            $draft = app(StandardOfferWriter::class)->acknowledgeProposalReview($draft, (int) $draft->lock_version, $pm);
        }
        $published = app(StandardOfferWriter::class)->publish($draft, (int) $draft->lock_version, $pm);
        $this->assertNotEmpty($published->frozen_materialization['positions'][0]['production_lines'] ?? []);

        $list->update(['unit_price' => '180.00']);
        $adopted = app(StandardOfferWriter::class)->adopt($published->fresh(), 'Übernahme Kunde', null, null, $sales);
        $adopted->load('positions.productionLines');
        $this->assertSame('180.00', (string) $adopted->positions[0]->productionLines->firstWhere('label', 'Listenproduktion')?->unit_price);
        $individual = $adopted->positions[0]->productionLines->firstWhere('label', 'Individuelle Produktion');
        $this->assertNotNull($individual);
        $this->assertSame('40.00', (string) $individual->unit_price);
        $this->assertTrue((bool) $individual->requires_adoption_confirmation);
        $this->assertNotEmpty($adopted->production_takeover_review['notices'] ?? []);

        $payload = app(CalculationWriter::class)->payloadFromCalculation($adopted);
        $payload['lock_version'] = $adopted->lock_version;
        try {
            app(CalculationWriter::class)->update($adopted, $payload, $sales);
            $this->fail('Speichern ohne Bestätigung individuell übernommener Produktionspreise muss scheitern.');
        } catch (ValidationException $exception) {
            $this->assertTrue(
                collect($exception->errors())->keys()->contains(
                    fn (string $key): bool => str_contains($key, 'adoption_confirmed'),
                ),
            );
        }

        foreach ($payload['positions'][0]['production_lines'] as $index => $line) {
            $payload['positions'][0]['production_lines'][$index]['adoption_confirmed'] = true;
        }
        $freshAdopted = $adopted->fresh();
        $payload['lock_version'] = $freshAdopted->lock_version;
        app(CalculationWriter::class)->update($freshAdopted, $payload, $sales);
        $saved = $adopted->fresh('positions.productionLines');
        $this->assertFalse((bool) $saved->positions[0]->productionLines->firstWhere('label', 'Individuelle Produktion')?->requires_adoption_confirmation);
        $this->assertNull($saved->production_takeover_review);
    }

    public function test_standard_offer_year_change_re_resolves_list_price_and_keeps_individual_confirmation(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $current = PriceListCalendar::currentYear();
        $next = PriceListCalendar::nextYear();
        $this->createActiveProductionPriceList($catalog['hamburg'], '150.00', year: $current);
        $this->createActiveProductionPriceList($catalog['hamburg'], '210.00', year: $next);
        $nextList = $this->createActiveMediaPriceListForYear($catalog['hamburg']->id, $next);
        $sales = $this->sales();
        $pm = User::factory()->role(Role::ProductManagement)->create();

        $this->actingAs($sales)->post(route('calculations.store'), $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'positions' => [[
                'inventory_id' => $catalog['hamburg']->id,
                'advertising_medium_id' => $catalog['medium']->id,
                'spot_method' => 'average',
                'length_seconds' => 30,
                'position_discount_percent' => '0',
                'ae_percent' => '0',
                'time_ranges' => [[
                    'start_hour' => 8,
                    'end_hour_exclusive' => 9,
                    'day_group' => 'mo_fr',
                    'spot_count' => 10,
                    'sort' => 0,
                ]],
                'production_lines' => [
                    $this->spotLine('f4111111-1111-4111-8111-111111111111', '1', 'Listenproduktion'),
                    [
                        'client_key' => 'f4111111-1111-4111-8111-111111111112',
                        'production_type' => 'other',
                        'label' => 'Individuelle Produktion',
                        'quantity' => '1',
                        'unit_price' => '40.00',
                    ],
                ],
            ]],
        ]))->assertRedirect();

        $calculation = Calculation::query()->latest('id')->firstOrFail();
        $offer = app(StandardOfferWriter::class)->createFromCalculation($calculation, $sales);
        $draft = $offer->draftVersion;
        $this->assertNotNull($draft);
        if ((bool) ($draft->proposal_review['review_required'] ?? false)) {
            $draft = app(StandardOfferWriter::class)->acknowledgeProposalReview($draft, (int) $draft->lock_version, $pm);
        }
        $published = app(StandardOfferWriter::class)->publish($draft, (int) $draft->lock_version, $pm);

        $adopted = app(StandardOfferWriter::class)->adopt($published->fresh(), 'Jahreswechsel Kunde', null, null, $sales);
        $adopted->load('positions.productionLines');
        $this->assertSame('150.00', (string) $adopted->positions[0]->productionLines->firstWhere('label', 'Listenproduktion')?->unit_price);
        $this->assertTrue((bool) $adopted->positions[0]->productionLines->firstWhere('label', 'Individuelle Produktion')?->requires_adoption_confirmation);
        $this->assertNotEmpty($adopted->production_takeover_review['notices'] ?? []);

        $payload = app(CalculationWriter::class)->payloadFromCalculation($adopted);
        $payload['lock_version'] = $adopted->lock_version;
        foreach ($payload['positions'][0]['production_lines'] as $index => $line) {
            $payload['positions'][0]['production_lines'][$index]['adoption_confirmed'] = true;
        }
        app(CalculationWriter::class)->update($adopted, $payload, $sales);

        $confirmed = $adopted->fresh(['positions.productionLines', 'positions.priceList']);
        $payload = app(CalculationWriter::class)->payloadFromCalculation($confirmed);
        $payload['lock_version'] = $confirmed->lock_version;
        $payload['positions'][0]['price_year'] = $next;
        $payload['positions'][0]['expected_price_list_id'] = $nextList->id;

        $preview = $this->actingAs($sales)->postJson(route('calculations.preview'), array_merge($payload, [
            'calculation_id' => $confirmed->id,
        ]));
        $preview->assertOk();
        $this->assertSame('210.00', $preview->json('totals.positions.0.production_lines.0.unit_price'));
        $this->assertSame('list', $preview->json('totals.positions.0.production_lines.0.price_source'));
        $this->assertSame('40.00', $preview->json('totals.positions.0.production_lines.1.unit_price'));
        $this->assertSame('individual', $preview->json('totals.positions.0.production_lines.1.price_source'));

        app(CalculationWriter::class)->update($confirmed, $payload, $sales);
        $updated = $confirmed->fresh('positions.productionLines');
        $this->assertSame($next, (int) $updated->positions[0]->priceList?->year);
        $this->assertSame('210.00', (string) $updated->positions[0]->productionLines->firstWhere('label', 'Listenproduktion')?->unit_price);
        $this->assertSame('40.00', (string) $updated->positions[0]->productionLines->firstWhere('label', 'Individuelle Produktion')?->unit_price);
        $this->assertFalse((bool) $updated->positions[0]->productionLines->firstWhere('label', 'Individuelle Produktion')?->requires_adoption_confirmation);
    }

    public function test_standard_offer_can_be_adopted_twice_with_production(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $this->createActiveProductionPriceList($catalog['hamburg'], '150.00');
        $sales = $this->sales();
        $pm = User::factory()->role(Role::ProductManagement)->create();

        $this->actingAs($sales)->post(route('calculations.store'), $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'positions' => [[
                'inventory_id' => $catalog['hamburg']->id,
                'advertising_medium_id' => $catalog['medium']->id,
                'spot_method' => 'average',
                'length_seconds' => 30,
                'position_discount_percent' => '0',
                'ae_percent' => '0',
                'time_ranges' => [[
                    'start_hour' => 8,
                    'end_hour_exclusive' => 9,
                    'day_group' => 'mo_fr',
                    'spot_count' => 10,
                    'sort' => 0,
                ]],
                'production_lines' => [
                    $this->spotLine('f2111111-1111-4111-8111-111111111111', '1', 'Listenproduktion'),
                    [
                        'client_key' => 'f2111111-1111-4111-8111-111111111112',
                        'production_type' => 'other',
                        'label' => 'Individuelle Produktion',
                        'quantity' => '1',
                        'unit_price' => '40.00',
                    ],
                ],
            ]],
        ]))->assertRedirect();

        $calculation = Calculation::query()->latest('id')->firstOrFail();
        $offer = app(StandardOfferWriter::class)->createFromCalculation($calculation, $sales);
        $draft = $offer->draftVersion;
        $this->assertNotNull($draft);
        if ((bool) ($draft->proposal_review['review_required'] ?? false)) {
            $draft = app(StandardOfferWriter::class)->acknowledgeProposalReview($draft, (int) $draft->lock_version, $pm);
        }
        $published = app(StandardOfferWriter::class)->publish($draft, (int) $draft->lock_version, $pm);

        $first = app(StandardOfferWriter::class)->adopt($published->fresh(), 'Kunde A', null, null, $sales);
        $second = app(StandardOfferWriter::class)->adopt($published->fresh(), 'Kunde B', null, null, $sales);

        $first->load('positions.productionLines');
        $second->load('positions.productionLines');
        $this->assertNotSame($first->id, $second->id);
        $this->assertNotSame($first->positions[0]->client_key, $second->positions[0]->client_key);
        $this->assertCount(2, $first->positions[0]->productionLines);
        $this->assertCount(2, $second->positions[0]->productionLines);
        $this->assertSame('150.00', (string) $second->positions[0]->productionLines->firstWhere('label', 'Listenproduktion')?->unit_price);
        $this->assertSame('40.00', (string) $second->positions[0]->productionLines->firstWhere('label', 'Individuelle Produktion')?->unit_price);
        $this->assertTrue((bool) $second->positions[0]->productionLines->firstWhere('label', 'Individuelle Produktion')?->requires_adoption_confirmation);
    }

    public function test_standard_offer_http_preview_and_update_keep_production_lines(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $this->createActiveProductionPriceList($catalog['hamburg'], '150.00');
        $sales = $this->sales();
        $pm = User::factory()->role(Role::ProductManagement)->create();

        $this->actingAs($sales)->post(route('calculations.store'), $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'positions' => [[
                'inventory_id' => $catalog['hamburg']->id,
                'advertising_medium_id' => $catalog['medium']->id,
                'spot_method' => 'average',
                'length_seconds' => 30,
                'position_discount_percent' => '0',
                'ae_percent' => '0',
                'time_ranges' => [[
                    'start_hour' => 8,
                    'end_hour_exclusive' => 9,
                    'day_group' => 'mo_fr',
                    'spot_count' => 10,
                    'sort' => 0,
                ]],
                'production_lines' => [
                    $this->spotLine('f3111111-1111-4111-8111-111111111111', '1', 'Listenproduktion'),
                    [
                        'client_key' => 'f3111111-1111-4111-8111-111111111112',
                        'production_type' => 'other',
                        'label' => 'Individuelle Produktion',
                        'quantity' => '1',
                        'unit_price' => '40.00',
                    ],
                ],
            ]],
        ]))->assertRedirect();

        $calculation = Calculation::query()->latest('id')->firstOrFail();
        $offer = app(StandardOfferWriter::class)->createFromCalculation($calculation, $sales);
        $draft = $offer->draftVersion;
        $this->assertNotNull($draft);

        $payload = $this->withLiveSchemaFingerprint([
            ...($draft->draft_payload ?? []),
            'title' => $draft->title,
            'lock_version' => $draft->lock_version,
        ]);

        $preview = $this->actingAs($pm)->postJson(route('standard-offers.preview'), $payload);
        $preview->assertOk();
        $this->assertSame('150.00', $preview->json('totals.positions.0.production_lines.0.unit_price'));
        $this->assertSame('40.00', $preview->json('totals.positions.0.production_lines.1.unit_price'));
        $this->assertSame('190.00', $preview->json('totals.positions.0.production_nn_invest'));

        $manipulated = $payload;
        $manipulated['positions'][0]['production_lines'][0]['is_discountable'] = true;
        $this->actingAs($pm)->postJson(route('standard-offers.preview'), $manipulated)->assertStatus(422);

        $this->actingAs($pm)->put(route('standard-offers.update', [
            'standardOffer' => $offer,
            'version' => $draft,
        ]), $payload)->assertRedirect();

        $fresh = $draft->fresh();
        $this->assertCount(2, $fresh->draft_payload['positions'][0]['production_lines'] ?? []);
        $this->assertSame('Listenproduktion', $fresh->draft_payload['positions'][0]['production_lines'][0]['label'] ?? null);
        $this->assertSame('Individuelle Produktion', $fresh->draft_payload['positions'][0]['production_lines'][1]['label'] ?? null);
    }

    public function test_free_position_year_change_rechecks_production_binding(): void
    {
        $free = $this->seedFreeContext();
        $user = $free['user'];
        $current = PriceListCalendar::currentYear();
        $next = PriceListCalendar::nextYear();
        $this->createActiveProductionPriceList($free['inventory'], '55.00', year: $current);
        $this->createActiveProductionPriceList($free['inventory'], '70.00', year: $next);

        $this->actingAs($user)->post(route('calculations.store'), $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'positions' => [$this->freePosition($free, [
                'price_year' => $current,
                'ae_percent' => '0',
                'production_lines' => [$this->spotLine('f2111111-1111-4111-8111-111111111111', '1')],
            ])],
        ]))->assertRedirect();

        $calculation = Calculation::query()->latest('id')->firstOrFail()->load('positions.productionLines');
        $this->assertSame('55.00', (string) $calculation->positions[0]->productionLines[0]->unit_price);

        $payload = app(CalculationWriter::class)->payloadFromCalculation($calculation);
        $payload['lock_version'] = $calculation->lock_version;
        $payload['positions'][0]['price_year'] = $next;
        app(CalculationWriter::class)->update($calculation, $payload, $user);

        $updated = $calculation->fresh('positions.productionLines');
        $this->assertSame($next, (int) $updated->positions[0]->price_year);
        $this->assertSame('70.00', (string) $updated->positions[0]->productionLines[0]->unit_price);
        $this->assertSame('list', (string) $updated->positions[0]->productionLines[0]->price_source);
    }

    private function sales(): User
    {
        return User::factory()->role(Role::Sales)->create();
    }

    private function createActiveMediaPriceListForYear(int $inventoryId, int $year): PriceList
    {
        $list = PriceList::factory()->create([
            'inventory_id' => $inventoryId,
            'status' => PriceListStatus::Active,
            'year' => $year,
            'version' => $year.'-'.$inventoryId,
            'valid_from' => now()->toDateString(),
        ]);

        foreach (range(0, 23) as $hour) {
            foreach ([DayGroup::MoFr, DayGroup::Sa, DayGroup::So] as $group) {
                PriceListItem::factory()->create([
                    'price_list_id' => $list->id,
                    'hour' => $hour,
                    'day_group' => $group,
                    'second_price' => '1.0000',
                ]);
            }
        }

        return $list;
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
