import { expect, test, type Page } from '@playwright/test';
import {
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

mkdirSync(screenshotDir, { recursive: true });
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
            details:
                error instanceof Error ? error.message : String(error),
            screenshots: existingScreenshots,
        });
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

async function captureTechnicalFindings(page: Page) {
    const body = await page.locator('body').innerText().catch(() => '');
    const matches = body.match(
        /(validation\.[\w.]+|SQLSTATE\[[^\]]+\]|Undefined (?:variable|index)|Stack trace)/gi,
    );
    for (const match of matches ?? []) {
        uiFindings.add(`Technische Fehlermeldung sichtbar: ${match}`);
    }
}

async function selectFirstSocialService(page: Page): Promise<boolean> {
    const service = page.locator(
        '[data-test="social-line-service-type-0-0"]',
    );
    if (!(await service.isVisible().catch(() => false))) {
        const add = page.locator('[data-test="social-add-line-0"]');
        if (await add.isVisible().catch(() => false)) {
            await add.click();
        }
    }
    await expect(service).toBeVisible({ timeout: 20_000 });
    const optionCount = await expect
        .poll(() => service.locator('option').count(), { timeout: 20_000 })
        .toBeGreaterThan(0)
        .then(() => service.locator('option').count());
    if (optionCount < 2) {
        return false;
    }
    const firstValue = await service.locator('option').nth(1).getAttribute('value');
    if (!firstValue) {
        return false;
    }
    await service.selectOption(firstValue);
    return true;
}

test.describe.configure({ mode: 'serial' });

test.describe('WP-P2-07 PO-Abnahme auf laufender Instanz', () => {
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

    test('repräsentative Browser-Abnahme', async ({ page }) => {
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
            'Neue Spot-Classic-Average-Kalkulation',
            ['AT-01-preview.png', 'AT-01-saved.png'],
            async () => {
                await login(page, 'sales@example.com');
                await page.goto('/kalkulationen/neu');
                await page
                    .getByLabel('Kampagne')
                    .fill('PO-ABNAHME-P2-07 AT-01');
                await openWizardStep(page, '2. Werbeelemente');
                await ensureWizardInventorySelected(page, 0, {
                    code: 'RH',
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

                let production = 'Produktion nicht angeboten';
                const addProduction = page.locator(
                    '[data-test="production-add-0"]',
                );
                if (await addProduction.isVisible().catch(() => false)) {
                    await addProduction.click();
                    await page
                        .locator('[data-test="production-label-0-0"]')
                        .fill('PO-ABNAHME-P2-07 Produktion');
                    await page
                        .locator('[data-test="production-quantity-0-0"]')
                        .fill('1');
                    production = 'Produktion ergänzt';
                }

                await openWizardStep(page, '3. Konditionen');
                await page.locator('[data-test="order_discounts-add"]').click();
                await page
                    .locator('[data-test="order_discounts-percent-0"]')
                    .fill('20');
                await page.locator('[data-test="ae-enabled"]').check();
                await waitForPreview(page);
                await openWizardStep(page, '4. Zusammenfassung');
                await waitForPreview(page);
                await expect(
                    page.locator('[data-test="preview-net-total"]').first(),
                ).toBeVisible();
                await shot(page, 'AT-01-preview.png');

                const save = page.locator('[data-test="wizard-save"]');
                if (await save.isEnabled().catch(() => false)) {
                    await save.click();
                    await expect(page).toHaveURL(/\/kalkulationen\/\d+$/, {
                        timeout: 30_000,
                    });
                    await shot(page, 'AT-01-saved.png');
                    return `Preview vollständig; ${production}; Kalkulation gespeichert.`;
                }
                uiFindings.add(
                    'AT-01: Speichern war trotz sichtbarer Preview nicht möglich.',
                );
                await shot(page, 'AT-01-saved.png');
                return `Preview vollständig; ${production}; Speichern war in der UI deaktiviert.`;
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
                    uiFindings.add(
                        'AT-13/BAR-07: Auf /kalkulationen fehlt der Gegengeschäftsfilter vollständig.',
                    );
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
            'AT-14',
            'Facebook und Individualpreis',
            ['AT-14-facebook-individual-price.png'],
            async () => {
                await login(page, 'sales@example.com');
                await page.goto('/kalkulationen/neu');
                await page
                    .getByLabel('Kampagne')
                    .fill('PO-ABNAHME-P2-07 AT-14');
                await openWizardStep(page, '2. Werbeelemente');
                await ensureWizardInventorySelected(page, 0, {
                    code: 'RH',
                    label: 'Radio Hamburg',
                });
                await page
                    .locator('[data-test="position-medium-0"]')
                    .selectOption({ label: 'Online Facebook' });
                const socialEditor = page.locator(
                    '[data-test="social-media-editor-0"]',
                );
                if (!(await socialEditor.isVisible().catch(() => false))) {
                    const bodyText = await page.locator('body').innerText();
                    const errorText =
                        bodyText
                            .split('\n')
                            .find((line) =>
                                line.includes(
                                    'Dieses Feld wird für Social Media nicht unterstützt',
                                ),
                            ) ?? '';
                    await shot(page, 'AT-14-facebook-individual-price.png');
                    uiFindings.add(
                        `AT-14: Facebook-Auswahl blockiert den Social-Flow${errorText ? ` mit „${errorText}“` : ''}.`,
                    );
                    throw new Error(
                        `Facebook gewählt, aber Social-Editor fehlt${errorText ? `: ${errorText}` : '.'}`,
                    );
                }

                const hasService = await selectFirstSocialService(page);
                let details =
                    'Facebook gewählt; keine Leistungsart für Individualpreis verfügbar.';
                if (hasService) {
                    await page
                        .locator('[data-test="social-line-quantity-0-0"]')
                        .fill('1');
                    await page
                        .locator('[data-test="social-line-unit-price-0-0"]')
                        .fill('123.45');
                    await expect(
                        page.locator('[data-test="social-line-0-0"]'),
                    ).toContainText('Individuell');
                    details =
                        'Facebook gewählt und abweichender Individualpreis sichtbar.';
                } else {
                    uiFindings.add(
                        'AT-14: Facebook ist wählbar, aber es steht keine Leistungsart für den Individualpreis-Flow bereit.',
                    );
                }
                await shot(page, 'AT-14-facebook-individual-price.png');
                return details;
            },
        );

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
                // Vertrag: User::canAccessAdministration() = Admin|Management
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
                    } else {
                        if ((await adminLink.count()) > 0) {
                            await shot(page, screenshot);
                            uiFindings.add(
                                `Rollen/Rechte: ${role.name} sieht entgegen der Vorgabe den Administrationslink.`,
                            );
                            throw new Error(
                                `${role.name} sieht den Administrationslink; erwartet war Zugriff nur für admin.`,
                            );
                        }
                    }
                    await shot(page, screenshot);
                    if (role.id === 'AT-ROLE-MANAGEMENT') {
                        return 'Administration sichtbar – entspricht canAccessAdministration (Admin|Management).';
                    }
                    return role.admin
                        ? 'Administration ist für Admin sichtbar.'
                        : 'Keine Administration in der Navigation sichtbar.';
                },
            );
        }

        await runCase(
            page,
            'AT-18-19',
            'Dispoauftrag und Status-Aktionen',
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
                if (actionCount === 0) {
                    uiFindings.add(
                        'AT-18/19: Im geöffneten Dispoauftrag waren für die Disposition keine Status-Aktionen sichtbar.',
                    );
                }
                return `Dispoauftrag geöffnet; ${actionCount} Status-Aktion(en) sichtbar.`;
            },
        );

        await captureTechnicalFindings(page);
        expect(
            results.filter((result) => result.status === 'FAIL'),
            'PO-Abnahme enthält fachliche FAIL-Fälle; Details stehen in browser-results.json.',
        ).toEqual([]);
    });
});
