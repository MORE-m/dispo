<?php

namespace Tests\Concerns;

use App\Enums\DayGroup;
use App\Enums\PriceListStatus;
use App\Models\AdvertisingMedium;
use App\Models\Inventory;
use App\Models\InventoryMediumRule;
use App\Models\Organization;
use App\Models\PriceList;
use App\Models\PriceListItem;
use App\Models\SpotLengthIndexBand;
use App\Models\SpotLengthIndexSchedule;
use App\Services\Calculation\SpotLengthIndex;
use App\Support\PriceList\PriceListCalendar;

trait CreatesSpotClassicCatalog
{
    /**
     * @return array{organization: Organization, medium: AdvertisingMedium, hamburg: Inventory, rock: Inventory}
     */
    protected function createSpotClassicCatalog(): array
    {
        $this->ensureOperationalSpotLengthIndex(PriceListCalendar::currentYear());
        $this->ensureOperationalSpotLengthIndex(PriceListCalendar::currentYear() + 1);

        $organization = Organization::factory()->create();
        $medium = AdvertisingMedium::factory()->create();

        $hamburg = Inventory::factory()->create([
            'organization_id' => $organization->id,
            'name' => 'Radio Hamburg',
            'code' => 'RH',
            'sort' => 1,
        ]);
        $rock = Inventory::factory()->create([
            'organization_id' => $organization->id,
            'name' => 'ROCK ANTENNE Hamburg',
            'code' => 'RAH',
            'sort' => 2,
        ]);

        foreach ([$hamburg, $rock] as $inventory) {
            InventoryMediumRule::factory()->create([
                'inventory_id' => $inventory->id,
                'advertising_medium_id' => $medium->id,
            ]);

            $year = PriceListCalendar::currentYear();
            $list = PriceList::factory()->create([
                'inventory_id' => $inventory->id,
                'status' => PriceListStatus::Active,
                'year' => $year,
                'version' => '2026-'.$inventory->code,
                'valid_from' => now()->toDateString(),
            ]);

            foreach (range(0, 23) as $hour) {
                foreach ([DayGroup::MoFr, DayGroup::Sa, DayGroup::So] as $group) {
                    $price = $inventory->code === 'RH' ? '1.0000' : '0.8000';
                    PriceListItem::factory()->create([
                        'price_list_id' => $list->id,
                        'hour' => $hour,
                        'day_group' => $group,
                        'second_price' => $price,
                    ]);
                }
            }
        }

        return [
            'organization' => $organization,
            'medium' => $medium,
            'hamburg' => $hamburg,
            'rock' => $rock,
        ];
    }

    protected function ensureOperationalSpotLengthIndex(int $year): void
    {
        $existing = SpotLengthIndexSchedule::query()
            ->where('price_year', $year)
            ->where('scope_key', 'standard')
            ->where('status', 'active')
            ->first();
        if ($existing !== null) {
            return;
        }

        $bands = $year === 2026
            ? SpotLengthIndex::operational2026Bands()
            : [
                // Isolierte Teststaffel, bewusst abweichend von 2026, kein operativer 2027-Wert.
                ['min_seconds' => 1, 'max_seconds' => 10, 'index_value' => '120.0000'],
                ['min_seconds' => 11, 'max_seconds' => 20, 'index_value' => '115.5000'],
                ['min_seconds' => 21, 'max_seconds' => 40, 'index_value' => '108.2500'],
                ['min_seconds' => 41, 'max_seconds' => null, 'index_value' => '90.0000'],
            ];

        $schedule = SpotLengthIndexSchedule::query()->create([
            'price_year' => $year,
            'scope' => 'standard',
            'inventory_id' => null,
            'scope_key' => 'standard',
            'version_number' => 1,
            'status' => 'active',
            'lock_version' => 1,
            'active_scope_key' => $year.':standard',
            'activated_at' => now(),
            'notes' => $year === 2026 ? 'Test: operative Staffel 2026' : 'Isolierte Teststaffel '.$year,
        ]);

        foreach ($bands as $sort => $band) {
            SpotLengthIndexBand::query()->create([
                'spot_length_index_schedule_id' => $schedule->id,
                'min_seconds' => $band['min_seconds'],
                'max_seconds' => $band['max_seconds'],
                'index_value' => $band['index_value'],
                'sort' => $sort,
            ]);
        }
    }
}
