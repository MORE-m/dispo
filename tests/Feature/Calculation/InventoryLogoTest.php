<?php

namespace Tests\Feature\Calculation;

use App\Enums\Role;
use App\Models\Inventory;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesSpotClassicCatalog;
use Tests\TestCase;

class InventoryLogoTest extends TestCase
{
    use CreatesSpotClassicCatalog;
    use RefreshDatabase;

    public function test_wizard_catalog_liefert_logo_path_fuer_sender_mit_logo(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $catalog['hamburg']->update([
            'logo_path' => '/images/senders/radio-hamburg.png',
        ]);

        $oldie = Inventory::factory()->create([
            'organization_id' => $catalog['organization']->id,
            'name' => '80er 90er OLDIE ANTENNE Hamburg',
            'code' => 'OAH',
            'sort' => 3,
            'logo_path' => '/images/senders/80er-90er-oldie-antenne-hamburg.png',
        ]);

        $user = User::factory()->role(Role::Sales)->create();

        $this->actingAs($user)
            ->get(route('calculations.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('calculations/wizard')
                ->has('catalog.inventories', 3)
                ->where('catalog.inventories.0.logo_path', '/images/senders/radio-hamburg.png')
                ->where('catalog.inventories.1.logo_path', null)
                ->where('catalog.inventories.2.logo_path', '/images/senders/80er-90er-oldie-antenne-hamburg.png')
                ->where('catalog.inventories.2.name', $oldie->name));
    }

    public function test_logo_path_backfill_setzt_pfade_fuer_rh_und_oah(): void
    {
        $this->createSpotClassicCatalog();

        Inventory::factory()->create([
            'name' => '80er 90er OLDIE ANTENNE Hamburg',
            'code' => 'OAH',
            'sort' => 3,
        ]);

        /** @var Migration $migration */
        $migration = require database_path('migrations/2026_08_29_170000_backfill_inventory_logo_paths.php');
        $migration->up();

        $this->assertSame(
            '/images/senders/radio-hamburg.png',
            Inventory::query()->where('code', 'RH')->value('logo_path'),
        );
        $this->assertSame(
            '/images/senders/80er-90er-oldie-antenne-hamburg.png',
            Inventory::query()->where('code', 'OAH')->value('logo_path'),
        );
        $this->assertNull(
            Inventory::query()->where('code', 'RAH')->value('logo_path'),
        );
    }

    public function test_mat_core_logo_path_backfill_setzt_pfade_fuer_alle_katalogcodes(): void
    {
        $organization = $this->createSpotClassicCatalog()['organization'];

        $expected = [
            'inv_more_hamburg_kombi' => '/images/senders/more-hamburg-kombi.png',
            'inv_more_hamburg_kombi_plus' => '/images/senders/more-hamburg-kombi-plus.png',
            'inv_radio_hamburg' => '/images/senders/radio-hamburg.png',
            'inv_rock_antenne_hamburg' => '/images/senders/rock-antenne-hamburg.png',
            'inv_80er_90er_oldie_antenne_hamburg' => '/images/senders/80er-90er-oldie-antenne-hamburg.png',
            'inv_caravan_fm' => '/images/senders/caravan-fm.png',
            'inv_more_kombi_online_audio' => '/images/senders/more-kombi-online-audio.png',
            'inv_more_kombi_podcast' => '/images/senders/more-kombi-podcast.png',
            'inv_ffn_hamburg_plus' => '/images/senders/ffn-hamburg-plus.png',
            'inv_radio_bollerwagen_dab_plus_hamburg' => '/images/senders/radio-bollerwagen-dab-plus-hamburg.png',
            'inv_more_kombi_events_radio_hamburg' => '/images/senders/more-kombi-events-radio-hamburg.png',
            'inv_more_kombi_events_80er_90er_oldie_antenne_hamburg' => '/images/senders/more-kombi-events-80er-90er-oldie-antenne-hamburg.png',
            'inv_more_kombi_events_caravan_fm' => '/images/senders/more-kombi-events-caravan-fm.png',
            'inv_more_kombi_events_rock_antenne_hamburg' => '/images/senders/more-kombi-events-rock-antenne-hamburg.png',
        ];

        foreach (array_keys($expected) as $index => $code) {
            Inventory::factory()->create([
                'organization_id' => $organization->id,
                'code' => $code,
                'name' => "Logo Backfill {$code}",
                'sort' => 100 + $index,
                'logo_path' => null,
            ]);
        }

        Inventory::factory()->create([
            'organization_id' => $organization->id,
            'code' => 'inv_unrelated_without_logo',
            'name' => 'Unrelated Without Logo',
            'sort' => 999,
            'logo_path' => null,
        ]);

        /** @var Migration $migration */
        $migration = require database_path('migrations/2026_12_17_111500_backfill_inventory_logo_paths_mat_core.php');
        $migration->up();

        foreach ($expected as $code => $path) {
            $this->assertSame(
                $path,
                Inventory::query()->where('code', $code)->value('logo_path'),
                "logo_path for {$code}",
            );
        }

        $this->assertNull(
            Inventory::query()->where('code', 'inv_unrelated_without_logo')->value('logo_path'),
        );

        $migration->down();

        foreach ($expected as $code => $path) {
            $this->assertSame(
                $path,
                Inventory::query()->where('code', $code)->value('logo_path'),
                "logo_path for {$code} must survive down()",
            );
        }
    }
}
