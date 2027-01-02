<?php

namespace App\Providers;

use App\Listeners\EnforceStagingMailRecipientAllowlist;
use App\Mail\StagingMailRecipientGuard;
use App\Models\Calculation;
use App\Models\DispoOrder;
use App\Models\StandardOffer;
use App\Models\StandardOfferVersion;
use App\Models\User;
use App\Policies\CalculationPolicy;
use App\Policies\DispoOrderPolicy;
use App\Policies\StandardOfferPolicy;
use App\Services\OnlineAudio\Import\OaTkpPriceListYearLock;
use App\Support\Calculation\EngineProfileRegistry;
use Carbon\CarbonImmutable;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // PO-CALC-TKP-1D4c-4c: eine Lock-Instanz pro Request, damit AdminWriter →
        // DraftImportGuard / Activation denselben reentrant-Zustand teilen.
        $this->app->singleton(OaTkpPriceListYearLock::class);
        $this->app->singleton(StagingMailRecipientGuard::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureE2EFreePositionPairFake();
        $this->configureE2ETestClock();
        $this->configureStagingMailRecipientGuard();
    }

    /**
     * EPIC-01-MAIL-1: zentraler MessageSending-Guard (Default off).
     */
    protected function configureStagingMailRecipientGuard(): void
    {
        Event::listen(MessageSending::class, EnforceStagingMailRecipientAllowlist::class);
    }

    /**
     * NATIVE-3: Test-only Registry-Fake für den isolierten Browser-Smoke.
     * Dreifach geschützt (testing + E2E_SERVER + explizites Flag); Produktion bleibt planned.
     */
    protected function configureE2EFreePositionPairFake(): void
    {
        if (app()->environment('testing')
            && (bool) config('app.e2e_server')
            && (bool) config('app.e2e_free_position_pair_released')
        ) {
            EngineProfileRegistry::fakeFreePositionPairReleasedForTests();
        }
    }

    /**
     * CI-2027: Kontrollierte Testuhr nur für isolierte E2E-Server.
     * Die Uhr selbst liegt unter tests/ und fehlt ohne Dev-Abhängigkeiten.
     */
    protected function configureE2ETestClock(): void
    {
        if (! app()->environment('testing') || ! (bool) config('app.e2e_server')) {
            return;
        }

        $bootstrap = base_path('tests/Support/e2e-clock.php');
        if (is_file($bootstrap)) {
            require $bootstrap;
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * AUTH-001, AUTH-003: rollenbasierte Gates. Fachliche Policies folgen je Modul.
     */
    protected function configureAuthorization(): void
    {
        Gate::define('access-administration', function (User $user): bool {
            return $user->canAccessAdministration();
        });

        Gate::define('manage-special-approve-rights', function (User $user): bool {
            return $user->canManageSpecialApproveRights();
        });

        Gate::define('manage-users', function (User $user): bool {
            return $user->canManageUsers();
        });

        Gate::define('view-notification-outbox', function (User $user): bool {
            return $user->canViewNotificationOutbox();
        });

        Gate::define('manage-oa-tkp-master-data', function (User $user): bool {
            return $user->canManageOaTkpMasterData();
        });

        Gate::define('import-crm-accounts', function (User $user): bool {
            return $user->canImportCrmAccounts();
        });

        Gate::define('create-provisional-crm-accounts', function (User $user): bool {
            return $user->canCreateProvisionalCrmAccounts();
        });

        Gate::define('manage-crm-matches', function (User $user): bool {
            return $user->canManageCrmMatches();
        });

        Gate::define('view-crm-accounts', function (User $user): bool {
            return $user->canViewCrmAccounts();
        });

        Gate::policy(Calculation::class, CalculationPolicy::class);
        Gate::policy(DispoOrder::class, DispoOrderPolicy::class);
        Gate::policy(StandardOffer::class, StandardOfferPolicy::class);
        Gate::policy(StandardOfferVersion::class, StandardOfferPolicy::class);
    }
}
