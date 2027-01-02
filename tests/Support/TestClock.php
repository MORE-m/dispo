<?php

namespace Tests\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Support\Facades\View;
use Illuminate\View\View as ViewInstance;
use RuntimeException;

/**
 * CI-2027: Kontrollierte Testuhr für Pest, Vitest und isolierte E2E-Server.
 *
 * Die Fixtures der Suite sind auf das Testjahr 2026 ausgerichtet (Preislisten,
 * migrierte Staffel 2026, feste Kalenderdaten). Die Uhr hält das Datum auf
 * diesem Referenztag fest und übernimmt nur die Tageszeit der Systemuhr, damit
 * Zeitstempel weiterlaufen. Liegt ausschließlich unter tests/ und wird in
 * Installationen ohne Dev-Abhängigkeiten nicht geladen.
 */
final class TestClock
{
    /**
     * Referenztag (UTC) Ende 2026. Nicht der 31.12., damit Europe/Berlin
     * auch nach 23:00 UTC im Testjahr 2026 bleibt.
     */
    public const REFERENCE_DATE = '2026-12-30';

    /** Optionaler abweichender Referenztag (Y-m-d) für Diagnoseläufe. */
    public const ENV_KEY = 'DISPO_TEST_DATE';

    public static function referenceDate(): string
    {
        $override = getenv(self::ENV_KEY);

        if ($override === false || $override === '') {
            return self::REFERENCE_DATE;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $override) !== 1) {
            throw new RuntimeException(self::ENV_KEY.' muss das Format Y-m-d haben.');
        }

        return $override;
    }

    /** Abstand in ganzen Tagen zwischen Systemuhr und Referenztag. */
    public static function offsetSeconds(?int $systemTimestamp = null): int
    {
        $system = $systemTimestamp ?? time();
        $reference = CarbonImmutable::createFromFormat('!Y-m-d', self::referenceDate(), 'UTC');

        if (! $reference instanceof CarbonImmutable) {
            throw new RuntimeException('Ungültiger Referenztag der Testuhr.');
        }

        $systemMidnight = $system - ($system % 86400);

        return $reference->getTimestamp() - $systemMidnight;
    }

    public static function start(): void
    {
        $offset = self::offsetSeconds();

        CarbonImmutable::setTestNow(
            static fn (CarbonInterface $now): CarbonInterface => $now->addSeconds($offset),
        );
    }

    public static function startForE2E(): void
    {
        self::start();

        $offsetMs = self::offsetSeconds() * 1000;

        View::addNamespace('e2e', base_path('tests/e2e/views'));
        View::composer('app', static function (ViewInstance $view) use ($offsetMs): void {
            $view->with('e2eClockOffsetMs', $offsetMs);
        });

        $kernel = app(Kernel::class);
        if ($kernel instanceof HttpKernel) {
            $kernel->prependMiddleware(E2ECookieClockMiddleware::class);
        }
    }
}
