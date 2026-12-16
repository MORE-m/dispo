<?php

namespace Tests\Concerns;

use App\Enums\CalculationKind;
use App\Enums\CalculationMethodMode;
use App\Enums\PriceListStatus;
use App\Enums\Role;
use App\Enums\SocialServiceUnit;
use App\Models\AdvertisingCategory;
use App\Models\AdvertisingMedium;
use App\Models\AdvertisingMediumCalculationMethod;
use App\Models\CalculationMethod;
use App\Models\Inventory;
use App\Models\InventoryMediumRule;
use App\Models\SocialPriceList;
use App\Models\SocialServiceType;
use App\Models\User;
use App\Support\Calculation\EngineProfileRegistry;
use App\Support\PriceList\PriceListCalendar;
use Database\Seeders\InitialCatalogMatCoreSeeder;
use Illuminate\Support\Facades\DB;

/**
 * WP-P2-03: Fixtures für Social-Media-Tests (isoliert, ohne reale Preise).
 */
trait CreatesSocialMediaCatalog
{
    /**
     * @return array{
     *     user: User,
     *     medium: AdvertisingMedium,
     *     inventory: Inventory,
     *     rule: InventoryMediumRule,
     *     serviceType: SocialServiceType,
     *     priceList: SocialPriceList
     * }
     */
    protected function seedSocialContext(): array
    {
        $this->seed(InitialCatalogMatCoreSeeder::class);

        $user = User::factory()->role(Role::Sales)->create();
        $method = $this->ensureSocialCalculationMethod();
        $medium = $this->createSocialMedium($method);
        $inventory = Inventory::factory()->create(['name' => 'Social Sender', 'code' => 'SOCSND']);
        $rule = InventoryMediumRule::factory()->create([
            'inventory_id' => $inventory->id,
            'advertising_medium_id' => $medium->id,
            'booking_code' => 'US',
        ]);
        $serviceType = SocialServiceType::factory()->create([
            'code' => 'story_post',
            'name' => 'Story',
            'advertising_medium_id' => $medium->id,
            'unit' => SocialServiceUnit::Piece,
            'is_active' => true,
        ]);
        $priceList = SocialPriceList::factory()->create([
            'inventory_id' => $inventory->id,
            'advertising_medium_id' => $medium->id,
            'social_service_type_id' => $serviceType->id,
            'year' => PriceListCalendar::currentYear(),
            'status' => PriceListStatus::Active,
            'unit' => SocialServiceUnit::Piece,
            'unit_price' => '250.00',
            'revision_number' => 1,
            'version' => '1',
            'name' => 'Social Testpreis',
        ]);

        return compact('user', 'medium', 'inventory', 'rule', 'serviceType', 'priceList');
    }

    protected function ensureSocialCalculationMethod(): CalculationMethod
    {
        $existing = CalculationMethod::query()->where('key', 'social_media')->first();
        if ($existing !== null) {
            return $existing;
        }

        $id = DB::table('calculation_methods')->insertGetId([
            'key' => 'social_media',
            'name' => 'Social Media',
            'help_text' => 'Social Media Testmethode',
            'is_active' => true,
            'sort' => 90,
            'lock_version' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return CalculationMethod::query()->findOrFail($id);
    }

    protected function createSocialMedium(CalculationMethod $method): AdvertisingMedium
    {
        $category = AdvertisingCategory::factory()->create([
            'key' => 'social_test',
            'name' => 'Social Test',
            'is_active' => true,
        ]);

        $medium = AdvertisingMedium::factory()->create([
            'code' => 'fb_feed_test',
            'name' => 'Facebook Feed Test',
            'category_id' => $category->id,
            'kind' => CalculationKind::SocialMedia,
            'calculation_method_mode' => CalculationMethodMode::Override,
            'default_calculation_method_id' => $method->id,
            'is_discountable' => false,
            'is_ae_eligible' => false,
            'is_active' => true,
            'default_length_seconds' => 0,
        ]);

        $assignment = new AdvertisingMediumCalculationMethod;
        $assignment->advertising_medium_id = $medium->id;
        $assignment->calculation_method_id = $method->id;
        $assignment->engine_profile_key = EngineProfileRegistry::PROFILE_SOCIAL_MEDIA;
        $assignment->is_active = true;
        $assignment->sort = 10;
        $assignment->lock_version = 1;
        $assignment->save();

        return $medium->fresh();
    }

    /**
     * @param  array<string, mixed>  $ctx
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    protected function socialPosition(array $ctx, array $override = []): array
    {
        $lineKey = (string) str()->uuid();
        $groupKey = (string) str()->uuid();

        return array_merge([
            'client_key' => (string) str()->uuid(),
            'inventory_id' => (int) $ctx['inventory']->id,
            'advertising_medium_id' => (int) $ctx['medium']->id,
            'calculation_method_key' => 'social_media',
            'position_discount_percent' => '0',
            'ae_percent' => '0',
            'position_discounts' => [],
            'social_groups' => [
                [
                    'client_key' => $groupKey,
                    'label' => 'Influencer Test',
                    'sort' => 10,
                ],
            ],
            'social_lines' => [
                [
                    'client_key' => $lineKey,
                    'social_group_client_key' => $groupKey,
                    'social_service_type_id' => (int) $ctx['serviceType']->id,
                    'service_type_code' => $ctx['serviceType']->code,
                    'description' => null,
                    'quantity' => '2',
                    'unit_price' => '250.00',
                    'price_source' => 'admin_list',
                    'planning_notes' => 'Hinweis A',
                    'sort' => 10,
                ],
            ],
            // Bestehende Fixture-Tests nutzen Legacy-Positionsbooster.
            'social_booster_model' => 'legacy',
            'social_booster' => [
                'amount' => '100.00',
                'starts_on' => '2027-03-01',
                'ends_on' => '2027-03-14',
                'planning_notes' => 'Booster-Plan',
            ],
            'production_lines' => [
                [
                    'client_key' => (string) str()->uuid(),
                    'production_type' => 'social_media_production',
                    'label' => 'Schnitt',
                    'quantity' => '1',
                    'unit_price' => '40.00',
                    'remark' => null,
                    'sort' => 10,
                ],
            ],
        ], $override);
    }
}
