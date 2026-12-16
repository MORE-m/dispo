<?php

namespace Database\Seeders;

use App\Enums\CalculationKind;
use App\Enums\CalculationMethodMode;
use App\Enums\EngineCapabilityStatus;
use App\Enums\PriceListStatus;
use App\Enums\Role;
use App\Enums\SocialServiceUnit;
use App\Models\AdvertisingCategory;
use App\Models\AdvertisingMedium;
use App\Models\AdvertisingMediumCalculationMethod;
use App\Models\CalculationMethod;
use App\Models\Influencer;
use App\Models\Inventory;
use App\Models\InventoryMediumRule;
use App\Models\Organization;
use App\Models\SocialBoosterPriceList;
use App\Models\SocialPriceList;
use App\Models\SocialServiceType;
use App\Models\User;
use App\Support\Advertising\AdvertisingMediumLiveBookability;
use App\Support\Advertising\CanonicalAdvertisingCategories;
use App\Support\Calculation\EngineProfileRegistry;
use App\Support\E2E\E2EIsolatedEnvironmentGuard;
use App\Support\PriceList\PriceListCalendar;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use ReflectionClassConstant;
use RuntimeException;

/**
 * WP-P2-03: Isolierter E2E-Katalog Social Media (SQLite, kein dispo_mat_core).
 *
 * Registry-CATALOG social_media×social_media = released/v1 – kein Fake.
 * Keine realen CRM-/Produktionspreise.
 */
class E2ESocialMediaWpP203Seeder extends Seeder
{
    public const string FIXTURE_PATH = 'e2e-social-media-wp-p2-03.json';

    public const string INVENTORY_CODE = 'SOC_E2E_INV';

    public const string MEDIUM_CODE = 'online_facebook_e2e';

    public const string SERVICE_CODE = 'story_e2e';

    public const string REEL_SERVICE_CODE = 'reel_e2e';

    public const string INFLUENCER_ACTIVE = 'E2E Influencer Aktiv';

    public const string INFLUENCER_INACTIVE = 'E2E Influencer Inaktiv';

    public function run(): void
    {
        E2EIsolatedEnvironmentGuard::assertSafeForE2ESeeding();

        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");
        if (str_contains($database, 'dispo_mat_core')) {
            throw new RuntimeException(
                'E2E Social Abbruch: DB_DATABASE zeigt auf dispo_mat_core ('.$database.').',
            );
        }

        $catalog = (new ReflectionClassConstant(EngineProfileRegistry::class, 'CATALOG'))->getValue();
        $catalogPair = $catalog[EngineProfileRegistry::PROFILE_SOCIAL_MEDIA]['social_media'] ?? null;
        if ($catalogPair === null
            || $catalogPair['pair_status'] !== EngineCapabilityStatus::Released
            || ($catalogPair['current_released_version'] ?? null) !== 'v1'
        ) {
            throw new RuntimeException(
                'E2E Social Abbruch: Registry-CATALOG social_media×social_media ist nicht released/v1.',
            );
        }

        foreach ([
            ['email' => 'sales@example.com', 'name' => 'E2E Vertrieb', 'role' => Role::Sales],
            ['email' => 'admin@example.com', 'name' => 'E2E Admin', 'role' => Role::Admin],
        ] as $attrs) {
            User::query()->updateOrCreate(
                ['email' => $attrs['email']],
                [
                    'name' => $attrs['name'],
                    'password' => 'password',
                    'role' => $attrs['role'],
                ],
            );
        }

        $this->call(InitialCatalogMatCoreSeeder::class);

        $method = CalculationMethod::query()->where('key', 'social_media')->first();
        if ($method === null) {
            $id = DB::table('calculation_methods')->insertGetId([
                'key' => 'social_media',
                'name' => 'Social Media',
                'help_text' => 'E2E Social Media',
                'is_active' => true,
                'sort' => 90,
                'lock_version' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $method = CalculationMethod::query()->findOrFail($id);
        }

        $category = AdvertisingCategory::query()
            ->where('key', CanonicalAdvertisingCategories::SOCIAL_ONLINE)
            ->first();
        if ($category === null) {
            $category = AdvertisingCategory::factory()->create([
                'key' => CanonicalAdvertisingCategories::SOCIAL_ONLINE,
                'name' => 'Social Media / Online',
                'is_active' => true,
                'sort' => 40,
            ]);
        }

        $medium = AdvertisingMedium::query()->where('code', self::MEDIUM_CODE)->first();
        if ($medium === null) {
            $medium = AdvertisingMedium::factory()->create([
                'code' => self::MEDIUM_CODE,
                'name' => 'Facebook E2E',
                'category_id' => $category->id,
                'kind' => CalculationKind::SocialMedia,
                'calculation_method_mode' => CalculationMethodMode::Override,
                'default_calculation_method_id' => $method->id,
                'is_discountable' => false,
                'is_ae_eligible' => false,
                'is_active' => true,
                'default_length_seconds' => 0,
            ]);
        } else {
            $medium->fill([
                'kind' => CalculationKind::SocialMedia,
                'calculation_method_mode' => CalculationMethodMode::Override,
                'default_calculation_method_id' => $method->id,
                'is_active' => true,
            ]);
            $medium->save();
        }

        $assignment = AdvertisingMediumCalculationMethod::query()
            ->where('advertising_medium_id', $medium->id)
            ->where('calculation_method_id', $method->id)
            ->first();
        if ($assignment === null) {
            $assignment = new AdvertisingMediumCalculationMethod;
            $assignment->advertising_medium_id = $medium->id;
            $assignment->calculation_method_id = $method->id;
            $assignment->engine_profile_key = EngineProfileRegistry::PROFILE_SOCIAL_MEDIA;
            $assignment->is_active = true;
            $assignment->sort = 10;
            $assignment->lock_version = 1;
            $assignment->save();
        } else {
            $assignment->engine_profile_key = EngineProfileRegistry::PROFILE_SOCIAL_MEDIA;
            $assignment->is_active = true;
            $assignment->save();
        }

        $organization = Organization::query()->orderBy('id')->first()
            ?? Organization::factory()->create(['name' => 'Social E2E Org']);

        $inventory = Inventory::query()->where('code', self::INVENTORY_CODE)->first();
        if ($inventory === null) {
            $inventory = Inventory::factory()->create([
                'code' => self::INVENTORY_CODE,
                'name' => 'Social E2E Sender',
                'is_active' => true,
                'organization_id' => $organization->id,
            ]);
        } else {
            $inventory->is_active = true;
            $inventory->organization_id = $organization->id;
            $inventory->save();
        }

        InventoryMediumRule::query()->updateOrCreate(
            [
                'inventory_id' => $inventory->id,
                'advertising_medium_id' => $medium->id,
            ],
            [
                'is_active' => true,
                'booking_code' => 'US',
                'planning_responsibility_key' => 'redaktion',
            ],
        );

        $serviceType = SocialServiceType::query()->updateOrCreate(
            ['code' => self::SERVICE_CODE],
            [
                'name' => 'Story E2E',
                'advertising_medium_id' => $medium->id,
                'unit' => SocialServiceUnit::Piece->value,
                'sort' => 10,
                'is_active' => true,
                'lock_version' => 1,
            ],
        );

        $reelType = SocialServiceType::query()->updateOrCreate(
            ['code' => self::REEL_SERVICE_CODE],
            [
                'name' => 'Reel E2E',
                'advertising_medium_id' => $medium->id,
                'unit' => SocialServiceUnit::Piece->value,
                'sort' => 20,
                'is_active' => true,
                'lock_version' => 1,
            ],
        );

        $year = PriceListCalendar::currentYear();
        $price = SocialPriceList::query()
            ->where('inventory_id', $inventory->id)
            ->where('social_service_type_id', $serviceType->id)
            ->where('year', $year)
            ->where('status', PriceListStatus::Active->value)
            ->where('influencer_scope_id', 0)
            ->first();
        if ($price === null) {
            $price = SocialPriceList::factory()->create([
                'inventory_id' => $inventory->id,
                'advertising_medium_id' => $medium->id,
                'social_service_type_id' => $serviceType->id,
                'influencer_id' => null,
                'influencer_scope_id' => 0,
                'year' => $year,
                'status' => PriceListStatus::Active,
                'unit' => SocialServiceUnit::Piece,
                'unit_price' => '250.00',
                'revision_number' => 1,
                'version' => '1',
                'name' => 'Social E2E Preis',
            ]);
        }

        $reelPrice = SocialPriceList::query()
            ->where('inventory_id', $inventory->id)
            ->where('social_service_type_id', $reelType->id)
            ->where('year', $year)
            ->where('status', PriceListStatus::Active->value)
            ->where('influencer_scope_id', 0)
            ->first();
        if ($reelPrice === null) {
            $reelPrice = SocialPriceList::factory()->create([
                'inventory_id' => $inventory->id,
                'advertising_medium_id' => $medium->id,
                'social_service_type_id' => $reelType->id,
                'influencer_id' => null,
                'influencer_scope_id' => 0,
                'year' => $year,
                'status' => PriceListStatus::Active,
                'unit' => SocialServiceUnit::Piece,
                'unit_price' => '800.00',
                'revision_number' => 1,
                'version' => '1',
                'name' => 'Social E2E Reel Preis',
            ]);
        }

        $activeInfluencer = Influencer::query()->updateOrCreate(
            ['display_name' => self::INFLUENCER_ACTIVE],
            ['is_active' => true, 'lock_version' => 1],
        );
        $activeInfluencer->inventories()->sync([(int) $inventory->id]);
        $activeInfluencer->advertisingMedia()->sync([(int) $medium->id]);

        $inactiveInfluencer = Influencer::query()->updateOrCreate(
            ['display_name' => self::INFLUENCER_INACTIVE],
            ['is_active' => false, 'lock_version' => 1],
        );
        $inactiveInfluencer->inventories()->sync([(int) $inventory->id]);
        $inactiveInfluencer->advertisingMedia()->sync([(int) $medium->id]);

        $storyBooster = SocialBoosterPriceList::query()->updateOrCreate(
            [
                'inventory_id' => $inventory->id,
                'advertising_medium_id' => $medium->id,
                'social_service_type_id' => $serviceType->id,
                'year' => $year,
                'influencer_scope_id' => 0,
            ],
            [
                'name' => 'E2E Story Booster',
                'version' => '1',
                'revision_number' => 1,
                'lock_version' => 1,
                'status' => PriceListStatus::Active->value,
                'amount' => '50.00',
                'influencer_id' => null,
                'scope_key' => SocialBoosterPriceList::scopeKeyFor(
                    (int) $inventory->id,
                    (int) $medium->id,
                    (int) $serviceType->id,
                    $year,
                    null,
                ),
            ],
        );
        $reelBooster = SocialBoosterPriceList::query()->updateOrCreate(
            [
                'inventory_id' => $inventory->id,
                'advertising_medium_id' => $medium->id,
                'social_service_type_id' => $reelType->id,
                'year' => $year,
                'influencer_scope_id' => 0,
            ],
            [
                'name' => 'E2E Reel Booster',
                'version' => '1',
                'revision_number' => 1,
                'lock_version' => 1,
                'status' => PriceListStatus::Active->value,
                'amount' => '150.00',
                'influencer_id' => null,
                'scope_key' => SocialBoosterPriceList::scopeKeyFor(
                    (int) $inventory->id,
                    (int) $medium->id,
                    (int) $reelType->id,
                    $year,
                    null,
                ),
            ],
        );

        AdvertisingMedium::query()
            ->where('id', '!=', $medium->id)
            ->update(['is_active' => false]);

        $bookability = app(AdvertisingMediumLiveBookability::class)->evaluate($medium->fresh());
        if (! $bookability->isBookableForNewPositions) {
            throw new RuntimeException(
                'E2E Social Abbruch: Medium nicht buchbar – '.$bookability->unbookableReason,
            );
        }

        $fixture = [
            'medium' => [
                'id' => $medium->id,
                'code' => $medium->code,
                'name' => $medium->name,
                'bookable' => true,
            ],
            'inventory' => [
                'id' => $inventory->id,
                'code' => $inventory->code,
                'name' => $inventory->name,
            ],
            'service_type' => [
                'id' => $serviceType->id,
                'code' => $serviceType->code,
                'name' => $serviceType->name,
            ],
            'reel_service_type' => [
                'id' => $reelType->id,
                'code' => $reelType->code,
                'name' => $reelType->name,
            ],
            'price' => [
                'id' => $price->id,
                'unit_price' => (string) $price->unit_price,
                'year' => $year,
            ],
            'reel_price' => [
                'id' => $reelPrice->id,
                'unit_price' => (string) $reelPrice->unit_price,
                'year' => $year,
            ],
            'influencer_active' => [
                'id' => $activeInfluencer->id,
                'display_name' => $activeInfluencer->display_name,
            ],
            'influencer_inactive' => [
                'id' => $inactiveInfluencer->id,
                'display_name' => $inactiveInfluencer->display_name,
            ],
            'booster_story' => [
                'id' => $storyBooster->id,
                'amount' => (string) $storyBooster->amount,
            ],
            'booster_reel' => [
                'id' => $reelBooster->id,
                'amount' => (string) $reelBooster->amount,
            ],
            'registry' => [
                'catalog_pair_status' => 'released',
                'current_released_version' => 'v1',
                'e2e_fake_released' => false,
            ],
            'booking_code' => 'US',
        ];

        File::put(
            database_path(self::FIXTURE_PATH),
            json_encode($fixture, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n",
        );
    }
}
