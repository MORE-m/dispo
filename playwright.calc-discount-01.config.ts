import { defineConfig, devices } from '@playwright/test';

/**
 * CALC-DISCOUNT-01 gegen isolierte MySQL-DB (kein dispo_mat_core).
 * Server muss vorher laufen, z. B.:
 *   DB_DATABASE=dispo_calc_discount_ux_20261216 php artisan serve --port=8016
 */
const port = process.env.E2E_PORT ?? '8016';
const baseURL = `http://127.0.0.1:${port}`;

export default defineConfig({
    testDir: 'tests/e2e',
    testMatch: '**/calc-discount-01-position-ux.spec.ts',
    fullyParallel: false,
    workers: 1,
    timeout: 300_000,
    use: {
        baseURL,
        trace: 'on-first-retry',
        screenshot: 'only-on-failure',
    },
    projects: [
        {
            name: 'chromium',
            use: { ...devices['Desktop Chrome'] },
        },
    ],
});
