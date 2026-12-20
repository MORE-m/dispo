<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Inventory;
use App\Models\User;
use App\Support\E2E\E2EIsolatedEnvironmentGuard;
use Illuminate\Database\Seeder;

/**
 * DISPO-UX-02 Social-Abnahme: WP-P2-03-Katalog plus Freigabe-/Dispo-Benutzer und Logo.
 * Nur isolierte SQLite. Kein dispo_mat_core, keine Logo-Dateiänderung.
 */
class E2EDispoUx02SocialPeriodSeeder extends Seeder
{
    public function run(): void
    {
        E2EIsolatedEnvironmentGuard::assertSafeForE2ESeeding();

        $this->call(E2ESocialMediaWpP203Seeder::class);

        foreach ([
            ['email' => 'sales-b@example.com', 'name' => 'E2E Vertrieb B', 'role' => Role::Sales],
            ['email' => 'disposition@example.com', 'name' => 'E2E Disposition', 'role' => Role::Disposition],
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

        Inventory::query()
            ->where('code', E2ESocialMediaWpP203Seeder::INVENTORY_CODE)
            ->update(['logo_path' => '/images/senders/radio-hamburg.png']);
    }
}
