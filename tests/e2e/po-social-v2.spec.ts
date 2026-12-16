import { execFileSync } from 'node:child_process';
import { mkdirSync, readFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { expect, test, type Page } from '@playwright/test';

/**
 * SOCIAL-V2 Browsernachweise (isoliert, Port 8092).
 * Deckt Admin- und Calculator-Workflows; S4-Referenz 1.500 EUR zusätzlich Feature-Test.
 */
const root = path.resolve(
    path.dirname(fileURLToPath(import.meta.url)),
    '../..',
);
const fixturePath = path.join(root, 'database/e2e-social-media-wp-p2-03.json');
const e2eDb = path.join(root, 'database/e2e-social-v2.sqlite');
const shotDir = path.join(
    root,
    'docs/readiness/artifacts/po-go-social-v2-2026-12-16/screenshots',
);

type Fixture = {
    medium: { id: number; code: string; name: string };
    inventory: { id: number; code: string; name: string };
    service_type: { id: number; code: string; name: string };
    reel_service_type: { id: number; code: string; name: string };
    influencer_active: { id: number; display_name: string };
    influencer_inactive: { id: number; display_name: string };
    booster_story: { amount: string };
    booster_reel: { amount: string };
};

function loadFixture(): Fixture {
    return JSON.parse(readFileSync(fixturePath, 'utf8')) as Fixture;
}

function sqliteScalar(
    sql: string,
    params: Array<string | number> = [],
): string {
    const php = [
        '$pdo = new PDO("sqlite:" . getenv("SOC_E2E_DB"));',
        '$st = $pdo->prepare(getenv("SOC_E2E_SQL"));',
        '$params = json_decode(getenv("SOC_E2E_PARAMS"), true);',
        '$st->execute($params);',
        '$val = $st->fetchColumn();',
        'echo $val === false || $val === null ? "" : (string) $val;',
    ].join('');

    return execFileSync('php', ['-r', php], {
        encoding: 'utf8',
        env: {
            ...process.env,
            SOC_E2E_DB: e2eDb,
            SOC_E2E_SQL: sql,
            SOC_E2E_PARAMS: JSON.stringify(params),
        },
    }).trim();
}

async function login(page: Page, email: string) {
    await page.context().clearCookies();
    await page.goto('/login');
    await page.locator('#email').fill(email);
    await page.locator('#password').fill('password');
    await page.locator('[data-test="login-button"]').click();
    await page.waitForFunction(
        () => !window.location.pathname.includes('/login'),
        undefined,
        { timeout: 30_000 },
    );
}

async function waitForPreview(page: Page) {
    await expect(page.locator('[data-test="preview-loading"]')).toHaveCount(0, {
        timeout: 30_000,
    });
}

async function waitForSchemaReady(page: Page) {
    await expect(page.locator('[data-test="wizard-schema-loading"]')).toHaveCount(
        0,
        { timeout: 60_000 },
    );
}

async function selectInventory(page: Page, inventoryCode: string) {
    const expand = page.locator('[data-test="position-inventory-expand-0"]');
    if (await expand.isVisible()) {
        await expand.click();
    }
    await page
        .locator(`[data-test="position-inventory-tile-0-${inventoryCode}"]`)
        .click();
}

async function openSocialEditor(page: Page, fixture: Fixture) {
    await page.goto('/kalkulationen/neu');
    await page.locator('[data-test="crm-customer-search"]').fill('Social V2 E2E');
    await page.locator('[data-test="crm-customer-use-freitext"]').click();
    await page.getByRole('button', { name: '2. Werbeelemente' }).click();
    await selectInventory(page, fixture.inventory.code);
    await page
        .locator('[data-test="position-medium-0"]')
        .selectOption({ label: fixture.medium.name });
    await expect(
        page.locator('[data-test="social-media-editor-0"]'),
    ).toBeVisible({ timeout: 30_000 });
}

async function ensureLine(page: Page) {
    const first = page.locator('[data-test="social-line-service-type-0-0"]');
    if (!(await first.isVisible().catch(() => false))) {
        await page.locator('[data-test="social-add-line-0"]').click();
    }
    await expect(first).toBeVisible({ timeout: 30_000 });
    await expect
        .poll(async () => first.locator('option').count(), { timeout: 30_000 })
        .toBeGreaterThan(1);
}

async function shot(page: Page, name: string) {
    mkdirSync(shotDir, { recursive: true });
    await page.screenshot({
        path: path.join(shotDir, `${name}.png`),
        fullPage: true,
    });
}

async function saveCalculation(page: Page): Promise<number> {
    await page.getByRole('button', { name: '4. Zusammenfassung' }).click();
    await waitForPreview(page);
    await waitForSchemaReady(page);

    const saveResponse = page.waitForResponse(
        (response) => {
            const request = response.request();
            const pathname = new URL(request.url()).pathname;
            return (
                request.method() === 'POST' &&
                /\/kalkulationen\/?$/.test(pathname) &&
                response.status() < 400
            );
        },
        { timeout: 60_000 },
    );
    await page.locator('[data-test="wizard-save"]').click();
    await saveResponse;
    await expect(page).toHaveURL(/\/kalkulationen\/\d+$/, { timeout: 60_000 });
    const calcId = Number(
        page.url().match(/\/kalkulationen\/(\d+)/)?.[1] ?? '0',
    );
    expect(calcId).toBeGreaterThan(0);
    return calcId;
}

test.describe.configure({ mode: 'serial' });

test.describe('SOCIAL-V2 Browser', () => {
    test('Isolation ohne mat_core', async () => {
        expect(e2eDb.includes('dispo_mat_core')).toBe(false);
        const fixture = loadFixture();
        expect(fixture.influencer_active.display_name).toContain('Aktiv');
        expect(fixture.booster_reel.amount).toBe('150.00');
        expect(fixture.booster_story.amount).toBe('50.00');
    });

    test('SOC-V2-T01/T02 Admin Influencer anlegen und zuordnen', async ({
        page,
    }) => {
        const fixture = loadFixture();
        await login(page, 'admin@example.com');
        await page.goto('/administration/influencer');
        await expect(
            page.locator('[data-test="influencer-create-form"]'),
        ).toBeVisible();
        await page
            .locator('[data-test="influencer-display-name"]')
            .fill('Browser Influencer Neu');
        await page.getByLabel(fixture.inventory.name, { exact: true }).check();
        await page.getByLabel(fixture.medium.name, { exact: true }).check();
        await page.locator('[data-test="influencer-create-submit"]').click();
        await expect(page.getByText('Browser Influencer Neu')).toBeVisible({
            timeout: 30_000,
        });
        await shot(page, 'T01-admin-influencer');
        expect(
            sqliteScalar(
                'select count(*) from influencers where display_name=?',
                ['Browser Influencer Neu'],
            ),
        ).toBe('1');
    });

    test('SOC-V2-T03/T04/T05/T06/T11/T12/T13/T17 Influencer, Line-Booster, Save', async ({
        page,
    }) => {
        const fixture = loadFixture();
        await login(page, 'sales@example.com');
        await openSocialEditor(page, fixture);
        await ensureLine(page);

        // T05: ohne Influencer möglich
        await page
            .locator('[data-test="social-line-service-type-0-0"]')
            .selectOption({ label: fixture.service_type.name });

        // T03/T04/T06: Influencer-Auswahl direkt vor Leistungen (nur aktive)
        const select = page.locator(
            '[data-test="social-influencer-select-0-0"]',
        );
        await expect(select).toBeVisible();
        const options = await select.locator('option').allTextContents();
        expect(options.join('|')).toContain(
            fixture.influencer_active.display_name,
        );
        expect(options.join('|')).not.toContain(
            fixture.influencer_inactive.display_name,
        );
        await select.selectOption({
            label: fixture.influencer_active.display_name,
        });

        await page
            .locator('[data-test="social-line-service-type-0-0"]')
            .selectOption({ label: fixture.reel_service_type.name });
        await page.locator('[data-test="social-line-quantity-0-0"]').fill('1');

        // T11/T12: Line-Booster mit Standard Reel 150
        await page.locator('[data-test="social-line-booster-add-0-0"]').click();
        await expect(
            page.locator('[data-test="social-line-booster-amount-0-0"]'),
        ).toHaveValue(/150/);

        // T13: überschreiben
        await page
            .locator('[data-test="social-line-booster-amount-0-0"]')
            .fill('100.00');

        // T14: zweite Zeile mit anderem Booster
        await page.locator('[data-test="social-add-line-0"]').click();
        await page
            .locator('[data-test="social-line-service-type-0-1"]')
            .selectOption({ label: fixture.reel_service_type.name });
        await page.locator('[data-test="social-line-quantity-0-1"]').fill('1');
        await page.locator('[data-test="social-line-booster-add-0-1"]').click();
        await page
            .locator('[data-test="social-line-booster-amount-0-1"]')
            .fill('75.00');

        await shot(page, 'T11-line-boosters');

        const calcId = await saveCalculation(page);
        await shot(page, 'T17-saved');

        expect(
            sqliteScalar(
                'select influencer_id from calculation_position_social_groups limit 1',
            ),
        ).toBe(String(fixture.influencer_active.id));

        const boosters = sqliteScalar(
            'select group_concat(cast(booster_amount as text), "|") from calculation_position_social_lines where calculation_position_id=(select id from calculation_positions where calculation_id=? limit 1) order by sort',
            [calcId],
        );
        expect(boosters).toContain('100');
        expect(boosters).toContain('75');

        // Reopen
        await page.goto(`/kalkulationen/${calcId}`);
        await page.getByRole('button', { name: '2. Werbeelemente' }).click();
        await expect(
            page.locator('[data-test="social-line-booster-amount-0-0"]'),
        ).toHaveValue(/100/);
        await expect(
            page.locator('[data-test="social-influencer-select-0-0"]'),
        ).toHaveValue(String(fixture.influencer_active.id));
        await shot(page, 'T17-reopen');
    });

    test('SOC-V2-T08/T15 Admin-Preise und freies Boosterbudget ohne Standard', async ({
        page,
    }) => {
        const fixture = loadFixture();
        await login(page, 'admin@example.com');

        await page.goto('/administration/social-preise');
        await expect(
            page.locator('[data-test="social-price-influencer"]'),
        ).toBeVisible();
        await shot(page, 'T08-admin-social-prices');

        await page.goto('/administration/social-booster-betraege');
        await expect(
            page.locator('[data-test="social-booster-price-form"]'),
        ).toBeVisible();
        await expect(
            page.locator('[data-test="social-booster-price-influencer"]'),
        ).toBeVisible();
        await shot(page, 'T08-admin-booster-prices');

        // Alle Booster-Standards entfernen → freies individuelles Budget (REV-02 / H)
        sqliteScalar('delete from social_booster_price_lists');

        await login(page, 'sales@example.com');
        await openSocialEditor(page, fixture);
        await ensureLine(page);
        await page
            .locator('[data-test="social-line-service-type-0-0"]')
            .selectOption({ label: fixture.service_type.name });
        await page.locator('[data-test="social-line-quantity-0-0"]').fill('1');
        await page.locator('[data-test="social-line-booster-add-0-0"]').click();
        const boosterInput = page.locator(
            '[data-test="social-line-booster-amount-0-0"]',
        );
        await expect(boosterInput).toBeVisible();
        await expect(boosterInput).toHaveValue('');
        await boosterInput.fill('42.50');
        await expect(boosterInput).toHaveValue('42.50');
        await boosterInput.fill('');
        await expect(boosterInput).toBeVisible();
        await boosterInput.fill('42.50');
        await shot(page, 'T15-individual-booster-no-standard');

        const calcId = await saveCalculation(page);
        expect(
            sqliteScalar(
                'select cast(booster_amount as text) from calculation_position_social_lines where calculation_position_id=(select id from calculation_positions where calculation_id=? limit 1) limit 1',
                [calcId],
            ),
        ).toContain('42.5');
    });

    test('SOC-V2-T18 Dispo-Übernahme und Anzeige', async ({ page }) => {
        const fixture = loadFixture();
        await login(page, 'sales@example.com');
        await openSocialEditor(page, fixture);
        await ensureLine(page);
        await page
            .locator('[data-test="social-influencer-select-0-0"]')
            .selectOption({
                label: fixture.influencer_active.display_name,
            });
        await page
            .locator('[data-test="social-line-service-type-0-0"]')
            .selectOption({ label: fixture.reel_service_type.name });
        await page.locator('[data-test="social-line-quantity-0-0"]').fill('1');
        await page
            .locator('[data-test="social-line-unit-price-0-0"]')
            .fill('400.00');
        await page.locator('[data-test="social-line-booster-add-0-0"]').click();
        await page
            .locator('[data-test="social-line-booster-amount-0-0"]')
            .fill('50.00');

        const calcId = await saveCalculation(page);

        await page.goto(`/kalkulationen/${calcId}`);
        await page.getByRole('button', { name: '4. Zusammenfassung' }).click();
        await waitForPreview(page);
        await expect(
            page.locator('[data-test="dispo-order-create-open"]'),
        ).toBeVisible({ timeout: 30_000 });
        await page.locator('[data-test="dispo-order-create-open"]').click();
        await expect(
            page.locator('[data-test="dispo-order-create-dialog"]'),
        ).toBeVisible({ timeout: 30_000 });
        await page.locator('[data-test="dispo-order-submit"]').click();
        await expect(page).toHaveURL(/\/dispoauftraege\/\d+$/, {
            timeout: 60_000,
        });

        await expect(
            page.getByText(fixture.influencer_active.display_name),
        ).toBeVisible({ timeout: 30_000 });
        await expect(page.getByText(/Booster/i).first()).toBeVisible();
        await shot(page, 'T18-dispo-order');

        const orderId = Number(
            page.url().match(/\/dispoauftraege\/(\d+)/)?.[1] ?? '0',
        );
        expect(orderId).toBeGreaterThan(0);
        expect(
            sqliteScalar(
                'select cast(booster_amount as text) from dispo_order_position_social_lines where dispo_order_position_id=(select id from dispo_order_positions where dispo_order_id=? limit 1) limit 1',
                [orderId],
            ),
        ).toContain('50');
    });
});
