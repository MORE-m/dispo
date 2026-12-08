<?php

namespace Tests\Feature\Administration;

use App\Enums\PriceListStatus;
use App\Enums\Role;
use App\Enums\SocialAddonKey;
use App\Enums\SocialServiceUnit;
use App\Models\AdvertisingCategory;
use App\Models\AdvertisingMedium;
use App\Models\AuditEvent;
use App\Models\Inventory;
use App\Models\InventoryMediumRule;
use App\Models\SocialAddonPolicy;
use App\Models\SocialBoosterPriceList;
use App\Models\SocialServiceType;
use App\Models\User;
use App\Support\Advertising\CanonicalAdvertisingCategories;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * SOCIAL-CONFIG-01/02: Admin-Seiten für Zusatzbereiche und Booster-Standardbeträge.
 */
class SocialConfigAdminTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function admin_can_open_pages_hub_lists_modules_and_sales_is_forbidden(): void
    {
        $admin = User::factory()->role(Role::Admin)->create();
        $this->seedCatalog();

        $this->actingAs($admin)
            ->get(route('administration.social-addon-policies.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('administration/social-addon-policies/index')
                ->has('policies')
                ->has('media', 1)
                ->has('addons', 6)
                ->has('states', 3));

        $this->actingAs($admin)
            ->get(route('administration.social-booster-prices.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('administration/social-booster-prices/index')
                ->has('lists')
                ->has('serviceTypes', 1));

        $this->actingAs($admin)
            ->get(route('administration.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('modules', fn ($modules): bool => collect($modules)->contains('key', 'social-addon-policies')
                    && collect($modules)->contains('key', 'social-booster-prices')));

        $sales = User::factory()->role(Role::Sales)->create();
        foreach (['administration.social-addon-policies.index', 'administration.social-booster-prices.index'] as $name) {
            $this->actingAs($sales)->get(route($name))->assertForbidden();
        }
        $this->actingAs($sales)
            ->post(route('administration.social-addon-policies.save'), [])
            ->assertForbidden();
    }

    #[Test]
    public function admin_saves_updates_and_inherits_addon_policy_on_all_three_levels(): void
    {
        $admin = User::factory()->role(Role::Admin)->create();
        [$medium, $inventory, $type] = $this->seedCatalog();

        $base = ['advertising_medium_id' => $medium->id, 'addon_key' => 'booster', 'state' => 'hidden'];

        // Ebene 1: Medium-Default
        $this->actingAs($admin)->post(route('administration.social-addon-policies.save'), $base)
            ->assertRedirect(route('administration.social-addon-policies.index'));
        $medium1 = SocialAddonPolicy::query()->firstOrFail();
        $this->assertSame('hidden', $medium1->state->value);
        $this->assertNull($medium1->inventory_id);
        $this->assertNull($medium1->social_service_type_id);

        // Update derselben Ebene (kein Duplikat)
        $this->actingAs($admin)->post(route('administration.social-addon-policies.save'), array_merge($base, ['state' => 'required']))
            ->assertRedirect();
        $this->assertSame(1, SocialAddonPolicy::query()->count());
        $this->assertSame('required', $medium1->fresh()->state->value);
        $this->assertSame(2, $medium1->fresh()->lock_version);

        // Ebene 2: Inventar, Ebene 3: Leistungsart
        $this->actingAs($admin)->post(route('administration.social-addon-policies.save'), array_merge($base, ['inventory_id' => $inventory->id, 'state' => 'optional']))->assertRedirect();
        $this->actingAs($admin)->post(route('administration.social-addon-policies.save'), array_merge($base, ['social_service_type_id' => $type->id, 'state' => 'hidden']))->assertRedirect();
        $this->assertSame(3, SocialAddonPolicy::query()->count());

        // Erben entfernt den Satz
        $this->actingAs($admin)->post(route('administration.social-addon-policies.save'), array_merge($base, ['social_service_type_id' => $type->id, 'state' => 'inherit']))->assertRedirect();
        $this->assertSame(2, SocialAddonPolicy::query()->count());

        $this->assertSame(1, AuditEvent::query()->where('action', 'social_addon_policy.updated')->count());
        $this->assertSame(3, AuditEvent::query()->where('action', 'social_addon_policy.created')->count());
        $this->assertSame(1, AuditEvent::query()->where('action', 'social_addon_policy.removed')->count());
    }

    #[Test]
    public function addon_policy_validation_rejects_unknown_inputs_and_foreign_scopes(): void
    {
        $admin = User::factory()->role(Role::Admin)->create();
        [$medium, , $type] = $this->seedCatalog();
        $otherInventory = Inventory::factory()->create(); // ohne Kombination mit dem Medium

        $otherCategory = AdvertisingCategory::factory()->create(['key' => 'radio_x', 'name' => 'Radio', 'is_active' => true]);
        $radio = AdvertisingMedium::factory()->create(['category_id' => $otherCategory->id]);
        $otherMedium = $this->makeSocialMedium('zweites');
        $foreignType = SocialServiceType::factory()->create(['advertising_medium_id' => $otherMedium->id]);

        $ok = ['advertising_medium_id' => $medium->id, 'addon_key' => 'booster', 'state' => 'hidden'];
        $cases = [
            'state' => array_merge($ok, ['state' => 'maybe']),
            'addon_key' => array_merge($ok, ['addon_key' => 'spot_production']),
            'advertising_medium_id' => array_merge($ok, ['advertising_medium_id' => $radio->id]),
            'inventory_id' => array_merge($ok, ['inventory_id' => $otherInventory->id]),
            'social_service_type_id' => array_merge($ok, ['social_service_type_id' => $foreignType->id]),
        ];
        foreach ($cases as $field => $payload) {
            $this->actingAs($admin)
                ->postJson(route('administration.social-addon-policies.save'), $payload)
                ->assertStatus(422)
                ->assertJsonValidationErrors($field);
        }
        $this->assertSame(0, SocialAddonPolicy::query()->count());
        $this->assertContains('influencer_groups', SocialAddonKey::values());
        $this->assertNotNull($type);
    }

    #[Test]
    public function booster_price_lifecycle_creates_drafts_activates_and_archives_predecessor(): void
    {
        $admin = User::factory()->role(Role::Admin)->create();
        [$medium, $inventory, $type] = $this->seedCatalog();

        $this->actingAs($admin)
            ->post(route('administration.social-booster-prices.store'), [
                'advertising_medium_id' => $medium->id,
                'inventory_id' => $inventory->id,
                'social_service_type_id' => '',
                'year' => 2027,
                'name' => 'Booster 2027',
                'amount' => '150,5',
            ])
            ->assertRedirect(route('administration.social-booster-prices.index'));

        $draft = SocialBoosterPriceList::query()->firstOrFail();
        $this->assertSame(PriceListStatus::Draft, $draft->status);
        $this->assertSame('150.50', (string) $draft->amount);
        $this->assertNull($draft->social_service_type_id);
        $this->assertSame(1, $draft->revision_number);

        $this->actingAs($admin)
            ->put(route('administration.social-booster-prices.update', $draft), [
                'name' => 'Booster 2027 v2',
                'amount' => '160.00',
                'lock_version' => 1,
            ])
            ->assertRedirect();
        $draft->refresh();
        $this->assertSame('160.00', (string) $draft->amount);
        $this->assertSame(2, $draft->lock_version);

        // Veraltete Lock-Version wird abgewiesen.
        $this->actingAs($admin)
            ->putJson(route('administration.social-booster-prices.update', $draft), [
                'name' => 'x', 'amount' => '1.00', 'lock_version' => 1,
            ])
            ->assertStatus(422)->assertJsonValidationErrors('lock_version');

        $this->actingAs($admin)
            ->post(route('administration.social-booster-prices.activate', $draft), ['lock_version' => 2])
            ->assertRedirect();
        $this->assertSame(PriceListStatus::Active, $draft->fresh()->status);

        // Aktive Liste ist nicht mehr editierbar
        $this->actingAs($admin)
            ->putJson(route('administration.social-booster-prices.update', $draft), [
                'name' => 'x', 'amount' => '1.00', 'lock_version' => 3,
            ])
            ->assertStatus(422)->assertJsonValidationErrors('status');

        // Zweite Revision im selben Scope archiviert die erste beim Aktivieren.
        $this->actingAs($admin)
            ->post(route('administration.social-booster-prices.store'), [
                'advertising_medium_id' => $medium->id,
                'inventory_id' => $inventory->id,
                'year' => 2027,
                'name' => 'Booster 2027 rev2',
                'amount' => '200.00',
            ])->assertRedirect();
        $second = SocialBoosterPriceList::query()->where('revision_number', 2)->firstOrFail();
        $this->actingAs($admin)
            ->post(route('administration.social-booster-prices.activate', $second), ['lock_version' => 1])
            ->assertRedirect();
        $this->assertSame(PriceListStatus::Archived, $draft->fresh()->status);
        $this->assertSame(PriceListStatus::Active, $second->fresh()->status);

        // Leistungsart-spezifischer Scope ist unabhängig (eigene Revision 1, keine Archivierung).
        $this->actingAs($admin)
            ->post(route('administration.social-booster-prices.store'), [
                'advertising_medium_id' => $medium->id,
                'inventory_id' => $inventory->id,
                'social_service_type_id' => $type->id,
                'year' => 2027,
                'name' => 'Booster Story',
                'amount' => '99.00',
            ])->assertRedirect();
        $typed = SocialBoosterPriceList::query()->where('social_service_type_id', $type->id)->firstOrFail();
        $this->assertSame(1, $typed->revision_number);
        $this->actingAs($admin)
            ->post(route('administration.social-booster-prices.activate', $typed), ['lock_version' => 1])
            ->assertRedirect();
        $this->assertSame(PriceListStatus::Active, $second->fresh()->status);

        $this->assertSame(3, AuditEvent::query()->where('action', 'social_booster_price_list.created')->count());
        $this->assertSame(3, AuditEvent::query()->where('action', 'social_booster_price_list.activated')->count());
    }

    #[Test]
    public function booster_price_validation_rejects_zero_negative_bad_year_and_missing_combination(): void
    {
        $admin = User::factory()->role(Role::Admin)->create();
        [$medium, $inventory] = $this->seedCatalog();
        $other = Inventory::factory()->create();
        $base = [
            'advertising_medium_id' => $medium->id,
            'inventory_id' => $inventory->id,
            'year' => 2027,
            'name' => 'X',
            'amount' => '10.00',
        ];

        foreach ([
            'amount' => array_merge($base, ['amount' => '0']),
            'year' => array_merge($base, ['year' => 1999]),
            'inventory_id' => array_merge($base, ['inventory_id' => $other->id]),
            'name' => array_merge($base, ['name' => ' ']),
        ] as $field => $payload) {
            $this->actingAs($admin)
                ->postJson(route('administration.social-booster-prices.store'), $payload)
                ->assertStatus(422)
                ->assertJsonValidationErrors($field);
        }
        $this->actingAs($admin)
            ->postJson(route('administration.social-booster-prices.store'), array_merge($base, ['amount' => '-5']))
            ->assertStatus(422)->assertJsonValidationErrors('amount');

        $this->assertSame(0, SocialBoosterPriceList::query()->count());
    }

    private function makeSocialMedium(string $suffix): AdvertisingMedium
    {
        $category = AdvertisingCategory::query()->firstOrCreate(
            ['key' => CanonicalAdvertisingCategories::SOCIAL_ONLINE],
            ['name' => 'Social Media / Online', 'is_active' => true, 'sort' => 40, 'lock_version' => 1],
        );

        return AdvertisingMedium::factory()->create([
            'category_id' => $category->id,
            'code' => 'online_'.$suffix.'_'.uniqid(),
            'name' => 'Social '.$suffix,
            'is_active' => true,
        ]);
    }

    /**
     * @return array{0: AdvertisingMedium, 1: Inventory, 2: SocialServiceType}
     */
    private function seedCatalog(): array
    {
        $medium = $this->makeSocialMedium('admin');
        $inventory = Inventory::factory()->create(['code' => 'SOCINV'.uniqid(), 'name' => 'Social Inventar']);
        InventoryMediumRule::factory()->create([
            'inventory_id' => $inventory->id,
            'advertising_medium_id' => $medium->id,
        ]);
        $type = SocialServiceType::factory()->create([
            'advertising_medium_id' => $medium->id,
            'code' => 'story_'.uniqid(),
            'name' => 'Story',
            'unit' => SocialServiceUnit::Piece,
        ]);

        return [$medium, $inventory, $type];
    }
}
