import { mkdirSync, readFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { expect, test, type Page } from '@playwright/test';
import {
    approveWithExceptionAcknowledgement,
    setCustomerConfirmationException,
} from './helpers/customer-confirmation';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const fixturePath = path.join(root, 'database/e2e-social-media-wp-p2-03.json');
const screenshotDir = path.join(
    root,
    'docs/readiness/artifacts/dispo-ux-02-period-2026-12-18/screenshots',
);

type Fixture = {
    medium: { name: string };
    inventory: { code: string; name: string };
    service_type: { name: string };
};

function loadFixture(): Fixture {
    return JSON.parse(readFileSync(fixturePath, 'utf8')) as Fixture;
}

async function login(page: Page, email: string) {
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

async function logout(page: Page) {
    await page.context().clearCookies();
}

async function waitForPreview(page: Page) {
    await expect(page.locator('[data-test="preview-loading"]')).toHaveCount(0, {
        timeout: 30_000,
    });
}

async function waitForSchemaReady(page: Page) {
    await expect(
        page.locator('[data-test="wizard-schema-loading"]'),
    ).toHaveCount(0, { timeout: 60_000 });
}

async function screenshot(page: Page, name: string) {
    mkdirSync(screenshotDir, { recursive: true });
    await page.screenshot({
        path: path.join(screenshotDir, name),
        fullPage: true,
    });
}

test.describe('DISPO-UX-02 Social PERIOD Browserabnahme', () => {
    test('E/P: Social ohne automatischen Zeitraum manuell konkretisieren', async ({
        page,
    }) => {
        const fixture = loadFixture();
        await login(page, 'sales@example.com');
        await page.goto('/kalkulationen/neu');
        await page
            .locator('[data-test="crm-customer-search"]')
            .fill(`UX02 Social ${Date.now()}`);
        await page.locator('[data-test="crm-customer-use-freitext"]').click();
        await page.getByRole('button', { name: '2. Werbeelemente' }).click();

        const expand = page.locator('[data-test="position-inventory-expand-0"]');
        if (await expand.isVisible()) {
            await expand.click();
        }
        await page
            .locator(
                `[data-test="position-inventory-tile-0-${fixture.inventory.code}"]`,
            )
            .click();
        await page
            .locator('[data-test="position-medium-0"]')
            .selectOption({ label: fixture.medium.name });
        await expect(
            page.locator('[data-test="social-media-editor-0"]'),
        ).toBeVisible({ timeout: 30_000 });
        await expect(
            page.locator('[data-test="flight-period-start-0"]'),
        ).toBeVisible();
        await expect(
            page.locator('[data-test="flight-period-end-0"]'),
        ).toBeVisible();

        const exception = page.locator(
            '[data-test="period-unknown-exception-0"]',
        );
        await expect(exception).toBeVisible({ timeout: 15_000 });
        await expect(exception).not.toBeChecked();

        const firstServiceType = page.locator(
            '[data-test="social-line-service-type-0-0"]',
        );
        if (!(await firstServiceType.isVisible().catch(() => false))) {
            await page.locator('[data-test="social-add-line-0"]').click();
        }
        await expect(firstServiceType).toBeVisible({ timeout: 30_000 });
        await expect
            .poll(async () => firstServiceType.locator('option').count(), {
                timeout: 30_000,
            })
            .toBeGreaterThan(1);
        await firstServiceType.selectOption({
            label: fixture.service_type.name,
        });
        await page.locator('[data-test="social-line-quantity-0-0"]').fill('1');
        await waitForPreview(page);
        await screenshot(page, 'calc-social-no-auto-period.png');

        await page.getByRole('button', { name: '4. Zusammenfassung' }).click();
        await waitForPreview(page);
        await waitForSchemaReady(page);
        await page.locator('[data-test="wizard-save"]').click();
        await expect(page).toHaveURL(/\/kalkulationen\/\d+$/, {
            timeout: 60_000,
        });

        await page.getByRole('button', { name: '4. Zusammenfassung' }).click();
        await expect(
            page.locator('[data-test="dispo-order-create-open"]'),
        ).toBeVisible({ timeout: 30_000 });
        await page.locator('[data-test="dispo-order-create-open"]').click();
        await expect(
            page.locator('[data-test="dispo-order-create-dialog"]'),
        ).toBeVisible({ timeout: 15_000 });
        await page.locator('[data-test="dispo-order-submit"]').click();
        await expect(page).toHaveURL(/dispoauftraege\/\d+/, { timeout: 60_000 });

        await expect(
            page.locator('[data-test="dispo-order-position-0"] img'),
        ).toHaveAttribute('src', '/images/senders/radio-hamburg.png');
        await expect(
            page.locator('[data-test="dispo-order-position-influencer-0"]'),
        ).toHaveCount(0);
        await expect(
            page.locator('[data-test="dispo-order-position-period-summary-0"]'),
        ).toContainText(/offen|–|Ausnahme|Einsatzzeitraum/);

        await setCustomerConfirmationException(page);
        await page.locator('[data-test="dispo-order-submit-open"]').click();
        await page.locator('[data-test="dispo-order-submit-confirm"]').click();
        await expect(
            page.locator('[data-test="dispo-order-submit-error"]'),
        ).toContainText(/Zeitraum/i, { timeout: 15_000 });
        await page
            .locator('[data-test="dispo-order-submit-dialog"]')
            .getByRole('button', { name: 'Abbrechen' })
            .click();
        await expect(
            page.locator('[data-test="dispo-order-status-badge"]'),
        ).toHaveText('Entwurf');

        await page
            .locator('[data-test^="period-unknown-exception-"]')
            .first()
            .click();
        await page
            .locator('[data-test^="period-unknown-reason-"]')
            .first()
            .fill('Social Flight folgt');
        await page
            .locator('[data-test^="period-unknown-save-"]')
            .first()
            .click();
        await expect(
            page.locator('[data-test="dispo-order-position-period-summary-0"]'),
        ).toContainText('Ausnahme', { timeout: 15_000 });

        await page.locator('[data-test="dispo-order-submit-open"]').click();
        await page.locator('[data-test="dispo-order-submit-confirm"]').click();
        await expect(
            page.locator('[data-test="dispo-order-status-badge"]'),
        ).toHaveText('Wartet auf Vertriebsfreigabe', { timeout: 20_000 });

        const detailUrl = page.url();
        await logout(page);
        await login(page, 'sales-b@example.com');
        await page.goto(detailUrl);
        await approveWithExceptionAcknowledgement(page);
        await expect(
            page.locator('[data-test="dispo-order-status-badge"]'),
        ).toHaveText('Liegt bei Disposition', { timeout: 15_000 });

        await logout(page);
        await login(page, 'disposition@example.com');
        await page.goto(detailUrl);
        await expect(
            page.locator('[data-test="dispo-order-operational-flight-start"]'),
        ).toBeVisible({ timeout: 15_000 });
        await page
            .locator('[data-test="dispo-order-operational-flight-start"]')
            .fill('2027-05-01');
        await page
            .locator('[data-test="dispo-order-operational-flight-end"]')
            .fill('2027-05-21');
        await page
            .locator('[data-test="dispo-order-operational-flight-save"]')
            .click();
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('01.05.2027', { timeout: 15_000 });
        await expect(
            page.locator('[data-test="dispo-order-position-period-summary-0"]'),
        ).toContainText('01.05.2027');
        await expect(
            page.locator('[data-test="dispo-order-position-period-summary-0"]'),
        ).not.toContainText('Ausnahme');
        await page.reload();
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('21.05.2027');
        await screenshot(page, 'dispo-social-concretized-period.png');
    });
});
