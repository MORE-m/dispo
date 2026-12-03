import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { defineConfig, devices } from '@playwright/test';

/**
 * WP-P2-03 Social Media E2E: Wizard → Leistungen → Booster → Zusatzkosten → Speichern → Reload → Dispo.
 * Isolierte SQLite, Port 8091. Kein DB_DATABASE=dispo_mat_core. retries=0.
 */
const root = path.dirname(fileURLToPath(import.meta.url));
const e2eDb = path.resolve(root, 'database/e2e-social-media-wp-p2-03.sqlite');
const e2ePort = process.env.E2E_PO_SOCIAL_MEDIA_WP_P2_03_PORT ?? '8091';
const e2eBaseUrl = `http://127.0.0.1:${e2ePort}`;

if (
    e2eDb.includes('dispo_mat_core') ||
    (process.env.DB_DATABASE ?? '').includes('dispo_mat_core') ||
    (process.env.DB_URL ?? '').includes('dispo_mat_core')
) {
    throw new Error(
        'E2E Social Abbruch: DB zeigt auf dispo_mat_core – isolierte SQLite erforderlich.',
    );
}

const e2eEnv = {
    APP_ENV: 'testing',
    E2E_SERVER: '1',
    APP_KEY:
        process.env.APP_KEY ??
        'base64:2fl+Ktvkfl+Fuz4Qp/Ej30N8mK8nwZuqqjHadrQtdZg=',
    DB_CONNECTION: 'sqlite',
    DB_DATABASE: e2eDb,
    DB_URL: '',
    OA_TKP_WIZARD_CAPABILITY: 'false',
};

export default defineConfig({
    testDir: 'tests/e2e',
    testMatch: '**/po-social-media-wp-p2-03.spec.ts',
    fullyParallel: false,
    workers: 1,
    forbidOnly: !!process.env.CI,
    retries: 0,
    timeout: 180_000,
    expect: {
        timeout: 30_000,
    },
    outputDir: 'test-results/po-social-media-wp-p2-03',
    use: {
        baseURL: e2eBaseUrl,
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
        actionTimeout: 60_000,
        navigationTimeout: 60_000,
    },
    projects: [
        {
            name: 'chromium-po-social-media-wp-p2-03',
            use: { ...devices['Desktop Chrome'] },
        },
    ],
    webServer: {
        command: `test -d public/build/assets || npm run build; mkdir -p database && rm -f "${e2eDb}" && touch "${e2eDb}" && echo "E2E_DB_ISOLATION APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=${e2eDb} PORT=${e2ePort}" && php artisan migrate --force && php artisan db:seed --class=E2ESocialMediaWpP203Seeder --force && php artisan serve --host=127.0.0.1 --port=${e2ePort}`,
        url: `${e2eBaseUrl}/health`,
        reuseExistingServer: false,
        timeout: 300_000,
        env: e2eEnv,
    },
});
