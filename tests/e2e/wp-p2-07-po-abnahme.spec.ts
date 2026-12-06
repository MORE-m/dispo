import { expect, test, type Page } from '@playwright/test';
import {
    copyFileSync,
    existsSync,
    mkdirSync,
    readdirSync,
    unlinkSync,
    writeFileSync,
} from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { ensureWizardInventorySelected } from './helpers/wizard-inventory';

type CaseResult = {
    id: string;
    title: string;
    status: 'PASS' | 'FAIL';
    details: string;
    screenshots: string[];
};

const root = path.resolve(
    path.dirname(fileURLToPath(import.meta.url)),
    '../..',
);
const artifactDir = path.join(
    root,
    'docs/readiness/artifacts/wp-p2-07-po-abnahme',
);
const screenshotDir = path.join(artifactDir, 'screenshots');
const resultPath = path.join(artifactDir, 'browser-results.json');
const results: CaseResult[] = [];
const uiFindings = new Set<string>();
let activeEmail: string | null = null;

const SOCIAL_COMBOS: Array<{
    inventoryCode: string;
    inventoryLabel: string;
    mediumLabel: string;
    mediumCode: string;
    expectedServices: number;
}> = [
    {
        inventoryCode: 'inv_80er_90er_oldie_antenne_hamburg',
        inventoryLabel: '80er 90er OLDIE ANTENNE Hamburg',
        mediumLabel: 'Online Facebook',
        mediumCode: 'online_facebook',
        expectedServices: 5,
    },
    {
        inventoryCode: 'inv_caravan_fm',
        inventoryLabel: 'CARAVAN.fm',
        mediumLabel: 'Online Facebook',
        mediumCode: 'online_facebook',
        expectedServices: 5,
    },
    {
        inventoryCode: 'inv_radio_hamburg',
        inventoryLabel: 'Radio Hamburg',
        mediumLabel: 'Online Facebook',
        mediumCode: 'online_facebook',
        expectedServices: 5,
    },
    {
        inventoryCode: 'inv_rock_antenne_hamburg',
        inventoryLabel: 'ROCK ANTENNE Hamburg',
        mediumLabel: 'Online Facebook',
        mediumCode: 'online_facebook',
        expectedServices: 5,
    },
    {
        inventoryCode: 'inv_80er_90er_oldie_antenne_hamburg',
        inventoryLabel: '80er 90er OLDIE ANTENNE Hamburg',
        mediumLabel: 'Online Instagram',
        mediumCode: 'online_instagram',
        expectedServices: 5,
    },
    {
        inventoryCode: 'inv_caravan_fm',
        inventoryLabel: 'CARAVAN.fm',
        mediumLabel: 'Online Instagram',
        mediumCode: 'online_instagram',
        expectedServices: 5,
    },
    {
        inventoryCode: 'inv_radio_hamburg',
        inventoryLabel: 'Radio Hamburg',
        mediumLabel: 'Online Instagram',
        mediumCode: 'online_instagram',
        expectedServices: 5,
    },
    {
        inventoryCode: 'inv_rock_antenne_hamburg',
        inventoryLabel: 'ROCK ANTENNE Hamburg',
        mediumLabel: 'Online Instagram',
        mediumCode: 'online_instagram',
        expectedServices: 5,
    },
    {
        inventoryCode: 'inv_80er_90er_oldie_antenne_hamburg',
        inventoryLabel: '80er 90er OLDIE ANTENNE Hamburg',
        mediumLabel: 'Online Instagram (Influencer)',
        mediumCode: 'online_instagram_influencer',
        expectedServices: 4,
    },
    {
        inventoryCode: 'inv_caravan_fm',
        inventoryLabel: 'CARAVAN.fm',
        mediumLabel: 'Online Instagram (Influencer)',
        mediumCode: 'online_instagram_influencer',
        expectedServices: 4,
    },
    {
        inventoryCode: 'inv_radio_hamburg',
        inventoryLabel: 'Radio Hamburg',
        mediumLabel: 'Online Instagram (Influencer)',
        mediumCode: 'online_instagram_influencer',
        expectedServices: 4,
    },
    {
        inventoryCode: 'inv_rock_antenne_hamburg',
        inventoryLabel: 'ROCK ANTENNE Hamburg',
        mediumLabel: 'Online Instagram (Influencer)',
        mediumCode: 'online_instagram_influencer',
        expectedServices: 4,
    },
    {
        inventoryCode: 'inv_80er_90er_oldie_antenne_hamburg',
        inventoryLabel: '80er 90er OLDIE ANTENNE Hamburg',
        mediumLabel: 'Online TikTok',
        mediumCode: 'online_tiktok',
        expectedServices: 3,
    },
    {
        inventoryCode: 'inv_caravan_fm',
        inventoryLabel: 'CARAVAN.fm',
        mediumLabel: 'Online TikTok',
        mediumCode: 'online_tiktok',
        expectedServices: 3,
    },
    {
        inventoryCode: 'inv_radio_hamburg',
        inventoryLabel: 'Radio Hamburg',
        mediumLabel: 'Online TikTok',
        mediumCode: 'online_tiktok',
        expectedServices: 3,
    },
];

const PLATFORM_WORKFLOWS = [
    {
        id: 'AT-14-FB',
        label: 'Online Facebook',
        servicePreference: 'Paket',
        withExtras: true,
    },
    {
        id: 'AT-14-IG',
        label: 'Online Instagram',
        servicePreference: 'Post',
        withExtras: false,
    },
    {
        id: 'AT-14-IGI',
        label: 'Online Instagram (Influencer)',
        servicePreference: 'Post',
        withExtras: false,
    },
    {
        id: 'AT-14-TT',
        label: 'Online TikTok',
        servicePreference: 'Video',
        withExtras: false,
    },
] as const;

mkdirSync(screenshotDir, { recursive: true });
if (existsSync(resultPath)) {
    copyFileSync(
        resultPath,
        path.join(
            artifactDir,
            `browser-results-historical-${new Date().toISOString().replace(/[:.]/g, '-')}.json`,
        ),
    );
}
for (const name of readdirSync(screenshotDir)) {
    if (name.endsWith('.png')) {
        unlinkSync(path.join(screenshotDir, name));
    }
}

async function shot(page: Page, name: string) {
    await page.screenshot({
        path: path.join(screenshotDir, name),
        fullPage: true,
    });
}

async function login(page: Page, email: string) {
    if (
        activeEmail === email &&
        !new URL(page.url()).pathname.includes('/login')
    ) {
        return;
    }
    await page.context().clearCookies();
    activeEmail = null;
    await page.goto('/login');
    await expect(page.locator('#email')).toBeVisible();
    await page.locator('#email').fill(email);
    await page.locator('#password').fill('password');
    await page.locator('[data-test="login-button"]').click();
    await page.waitForFunction(
        () => !window.location.pathname.includes('/login'),
        undefined,
        { timeout: 30_000 },
    );
    activeEmail = email;
}

async function runCase(
    page: Page,
    id: string,
    title: string,
    screenshots: string[],
    callback: () => Promise<string | void>,
) {
    try {
        const details = await callback();
        results.push({
            id,
            title,
            status: 'PASS',
            details: details ?? 'Erwartete UI sichtbar.',
            screenshots,
        });
    } catch (error) {
        const existingScreenshots = screenshots.filter((name) =>
            existsSync(path.join(screenshotDir, name)),
        );
        if (existingScreenshots.length === 0) {
            const failureName = `${id.replace(/[^A-Za-z0-9-]/g, '-')}-blocked.png`;
            await shot(page, failureName).catch(() => undefined);
            existingScreenshots.push(failureName);
        }
        results.push({
            id,
            title,
            status: 'FAIL',
            details: error instanceof Error ? error.message : String(error),
            screenshots: existingScreenshots,
        });
        // Weiterlaufen, damit der Abnahmereport alle Pflichtfälle sammelt;
        // Exit-Code scheitert am finalen expect(FAIL === []).
    }
}

async function waitForPreview(page: Page) {
    await expect(page.locator('[data-test="preview-loading"]')).toHaveCount(0, {
        timeout: 30_000,
    });
    await expect(
        page.locator('[data-test="preview-net-total"]').first(),
    ).toContainText(/€/);
}

async function openWizardStep(page: Page, name: string) {
    await page.getByRole('button', { name }).click();
}

async function fillFreitextCustomer(page: Page, name: string) {
    const search = page.locator('[data-test="crm-customer-search"]');
    if (await search.isVisible().catch(() => false)) {
        await search.fill(name);
        const freitext = page.locator('[data-test="crm-customer-use-freitext"]');
        if (await freitext.isVisible().catch(() => false)) {
            await freitext.click();
        }
    }
}

async function saveCalculationMandatory(page: Page): Promise<void> {
    await openWizardStep(page, '4. Zusammenfassung');
    await waitForPreview(page);
    const save = page.locator('[data-test="wizard-save"]');
    await expect(save, 'Speichern muss für Pflichtfall aktiv sein').toBeEnabled({
        timeout: 30_000,
    });
    await save.click();
    await expect(page).toHaveURL(/\/kalkulationen\/\d+$/, { timeout: 60_000 });
}

async function handoffToDispo(page: Page): Promise<void> {
    await openWizardStep(page, '4. Zusammenfassung');
    await waitForPreview(page);
    const open = page.locator('[data-test="dispo-order-create-open"]');
    await expect(open).toBeVisible({ timeout: 30_000 });
    await open.click();
    await expect(
        page.locator('[data-test="dispo-order-create-dialog"]'),
    ).toBeVisible({ timeout: 15_000 });
    await page.locator('[data-test="dispo-order-submit"]').click();
    await expect(page).toHaveURL(/\/dispoauftraege\/\d+$/, { timeout: 60_000 });
}

async function waitForSocialServiceOptions(
    page: Page,
    minServices: number,
): Promise<void> {
    const service = page.locator('[data-test="social-line-service-type-0-0"]');
    if (!(await service.isVisible().catch(() => false))) {
        const add = page.locator('[data-test="social-add-line-0"]');
        await expect(add).toBeVisible({ timeout: 20_000 });
        await add.click();
    }
    await expect(service).toBeVisible({ timeout: 20_000 });
    // Placeholder + Leistungsarten; nie nur auf >0 warten (Race mit Async-Metadaten).
    await expect
        .poll(async () => service.locator('option').count(), {
            timeout: 30_000,
        })
        .toBeGreaterThan(minServices);
}

async function selectSocialService(
    page: Page,
    preferredLabel?: string,
): Promise<string> {
    const service = page.locator('[data-test="social-line-service-type-0-0"]');
    await waitForSocialServiceOptions(page, 1);
    const options = service.locator('option');
    const count = await options.count();
    expect(count, 'Mindestens eine Leistungsart muss wählbar sein').toBeGreaterThan(
        1,
    );

    if (preferredLabel) {
        const preferred = options.filter({ hasText: preferredLabel }).first();
        if ((await preferred.count()) > 0) {
            const value = await preferred.getAttribute('value');
            expect(value).toBeTruthy();
            await service.selectOption(value!);
            return preferredLabel;
        }
    }

    const firstValue = await options.nth(1).getAttribute('value');
    const firstLabel = (await options.nth(1).textContent())?.trim() ?? '';
    expect(firstValue).toBeTruthy();
    await service.selectOption(firstValue!);
    return firstLabel;
}

async function openSocialPosition(
    page: Page,
    inventoryCode: string,
    inventoryLabel: string,
    mediumLabel: string,
    campaign: string,
) {
    await page.goto('/kalkulationen/neu');
    await fillFreitextCustomer(page, 'PO-ABNAHME Social');
    await page.getByLabel('Kampagne').fill(campaign);
    await openWizardStep(page, '2. Werbeelemente');
    await ensureWizardInventorySelected(page, 0, {
        code: inventoryCode,
        label: inventoryLabel,
    });
    await page
        .locator('[data-test="position-medium-0"]')
        .selectOption({ label: mediumLabel });
    await expect(
        page.locator('[data-test="social-media-editor-0"]'),
    ).toBeVisible({ timeout: 30_000 });
}

async function captureTechnicalFindings(page: Page) {
    const body = await page.locator('body').innerText().catch(() => '');
    const matches = body.match(
        /(validation\.[\w.]+|SQLSTATE\[[^\]]+\]|Undefined (?:variable|index)|Stack trace)/gi,
    );
    for (const match of matches ?? []) {
        uiFindings.add(`Technische Fehlermeldung sichtbar: ${match}`);
    }
}

function euroAmount(text: string): number | null {
    const match = text.replace(/\s/g, '').match(/(\d{1,3}(?:\.\d{3})*,\d{2})/);
    if (!match) {
        return null;
    }
    return Number(match[1].replace(/\./g, '').replace(',', '.'));
}

test.describe.configure({ mode: 'serial' });

test.describe('WP-P2-07 PO-Abnahme auf laufender Instanz', () => {
    test.setTimeout(900_000);

    test.afterAll(() => {
        const screenshots = readdirSync(screenshotDir)
            .filter((name) => name.endsWith('.png'))
            .sort();
        const pass = results.filter((result) => result.status === 'PASS').length;
        const fail = results.length - pass;

        writeFileSync(
            resultPath,
            `${JSON.stringify(
                {
                    workPackage: 'WP-P2-07',
                    phase: 'ui-workflow-closure',
                    generatedAt: new Date().toISOString(),
                    baseURL:
                        process.env.WP_P2_07_BASE_URL ??
                        'http://127.0.0.1:8091',
                    databasePolicy:
                        'Keine direkten DB-Zugriffe; insbesondere keine Schreibzugriffe auf dispo_mat_core.',
                    summary: { pass, fail, total: results.length },
                    cases: results,
                    screenshots,
                    uiFindings: [...uiFindings],
                },
                null,
                2,
            )}\n`,
            'utf8',
        );
    });

    test('repräsentative Browser-Abnahme inkl. Pflichtnachweise', async ({
        page,
    }) => {
        page.on('pageerror', (error) => {
            uiFindings.add(`Browserfehler: ${error.message}`);
        });

        await runCase(
            page,
            'AT-ENV',
            'Sales-Login und Dashboard',
            ['AT-ENV-dashboard.png'],
            async () => {
                await page.goto('/login');
                const englishLabels = [
                    'Email address',
                    'Password',
                    'Remember me',
                    'Log in',
                ];
                const visibleEnglish: string[] = [];
                for (const label of englishLabels) {
                    if (
                        await page
                            .getByText(label, { exact: true })
                            .first()
                            .isVisible()
                            .catch(() => false)
                    ) {
                        visibleEnglish.push(label);
                    }
                }
                if (visibleEnglish.length > 0) {
                    uiFindings.add(
                        `Login ist nicht vollständig deutsch: ${visibleEnglish.join(', ')}.`,
                    );
                }
                await login(page, 'sales@example.com');
                await page.goto('/dashboard');
                await expect(page.locator('h1').first()).toBeVisible();
                await shot(page, 'AT-ENV-dashboard.png');
                return 'Sales-Login erfolgreich; Dashboard erreichbar.';
            },
        );

        await runCase(
            page,
            'AT-01',
            'Spot Classic Average inkl. Spotproduktion 600 → 23.448',
            [
                'AT-01-preview.png',
                'AT-01-saved.png',
                'AT-01-reopened.png',
                'AT-01-dispo.png',
            ],
            async () => {
                await login(page, 'sales@example.com');
                await page.goto('/kalkulationen/neu');
                await fillFreitextCustomer(page, 'PO-ABNAHME AT-01');
                await page
                    .getByLabel('Kampagne')
                    .fill('PO-ABNAHME-P2-07 AT-01-PROD');
                await openWizardStep(page, '2. Werbeelemente');
                await ensureWizardInventorySelected(page, 0, {
                    code: 'inv_radio_hamburg',
                    label: 'Radio Hamburg',
                });
                await page
                    .locator('[data-test="position-medium-0"]')
                    .selectOption({ label: 'Werbespot' });
                const average = page.locator(
                    '[data-test="calculation-method-radio-0-average"]',
                );
                if (!(await average.isChecked())) {
                    await average.check();
                }
                await page
                    .locator('[data-test="position-price-year-0"]')
                    .selectOption('2027');
                await page
                    .locator('[data-test="position-length-seconds-0"]')
                    .fill('20');
                await page
                    .locator('[data-test="range-start-0-0"]')
                    .selectOption('6');
                await page
                    .locator('[data-test="range-end-0-0"]')
                    .selectOption('18');
                await page
                    .locator('[data-test="range-day-0-0"]')
                    .selectOption('mo_fr');
                await page.locator('[data-test="range-spots-0-0"]').fill('40');
                await waitForPreview(page);

                // Produktion liegt fachlich auf Schritt 3 (Konditionen), nicht auf Werbeelemente.
                await openWizardStep(page, '3. Konditionen');
                const addProduction = page.locator(
                    '[data-test="production-add-0"]',
                );
                await expect(
                    addProduction,
                    'Spotproduktion muss für Spot Classic × Average angeboten werden',
                ).toBeVisible({ timeout: 20_000 });
                await addProduction.click();
                await page
                    .locator('[data-test="production-label-0-0"]')
                    .fill('PO-ABNAHME Spotproduktion');
                await page
                    .locator('[data-test="production-quantity-0-0"]')
                    .fill('1');
                await expect(
                    page.locator('[data-test="production-unit-price-0-0"]'),
                ).toHaveValue(/600/, { timeout: 30_000 });

                await page.locator('[data-test="order_discounts-add"]').click();
                await page
                    .locator('[data-test="order_discounts-percent-0"]')
                    .fill('20');
                await page.locator('[data-test="ae-enabled"]').check();
                await waitForPreview(page);

                await openWizardStep(page, '4. Zusammenfassung');
                await waitForPreview(page);
                const netText = await page
                    .locator('[data-test="preview-net-total"]')
                    .first()
                    .innerText();
                const net = euroAmount(netText);
                expect(
                    net,
                    `Gesamtinvestment muss 23448 sein, war ${netText}`,
                ).toBe(23448);
                await shot(page, 'AT-01-preview.png');

                await saveCalculationMandatory(page);
                await shot(page, 'AT-01-saved.png');

                await page.reload();
                await openWizardStep(page, '3. Konditionen');
                await expect(
                    page.locator('[data-test="production-line-0-0"]'),
                ).toBeVisible();
                await expect(
                    page.locator('[data-test="production-unit-price-0-0"]'),
                ).toHaveValue(/600/);
                await page
                    .locator('[data-test="production-label-0-0"]')
                    .fill('PO-ABNAHME Spotproduktion edit');
                await waitForPreview(page);
                await shot(page, 'AT-01-reopened.png');

                await handoffToDispo(page);
                await shot(page, 'AT-01-dispo.png');
                return 'Produktion UI auf Konditionen; Standardpreis 600; N/N 23448; Save/Reopen/Edit/Dispo PASS.';
            },
        );

        await runCase(
            page,
            'AT-EXISTING',
            'Bestehende Kalkulation K-2026-00010',
            ['AT-EXISTING-K-2026-00010.png'],
            async () => {
                await login(page, 'sales@example.com');
                await page.goto('/kalkulationen');
                const link = page.getByRole('link', {
                    name: 'K-2026-00010',
                    exact: true,
                });
                await expect(link).toBeVisible();
                const href = await link.getAttribute('href');
                expect(href).toBeTruthy();
                await page.goto(href!);
                await openWizardStep(page, '2. Werbeelemente');
                await expect(
                    page.locator('[data-test="calculation-method-selector-0"]'),
                ).toContainText(/Durchschnitt|Average/i);
                await shot(page, 'AT-EXISTING-K-2026-00010.png');
                return 'K-2026-00010 geöffnet; Spot-/Average-Werte sichtbar.';
            },
        );

        await runCase(
            page,
            'AT-08',
            'Online Audio TKP Workflow',
            ['AT-08-oa-preview.png', 'AT-08-oa-saved.png', 'AT-08-oa-dispo.png'],
            async () => {
                await login(page, 'sales@example.com');
                await page.goto('/kalkulationen/neu');
                await fillFreitextCustomer(page, 'PO-ABNAHME OA');
                await page
                    .getByLabel('Kampagne')
                    .fill('PO-ABNAHME-P2-07 AT-08-OA');
                await openWizardStep(page, '2. Werbeelemente');
                await ensureWizardInventorySelected(page, 0, {
                    code: 'inv_more_kombi_online_audio',
                    label: 'MORE-Kombi Online Audio',
                });
                await page
                    .locator('[data-test="position-medium-0"]')
                    .selectOption({ label: 'Pre-Stream' });
                await expect(
                    page.locator('[data-test="oa-tkp-editor-0"]'),
                ).toBeVisible({ timeout: 30_000 });
                await page
                    .locator('[data-test="oa-tkp-price-year-0"]')
                    .selectOption('2027');
                await expect(page.getByText('56,0000 €').first()).toBeVisible({
                    timeout: 30_000,
                });
                await page
                    .locator('[data-test="oa-tkp-impressions-0"]')
                    .fill('100000');
                // Basis-TKP ist Anwendereingabe; Listen-TKP 56 als unabhängiger Sollwert.
                await page.locator('[data-test="oa-tkp-basis-0"]').fill('56.0000');
                await waitForPreview(page);
                await expect(
                    page.locator('[data-test="oa-tkp-final-0"]'),
                ).toContainText(/56/);
                const netText = await page
                    .locator('[data-test="preview-net-total"]')
                    .first()
                    .innerText();
                const net = euroAmount(netText);
                expect(net, `OA N/N Soll 5600, war ${netText}`).toBe(5600);
                await shot(page, 'AT-08-oa-preview.png');
                await saveCalculationMandatory(page);
                await shot(page, 'AT-08-oa-saved.png');
                await page.reload();
                await openWizardStep(page, '2. Werbeelemente');
                await expect(
                    page.locator('[data-test="oa-tkp-impressions-0"]'),
                ).toHaveValue('100000');
                await handoffToDispo(page);
                await shot(page, 'AT-08-oa-dispo.png');
                return 'OA Pre-Stream 2027: 100000 Imp × TKP 56 = 5600; Save/Reopen/Dispo PASS.';
            },
        );

        await runCase(
            page,
            'AT-13',
            'BAR-07 Gegengeschäftsfilter',
            [
                'AT-13-calculations-all.png',
                'AT-13-calculations-barter.png',
                'AT-13-calculations-regular.png',
            ],
            async () => {
                await login(page, 'sales@example.com');
                await page.goto('/kalkulationen');
                const filter = page.locator(
                    '[data-test="calculations-filter-trade-type"]',
                );
                if (!(await filter.isVisible().catch(() => false))) {
                    await shot(page, 'AT-13-calculations-all.png');
                    throw new Error(
                        'BAR-07 nicht abnehmbar: Gegengeschäftsfilter fehlt auf /kalkulationen.',
                    );
                }
                for (const [value, name] of [
                    ['all', 'AT-13-calculations-all.png'],
                    ['barter', 'AT-13-calculations-barter.png'],
                    ['regular', 'AT-13-calculations-regular.png'],
                ] as const) {
                    await filter.selectOption(value);
                    await expect(filter).toHaveValue(value);
                    await expect(
                        page.locator(
                            '[data-test="calculations-filtered-totals"]',
                        ),
                    ).toBeVisible();
                    await shot(page, name);
                }
                return 'Alle drei Filterzustände sichtbar und dokumentiert.';
            },
        );

        await runCase(
            page,
            'AT-14-COMBOS',
            '15 Social Inventar×Medium Leistungsarten',
            ['AT-14-combos.png'],
            async () => {
                await login(page, 'sales@example.com');
                const verified: string[] = [];
                for (const combo of SOCIAL_COMBOS) {
                    await openSocialPosition(
                        page,
                        combo.inventoryCode,
                        combo.inventoryLabel,
                        combo.mediumLabel,
                        `PO-ABNAHME-P2-07 COMBOS ${combo.mediumCode}`,
                    );
                    await waitForSocialServiceOptions(
                        page,
                        combo.expectedServices,
                    );
                    const count = await page
                        .locator(
                            '[data-test="social-line-service-type-0-0"] option',
                        )
                        .count();
                    // options = placeholder + services
                    expect(
                        count - 1,
                        `${combo.inventoryCode}×${combo.mediumCode}`,
                    ).toBe(combo.expectedServices);
                    verified.push(
                        `${combo.inventoryCode}×${combo.mediumCode}=${combo.expectedServices}`,
                    );
                }
                await shot(page, 'AT-14-combos.png');
                return `15/15 Kombinationen mit erwarteter Leistungsartenanzahl: ${verified.join('; ')}`;
            },
        );

        for (const platform of PLATFORM_WORKFLOWS) {
            await runCase(
                page,
                platform.id,
                `Social Plattform-Workflow ${platform.label}`,
                [
                    `${platform.id}-preview.png`,
                    `${platform.id}-saved.png`,
                    `${platform.id}-dispo.png`,
                ],
                async () => {
                    await login(page, 'sales@example.com');
                    await openSocialPosition(
                        page,
                        'inv_radio_hamburg',
                        'Radio Hamburg',
                        platform.label,
                        `PO-ABNAHME-P2-07 ${platform.id}`,
                    );
                    const chosen = await selectSocialService(
                        page,
                        platform.servicePreference,
                    );
                    await page
                        .locator('[data-test="social-line-quantity-0-0"]')
                        .fill('1');
                    await page
                        .locator('[data-test="social-line-unit-price-0-0"]')
                        .fill('250.00');
                    await expect(
                        page.locator('[data-test="social-line-0-0"]'),
                    ).toContainText(/Individuell|Individual/i);

                    if (platform.withExtras) {
                        await page
                            .locator('[data-test="social-booster-amount-0"]')
                            .fill('150');
                        await page
                            .locator('[data-test="social-add-production-0"]')
                            .click();
                        await page
                            .locator(
                                '[data-test="social-production-label-0-0"]',
                            )
                            .fill('Produktion');
                        await page
                            .locator(
                                '[data-test="social-production-unit-price-0-0"]',
                            )
                            .fill('200');
                    }

                    await waitForPreview(page);
                    await shot(page, `${platform.id}-preview.png`);
                    await saveCalculationMandatory(page);
                    await shot(page, `${platform.id}-saved.png`);
                    await page.reload();
                    await openWizardStep(page, '2. Werbeelemente');
                    await expect(
                        page.locator('[data-test="social-media-editor-0"]'),
                    ).toBeVisible({ timeout: 30_000 });
                    await expect(
                        page.locator(
                            '[data-test="social-line-unit-price-0-0"]',
                        ),
                    ).toHaveValue(/250/);
                    await handoffToDispo(page);
                    await shot(page, `${platform.id}-dispo.png`);
                    return `${platform.label}: Leistungsart „${chosen}“, Individualpreis, Save/Reopen/Dispo PASS${platform.withExtras ? ', inkl. Booster/Zusatzkosten' : ''}.`;
                },
            );
        }

        const roles = [
            {
                id: 'AT-ROLE-DISPOSITION',
                email: 'disposition@example.com',
                name: 'disposition',
                admin: false,
            },
            {
                id: 'AT-ROLE-PM',
                email: 'pm@example.com',
                name: 'pm',
                admin: false,
            },
            {
                id: 'AT-ROLE-MANAGEMENT',
                email: 'management@example.com',
                name: 'management',
                admin: true,
            },
            {
                id: 'AT-ROLE-ADMIN',
                email: 'admin@example.com',
                name: 'admin',
                admin: true,
            },
        ] as const;

        for (const role of roles) {
            const screenshot = `${role.id}-navigation.png`;
            await runCase(
                page,
                role.id,
                `Navigation Rolle ${role.name}`,
                [screenshot],
                async () => {
                    await login(page, role.email);
                    await page.goto('/dashboard');
                    await expect(page.locator('h1').first()).toBeVisible();
                    const adminLink = page.getByRole('link', {
                        name: 'Administration',
                        exact: true,
                    });
                    if (role.admin) {
                        await expect(adminLink).toBeVisible();
                    } else if ((await adminLink.count()) > 0) {
                        await shot(page, screenshot);
                        throw new Error(
                            `${role.name} sieht den Administrationslink; erwartet war kein Zugriff.`,
                        );
                    }
                    await shot(page, screenshot);
                    return role.admin
                        ? 'Administration sichtbar (Vertrag Admin|Management).'
                        : 'Keine Administration in der Navigation sichtbar.';
                },
            );
        }

        await runCase(
            page,
            'AT-18-20-MAP',
            'Dispo-Workflow-Zuordnung und Statussicht',
            ['AT-18-19-dispo-status-actions.png'],
            async () => {
                await login(page, 'disposition@example.com');
                await page.goto('/dispoauftraege');
                await expect(
                    page.locator('[data-test="dispo-orders-table"]'),
                ).toBeVisible();
                const orderLink = page
                    .locator(
                        '[data-test="dispo-orders-table"] a[href^="/dispoauftraege/"]',
                    )
                    .first();
                await expect(orderLink).toBeVisible();
                const href = await orderLink.getAttribute('href');
                expect(href).toBeTruthy();
                await page.goto(href!);
                await expect(page).toHaveURL(/\/dispoauftraege\/\d+$/);
                await expect(
                    page
                        .locator('[data-test="dispo-order-status-badge"]')
                        .first(),
                ).toBeVisible();
                const actions = page.locator(
                    '[data-test^="dispo-order-status-action-"]',
                );
                const actionCount = await actions.count();
                await shot(page, 'AT-18-19-dispo-status-actions.png');
                return [
                    `Dispoauftrag geöffnet; ${actionCount} Status-Aktion(en) sichtbar.`,
                    'Vollständige Workflow-Nachweise: dispo-order-approval, dispo-order-revision, bl-p8-02a..e, bl-p9-01a/b/c, po-auth-special-approve, po-calc-tkp-d3d4 (Material).',
                    'Abnahmeinstanz zeigt Statusmodell; Seed-Fläche für alle Übergänge nicht vollständig vorhanden – CI-E2E bleibt maßgeblich für AT-18–20.',
                ].join(' ');
            },
        );

        await captureTechnicalFindings(page);
        expect(
            results.filter((result) => result.status === 'FAIL'),
            'PO-Abnahme enthält fachliche FAIL-Fälle; Details stehen in browser-results.json.',
        ).toEqual([]);
    });
});
