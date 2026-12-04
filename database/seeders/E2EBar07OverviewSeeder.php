<?php

namespace Database\Seeders;

use App\Enums\CalculationKind;
use App\Enums\ConfigurationSnapshotSource;
use App\Enums\DispoOrderApprovalKind;
use App\Enums\DispoOrderStatus;
use App\Enums\FieldSetVersionStatus;
use App\Enums\Role;
use App\Enums\SpotCalculationMethod;
use App\Models\AdvertisingMedium;
use App\Models\Calculation;
use App\Models\CalculationPosition;
use App\Models\ConfigurationSnapshot;
use App\Models\DispoOrder;
use App\Models\DispoOrderPosition;
use App\Models\FieldSet;
use App\Models\FieldSetVersion;
use App\Models\Inventory;
use App\Models\Organization;
use App\Models\User;
use App\Support\Barter\GegengeschaeftContract;
use App\Support\E2E\E2EIsolatedEnvironmentGuard;
use Illuminate\Database\Seeder;

/**
 * BAR-07 Browser-Abnahme: Calc-/Dispo-Übersicht mit gemischtem Gegengeschäft.
 */
class E2EBar07OverviewSeeder extends Seeder
{
    public function run(): void
    {
        E2EIsolatedEnvironmentGuard::assertSafeForE2ESeeding();

        foreach (
            [
                ['email' => 'sales@example.com', 'name' => 'E2E Vertrieb', 'role' => Role::Sales],
                ['email' => 'admin@example.com', 'name' => 'E2E Admin', 'role' => Role::Admin],
                ['email' => 'pm@example.com', 'name' => 'E2E PM', 'role' => Role::ProductManagement],
            ] as $attrs
        ) {
            User::query()->updateOrCreate(
                ['email' => $attrs['email']],
                [
                    'name' => $attrs['name'],
                    'password' => 'password',
                    'role' => $attrs['role'],
                    'can_view_dispo_orders' => false,
                ],
            );
        }

        $sales = User::query()->where('email', 'sales@example.com')->firstOrFail();
        $organization = Organization::factory()->create(['name' => 'BAR-07 E2E']);
        $inventory = Inventory::factory()->create([
            'organization_id' => $organization->id,
            'name' => 'BAR-07 Sender',
            'code' => 'B07E',
        ]);
        $medium = AdvertisingMedium::factory()->create([
            'name' => 'BAR-07 Medium',
            'code' => 'bar07_e2e',
        ]);
        $snapshotId = $this->minimalSnapshotId();

        $this->makeCalculation($sales, $snapshotId, $inventory, $medium, 'Nur Gegengeschäft', [
            $this->money(GegengeschaeftContract::BOOKING_CODE, '100.00', '90.00', '80.00'),
        ]);
        $this->makeCalculation($sales, $snapshotId, $inventory, $medium, 'Nur regulär', [
            $this->money('Spots (L)', '200.00', '180.00', '160.00'),
        ]);
        $mixed = $this->makeCalculation($sales, $snapshotId, $inventory, $medium, 'Gemischt BAR-07', [
            $this->money(GegengeschaeftContract::BOOKING_CODE, '50.00', '40.00', '30.00'),
            $this->money('Spots (L)', '70.00', '60.00', '50.00'),
        ]);

        $this->makeDispoOrder($sales, $mixed, $snapshotId, $inventory, $medium, 'Gemischt Dispo BAR-07', [
            $this->money(GegengeschaeftContract::BOOKING_CODE, '50.00', '40.00', '30.00'),
            $this->money('Spots (L)', '70.00', '60.00', '50.00'),
        ]);
        $this->makeDispoOrder($sales, $mixed, $snapshotId, $inventory, $medium, 'Regulär Dispo BAR-07', [
            $this->money('Spots (L)', '200.00', '180.00', '160.00'),
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $positions
     */
    private function makeCalculation(
        User $user,
        int $snapshotId,
        Inventory $inventory,
        AdvertisingMedium $medium,
        string $campaign,
        array $positions,
    ): Calculation {
        $calculation = Calculation::factory()->create([
            'advisor_id' => $user->id,
            'campaign' => $campaign,
            'configuration_snapshot_id' => $snapshotId,
            'media_gross' => '0.00',
            'nn_invest' => '0.00',
        ]);

        foreach ($positions as $index => $position) {
            CalculationPosition::query()->create([
                ...$position,
                'calculation_id' => $calculation->id,
                'sort' => $index,
                'inventory_id' => $inventory->id,
                'inventory_name' => $inventory->name,
                'advertising_medium_id' => $medium->id,
                'advertising_medium_name' => $medium->name,
                'kind' => CalculationKind::SpotClassic,
                'spot_method' => SpotCalculationMethod::Average,
                'length_seconds' => 30,
                'total_spot_count' => 1,
                'needs_spot_redistribution' => false,
                'surcharge_percent' => '0',
                'position_discount_percent' => '0',
                'ae_percent' => '0',
                'is_discountable' => true,
                'is_ae_eligible' => true,
            ]);
        }

        return $calculation;
    }

    /**
     * @param  list<array<string, mixed>>  $positions
     */
    private function makeDispoOrder(
        User $user,
        Calculation $calculation,
        int $snapshotId,
        Inventory $inventory,
        AdvertisingMedium $medium,
        string $campaign,
        array $positions,
    ): void {
        $order = DispoOrder::query()->create([
            'calculation_id' => $calculation->id,
            'configuration_snapshot_id' => $snapshotId,
            'number' => 'DA-2026-B07-'.str_pad((string) fake()->unique()->numberBetween(1, 999), 3, '0', STR_PAD_LEFT),
            'number_year' => 2026,
            'number_org_seq' => fake()->unique()->numberBetween(1, 99999),
            'number_calc_seq' => fake()->unique()->numberBetween(1, 99),
            'status' => DispoOrderStatus::Draft,
            'created_by_id' => $user->id,
            'source_calculation_number' => $calculation->number,
            'customer_name' => 'BAR-07 Kunde',
            'campaign' => $campaign,
            'approval_kind' => DispoOrderApprovalKind::Regular,
            'requires_special_approval' => false,
            'media_gross' => '0.00',
            'position_discount_total' => '0.00',
            'order_discount_total' => '0.00',
            'ae_total' => '0.00',
            'nn_invest' => '0.00',
            'order_discount_percent' => '0',
            'ae_enabled' => false,
            'lock_version' => 1,
        ]);

        foreach ($positions as $index => $position) {
            DispoOrderPosition::query()->create([
                ...$position,
                'dispo_order_id' => $order->id,
                'sort' => $index,
                'inventory_id' => $inventory->id,
                'inventory_name' => $inventory->name,
                'advertising_medium_id' => $medium->id,
                'advertising_medium_name' => $medium->name,
                'kind' => CalculationKind::SpotClassic,
                'spot_method' => SpotCalculationMethod::Average,
                'length_seconds' => 30,
                'total_spot_count' => 1,
                'position_discount_percent' => '0',
                'ae_percent' => '0',
                'is_discountable' => true,
                'is_ae_eligible' => true,
                'surcharge_percent' => '0',
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function money(string $bookingCode, string $gross, string $net, string $nn): array
    {
        return [
            'booking_code' => $bookingCode,
            'media_gross' => $gross,
            'position_discount_amount' => number_format((float) $gross - (float) $net, 2, '.', ''),
            'order_discount_amount' => '0.00',
            'ae_amount' => '0.00',
            'nn_invest' => $nn,
        ];
    }

    private function minimalSnapshotId(): int
    {
        $fieldSet = FieldSet::query()->orderBy('id')->firstOrFail();
        $version = FieldSetVersion::query()
            ->where('field_set_id', $fieldSet->id)
            ->where('status', FieldSetVersionStatus::Active)
            ->orderBy('id')
            ->first()
            ?? FieldSetVersion::query()->where('field_set_id', $fieldSet->id)->orderBy('id')->firstOrFail();

        return (int) ConfigurationSnapshot::query()->create([
            'field_set_id' => $fieldSet->id,
            'field_set_version_id' => $version->id,
            'source' => ConfigurationSnapshotSource::SeedActive,
            'format_version' => ConfigurationSnapshot::FORMAT_VERSION_LEGACY,
            'created_at' => now(),
        ])->id;
    }
}
