<?php

namespace Tests\Feature\Administration;

use App\Enums\PriceListStatus;
use App\Enums\Role;
use App\Enums\SocialServiceUnit;
use App\Models\AdvertisingCategory;
use App\Models\AdvertisingMedium;
use App\Models\AuditEvent;
use App\Models\Inventory;
use App\Models\SocialPriceList;
use App\Models\SocialServiceType;
use App\Models\User;
use App\Support\Advertising\CanonicalAdvertisingCategories;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * WP-P2-03 / Teil F: Admin-Lifecycle Leistungsarten + Social-Standardpreise.
 */
class SocialAdminLifecycleTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function admin_can_open_pages_and_hub_lists_modules(): void
    {
        $admin = User::factory()->role(Role::Admin)->create();
        $this->seedSocialAdminCatalog();

        $this->actingAs($admin)
            ->get(route('administration.social-service-types.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('administration/social-service-types/index')
                ->has('types')
                ->has('media'));

        $this->actingAs($admin)
            ->get(route('administration.social-prices.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('administration/social-prices/index')
                ->has('serviceTypes'));

        $this->actingAs($admin)
            ->get(route('administration.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('modules', fn ($modules): bool => collect($modules)->contains('key', 'social-service-types')
                    && collect($modules)->contains('key', 'social-prices')));
    }

    #[Test]
    public function sales_cannot_access_social_admin(): void
    {
        $sales = User::factory()->role(Role::Sales)->create();

        $this->actingAs($sales)
            ->get(route('administration.social-service-types.index'))
            ->assertForbidden();
        $this->actingAs($sales)
            ->get(route('administration.social-prices.index'))
            ->assertForbidden();
    }

    #[Test]
    public function create_update_and_deactivate_service_type(): void
    {
        $admin = User::factory()->role(Role::Admin)->create();
        [$medium] = $this->seedSocialAdminCatalog();

        $this->actingAs($admin)
            ->post(route('administration.social-service-types.store'), [
                'code' => 'Reel_Post',
                'name' => 'Reel',
                'advertising_medium_id' => $medium->id,
                'unit' => SocialServiceUnit::Piece->value,
                'sort' => 20,
                'is_active' => true,
            ])
            ->assertRedirect(route('administration.social-service-types.index'));

        $type = SocialServiceType::query()->where('code', 'reel_post')->firstOrFail();
        $this->assertSame('Reel', $type->name);
        $this->assertTrue($type->is_active);
        $this->assertSame(1, $type->lock_version);
        $this->assertSame(1, AuditEvent::query()->where('action', 'social_service_type.created')->count());

        $this->actingAs($admin)
            ->put(route('administration.social-service-types.update', $type), [
                'name' => 'Reel v2',
                'unit' => SocialServiceUnit::Piece->value,
                'sort' => 25,
                'lock_version' => 1,
            ])
            ->assertRedirect();

        $type->refresh();
        $this->assertSame('Reel v2', $type->name);
        $this->assertSame(2, $type->lock_version);
        $this->assertSame(1, AuditEvent::query()->where('action', 'social_service_type.updated')->count());

        $this->actingAs($admin)
            ->post(route('administration.social-service-types.deactivate', $type), [
                'lock_version' => 2,
            ])
            ->assertRedirect();

        $this->assertFalse($type->fresh()->is_active);
    }

    #[Test]
    public function service_type_rejects_duplicate_code_and_non_social_medium(): void
    {
        $admin = User::factory()->role(Role::Admin)->create();
        [$medium] = $this->seedSocialAdminCatalog();
        SocialServiceType::factory()->create([
            'code' => 'dup_code',
            'advertising_medium_id' => $medium->id,
        ]);

        $otherCategory = AdvertisingCategory::factory()->create([
            'key' => 'radio_test',
            'name' => 'Radio',
            'is_active' => true,
        ]);
        $otherMedium = AdvertisingMedium::factory()->create([
            'category_id' => $otherCategory->id,
            'code' => 'radio_spot',
            'name' => 'Radio Spot',
        ]);

        $this->actingAs($admin)
            ->postJson(route('administration.social-service-types.store'), [
                'code' => 'dup_code',
                'name' => 'Dup',
                'advertising_medium_id' => $medium->id,
                'unit' => SocialServiceUnit::Piece->value,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('code');

        $this->actingAs($admin)
            ->postJson(route('administration.social-service-types.store'), [
                'code' => 'ok_code',
                'name' => 'X',
                'advertising_medium_id' => $otherMedium->id,
                'unit' => SocialServiceUnit::Piece->value,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('advertising_medium_id');
    }

    #[Test]
    public function create_update_activate_price_list_and_archive_predecessor(): void
    {
        $admin = User::factory()->role(Role::Admin)->create();
        [$medium, $inventory, $serviceType] = $this->seedSocialAdminCatalog();

        $this->actingAs($admin)
            ->post(route('administration.social-prices.store'), [
                'inventory_id' => $inventory->id,
                'social_service_type_id' => $serviceType->id,
                'year' => 2027,
                'name' => 'Social 2027',
                'unit_price' => '125,5',
            ])
            ->assertRedirect(route('administration.social-prices.index'));

        $draft = SocialPriceList::query()->where('name', 'Social 2027')->firstOrFail();
        $this->assertSame(PriceListStatus::Draft, $draft->status);
        $this->assertSame('125.50', (string) $draft->unit_price);
        $this->assertSame(1, $draft->revision_number);
        $this->assertSame((int) $medium->id, (int) $draft->advertising_medium_id);

        $this->actingAs($admin)
            ->put(route('administration.social-prices.update', $draft), [
                'name' => 'Social 2027 v2',
                'unit_price' => '130.00',
                'lock_version' => 1,
            ])
            ->assertRedirect();

        $draft->refresh();
        $this->assertSame('Social 2027 v2', $draft->name);
        $this->assertSame('130.00', (string) $draft->unit_price);
        $this->assertSame(2, $draft->lock_version);

        $this->actingAs($admin)
            ->post(route('administration.social-prices.activate', $draft), [
                'lock_version' => 2,
            ])
            ->assertRedirect();

        $draft->refresh();
        $this->assertSame(PriceListStatus::Active, $draft->status);
        $this->assertNotNull($draft->published_at);

        $second = SocialPriceList::factory()->draft()->create([
            'inventory_id' => $inventory->id,
            'advertising_medium_id' => $medium->id,
            'social_service_type_id' => $serviceType->id,
            'year' => 2027,
            'unit_price' => '200.00',
            'revision_number' => 2,
            'version' => '2',
        ]);

        $this->actingAs($admin)
            ->post(route('administration.social-prices.activate', $second), [
                'lock_version' => 1,
            ])
            ->assertRedirect();

        $this->assertSame(PriceListStatus::Archived, $draft->fresh()->status);
        $this->assertSame(PriceListStatus::Active, $second->fresh()->status);
    }

    #[Test]
    public function price_list_validation_rejects_zero_and_bad_year(): void
    {
        $admin = User::factory()->role(Role::Admin)->create();
        [, $inventory, $serviceType] = $this->seedSocialAdminCatalog();
        $base = [
            'inventory_id' => $inventory->id,
            'social_service_type_id' => $serviceType->id,
            'year' => 2027,
            'name' => 'X',
            'unit_price' => '10.00',
        ];

        $this->actingAs($admin)
            ->postJson(route('administration.social-prices.store'), array_merge($base, ['unit_price' => '0']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('unit_price');

        $this->actingAs($admin)
            ->postJson(route('administration.social-prices.store'), array_merge($base, ['year' => 1999]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('year');
    }

    /**
     * @return array{0: AdvertisingMedium, 1: Inventory, 2: SocialServiceType}
     */
    private function seedSocialAdminCatalog(): array
    {
        $category = AdvertisingCategory::query()->firstOrCreate(
            ['key' => CanonicalAdvertisingCategories::SOCIAL_ONLINE],
            [
                'name' => 'Social Media / Online',
                'is_active' => true,
                'sort' => 40,
                'lock_version' => 1,
            ],
        );
        $medium = AdvertisingMedium::factory()->create([
            'category_id' => $category->id,
            'code' => 'online_facebook_admin_'.uniqid(),
            'name' => 'Facebook Admin',
            'is_active' => true,
        ]);
        $inventory = Inventory::factory()->create([
            'code' => 'SOCINV'.uniqid(),
            'name' => 'Social Inventar',
        ]);
        $serviceType = SocialServiceType::factory()->create([
            'advertising_medium_id' => $medium->id,
            'code' => 'story_seed_'.uniqid(),
            'name' => 'Story Seed',
            'unit' => SocialServiceUnit::Piece,
            'is_active' => true,
        ]);

        return [$medium, $inventory, $serviceType];
    }
}
