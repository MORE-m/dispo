import { defineConfig, devices } from '@playwright/test';

/**
 * Integrierte Pre-UAT gegen MySQL-Kopie dispo_preuat_uat_* (kein SQLite).
 * webServer startet den PHP-Server im Playwright-Prozess (Sandbox-sicher).
 */
const e2ePort = process.env.E2E_PORT ?? '8091';
const e2eBaseUrl = process.env.E2E_BASE_URL ?? `http://127.0.0.1:${e2ePort}`;
const uatDb = process.env.UAT_DB_DATABASE ?? 'dispo_preuat_uat_20261209';

export default defineConfig({
    testDir: 'tests/e2e',
    testMatch: '**/pre-uat-integrated-01-23.spec.ts',
    fullyParallel: false,
    workers: 1,
    timeout: 120_000,
    expect: { timeout: 20_000 },
    reporter: [
        ['list'],
        ['json', { outputFile: 'test-results/pre-uat-results.json' }],
    ],
    use: {
        baseURL: e2eBaseUrl,
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
        video: 'retain-on-failure',
    },
    projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
    webServer: {
        command: `php artisan config:clear && php artisan serve --host=127.0.0.1 --port=${e2ePort}`,
        url: `${e2eBaseUrl}/login`,
        reuseExistingServer: !process.env.CI,
        timeout: 120_000,
        env: {
            ...process.env,
            APP_ENV: 'local',
            APP_URL: e2eBaseUrl,
            DB_CONNECTION: 'mysql',
            DB_HOST: '127.0.0.1',
            DB_PORT: '3306',
            DB_DATABASE: uatDb,
            DB_USERNAME: process.env.DB_USERNAME ?? 'root',
            DB_PASSWORD: process.env.DB_PASSWORD ?? '',
        },
    },
});
