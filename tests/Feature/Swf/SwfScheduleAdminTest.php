<?php

namespace Tests\Feature\Swf;

use App\Enums\Role;
use App\Models\AdvertisingMedium;
use App\Models\AuditEvent;
use App\Models\Inventory;
use App\Models\InventoryMediumRule;
use App\Models\SwfSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * SWF-SCHEDULE-01 / SWF-008: Admin-Pflege fester SWF-Zeitschienen.
 *
 * Es werden bewusst keine konkreten Produktiv-Zeitschienen angelegt oder erwartet.
 */
class SwfScheduleAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->role(Role::Admin)->create();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(AdvertisingMedium $medium, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Trailer Vormittag',
            'advertising_medium_id' => $medium->id,
            'inventory_id' => null,
            'start_hour' => 6,
            'end_hour_exclusive' => 10,
            'day_group' => 'mo_fr',
            'sort' => 10,
            'is_active' => true,
        ], $overrides);
    }

    #[Test]
    public function fresh_catalog_has_no_schedules_and_hub_lists_the_module(): void
    {
        $admin = $this->admin();
        AdvertisingMedium::factory()->swfTrailer()->create();

        $this->assertSame(0, SwfSchedule::query()->count());

        $this->actingAs($admin)->get(route('administration.swf-schedules.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('administration/swf-schedules/index')
                ->has('schedules', 0)
                ->has('media', 1)
                ->where('media.0.is_binding', true)
                ->has('dayGroups'));

        $this->actingAs($admin)->get(route('administration.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('modules', fn ($modules): bool => collect($modules)->contains('key', 'swf-schedules')));
    }

    #[Test]
    public function only_admins_may_use_the_schedule_admin(): void
    {
        $medium = AdvertisingMedium::factory()->swfTrailer()->create();

        foreach ([Role::Sales, Role::Disposition] as $role) {
            $user = User::factory()->role($role)->create();
            $this->actingAs($user)->get(route('administration.swf-schedules.index'))->assertForbidden();
            $this->actingAs($user)->post(route('administration.swf-schedules.store'), $this->validPayload($medium))->assertForbidden();
        }

        $this->assertSame(0, SwfSchedule::query()->count());
    }

    #[Test]
    public function admin_creates_updates_and_deactivates_with_audit_and_optimistic_lock(): void
    {
        $admin = $this->admin();
        $medium = AdvertisingMedium::factory()->swfTrailer()->create();

        $this->actingAs($admin)
            ->post(route('administration.swf-schedules.store'), $this->validPayload($medium))
            ->assertRedirect(route('administration.swf-schedules.index'));

        $schedule = SwfSchedule::query()->firstOrFail();
        $this->assertSame('Trailer Vormittag', $schedule->name);
        $this->assertSame(6, $schedule->start_hour);
        $this->assertSame(10, $schedule->end_hour_exclusive);
        $this->assertSame('mo_fr', $schedule->day_group->value);
        $this->assertTrue($schedule->is_active);
        $this->assertNull($schedule->inventory_id);
        $this->assertTrue(AuditEvent::query()->where('action', 'swf_schedule.created')->exists());

        $this->actingAs($admin)
            ->put(route('administration.swf-schedules.update', $schedule), [
                'name' => 'Trailer Früh',
                'start_hour' => 5,
                'end_hour_exclusive' => 9,
                'day_group' => 'sa',
                'sort' => 5,
                'lock_version' => $schedule->lock_version,
            ])
            ->assertRedirect(route('administration.swf-schedules.index'));

        $schedule->refresh();
        $this->assertSame('Trailer Früh', $schedule->name);
        $this->assertSame(5, $schedule->start_hour);
        $this->assertSame('sa', $schedule->day_group->value);
        $this->assertSame(2, $schedule->lock_version);
        $this->assertTrue(AuditEvent::query()->where('action', 'swf_schedule.updated')->exists());

        // Veraltete Version → Fehler, keine Änderung.
        $this->actingAs($admin)
            ->put(route('administration.swf-schedules.update', $schedule), [
                'name' => 'Überschrieben',
                'lock_version' => 1,
            ])
            ->assertSessionHasErrors('lock_version');
        $this->assertSame('Trailer Früh', $schedule->fresh()->name);

        $this->actingAs($admin)
            ->post(route('administration.swf-schedules.deactivate', $schedule), ['lock_version' => $schedule->lock_version])
            ->assertRedirect(route('administration.swf-schedules.index'));
        $this->assertFalse($schedule->fresh()->is_active);
        $this->assertSame(1, SwfSchedule::query()->count());
    }

    #[Test]
    public function binding_media_trailer_promo_and_payoff_are_accepted_without_auto_switching(): void
    {
        $admin = $this->admin();
        $trailer = AdvertisingMedium::factory()->swfTrailer()->create();
        $promo = AdvertisingMedium::factory()->swfPromo()->create();
        $contest = AdvertisingMedium::factory()->swfContest()->create();
        // Weiteres SWF-Medium ohne Berechnungsart: Zeitschiene möglich, Medium bleibt unverändert (kind=null).
        $other = AdvertisingMedium::factory()->swfWithoutKind()->create();

        foreach ([$trailer, $promo, $contest, $other] as $medium) {
            $this->actingAs($admin)
                ->post(route('administration.swf-schedules.store'), $this->validPayload($medium))
                ->assertRedirect();
        }

        $this->assertSame(4, SwfSchedule::query()->count());
        $this->assertNull($other->fresh()->kind);
        $this->assertSame($trailer->kind, $trailer->fresh()->kind);
        $this->assertSame(
            ['trailer_station_voice', 'promo_moderation', 'contest_payoff'],
            SwfSchedule::BINDING_MEDIUM_CODES,
        );
    }

    #[Test]
    public function validation_rejects_invalid_hours_day_group_name_and_non_swf_medium(): void
    {
        $admin = $this->admin();
        $medium = AdvertisingMedium::factory()->swfTrailer()->create();
        $spot = AdvertisingMedium::factory()->create();
        $post = fn (array $payload) => $this->actingAs($admin)->post(route('administration.swf-schedules.store'), $payload);

        $post($this->validPayload($medium, ['start_hour' => 10, 'end_hour_exclusive' => 10]))->assertSessionHasErrors('end_hour_exclusive');
        $post($this->validPayload($medium, ['start_hour' => 24]))->assertSessionHasErrors('start_hour');
        $post($this->validPayload($medium, ['end_hour_exclusive' => 25]))->assertSessionHasErrors('end_hour_exclusive');
        $post($this->validPayload($medium, ['day_group' => 'montag']))->assertSessionHasErrors('day_group');
        $post($this->validPayload($medium, ['name' => '  ']))->assertSessionHasErrors('name');
        $post($this->validPayload($spot))->assertSessionHasErrors('advertising_medium_id');
        $post($this->validPayload($medium, ['advertising_medium_id' => 999999]))->assertSessionHasErrors('advertising_medium_id');

        $this->assertSame(0, SwfSchedule::query()->count());
    }

    #[Test]
    public function inventory_needs_a_matrix_rule_and_names_are_unique_per_medium_and_inventory(): void
    {
        $admin = $this->admin();
        $medium = AdvertisingMedium::factory()->swfTrailer()->create();
        $withRule = Inventory::factory()->create();
        $withoutRule = Inventory::factory()->create();
        InventoryMediumRule::factory()->create([
            'inventory_id' => $withRule->id,
            'advertising_medium_id' => $medium->id,
        ]);
        $post = fn (array $payload) => $this->actingAs($admin)->post(route('administration.swf-schedules.store'), $payload);

        $post($this->validPayload($medium, ['inventory_id' => $withoutRule->id]))->assertSessionHasErrors('inventory_id');
        $post($this->validPayload($medium, ['inventory_id' => $withRule->id]))->assertSessionHasNoErrors();
        $this->assertSame($withRule->id, SwfSchedule::query()->firstOrFail()->inventory_id);

        // gleicher Name (case-insensitiv) im selben Medium/Inventar → abgelehnt, „alle Inventare“ separat erlaubt.
        $post($this->validPayload($medium, ['inventory_id' => $withRule->id, 'name' => 'TRAILER VORMITTAG']))->assertSessionHasErrors('name');
        $post($this->validPayload($medium, ['inventory_id' => null]))->assertSessionHasNoErrors();
        $this->assertSame(2, SwfSchedule::query()->count());
    }

    #[Test]
    public function medium_and_inventory_cannot_be_changed_after_creation(): void
    {
        $admin = $this->admin();
        $medium = AdvertisingMedium::factory()->swfTrailer()->create();
        $promo = AdvertisingMedium::factory()->swfPromo()->create();
        $schedule = SwfSchedule::factory()->create(['advertising_medium_id' => $medium->id]);

        $this->actingAs($admin)
            ->put(route('administration.swf-schedules.update', $schedule), [
                'advertising_medium_id' => $promo->id,
                'lock_version' => $schedule->lock_version,
            ])
            ->assertSessionHasErrors('advertising_medium_id');

        $inventory = Inventory::factory()->create();
        $this->actingAs($admin)
            ->put(route('administration.swf-schedules.update', $schedule), [
                'inventory_id' => $inventory->id,
                'lock_version' => $schedule->lock_version,
            ])
            ->assertSessionHasErrors('inventory_id');

        $this->assertSame($medium->id, $schedule->fresh()->advertising_medium_id);
        $this->assertNull($schedule->fresh()->inventory_id);
    }
}
