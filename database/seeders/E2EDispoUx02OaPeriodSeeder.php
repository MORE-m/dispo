<?php

namespace Database\Seeders;

use App\Models\Inventory;
use App\Support\E2E\E2EIsolatedEnvironmentGuard;
use Illuminate\Database\Seeder;

/**
 * DISPO-UX-02 OA-Abnahme: bestehender OA-TKP-E2E-Katalog plus Logo aus dem Asset-Vertrag.
 * Nur isolierte SQLite. Kein dispo_mat_core, keine Logo-Dateiänderung.
 */
class E2EDispoUx02OaPeriodSeeder extends Seeder
{
    public function run(): void
    {
        E2EIsolatedEnvironmentGuard::assertSafeForE2ESeeding();

        $this->call(E2EOaTkpDispoSeeder::class);

        Inventory::query()
            ->where('code', 'inv_more_kombi_online_audio')
            ->update(['logo_path' => '/images/senders/more-kombi-online-audio.png']);
    }
}
