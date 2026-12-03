<?php

namespace Tests\Feature\MasterDataTransfer;

use App\Enums\CalculationKind;
use App\Enums\CalculationMethodMode;
use App\Enums\PriceListStatus;
use App\Enums\SocialServiceUnit;
use App\Models\AdvertisingCategory;
use App\Models\AdvertisingMedium;
use App\Models\AdvertisingMediumCalculationMethod;
use App\Models\CalculationMethod;
use App\Models\Inventory;
use App\Models\Organization;
use App\Models\SocialPriceList;
use App\Models\SocialServiceType;
use App\Services\MasterDataTransfer\Export\MasterDataExporterV2;
use App\Services\MasterDataTransfer\MasterDataTransferContractV2;
use App\Services\MasterDataTransfer\Support\MasterDataPackage;
use App\Support\Calculation\EngineProfileRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * WP-P2-03: Social-Stammdaten im Exporter 2.1.0 (schreibfreier Nachweis).
 */
class MasterDataTransferSocialExportImportTest extends TestCase
{
    use RefreshDatabase;

    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = storage_path('framework/testing/mdt-social-'.uniqid('', true));
        File::ensureDirectoryExists($this->tmp);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);
        parent::tearDown();
    }

    #[Test]
    public function exporter_includes_social_service_types_and_price_lists_with_natural_keys(): void
    {
        $this->ensureSingleOrganization();

        $methodId = DB::table('calculation_methods')->insertGetId([
            'key' => 'social_media',
            'name' => 'Social Media',
            'help_text' => null,
            'is_active' => true,
            'sort' => 90,
            'lock_version' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $method = CalculationMethod::query()->findOrFail($methodId);

        $category = new AdvertisingCategory;
        $category->forceFill([
            'key' => 'social_mdt',
            'name' => 'Social MDT',
            'is_active' => true,
            'sort' => 10,
            'lock_version' => 1,
        ])->save();

        $medium = new AdvertisingMedium;
        $medium->forceFill([
            'code' => 'ig_feed_mdt',
            'name' => 'IG Feed MDT',
            'category_id' => $category->id,
            'kind' => CalculationKind::SocialMedia,
            'calculation_method_mode' => CalculationMethodMode::Override,
            'default_calculation_method_id' => $method->id,
            'default_length_seconds' => 0,
            'is_discountable' => false,
            'is_ae_eligible' => false,
            'is_active' => true,
            'sort' => 10,
            'lock_version' => 1,
        ])->save();

        $assignment = new AdvertisingMediumCalculationMethod;
        $assignment->advertising_medium_id = $medium->id;
        $assignment->calculation_method_id = $method->id;
        $assignment->engine_profile_key = EngineProfileRegistry::PROFILE_SOCIAL_MEDIA;
        $assignment->is_active = true;
        $assignment->sort = 10;
        $assignment->lock_version = 1;
        $assignment->save();

        $orgId = (int) Organization::query()->value('id');
        $inventory = new Inventory;
        $inventory->forceFill([
            'organization_id' => $orgId,
            'code' => 'SOC_MDT',
            'name' => 'Social MDT Inv',
            'type' => 'sender',
            'is_active' => true,
            'sort' => 1,
            'lock_version' => 1,
        ])->save();

        $service = new SocialServiceType;
        $service->forceFill([
            'code' => 'reel_mdt',
            'name' => 'Reel MDT',
            'description' => null,
            'advertising_medium_id' => $medium->id,
            'unit' => SocialServiceUnit::Piece,
            'sort' => 10,
            'is_active' => true,
            'lock_version' => 1,
        ])->save();

        $price = new SocialPriceList;
        $price->forceFill([
            'inventory_id' => $inventory->id,
            'advertising_medium_id' => $medium->id,
            'social_service_type_id' => $service->id,
            'year' => 2026,
            'revision_number' => 1,
            'version' => '1',
            'status' => PriceListStatus::Active,
            'unit' => SocialServiceUnit::Piece,
            'unit_price' => '120.00',
            'name' => 'Reel 2026',
            'lock_version' => 1,
            'published_at' => now(),
        ])->save();

        $this->assertSame(1, Organization::query()->count());

        $exported = app(MasterDataExporterV2::class)->export($this->tmp.'/package', 'social-mdt-sha');
        $loaded = app(MasterDataPackage::class)->load($exported['package_path']);

        $this->assertSame(MasterDataTransferContractV2::SCHEMA_VERSION, $loaded['schema_version']);

        $types = $loaded['data']['data/social_service_types.json'];
        $this->assertNotEmpty($types);
        $codes = array_column($types, 'code');
        $this->assertContains('reel_mdt', $codes);
        $reel = collect($types)->firstWhere('code', 'reel_mdt');
        $this->assertSame('ig_feed_mdt', $reel['medium_code']);

        $prices = $loaded['data']['data/social_price_lists.json'];
        $this->assertNotEmpty($prices);
        $row = collect($prices)->firstWhere('service_type_code', 'reel_mdt');
        $this->assertNotNull($row);
        $this->assertSame('SOC_MDT', $row['inventory_code']);
        $this->assertSame('ig_feed_mdt', $row['medium_code']);
        $this->assertSame('120.00', $row['unit_price']);
        $this->assertSame('draft', $row['import_status']);
        $this->assertSame('active', $row['source_status']);

        $this->assertArrayHasKey('social', $exported['source_price_status_summary']);
        $this->assertGreaterThanOrEqual(1, $exported['source_price_status_summary']['social']['active']);
    }

    private function ensureSingleOrganization(): void
    {
        if (Organization::query()->count() === 0) {
            Organization::query()->create(['name' => 'Org Social MDT']);

            return;
        }

        $keep = Organization::query()->orderBy('id')->firstOrFail();
        $keep->forceFill(['name' => 'Org Social MDT'])->save();
        // Keine Deletes: FK-Referenzen aus TestCase-Seedern können hängen.
        $this->assertSame(1, Organization::query()->count(), 'Test erwartet genau eine Organisation');
    }
}
