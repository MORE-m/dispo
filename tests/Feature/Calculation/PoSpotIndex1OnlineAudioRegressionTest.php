<?php

namespace Tests\Feature\Calculation;

use App\Enums\OaTargetingCategory;
use App\Enums\PriceListStatus;
use App\Enums\Role;
use App\Enums\SpotLengthIndexScheduleStatus;
use App\Models\AdvertisingMedium;
use App\Models\Inventory;
use App\Models\OaPlatform;
use App\Models\OaTargetingDefinition;
use App\Models\OaTkpPriceList;
use App\Models\OaTkpPriceListItem;
use App\Models\SpotLengthIndexSchedule;
use App\Models\User;
use App\Services\Calculation\CalculationWriter;
use App\Support\PriceList\PriceListCalendar;
use Database\Seeders\InitialCatalogMatCoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PoSpotIndex1OnlineAudioRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_staffel_does_not_block_online_audio(): void
    {
        $this->seed(InitialCatalogMatCoreSeeder::class);
        SpotLengthIndexSchedule::query()->update([
            'status' => SpotLengthIndexScheduleStatus::Archived,
            'active_scope_key' => null,
        ]);

        $user = User::factory()->role(Role::Sales)->create();
        $medium = AdvertisingMedium::query()->where('code', 'pre_stream')->firstOrFail();
        $inventory = Inventory::query()->where('code', 'inv_more_kombi_online_audio')->firstOrFail();
        $list = OaTkpPriceList::query()->create([
            'year' => PriceListCalendar::currentYear(),
            'name' => 'PO-SPOT-INDEX-1 OA',
            'version' => PriceListCalendar::currentYear().'.1',
            'revision_number' => 1,
            'lock_version' => 1,
            'status' => PriceListStatus::Active,
            'published_at' => now(),
        ]);
        OaTkpPriceListItem::query()->create([
            'oa_tkp_price_list_id' => $list->id,
            'advertising_medium_id' => $medium->id,
            'inventory_id' => $inventory->id,
            'list_tkp' => '12.0000',
            'minimum_tkp' => '8.0000',
        ]);
        OaTargetingDefinition::query()->create([
            'code' => 'fixture_tgt_spot_index',
            'name' => 'Fixture Targeting Spot Index',
            'category' => OaTargetingCategory::Technisch,
            'tkp_surcharge' => '2.0000',
            'revision_number' => 1,
            'is_active' => true,
        ]);
        $platform = OaPlatform::query()->create([
            'code' => 'fixture_plat_spot_index',
            'name' => 'Fixture Platform Spot Index',
            'is_active' => true,
            'sort' => 1,
            'is_adserver_relevant' => false,
        ]);

        $preview = app(CalculationWriter::class)->preview($this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'ae_enabled' => false,
            'positions' => [[
                'inventory_id' => $inventory->id,
                'advertising_medium_id' => $medium->id,
                'calculation_method_key' => 'tkp',
                'impressions' => 100_000,
                'basis_tkp' => '10.0000',
                'oa_platform_allocations' => [
                    ['oa_platform_id' => $platform->id, 'impressions' => 100_000],
                ],
                'oa_targeting_selections' => [
                    ['targeting_code' => 'fixture_tgt_spot_index'],
                ],
                'position_discount_percent' => '0',
                'ae_percent' => '0',
            ]],
        ]), $user)->toArray();

        $this->assertSame('1200.00', $preview['positions'][0]['media_gross']);
        $this->assertTrue(
            ! array_key_exists('spot_length_index_schedule_id', $preview['positions'][0])
            || $preview['positions'][0]['spot_length_index_schedule_id'] === null,
        );
    }
}
