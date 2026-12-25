<?php

namespace Tests\Feature\DispoOrder;

use App\Enums\DispoOrderStatus;
use App\Enums\Role;
use App\Models\DispoOrderPosition;
use App\Models\User;
use App\Services\Calculation\CalculationWriter;
use App\Services\DispoOrder\DispoOrderApprovalService;
use App\Services\DispoOrder\DispoOrderCampaignPeriodDeriver;
use App\Services\DispoOrder\DispoOrderCompletionReadiness;
use App\Services\DispoOrder\DispoOrderInvoiceEndService;
use App\Services\DispoOrder\DispoOrderOperationalFlightService;
use App\Services\DispoOrder\DispoOrderOperationalStatusService;
use App\Services\DispoOrder\DispoOrderWriter;
use App\Services\DynamicField\CalculationDynamicFieldWriter;
use App\Services\DynamicField\ConfigurationSnapshotFreezeService;
use App\Support\DispoOrder\OperationalFlightContract;
use App\Support\PriceList\PriceListCalendar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesProductionPriceLists;
use Tests\Concerns\CreatesSavedCalculation;
use Tests\Concerns\CreatesSpotClassicCatalog;
use Tests\Concerns\EnsuresCustomerConfirmationException;
use Tests\TestCase;

/**
 * DISPO-UX-02 FINAL-01…03: Produktionsabschluss, Persistenz und Revision.
 */
class DispoUx02FinalIntegrationTest extends TestCase
{
    use CreatesProductionPriceLists;
    use CreatesSavedCalculation;
    use CreatesSpotClassicCatalog;
    use EnsuresCustomerConfirmationException;
    use RefreshDatabase;

    #[Test]
    public function final01_radio_order_with_production_completes_without_period_snapshot_error(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $this->createActiveProductionPriceList($catalog['hamburg'], '150.00');
        $creator = User::factory()->role(Role::Sales)->create();
        $approver = User::factory()->role(Role::Sales)->create();
        $disposition = User::factory()->role(Role::Disposition)->create();

        $fpHeader = (string) app(ConfigurationSnapshotFreezeService::class)
            ->resolveLiveSchemaForCalculationV3()['schema_fingerprint'];
        $fpPos = (string) app(ConfigurationSnapshotFreezeService::class)
            ->resolveLivePositionSchema((int) $catalog['medium']->id)['schema_fingerprint'];

        $calculation = app(CalculationWriter::class)->create([
            'planning_mode' => 'manual',
            'customer_name' => 'FINAL-01 Radio GmbH',
            'invoice_recipient' => 'customer',
            'campaign' => 'FINAL-01 Produktion',
            'product_title' => 'Werbespot',
            'order_discount_percent' => '0',
            'schema_fingerprint' => $fpHeader,
            'positions' => [[
                'inventory_id' => $catalog['hamburg']->id,
                'advertising_medium_id' => $catalog['medium']->id,
                'schema_fingerprint' => $fpPos,
                'spot_method' => 'average',
                'length_seconds' => 30,
                'total_spot_count' => 10,
                'position_discount_percent' => '0',
                'ae_percent' => '0',
                'plan_rows' => [['hour' => 8, 'day_group' => 'mo_fr']],
                'time_ranges' => [[
                    'start_hour' => 8,
                    'end_hour_exclusive' => 9,
                    'day_group' => 'mo_fr',
                    'spot_count' => 10,
                ]],
                'dynamic_field_values' => [
                    'period_open' => false,
                    'position_flight_period' => [
                        'start' => '2027-03-01',
                        'end' => '2027-03-14',
                    ],
                ],
                'production_lines' => [[
                    'client_key' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
                    'production_type' => 'spot_production',
                    'quantity' => '1',
                ]],
            ]],
        ], $creator);

        $this->assertSame(1, $calculation->positions()->firstOrFail()->productionLines()->count());

        $order = app(DispoOrderWriter::class)
            ->createFromCalculation(
                $calculation,
                $calculation->positions()->pluck('id')->all(),
                $creator,
            )
            ->order
            ->fresh(['positions', 'productionLines']);

        $this->assertCount(1, $order->productionLines);
        $this->assertSame('2027-03-01', $order->derived_campaign_period_start?->toDateString());
        $this->assertSame('2027-03-14', $order->derived_campaign_period_end?->toDateString());
        $snapshotIds = collect($order->derived_campaign_period_snapshot['positions'] ?? [])
            ->pluck('dispo_order_position_id')
            ->all();
        $this->assertNotContains($order->productionLines->first()->id, $snapshotIds);

        $order = $this->seedCustomerConfirmationException($order, $creator);
        $approvals = app(DispoOrderApprovalService::class);
        $submitted = $approvals->submit($order, $creator, $order->lock_version);
        $order = $approvals->approve($submitted, $approver, $submitted->lock_version, null, true);

        $ops = app(DispoOrderOperationalStatusService::class);
        $order = $ops->transition($order, $disposition, $order->lock_version, DispoOrderStatus::InProgress);

        $media = $order->positions()->firstOrFail();
        $media->invoice_end_months = [3];
        $media->invoice_end_selection_source = 'legacy';
        $media->save();
        $order->refresh();
        $order = $ops->transition($order->fresh(), $disposition, $order->fresh()->lock_version, DispoOrderStatus::Disposed);

        $allPositions = DispoOrderPosition::query()
            ->where('dispo_order_id', $order->id)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();
        $order->setRelation('positions', $allPositions);
        $mixedEvaluation = app(DispoOrderCompletionReadiness::class)->evaluate($order);
        $mixedInvoiceCheck = collect($mixedEvaluation['checks'])->firstWhere('key', 'invoice_end_months');
        $this->assertNotNull($mixedInvoiceCheck);
        $this->assertTrue(
            $mixedInvoiceCheck['passed'],
            json_encode($mixedInvoiceCheck['violations'], JSON_UNESCAPED_UNICODE) ?: '',
        );

        $order->unsetRelation('positions');
        $evaluation = app(DispoOrderCompletionReadiness::class)->evaluate($order->fresh());
        $invoiceCheck = collect($evaluation['checks'])->firstWhere('key', 'invoice_end_months');
        $this->assertNotNull($invoiceCheck);
        $this->assertTrue($invoiceCheck['passed']);
        $this->assertTrue($evaluation['ready'], json_encode($evaluation['checks'], JSON_UNESCAPED_UNICODE) ?: '');

        $this->actingAs($disposition)->postJson(route('dispo-orders.complete', $order->fresh()), [
            'lock_version' => $order->fresh()->lock_version,
        ])->assertOk();

        $this->assertSame(DispoOrderStatus::Completed, $order->fresh()->status);
        $this->assertSame([3], $media->fresh()->invoice_end_months);
        $this->assertNull($order->productionLines()->firstOrFail()->invoice_end_months);
    }

    #[Test]
    public function final01_media_invoice_end_remains_required_when_period_is_concrete(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $creator = User::factory()->role(Role::Sales)->create();
        $calculation = $this->createSavedCalculation(
            $catalog,
            [['inventory_id' => $catalog['hamburg']->id]],
            $creator,
        );
        $order = app(DispoOrderWriter::class)
            ->createFromCalculation($calculation, $calculation->positions()->pluck('id')->all(), $creator)
            ->order
            ->fresh(['positions']);
        $order->positions()->update([
            'invoice_end_months' => null,
            'invoice_end_selection_source' => 'manual',
        ]);
        $order->refresh();

        $evaluation = app(DispoOrderCompletionReadiness::class)->evaluate($order);
        $invoiceCheck = collect($evaluation['checks'])->firstWhere('key', 'invoice_end_months');
        $this->assertFalse($invoiceCheck['passed']);
        $this->assertStringContainsString(
            'Rechnung per Ende fehlt',
            collect($invoiceCheck['violations'])->pluck('message')->implode(' '),
        );
    }

    #[Test]
    public function final03_saved_calculation_header_period_matches_stored_positions(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $creator = User::factory()->role(Role::Sales)->create();
        $calculation = $this->createSavedCalculation(
            $catalog,
            [
                ['inventory_id' => $catalog['hamburg']->id],
                ['inventory_id' => $catalog['hamburg']->id],
                ['inventory_id' => $catalog['hamburg']->id],
            ],
            $creator,
        );

        $writer = app(CalculationWriter::class);
        $payload = $writer->payloadFromCalculation($calculation->fresh(['positions']));
        $ranges = [
            ['2027-03-01', '2027-03-14'],
            ['2027-03-08', '2027-03-21'],
            ['2027-03-20', '2027-03-28'],
        ];
        foreach ($payload['positions'] as $index => &$position) {
            $position['dynamic_field_values']['period_open'] = false;
            $position['dynamic_field_values']['position_flight_period'] = [
                'start' => $ranges[$index][0],
                'end' => $ranges[$index][1],
            ];
        }
        unset($position);
        $payload['dynamic_field_values']['campaign_period'] = [
            'start' => '2026-01-01',
            'end' => '2026-01-31',
        ];
        $payload['lock_version'] = $calculation->fresh()->lock_version;
        $updated = $writer->update($calculation->fresh(['positions']), $payload, $creator);

        $values = app(CalculationDynamicFieldWriter::class)
            ->headerValuesForPayload($updated->fresh(['positions', 'fieldValues']));
        $this->assertSame('2027-03-01', $values['campaign_period']['start'] ?? null);
        $this->assertSame('2027-03-28', $values['campaign_period']['end'] ?? null);

        $header = $updated->fieldValues()
            ->whereHas('snapshotFieldDefinition', fn ($q) => $q->where('key', 'campaign_period'))
            ->first();
        $this->assertNotNull($header);
        $header->value_period_start = '2026-01-01';
        $header->value_period_end = '2026-01-31';
        $header->save();

        $reread = app(CalculationDynamicFieldWriter::class)
            ->headerValuesForPayload($updated->fresh(['positions', 'fieldValues']));
        $this->assertSame('2027-03-01', $reread['campaign_period']['start'] ?? null);
        $this->assertSame('2027-03-28', $reread['campaign_period']['end'] ?? null);
    }

    #[Test]
    public function final03_open_positions_clear_stale_operational_header_on_revision(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $creator = User::factory()->role(Role::Sales)->create();
        $calculation = $this->createSavedCalculation(
            $catalog,
            [['inventory_id' => $catalog['hamburg']->id]],
            $creator,
            ['period_open' => true],
        );
        $order = app(DispoOrderWriter::class)
            ->createFromCalculation($calculation, $calculation->positions()->pluck('id')->all(), $creator)
            ->order
            ->fresh();

        $this->assertNull($order->operational_campaign_starts_on);
        $order->operational_campaign_starts_on = '2026-08-01';
        $order->operational_campaign_ends_on = '2026-08-31';
        $order->status = DispoOrderStatus::ApprovalRejected;
        $order->save();

        $revision = app(DispoOrderWriter::class)->createRevision(
            $order->fresh(),
            $calculation->fresh(['positions']),
            $calculation->positions()->pluck('id')->all(),
            $creator,
        )->order->fresh();

        $this->assertNull($revision->operational_campaign_starts_on);
        $this->assertNull($revision->operational_campaign_ends_on);
        $this->assertSame('2026-08-01', $order->fresh()->operational_campaign_starts_on?->toDateString());
    }

    #[Test]
    public function final03_revision_keeps_operational_flight_and_exception_history(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $creator = User::factory()->role(Role::Sales)->create();
        $disposition = User::factory()->role(Role::Disposition)->create();
        $calculation = $this->createSavedCalculation(
            $catalog,
            [['inventory_id' => $catalog['hamburg']->id]],
            $creator,
            ['period_open' => true],
        );
        $order = app(DispoOrderWriter::class)
            ->createFromCalculation($calculation, $calculation->positions()->pluck('id')->all(), $creator)
            ->order
            ->fresh();
        $order = $this->seedCustomerConfirmationException($order, $creator);
        $position = $order->positions()->firstOrFail();

        $this->actingAs($creator)
            ->put(route('dispo-orders.positions.period-unknown', [$order, $position]), [
                'lock_version' => $order->lock_version,
                'period_unknown_exception' => true,
                'period_unknown_reason' => 'Flight folgt vom Kunden',
            ])
            ->assertRedirect();

        $order->refresh();
        $approver = User::factory()->role(Role::Sales)->create();
        $approvals = app(DispoOrderApprovalService::class);
        $submitted = $approvals->submit($order, $creator, $order->lock_version);
        $order = $approvals->approve($submitted, $approver, $submitted->lock_version, null, true);
        $order = app(DispoOrderOperationalStatusService::class)->transition(
            $order,
            $disposition,
            $order->lock_version,
            DispoOrderStatus::InProgress,
        );

        $position = $order->positions()->firstOrFail();
        app(DispoOrderOperationalFlightService::class)->update(
            $order,
            $position,
            $disposition,
            $order->lock_version,
            '2027-04-01',
            '2027-04-10',
        );

        $order->refresh();
        $calcBefore = $calculation->fresh(['positions', 'fieldValues']);
        $order->status = DispoOrderStatus::ApprovalRejected;
        $order->save();

        $revision = app(DispoOrderWriter::class)->createRevision(
            $order->fresh(['positions']),
            $calculation->fresh(['positions']),
            $calculation->positions()->pluck('id')->all(),
            $creator,
        )->order->fresh(['positions']);

        $revisionPosition = $revision->positions()->firstOrFail();
        $this->assertSame('2027-04-01', $revisionPosition->operational_flight_start?->toDateString());
        $this->assertSame('2027-04-10', $revisionPosition->operational_flight_end?->toDateString());
        $this->assertSame('Flight folgt vom Kunden', $revisionPosition->period_unknown_reason);
        $this->assertSame('2027-04-01', $revision->operational_campaign_starts_on?->toDateString());
        $this->assertSame('2027-04-10', $revision->operational_campaign_ends_on?->toDateString());

        $calcAfter = $calculation->fresh(['positions', 'fieldValues']);
        $this->assertSame($calcBefore->lock_version, $calcAfter->lock_version);
        $this->assertSame(
            $calcBefore->positions->first()->period_unknown_reason,
            $calcAfter->positions->first()->period_unknown_reason,
        );
    }

    #[Test]
    public function final03_planner_period_rejects_contradictory_manual_flight(): void
    {
        $year = PriceListCalendar::currentYear();
        $catalog = $this->createSpotClassicCatalog();
        $creator = User::factory()->role(Role::Sales)->create();
        $disposition = User::factory()->role(Role::Disposition)->create();
        $fpHeader = (string) app(ConfigurationSnapshotFreezeService::class)
            ->resolveLiveSchemaForCalculationV3()['schema_fingerprint'];
        $fpPos = (string) app(ConfigurationSnapshotFreezeService::class)
            ->resolveLivePositionSchema((int) $catalog['medium']->id)['schema_fingerprint'];

        $calculation = app(CalculationWriter::class)->create([
            'planning_mode' => 'manual',
            'customer_name' => 'FINAL-03 Planer GmbH',
            'invoice_recipient' => 'customer',
            'order_discount_percent' => '0',
            'schema_fingerprint' => $fpHeader,
            'positions' => [[
                'inventory_id' => $catalog['hamburg']->id,
                'advertising_medium_id' => $catalog['medium']->id,
                'schema_fingerprint' => $fpPos,
                'spot_method' => 'calendar',
                'calculation_method_key' => 'calendar',
                'length_seconds' => 30,
                'position_discount_percent' => '0',
                'ae_percent' => '0',
                'planner_entries' => [
                    ['date' => sprintf('%04d-09-14', $year), 'hour' => 8, 'spot_count' => 1],
                    ['date' => sprintf('%04d-09-18', $year), 'hour' => 10, 'spot_count' => 2],
                ],
            ]],
        ], $creator);

        $order = app(DispoOrderWriter::class)
            ->createFromCalculation($calculation, $calculation->positions()->pluck('id')->all(), $creator)
            ->order
            ->fresh();
        $order = $this->seedCustomerConfirmationException($order, $creator);
        $approver = User::factory()->role(Role::Sales)->create();
        $approvals = app(DispoOrderApprovalService::class);
        $submitted = $approvals->submit($order, $creator, $order->lock_version);
        $order = $approvals->approve($submitted, $approver, $submitted->lock_version, null, true);
        $position = $order->positions()->firstOrFail();

        $this->actingAs($disposition)->putJson(
            route('dispo-orders.positions.operational-flight', [$order, $position]),
            [
                'lock_version' => $order->lock_version,
                'operational_flight_start' => '2027-01-01',
                'operational_flight_end' => '2027-01-31',
            ],
        )->assertUnprocessable();

        $this->assertNull($position->fresh()->operational_flight_start);
        $this->assertTrue(
            app(DispoOrderCampaignPeriodDeriver::class)->positionHasBindingPlannerPeriod($position->fresh()),
        );
        $this->assertFalse(OperationalFlightContract::positionHasValidFlight($position->fresh()));
    }

    #[Test]
    public function rev_final_01_revision_keeps_media_state_when_production_shares_calc_position(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $this->createActiveProductionPriceList($catalog['hamburg'], '150.00');
        $creator = User::factory()->role(Role::Sales)->create();
        $approver = User::factory()->role(Role::Sales)->create();
        $disposition = User::factory()->role(Role::Disposition)->create();

        $fpHeader = (string) app(ConfigurationSnapshotFreezeService::class)
            ->resolveLiveSchemaForCalculationV3()['schema_fingerprint'];
        $fpPos = (string) app(ConfigurationSnapshotFreezeService::class)
            ->resolveLivePositionSchema((int) $catalog['medium']->id)['schema_fingerprint'];

        $calculation = app(CalculationWriter::class)->create([
            'planning_mode' => 'manual',
            'customer_name' => 'REV-FINAL-01 Radio GmbH',
            'invoice_recipient' => 'customer',
            'campaign' => 'REV-FINAL-01 Revision',
            'product_title' => 'Werbespot',
            'order_discount_percent' => '0',
            'schema_fingerprint' => $fpHeader,
            'positions' => [[
                'inventory_id' => $catalog['hamburg']->id,
                'advertising_medium_id' => $catalog['medium']->id,
                'schema_fingerprint' => $fpPos,
                'spot_method' => 'average',
                'length_seconds' => 30,
                'total_spot_count' => 10,
                'position_discount_percent' => '0',
                'ae_percent' => '0',
                'plan_rows' => [['hour' => 8, 'day_group' => 'mo_fr']],
                'time_ranges' => [[
                    'start_hour' => 8,
                    'end_hour_exclusive' => 9,
                    'day_group' => 'mo_fr',
                    'spot_count' => 10,
                ]],
                'dynamic_field_values' => [
                    'period_open' => false,
                    'position_flight_period' => [
                        'start' => '2027-03-01',
                        'end' => '2027-03-14',
                    ],
                ],
                'production_lines' => [
                    [
                        'client_key' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
                        'production_type' => 'spot_production',
                        'quantity' => '1',
                    ],
                    [
                        'client_key' => 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb',
                        'production_type' => 'spot_production',
                        'quantity' => '2',
                    ],
                ],
            ]],
        ], $creator);

        $order = app(DispoOrderWriter::class)
            ->createFromCalculation(
                $calculation,
                $calculation->positions()->pluck('id')->all(),
                $creator,
            )
            ->order
            ->fresh(['positions', 'productionLines']);

        $this->assertCount(1, $order->positions);
        $this->assertCount(2, $order->productionLines);
        $this->assertSame(
            $order->positions->first()->calculation_position_id,
            $order->productionLines->first()->calculation_position_id,
        );

        $order = $this->seedCustomerConfirmationException($order, $creator);
        $approvals = app(DispoOrderApprovalService::class);
        $submitted = $approvals->submit($order, $creator, $order->lock_version);
        $order = $approvals->approve($submitted, $approver, $submitted->lock_version, null, true);
        $order = app(DispoOrderOperationalStatusService::class)->transition(
            $order,
            $disposition,
            $order->lock_version,
            DispoOrderStatus::InProgress,
        );

        $media = $order->positions()->firstOrFail();
        $order = app(DispoOrderOperationalFlightService::class)->update(
            $order,
            $media,
            $disposition,
            $order->lock_version,
            '2027-04-05',
            '2027-04-20',
        );
        $media->refresh();
        $this->assertSame(['2027-04'], $media->invoice_end_months);
        $this->assertSame('auto', $media->invoice_end_selection_source);

        $order = app(DispoOrderInvoiceEndService::class)->update(
            $order->fresh(),
            $media->fresh(),
            $disposition,
            $order->fresh()->lock_version,
            ['2027-06'],
        );
        $media = $order->positions()->firstOrFail();
        $media->period_unknown_exception = true;
        $media->period_unknown_reason = 'Flight folgt vom Kunden';
        $media->save();

        $productionBefore = $order->fresh(['productionLines'])->productionLines
            ->map(fn (DispoOrderPosition $line): array => [
                'id' => $line->id,
                'calculation_position_id' => $line->calculation_position_id,
                'invoice_end_months' => $line->invoice_end_months,
                'operational_flight_start' => $line->operational_flight_start?->toDateString(),
            ])
            ->all();

        $order->refresh();
        $order->status = DispoOrderStatus::ApprovalRejected;
        $order->save();

        $revision = app(DispoOrderWriter::class)->createRevision(
            $order->fresh(),
            $calculation->fresh(['positions']),
            $calculation->positions()->pluck('id')->all(),
            $creator,
        )->order->fresh(['positions', 'productionLines']);

        $revisionMedia = $revision->positions()->firstOrFail();
        $this->assertCount(1, $revision->positions);
        $this->assertCount(2, $revision->productionLines);
        $this->assertSame('2027-04-05', $revisionMedia->operational_flight_start?->toDateString());
        $this->assertSame('2027-04-20', $revisionMedia->operational_flight_end?->toDateString());
        $this->assertTrue((bool) $revisionMedia->period_unknown_exception);
        $this->assertSame('Flight folgt vom Kunden', $revisionMedia->period_unknown_reason);
        $this->assertSame(['2027-06'], $revisionMedia->invoice_end_months);
        $this->assertSame('manual', $revisionMedia->invoice_end_selection_source);
        $this->assertSame(['2027-04'], $revisionMedia->invoice_end_months_suggested);
        $this->assertSame('2027-04-05', $revision->operational_campaign_starts_on?->toDateString());
        $this->assertSame('2027-04-20', $revision->operational_campaign_ends_on?->toDateString());

        foreach ($revision->productionLines as $productionLine) {
            $this->assertSame($revisionMedia->calculation_position_id, $productionLine->calculation_position_id);
            $this->assertNull($productionLine->invoice_end_months);
            $this->assertNull($productionLine->operational_flight_start);
            $this->assertFalse((bool) $productionLine->period_unknown_exception);
        }

        $this->assertSame(['2027-06'], $order->fresh()->positions()->firstOrFail()->invoice_end_months);
        $this->assertSame($productionBefore, $order->fresh(['productionLines'])->productionLines
            ->map(fn (DispoOrderPosition $line): array => [
                'id' => $line->id,
                'calculation_position_id' => $line->calculation_position_id,
                'invoice_end_months' => $line->invoice_end_months,
                'operational_flight_start' => $line->operational_flight_start?->toDateString(),
            ])
            ->all());
    }

    #[Test]
    public function rev_final_01_revision_recalculates_auto_invoice_months_from_copied_flight(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $this->createActiveProductionPriceList($catalog['hamburg'], '150.00');
        $creator = User::factory()->role(Role::Sales)->create();
        $approver = User::factory()->role(Role::Sales)->create();
        $disposition = User::factory()->role(Role::Disposition)->create();

        $fpHeader = (string) app(ConfigurationSnapshotFreezeService::class)
            ->resolveLiveSchemaForCalculationV3()['schema_fingerprint'];
        $fpPos = (string) app(ConfigurationSnapshotFreezeService::class)
            ->resolveLivePositionSchema((int) $catalog['medium']->id)['schema_fingerprint'];

        $calculation = app(CalculationWriter::class)->create([
            'planning_mode' => 'manual',
            'customer_name' => 'REV-FINAL-01 Auto GmbH',
            'invoice_recipient' => 'customer',
            'order_discount_percent' => '0',
            'schema_fingerprint' => $fpHeader,
            'positions' => [[
                'inventory_id' => $catalog['hamburg']->id,
                'advertising_medium_id' => $catalog['medium']->id,
                'schema_fingerprint' => $fpPos,
                'spot_method' => 'average',
                'length_seconds' => 30,
                'total_spot_count' => 10,
                'position_discount_percent' => '0',
                'ae_percent' => '0',
                'plan_rows' => [['hour' => 8, 'day_group' => 'mo_fr']],
                'time_ranges' => [[
                    'start_hour' => 8,
                    'end_hour_exclusive' => 9,
                    'day_group' => 'mo_fr',
                    'spot_count' => 10,
                ]],
                'dynamic_field_values' => [
                    'period_open' => false,
                    'position_flight_period' => [
                        'start' => '2027-03-01',
                        'end' => '2027-03-31',
                    ],
                ],
                'production_lines' => [[
                    'client_key' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
                    'production_type' => 'spot_production',
                    'quantity' => '1',
                ]],
            ]],
        ], $creator);

        $order = app(DispoOrderWriter::class)
            ->createFromCalculation(
                $calculation,
                $calculation->positions()->pluck('id')->all(),
                $creator,
            )
            ->order
            ->fresh();
        $order = $this->seedCustomerConfirmationException($order, $creator);
        $approvals = app(DispoOrderApprovalService::class);
        $submitted = $approvals->submit($order, $creator, $order->lock_version);
        $order = $approvals->approve($submitted, $approver, $submitted->lock_version, null, true);
        $order = app(DispoOrderOperationalStatusService::class)->transition(
            $order,
            $disposition,
            $order->lock_version,
            DispoOrderStatus::InProgress,
        );

        $media = $order->positions()->firstOrFail();
        $this->assertSame(['2027-03'], $media->invoice_end_months);
        $order = app(DispoOrderOperationalFlightService::class)->update(
            $order,
            $media,
            $disposition,
            $order->lock_version,
            '2027-05-10',
            '2027-06-02',
        );
        $this->assertSame(['2027-05', '2027-06'], $media->fresh()->invoice_end_months);
        $this->assertSame('auto', $media->fresh()->invoice_end_selection_source);

        $order->refresh();
        $order->status = DispoOrderStatus::ApprovalRejected;
        $order->save();

        $revision = app(DispoOrderWriter::class)->createRevision(
            $order->fresh(),
            $calculation->fresh(['positions']),
            $calculation->positions()->pluck('id')->all(),
            $creator,
        )->order->fresh(['positions']);

        $revisionMedia = $revision->positions()->firstOrFail();
        $this->assertSame('2027-05-10', $revisionMedia->operational_flight_start?->toDateString());
        $this->assertSame('2027-06-02', $revisionMedia->operational_flight_end?->toDateString());
        $this->assertSame(['2027-05', '2027-06'], $revisionMedia->invoice_end_months);
        $this->assertSame(['2027-05', '2027-06'], $revisionMedia->invoice_end_months_suggested);
        $this->assertSame('auto', $revisionMedia->invoice_end_selection_source);
        $this->assertNull($revision->productionLines()->firstOrFail()->invoice_end_months);
    }
}
