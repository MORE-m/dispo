import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { defineConfig, devices } from '@playwright/test';

const e2eDb = path.resolve(
    path.dirname(fileURLToPath(import.meta.url)),
    'database/e2e.sqlite',
);

const e2ePort = process.env.E2E_PORT ?? '8001';
const e2eBaseUrl = `http://127.0.0.1:${e2ePort}`;

const e2eEnv = {
    APP_ENV: 'testing',
    E2E_SERVER: '1',
    DB_CONNECTION: 'sqlite',
    DB_DATABASE: e2eDb,
    DB_URL: '',
};

export default defineConfig({
    testDir: 'tests/e2e',
    testIgnore: [
        '**/df32b-*.spec.ts',
        '**/df33fs-*.spec.ts',
        '**/df33a2a-*.spec.ts',
        '**/df33a2b-*.spec.ts',
        '**/df33b-*.spec.ts',
        '**/adv001b-*.spec.ts',
        '**/adv001c3a-*.spec.ts',
        '**/adv001c3b1-*.spec.ts',
        '**/adv001c3b2-*.spec.ts',
        '**/adv001c3c-*.spec.ts',
        '**/adv001c4b-*.spec.ts',
        '**/df3restb-*.spec.ts',
        '**/df3restc-*.spec.ts',
        '**/df3rulec-*.spec.ts',
        '**/bl-p2-01a-*.spec.ts',
        '**/bl-p2-02a-*.spec.ts',
        '**/bl-p2-02c-*.spec.ts',
        '**/bl-p4-01a-*.spec.ts',
        '**/bl-p4-01b-*.spec.ts',
        '**/bl-p2-03a-*.spec.ts',
        '**/bl-p4-01c-*.spec.ts',
        '**/bl-p4-02b-*.spec.ts',
        '**/bl-p4-02c-*.spec.ts',
        '**/bl-p4-02d-*.spec.ts',
        '**/bl-p4-02e-*.spec.ts',
        '**/bl-p4-03g-*.spec.ts',
        '**/bl-p4-03h-*.spec.ts',
        '**/bl-p4-03i-*.spec.ts',
        '**/bl-p4-03j-*.spec.ts',
        '**/bl-p4-03k-*.spec.ts',
        '**/bl-p5-01a-*.spec.ts',
        '**/po-allonge-1-*.spec.ts',
        '**/po-spot-surcharge-1-*.spec.ts',
        '**/po-spot-single-1-*.spec.ts',
        '**/po-calc-tkp-d3d4-*.spec.ts',
        '**/po-calc-tkp-d4c4d-*.spec.ts',
        '**/po-calc-tkp-1d4d-release-smoke.spec.ts',
        '**/po-calc-tkp-oa003-fixed-price-release-smoke.spec.ts',
        '**/po-free-position-native-3.spec.ts',
        '**/po-free-position-native-4.spec.ts',
        '**/po-free-position-native-5.spec.ts',
        '**/po-social-media-wp-p2-03.spec.ts',
        '**/po-social-v2.spec.ts',
        '**/po-swf-promo-1-*.spec.ts',
        '**/po-swf-contest-1-*.spec.ts',
        '**/po-swf-calendar-1-*.spec.ts',
        '**/po-swf-settlement-1-*.spec.ts',
        '**/bl-p5-02a-*.spec.ts',
        '**/spt-008-*.spec.ts',
        '**/dsp-dcp-001-*.spec.ts',
        '**/bl-p8-02a-*.spec.ts',
        '**/bl-p8-02b-*.spec.ts',
        '**/bl-p8-02c-*.spec.ts',
        '**/bl-p8-02d-*.spec.ts',
        '**/bl-p8-02e-*.spec.ts',
        '**/bl-p9-01a-*.spec.ts',
        '**/bl-p9-01b-*.spec.ts',
        '**/bl-p9-01c-*.spec.ts',
        '**/bl-p9-02a-*.spec.ts',
        '**/wizard-inventory-collapse.spec.ts',
        '**/po-auth-special-approve-*.spec.ts',
        '**/po-not002-admin-*.spec.ts',
        '**/po-user-admin-1-*.spec.ts',
        '**/crm-wizard-picker.spec.ts',
        '**/calc-dispo-isolation-banner.spec.ts',
        '**/crm-masterdata-search.spec.ts',
        '**/bar07-overview.spec.ts',
        '**/wp-p2-07-po-abnahme.spec.ts',
        '**/pre-uat-integrated-01-23.spec.ts',
        // CALC-DISCOUNT-01: isolierte MySQL-Instanz (playwright.calc-discount-01.config.ts)
        '**/calc-discount-01-position-ux.spec.ts',
        // DISPO-UX-02 PERIOD: isolierte SQLite (playwright.dispo-ux-02-period.config.ts)
        '**/dispo-ux-02-period.spec.ts',
        '**/dispo-ux-02-oa.spec.ts',
        '**/dispo-ux-02-social.spec.ts',
    ],
    // Hauptsuite: seriell (u. a. DF-3.2a mutiert Feldsets). DF-3.2b / DF-3.3-fs /
    // DF-3.3a2α / DF-3.3a2β / DF-3.3b / ADV-001b / ADV-001c3a / ADV-001c3b1 /
    // ADV-001c3b2 / ADV-001c3c / ADV-001c4b / DF-3-REST-B / DF-3-REST-C /
    // DF-3-RULE-C / BL-P2-01a / BL-P2-02a / BL-P2-02c / BL-P4-01a / BL-P4-01b /
    // BL-P4-01c / BL-P4-02b / BL-P4-02c / BL-P4-02d / BL-P4-02e / BL-P4-03g /
    // BL-P4-03h / SPT-008 / DSP-DCP-001 / BL-P8-02a / BL-P8-02b / BL-P8-02c /
    // BL-P8-02d / BL-P8-02e / BL-P9-01a / BL-P9-01b / BL-P9-01c / BL-P9-02a /
    // wizard-inventory-collapse / PO-AUTH-SPECIAL-APPROVE-1 / PO-NOT002-ADMIN-1 /
    // PO-USER-ADMIN-1 / PO-CALC-TKP-1D3d-4 / PO-CALC-TKP-1D4c-4d /
    // PO-CALC-TKP-1D4d-E2E / PO-CALC-TKP-OA003-4 /
    // CRM Wizard Picker / Calc-Dispo-Banner / CRM Masterdata Search /
    // BAR-07 Overview / PO-ALLONGE-1 laufen separat mit eigener DB/Port.
    // BL-P2-01a darf nicht in der Hauptsuite laufen: der Freeze-Test benennt
    // das Seed-Inventar „Radio Hamburg“ um und würde sonst CAL-001/BUD-00*
    // (Label-Select) zerstören.
    fullyParallel: false,
    workers: 1,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 1 : 0,
    use: {
        baseURL: e2eBaseUrl,
        trace: 'on-first-retry',
    },
    projects: [
        {
            name: 'chromium',
            use: { ...devices['Desktop Chrome'] },
        },
    ],
    webServer: {
        command: `npm run build && mkdir -p database && rm -f "${e2eDb}" && touch "${e2eDb}" && php artisan migrate --force && php artisan db:seed --class=E2ECalculationSeeder --force && php artisan serve --host=127.0.0.1 --port=${e2ePort}`,
        url: `${e2eBaseUrl}/health`,
        reuseExistingServer: false,
        timeout: 120_000,
        env: e2eEnv,
    },
});
