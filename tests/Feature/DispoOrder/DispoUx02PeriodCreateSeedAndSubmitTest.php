<?php

namespace Tests\Feature\DispoOrder;

use App\Enums\Role;
use App\Models\Calculation;
use App\Models\DispoOrder;
use App\Models\User;
use App\Services\Calculation\CalculationWriter;
use App\Services\DispoOrder\DispoOrderApprovalService;
use App\Services\DispoOrder\DispoOrderCampaignPeriodDeriver;
use App\Services\DispoOrder\DispoOrderWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesSavedCalculation;
use Tests\Concerns\CreatesSpotClassicCatalog;
use Tests\Concerns\EnsuresCustomerConfirmationException;
use Tests\TestCase;

/**
 * DISPO-UX-02: Create-Seed aus Ableitung + PERIOD-04 Submit-/Ausnahme-Pfade.
 */
class DispoUx02PeriodCreateSeedAndSubmitTest extends TestCase
{
    use CreatesSavedCalculation;
    use CreatesSpotClassicCatalog;
    use EnsuresCustomerConfirmationException;
    use RefreshDatabase;

    #[Test]
    public function period_t02_t18_create_seeds_operational_period_from_closed_flight(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $creator = User::factory()->role(Role::Sales)->create();
        $calculation = $this->createSavedCalculation(
            $catalog,
            [['inventory_id' => $catalog['hamburg']->id]],
            $creator,
        );
        $calculation = $this->withClosedFlight($calculation, '2027-03-01', '2027-03-14', $creator);

        $order = app(DispoOrderWriter::class)
            ->createFromCalculation(
                $calculation,
                $calculation->positions()->pluck('id')->all(),
                $creator,
            )
            ->order
            ->fresh();

        $this->assertSame('2027-03-01', $order->operational_campaign_starts_on?->toDateString());
        $this->assertSame('2027-03-14', $order->operational_campaign_ends_on?->toDateString());
        $this->assertSame('2027-03-01', $order->derived_campaign_period_start?->toDateString());
        $this->assertSame('2027-03-14', $order->derived_campaign_period_end?->toDateString());
    }

    #[Test]
    public function period_t05_create_seeds_min_max_across_positions(): void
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
        $payload['lock_version'] = $calculation->fresh()->lock_version;
        $calculation = $writer->update($calculation->fresh(['positions']), $payload, $creator)
            ->fresh(['positions']);

        $order = app(DispoOrderWriter::class)
            ->createFromCalculation(
                $calculation,
                $calculation->positions()->pluck('id')->all(),
                $creator,
            )
            ->order
            ->fresh();

        $this->assertSame('2027-03-01', $order->operational_campaign_starts_on?->toDateString());
        $this->assertSame('2027-03-28', $order->operational_campaign_ends_on?->toDateString());
    }

    #[Test]
    public function period_t12_submit_without_period_or_exception_is_rejected(): void
    {
        ['order' => $order, 'creator' => $creator] = $this->draftOrder();

        $this->actingAs($creator)
            ->post(route('dispo-orders.submit', $order), [
                'lock_version' => $order->lock_version,
            ])
            ->assertSessionHasErrors();
    }

    #[Test]
    public function rev01_legacy_period_open_alone_does_not_allow_submit(): void
    {
        ['order' => $order, 'creator' => $creator] = $this->draftOrder();
        $order = $this->seedCustomerConfirmationException($order, $creator);

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'agency_name' => $order->agency_name,
            'agency_account_id' => $order->agency_account_id,
            'invoice_recipient' => 'customer',
            'briefing' => null,
        ])->assertRedirect();

        $order->refresh();
        $position = $order->positions()->firstOrFail();
        $this->assertFalse((bool) $position->period_unknown_exception);

        $this->actingAs($creator)
            ->postJson(route('dispo-orders.submit', $order), [
                'lock_version' => $order->lock_version,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(["positions.{$position->id}.period"]);

        $order->refresh();
        $this->assertSame('draft', $order->status->value);
    }

    #[Test]
    public function period_t13_t14_exception_requires_reason(): void
    {
        ['order' => $order, 'creator' => $creator] = $this->draftOrder();
        $position = $order->positions()->firstOrFail();

        $this->actingAs($creator)
            ->put(route('dispo-orders.positions.period-unknown', [$order, $position]), [
                'lock_version' => $order->lock_version,
                'period_unknown_exception' => true,
                'period_unknown_reason' => '',
            ])
            ->assertSessionHasErrors('period_unknown_reason');

        $order->refresh();
        $this->actingAs($creator)
            ->put(route('dispo-orders.positions.period-unknown', [$order, $position]), [
                'lock_version' => $order->lock_version,
                'period_unknown_exception' => true,
                'period_unknown_reason' => 'Kunde liefert Flight noch nach.',
            ])
            ->assertRedirect();

        $position->refresh();
        $this->assertTrue((bool) $position->period_unknown_exception);
        $this->assertSame('Kunde liefert Flight noch nach.', $position->period_unknown_reason);

        // Ableitung bleibt offen, wenn keine konkreten Zeiträume existieren.
        $derived = app(DispoOrderCampaignPeriodDeriver::class)->deriveFromPositions(
            $order->fresh(['positions.fieldValues.snapshotFieldDefinition'])->positions,
        );
        $this->assertTrue(
            $derived->status->value === 'open' || $derived->start === null,
        );
    }

    #[Test]
    public function rev02_rev03_concretize_exception_via_operational_flight_updates_campaign(): void
    {
        ['order' => $order, 'creator' => $creator] = $this->draftOrder();
        $order = $this->seedCustomerConfirmationException($order, $creator);
        $position = $order->positions()->firstOrFail();

        $this->actingAs($creator)
            ->put(route('dispo-orders.positions.period-unknown', [$order, $position]), [
                'lock_version' => $order->lock_version,
                'period_unknown_exception' => true,
                'period_unknown_reason' => 'Flight folgt',
            ])
            ->assertRedirect();

        $order->refresh();
        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'agency_name' => $order->agency_name,
            'agency_account_id' => $order->agency_account_id,
            'invoice_recipient' => 'customer',
            'briefing' => null,
        ])->assertRedirect();

        $order->refresh();
        $approver = User::factory()->role(Role::Sales)->create();
        $disposition = User::factory()->role(Role::Disposition)->create();
        $approvals = app(DispoOrderApprovalService::class);
        $submitted = $approvals->submit($order, $creator, $order->lock_version);
        $order = $approvals->approve($submitted, $approver, $submitted->lock_version, null, true);

        $position = $order->positions()->firstOrFail();
        $this->actingAs($disposition)->putJson(
            route('dispo-orders.positions.operational-flight', [$order, $position]),
            [
                'lock_version' => $order->lock_version,
                'operational_flight_start' => '2027-03-01',
                'operational_flight_end' => '2027-03-14',
            ],
        )->assertOk();

        $order->refresh();
        $position->refresh();
        $this->assertFalse((bool) $position->period_unknown_exception);
        $this->assertSame('Flight folgt', $position->period_unknown_reason);
        $this->assertSame('2027-03-01', $position->operational_flight_start?->toDateString());
        $this->assertSame('2027-03-01', $order->operational_campaign_starts_on?->toDateString());
        $this->assertSame('2027-03-14', $order->operational_campaign_ends_on?->toDateString());
        $this->assertSame('2027-03-01', $order->derived_campaign_period_start?->toDateString());
        $this->assertSame('2027-03-14', $order->derived_campaign_period_end?->toDateString());
    }

    /**
     * @return array{order: DispoOrder, creator: User}
     */
    private function draftOrder(): array
    {
        $catalog = $this->createSpotClassicCatalog();
        $creator = User::factory()->role(Role::Sales)->create();
        $calculation = $this->createSavedCalculation(
            $catalog,
            [['inventory_id' => $catalog['hamburg']->id]],
            $creator,
            ['period_open' => true],
        );

        $this->actingAs($creator)->post(route('dispo-orders.store', $calculation), [
            'position_ids' => $calculation->positions()->pluck('id')->all(),
        ])->assertRedirect();

        return [
            'order' => DispoOrder::query()->latest('id')->firstOrFail(),
            'creator' => $creator,
        ];
    }

    private function withClosedFlight(
        Calculation $calculation,
        string $start,
        string $end,
        User $actor,
    ): Calculation {
        $writer = app(CalculationWriter::class);
        $payload = $writer->payloadFromCalculation($calculation->fresh(['positions']));
        foreach ($payload['positions'] as &$position) {
            $position['dynamic_field_values']['period_open'] = false;
            $position['dynamic_field_values']['position_flight_period'] = [
                'start' => $start,
                'end' => $end,
            ];
        }
        unset($position);
        $payload['lock_version'] = $calculation->fresh()->lock_version;

        return $writer->update($calculation->fresh(['positions']), $payload, $actor)
            ->fresh(['positions']);
    }
}
