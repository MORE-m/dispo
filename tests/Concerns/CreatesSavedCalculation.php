<?php

namespace Tests\Concerns;

use App\Enums\Role;
use App\Models\Calculation;
use App\Models\User;
use App\Services\Calculation\CalculationWriter;
use App\Services\DynamicField\ConfigurationSnapshotFreezeService;

trait CreatesSavedCalculation
{
    /**
     * @param  array{hamburg: mixed, rock: mixed, medium: mixed}  $catalog
     * @param  list<array{inventory_id: int, length_seconds?: int, total_spot_count?: int, hour?: int, position_discount_percent?: string}>  $spots
     * @param  array{order_discount_percent?: string, ae_enabled?: bool, first_position_discount_percent?: string, period_open?: bool, flight_start?: string, flight_end?: string}  $options
     */
    protected function createSavedCalculation(
        array $catalog,
        array $spots,
        ?User $user = null,
        array $options = [],
    ): Calculation {
        $user ??= User::factory()->role(Role::Sales)->create();
        $periodOpen = (bool) ($options['period_open'] ?? false);
        $flightStart = (string) ($options['flight_start'] ?? '2027-03-01');
        $flightEnd = (string) ($options['flight_end'] ?? '2027-03-14');

        $payload = [
            'planning_mode' => 'manual',
            'customer_name' => 'Testkunde GmbH',
            'customer_account_id' => null,
            'agency_name' => 'Testagentur',
            'agency_account_id' => null,
            // Bei Kunde+Agentur muss RE explizit sein (PO-BLP203-1 F1 / I1).
            'invoice_recipient' => $options['invoice_recipient'] ?? 'customer',
            'campaign' => 'Frühjahr 2026',
            'product_title' => 'Produkt A',
            'order_discount_percent' => (string) ($options['order_discount_percent'] ?? '0'),
            'ae_enabled' => (bool) ($options['ae_enabled'] ?? false),
            'schema_fingerprint' => app(ConfigurationSnapshotFreezeService::class)
                ->resolveLiveSchemaForCalculationV3()['schema_fingerprint'],
            'positions' => array_map(function (array $spot, int $index) use ($catalog, $options, $periodOpen, $flightStart, $flightEnd): array {
                $positionDiscount = $spot['position_discount_percent']
                    ?? ($index === 0 ? ($options['first_position_discount_percent'] ?? '0') : '0');

                return [
                    'inventory_id' => $spot['inventory_id'],
                    'advertising_medium_id' => $catalog['medium']->id,
                    'schema_fingerprint' => app(ConfigurationSnapshotFreezeService::class)
                        ->resolveLivePositionSchema((int) $catalog['medium']->id)['schema_fingerprint'],
                    'spot_method' => 'average',
                    'length_seconds' => $spot['length_seconds'] ?? 30,
                    'total_spot_count' => $spot['total_spot_count'] ?? 10,
                    'position_discount_percent' => $positionDiscount,
                    'ae_percent' => '15',
                    'plan_rows' => [[
                        'hour' => $spot['hour'] ?? 8,
                        'day_group' => 'mo_fr',
                    ]],
                    // DISPO-UX-02 / REV-01: Standard-Fixture mit konkretem Zeitraum.
                    // period_open=true nur, wenn der Test ausdrücklich einen offenen Entwurf braucht.
                    'dynamic_field_values' => $periodOpen
                        ? ['period_open' => true]
                        : [
                            'period_open' => false,
                            'position_flight_period' => [
                                'start' => $flightStart,
                                'end' => $flightEnd,
                            ],
                        ],
                ];
            }, $spots, array_keys($spots)),
        ];

        return app(CalculationWriter::class)->create($payload, $user);
    }
}
