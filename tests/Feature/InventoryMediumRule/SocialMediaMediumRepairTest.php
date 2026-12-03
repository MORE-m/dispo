<?php

namespace Tests\Feature\InventoryMediumRule;

use App\Enums\CalculationKind;
use App\Enums\CalculationMethodMode;
use App\Models\AdvertisingCategory;
use App\Models\AdvertisingMedium;
use App\Models\AdvertisingMediumCalculationMethod;
use App\Models\CalculationMethod;
use App\Services\InventoryMediumRule\SocialMediaMediumRepairer;
use App\Support\Advertising\CanonicalAdvertisingCategories;
use App\Support\Calculation\EngineProfileRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * WP-P2-03 Hardening: Social-Repairer DB-Gate, Preflight, Transaktion, Idempotenz.
 */
class SocialMediaMediumRepairTest extends TestCase
{
    use RefreshDatabase;

    private string $tmp = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = storage_path('app/testing/social-repair-'.uniqid('', true));
        File::ensureDirectoryExists($this->tmp);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);
        parent::tearDown();
    }

    #[Test]
    public function dry_run_is_fully_write_free(): void
    {
        $this->seedBrokenSocialTargets();
        $spotBefore = $this->mediumFingerprint('spot_classic_guard');
        $mmBefore = AdvertisingMediumCalculationMethod::query()->count();
        $methodsBefore = CalculationMethod::query()->count();

        $db = (string) config('database.connections.'.config('database.default').'.database');
        $exit = Artisan::call('dispo:repair-social-media-media', [
            '--dry-run' => true,
            '--confirm-database' => $db,
            '--report-dir' => $this->tmp,
        ]);

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('PASS', Artisan::output());
        $this->assertSame($mmBefore, AdvertisingMediumCalculationMethod::query()->count());
        $this->assertSame($methodsBefore, CalculationMethod::query()->count());
        $this->assertSame($spotBefore, $this->mediumFingerprint('spot_classic_guard'));
        foreach (SocialMediaMediumRepairer::TARGET_CODES as $code) {
            $medium = AdvertisingMedium::query()->where('code', $code)->firstOrFail();
            $this->assertSame(CalculationKind::SpotClassic, $medium->kind);
            $this->assertSame(CalculationMethodMode::Inherit, $medium->calculation_method_mode);
        }
        $this->assertNotEmpty(glob($this->tmp.'/social-media-repair-*.json'));
    }

    #[Test]
    public function wrong_confirm_database_stops(): void
    {
        $this->seedBrokenSocialTargets();
        $before = AdvertisingMediumCalculationMethod::query()->count();

        $exit = Artisan::call('dispo:repair-social-media-media', [
            '--dry-run' => true,
            '--confirm-database' => 'definitely-not-the-active-db',
            '--report-dir' => $this->tmp,
        ]);

        $this->assertSame(1, $exit);
        $this->assertStringContainsString('STOP', Artisan::output());
        $this->assertSame($before, AdvertisingMediumCalculationMethod::query()->count());
    }

    #[Test]
    public function production_env_is_forbidden(): void
    {
        $this->seedBrokenSocialTargets();
        $db = (string) config('database.connections.'.config('database.default').'.database');
        $previous = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $exit = Artisan::call('dispo:repair-social-media-media', [
                '--dry-run' => true,
                '--confirm-database' => $db,
                '--report-dir' => $this->tmp,
            ]);
        } finally {
            $this->app['env'] = $previous;
        }

        $this->assertSame(1, $exit);
        $this->assertStringContainsString('Produktion', Artisan::output());
    }

    #[Test]
    public function testing_env_rejects_operative_database_name(): void
    {
        $this->seedBrokenSocialTargets();
        $connection = (string) config('database.default');
        $driver = (string) config('database.connections.'.$connection.'.driver');
        if ($driver !== 'sqlite') {
            $this->markTestSkipped('Operative-Namensprüfung für APP_ENV=testing unter SQLite.');
        }

        $previousDb = config('database.connections.sqlite.database');
        config(['database.connections.sqlite.database' => 'dispo_mat_core']);

        try {
            $exit = Artisan::call('dispo:repair-social-media-media', [
                '--dry-run' => true,
                '--confirm-database' => 'dispo_mat_core',
                '--report-dir' => $this->tmp,
            ]);
        } finally {
            config(['database.connections.sqlite.database' => $previousDb]);
        }

        $this->assertSame(1, $exit);
        $this->assertStringContainsString('isolierte Testdatenbanken', Artisan::output());
    }

    #[Test]
    public function missing_target_medium_stops_without_writes(): void
    {
        $this->seedBrokenSocialTargets();
        AdvertisingMedium::query()->where('code', 'online_tiktok')->delete();

        $methodsBefore = CalculationMethod::query()->count();
        $mmBefore = AdvertisingMediumCalculationMethod::query()->count();
        $fbBefore = $this->mediumFingerprint('online_facebook');

        $report = app(SocialMediaMediumRepairer::class)->repair(dryRun: false);

        $this->assertSame('STOP', $report['status']);
        $this->assertNotEmpty($report['conflicts']);
        $this->assertSame(0, $report['applied']);
        $this->assertSame($methodsBefore, CalculationMethod::query()->count());
        $this->assertSame($mmBefore, AdvertisingMediumCalculationMethod::query()->count());
        $this->assertSame($fbBefore, $this->mediumFingerprint('online_facebook'));
        $this->assertNull(CalculationMethod::query()->where('key', 'social_media')->first());
    }

    #[Test]
    public function spot_classic_outside_fresh_inherit_stops(): void
    {
        $this->seedBrokenSocialTargets();
        $facebook = AdvertisingMedium::query()->where('code', 'online_facebook')->firstOrFail();
        $facebook->calculation_method_mode = CalculationMethodMode::Override;
        $facebook->save();

        $igBefore = $this->mediumFingerprint('online_instagram');
        $report = app(SocialMediaMediumRepairer::class)->repair(dryRun: false);

        $this->assertSame('STOP', $report['status']);
        $this->assertStringContainsString('Fresh-Inherit', $report['conflicts'][0] ?? '');
        $this->assertSame($igBefore, $this->mediumFingerprint('online_instagram'));
    }

    #[Test]
    public function unexpected_method_assignment_stops_without_writes(): void
    {
        $this->seedBrokenSocialTargets();
        $average = CalculationMethod::query()->firstOrCreate(
            ['key' => 'average'],
            [
                'name' => 'Average',
                'is_active' => true,
                'sort' => 10,
                'lock_version' => 1,
            ],
        );
        $facebook = AdvertisingMedium::query()->where('code', 'online_facebook')->firstOrFail();
        $rogue = new AdvertisingMediumCalculationMethod;
        $rogue->advertising_medium_id = $facebook->id;
        $rogue->calculation_method_id = $average->id;
        $rogue->engine_profile_key = EngineProfileRegistry::PROFILE_SPOT_CLASSIC;
        $rogue->is_active = true;
        $rogue->sort = 10;
        $rogue->lock_version = 1;
        $rogue->save();

        $mmBefore = AdvertisingMediumCalculationMethod::query()->count();
        $igBefore = $this->mediumFingerprint('online_instagram');

        $report = app(SocialMediaMediumRepairer::class)->repair(dryRun: false);

        $this->assertSame('STOP', $report['status']);
        $this->assertStringContainsString('unerwartete Methodenzuordnung', $report['conflicts'][0] ?? '');
        $this->assertSame($mmBefore, AdvertisingMediumCalculationMethod::query()->count());
        $this->assertSame($igBefore, $this->mediumFingerprint('online_instagram'));
    }

    #[Test]
    public function failure_after_partial_write_rolls_back_completely(): void
    {
        $this->seedBrokenSocialTargets();
        $methodsBefore = CalculationMethod::query()->count();
        $mmBefore = AdvertisingMediumCalculationMethod::query()->count();
        $fingerprints = [];
        foreach (SocialMediaMediumRepairer::TARGET_CODES as $code) {
            $fingerprints[$code] = $this->mediumFingerprint($code);
        }

        $saves = 0;
        AdvertisingMedium::saving(function () use (&$saves): void {
            $saves++;
            if ($saves >= 3) {
                throw new RuntimeException('forced mid-apply failure');
            }
        });

        $report = app(SocialMediaMediumRepairer::class)->repair(dryRun: false);

        $this->assertSame('STOP', $report['status']);
        $this->assertSame(0, $report['applied']);
        $this->assertSame($methodsBefore, CalculationMethod::query()->count());
        $this->assertSame($mmBefore, AdvertisingMediumCalculationMethod::query()->count());
        foreach ($fingerprints as $code => $before) {
            $this->assertSame($before, $this->mediumFingerprint($code), $code);
        }
        $this->assertNull(CalculationMethod::query()->where('key', 'social_media')->first());
    }

    #[Test]
    public function successful_apply_only_changes_social_targets(): void
    {
        $this->seedBrokenSocialTargets();
        $spotBefore = $this->mediumFingerprint('spot_classic_guard');

        $db = (string) config('database.connections.'.config('database.default').'.database');
        $exit = Artisan::call('dispo:repair-social-media-media', [
            '--apply' => true,
            '--confirm-database' => $db,
            '--report-dir' => $this->tmp,
        ]);

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('PASS', Artisan::output());

        $method = CalculationMethod::query()->where('key', 'social_media')->firstOrFail();
        foreach (SocialMediaMediumRepairer::TARGET_CODES as $code) {
            $medium = AdvertisingMedium::query()->where('code', $code)->firstOrFail();
            $this->assertSame(CalculationKind::SocialMedia, $medium->kind);
            $this->assertSame(CalculationMethodMode::Override, $medium->calculation_method_mode);
            $this->assertSame((int) $method->id, (int) $medium->default_calculation_method_id);
            $this->assertFalse($medium->is_discountable);
            $this->assertFalse($medium->is_ae_eligible);
            $this->assertTrue(
                AdvertisingMediumCalculationMethod::query()
                    ->where('advertising_medium_id', $medium->id)
                    ->where('calculation_method_id', $method->id)
                    ->where('engine_profile_key', EngineProfileRegistry::PROFILE_SOCIAL_MEDIA)
                    ->where('is_active', true)
                    ->exists(),
            );
        }

        $this->assertSame($spotBefore, $this->mediumFingerprint('spot_classic_guard'));
    }

    #[Test]
    public function second_apply_and_post_dry_run_are_unchanged(): void
    {
        $this->seedBrokenSocialTargets();
        app(SocialMediaMediumRepairer::class)->repair(dryRun: false);

        $second = app(SocialMediaMediumRepairer::class)->repair(dryRun: false);
        $this->assertSame('PASS', $second['status']);
        $this->assertSame(0, $second['would_change']);
        $this->assertSame(0, $second['applied']);
        $this->assertEqualsCanonicalizing(SocialMediaMediumRepairer::TARGET_CODES, $second['unchanged']);

        $db = (string) config('database.connections.'.config('database.default').'.database');
        $exit = Artisan::call('dispo:repair-social-media-media', [
            '--dry-run' => true,
            '--confirm-database' => $db,
            '--report-dir' => $this->tmp,
        ]);
        $this->assertSame(0, $exit);
        $this->assertStringContainsString('would_change=0', Artisan::output());
    }

    #[Test]
    public function stop_report_is_not_success(): void
    {
        $this->seedBrokenSocialTargets();
        AdvertisingMedium::query()->where('code', 'online_facebook')->delete();

        $db = (string) config('database.connections.'.config('database.default').'.database');
        $exit = Artisan::call('dispo:repair-social-media-media', [
            '--apply' => true,
            '--confirm-database' => $db,
            '--report-dir' => $this->tmp,
            '--json' => true,
        ]);

        $this->assertSame(1, $exit);
        $files = glob($this->tmp.'/social-media-repair-*.json');
        $this->assertNotEmpty($files);
        $payload = json_decode((string) file_get_contents($files[0]), true);
        $this->assertIsArray($payload);
        $this->assertSame('STOP', $payload['status']);
        $this->assertSame(0, $payload['applied']);
    }

    private function seedBrokenSocialTargets(): void
    {
        $category = AdvertisingCategory::query()
            ->where('key', CanonicalAdvertisingCategories::SOCIAL_ONLINE)
            ->firstOrFail();

        foreach (SocialMediaMediumRepairer::TARGET_CODES as $i => $code) {
            AdvertisingMedium::factory()->create([
                'category_id' => $category->id,
                'code' => $code,
                'name' => 'Social '.$code,
                // Lokaler mat_core-Iststand: historisch spot_classic + inherit/leer.
                'kind' => CalculationKind::SpotClassic,
                'calculation_method_mode' => CalculationMethodMode::Inherit,
                'default_calculation_method_id' => null,
                'is_discountable' => false,
                'is_ae_eligible' => false,
                'sort' => 300 + $i,
            ]);
        }

        AdvertisingMedium::factory()->create([
            'code' => 'spot_classic_guard',
            'name' => 'Spot Guard',
            'kind' => CalculationKind::SpotClassic,
            'calculation_method_mode' => CalculationMethodMode::Inherit,
            'is_discountable' => true,
            'is_ae_eligible' => true,
            'sort' => 10,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function mediumFingerprint(string $code): array
    {
        $medium = AdvertisingMedium::query()->where('code', $code)->firstOrFail();

        return [
            'kind' => $medium->kind?->value,
            'mode' => $medium->calculation_method_mode->value,
            'default' => $medium->default_calculation_method_id,
            'discount' => (bool) $medium->is_discountable,
            'ae' => (bool) $medium->is_ae_eligible,
            'assignments' => AdvertisingMediumCalculationMethod::query()
                ->where('advertising_medium_id', $medium->id)
                ->orderBy('id')
                ->get(['calculation_method_id', 'engine_profile_key', 'is_active', 'sort'])
                ->toArray(),
        ];
    }
}
