<?php

namespace Tests\Feature\Calculation;

use App\Enums\CalculationKind;
use App\Enums\Role;
use App\Models\Calculation;
use App\Models\User;
use App\Services\DispoOrder\DispoOrderWriter;
use App\Support\Calculation\EngineProfileRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesBarterSpotCatalog;
use Tests\Support\MysqlTestDatabaseGuard;
use Tests\TestCase;

/**
 * WP-P2-05: MySQL-Nachweis Gegengeschäft Average + Kennzeichen B.
 */
class BarterSpotMysqlTest extends TestCase
{
    use CreatesBarterSpotCatalog;
    use RefreshDatabase;

    public function test_mysql_average_preview_store_dispo_booking_code_b(): void
    {
        $this->requireMysql('WP-P2-05 Barter snapshot');

        $catalog = $this->createBarterSpotCatalog();
        $user = User::factory()->role(Role::Sales)->create();
        $payload = $this->barterPayload([
            $this->barterAveragePosition($catalog['inventory'], $catalog['barter'], 10),
        ]);

        $preview = $this->actingAs($user)->postJson(route('calculations.preview'), $payload);
        $preview->assertOk();
        $this->assertSame('300.00', $preview->json('totals.media_gross'));
        $this->assertNotSame('0.00', $preview->json('totals.nn_invest'));

        $this->actingAs($user)->post(route('calculations.store'), $payload)->assertRedirect();
        $calculation = Calculation::query()->firstOrFail()->load('positions');
        $position = $calculation->positions->firstOrFail();
        $this->assertSame(CalculationKind::SpotClassic, $position->kind);
        $this->assertSame(EngineProfileRegistry::PROFILE_SPOT_CLASSIC, $position->engine_profile_key);
        $this->assertSame('Gegengeschäft (B)', $position->booking_code);

        $result = app(DispoOrderWriter::class)->createFromCalculation(
            $calculation,
            [$position->id],
            $user,
        );
        $dispo = $result->order->positions()->firstOrFail();
        $this->assertSame('300.00', (string) $dispo->media_gross);
        $this->assertSame('Gegengeschäft (B)', $dispo->booking_code);
    }

    private function requireMysql(string $label): void
    {
        MysqlTestDatabaseGuard::assertSafeBeforeDestructiveTraits();

        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped($label.' erfordert MySQL (GitHub-Job mysql).');
        }
    }
}

