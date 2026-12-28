<?php

namespace Tests\Feature\Administration;

use App\Enums\Role;
use App\Enums\SpotLengthIndexScheduleStatus;
use App\Models\Inventory;
use App\Models\SpotLengthIndexSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesSpotLengthIndexSchedules;
use Tests\TestCase;

class SpotLengthIndexAdminTest extends TestCase
{
    use CreatesSpotLengthIndexSchedules;
    use RefreshDatabase;

    public function test_admin_can_open_overview_sales_cannot(): void
    {
        $admin = User::factory()->role(Role::Admin)->create();
        $sales = User::factory()->role(Role::Sales)->create();

        $this->actingAs($admin)
            ->get(route('administration.spot-length-indexes.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('administration/spot-length-indexes/index')
                ->has('yearReadiness', 2));

        $this->actingAs($sales)
            ->get(route('administration.spot-length-indexes.index'))
            ->assertForbidden();

        $this->actingAs($sales)
            ->post(route('administration.spot-length-indexes.store'), [
                'price_year' => 2027,
                'bands' => $this->synthetic2027Bands(),
            ])
            ->assertForbidden();
    }

    public function test_admin_can_create_validate_and_activate_standard_draft(): void
    {
        $admin = User::factory()->role(Role::Admin)->create();

        $this->actingAs($admin)
            ->post(route('administration.spot-length-indexes.store'), [
                'price_year' => 2027,
                'bands' => $this->synthetic2027Bands(),
            ])
            ->assertRedirect();

        $draft = SpotLengthIndexSchedule::query()
            ->where('price_year', 2027)
            ->where('status', SpotLengthIndexScheduleStatus::Draft)
            ->firstOrFail();

        $this->actingAs($admin)
            ->post(route('administration.spot-length-indexes.validate', $draft))
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('administration.spot-length-indexes.activate', $draft), [
                'lock_version' => $draft->lock_version,
            ])
            ->assertRedirect();

        $this->assertSame(SpotLengthIndexScheduleStatus::Active, $draft->fresh()->status);
    }

    public function test_active_schedule_cannot_be_overwritten(): void
    {
        $admin = User::factory()->role(Role::Admin)->create();
        $active = SpotLengthIndexSchedule::query()
            ->where('price_year', 2026)
            ->where('scope_key', 'standard')
            ->where('status', SpotLengthIndexScheduleStatus::Active)
            ->firstOrFail();

        $this->actingAs($admin)
            ->put(route('administration.spot-length-indexes.update', $active), [
                'lock_version' => $active->lock_version,
                'bands' => $this->synthetic2027Bands(),
            ])
            ->assertSessionHasErrors('status');
    }

    public function test_activation_archives_predecessor_and_keeps_history(): void
    {
        $admin = User::factory()->role(Role::Admin)->create();
        $predecessor = SpotLengthIndexSchedule::query()
            ->where('price_year', 2026)
            ->where('status', SpotLengthIndexScheduleStatus::Active)
            ->firstOrFail();

        $draft = $this->createSpotLengthIndexSchedule(
            2026,
            [
                ['min_seconds' => 1, 'max_seconds' => 12, 'index_value' => '111.2500'],
                ['min_seconds' => 13, 'max_seconds' => null, 'index_value' => '99.0000'],
            ],
            status: SpotLengthIndexScheduleStatus::Draft,
            version: 2,
            actor: $admin,
        );

        $this->actingAs($admin)
            ->post(route('administration.spot-length-indexes.activate', $draft), [
                'lock_version' => $draft->lock_version,
            ])
            ->assertRedirect();

        $this->assertSame(SpotLengthIndexScheduleStatus::Archived, $predecessor->fresh()->status);
        $this->assertSame(SpotLengthIndexScheduleStatus::Active, $draft->fresh()->status);
        $this->assertSame($predecessor->id, $draft->fresh()->superseded_schedule_id);
        $this->assertNotNull($predecessor->fresh());
    }

    public function test_individual_schedule_can_be_deactivated_back_to_standard(): void
    {
        $admin = User::factory()->role(Role::Admin)->create();
        $inventory = Inventory::factory()->create();
        $individual = $this->createSpotLengthIndexSchedule(
            2026,
            $this->individualSenderBands(),
            $inventory->id,
            actor: $admin,
        );

        $this->actingAs($admin)
            ->post(route('administration.spot-length-indexes.deactivate', $individual), [
                'lock_version' => $individual->lock_version,
            ])
            ->assertRedirect();

        $this->assertSame(SpotLengthIndexScheduleStatus::Archived, $individual->fresh()->status);
    }

    public function test_overlapping_activation_is_rejected(): void
    {
        $admin = User::factory()->role(Role::Admin)->create();

        $this->actingAs($admin)
            ->post(route('administration.spot-length-indexes.store'), [
                'price_year' => 2028,
                'bands' => [
                    ['min_seconds' => 1, 'max_seconds' => 20, 'index_value' => '120'],
                    ['min_seconds' => 20, 'max_seconds' => null, 'index_value' => '90'],
                ],
            ])
            ->assertRedirect();

        $draft = SpotLengthIndexSchedule::query()->where('price_year', 2028)->firstOrFail();

        $this->actingAs($admin)
            ->post(route('administration.spot-length-indexes.activate', $draft), [
                'lock_version' => $draft->lock_version,
            ])
            ->assertSessionHasErrors();
    }

    public function test_stale_lock_version_rejects_second_activation_attempt(): void
    {
        $admin = User::factory()->role(Role::Admin)->create();
        $this->actingAs($admin)
            ->post(route('administration.spot-length-indexes.store'), [
                'price_year' => 2029,
                'bands' => $this->synthetic2027Bands(),
            ])
            ->assertRedirect();

        $draft = SpotLengthIndexSchedule::query()->where('price_year', 2029)->firstOrFail();
        $staleLock = $draft->lock_version;

        $this->actingAs($admin)
            ->put(route('administration.spot-length-indexes.update', $draft), [
                'lock_version' => $draft->lock_version,
                'bands' => $this->synthetic2027Bands(),
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('administration.spot-length-indexes.activate', $draft), [
                'lock_version' => $staleLock,
            ])
            ->assertStatus(409);
    }

    public function test_unused_draft_can_be_deleted_active_cannot(): void
    {
        $admin = User::factory()->role(Role::Admin)->create();
        $this->actingAs($admin)
            ->post(route('administration.spot-length-indexes.store'), [
                'price_year' => 2030,
                'bands' => $this->synthetic2027Bands(),
            ])
            ->assertRedirect();
        $draft = SpotLengthIndexSchedule::query()->where('price_year', 2030)->firstOrFail();

        $this->actingAs($admin)
            ->delete(route('administration.spot-length-indexes.destroy', $draft))
            ->assertRedirect();
        $this->assertDatabaseMissing('spot_length_index_schedules', ['id' => $draft->id]);

        $active = SpotLengthIndexSchedule::query()
            ->where('price_year', 2026)
            ->where('status', SpotLengthIndexScheduleStatus::Active)
            ->firstOrFail();
        $this->actingAs($admin)
            ->delete(route('administration.spot-length-indexes.destroy', $active))
            ->assertSessionHasErrors('status');
    }

    public function test_copy_creates_new_draft_without_activating_2027(): void
    {
        $admin = User::factory()->role(Role::Admin)->create();
        $source = SpotLengthIndexSchedule::query()
            ->where('price_year', 2026)
            ->where('status', SpotLengthIndexScheduleStatus::Active)
            ->firstOrFail();

        $this->actingAs($admin)
            ->post(route('administration.spot-length-indexes.copy', $source), [
                'price_year' => 2027,
            ])
            ->assertRedirect();

        $copy = SpotLengthIndexSchedule::query()->where('price_year', 2027)->firstOrFail();
        $this->assertSame(SpotLengthIndexScheduleStatus::Draft, $copy->status);
        $this->assertDatabaseMissing('spot_length_index_schedules', [
            'price_year' => 2027,
            'status' => 'active',
        ]);
    }
}
