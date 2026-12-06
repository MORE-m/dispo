import { defineConfig, devices } from '@playwright/test';

const baseURL = process.env.WP_P2_07_BASE_URL ?? 'http://127.0.0.1:8091';

if (
    (process.env.DB_DATABASE ?? '').includes('dispo_mat_core') ||
    (process.env.DB_URL ?? '').includes('dispo_mat_core')
) {
    throw new Error(
        'WP-P2-07 Abbruch: Direkte Testkonfiguration für dispo_mat_core ist nicht erlaubt.',
    );
}

export default defineConfig({
    testDir: 'tests/e2e',
    testMatch: '**/wp-p2-07-po-abnahme.spec.ts',
    fullyParallel: false,
    workers: 1,
    retries: 0,
    timeout: 300_000,
    expect: {
        timeout: 20_000,
    },
    outputDir: 'test-results/wp-p2-07-po-abnahme',
    use: {
        baseURL,
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
        actionTimeout: 30_000,
        navigationTimeout: 30_000,
        viewport: { width: 1440, height: 1000 },
    },
    projects: [
        {
            name: 'chromium-wp-p2-07',
            use: { ...devices['Desktop Chrome'] },
        },
    ],
});
