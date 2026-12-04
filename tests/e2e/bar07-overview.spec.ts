import { expect, test, type Page } from '@playwright/test';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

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

async function screenshot(page: Page, name: string) {
    const dir = path.resolve(
        path.dirname(fileURLToPath(import.meta.url)),
        '../../docs/screenshots/bar-07',
    );
    await page.screenshot({
        path: path.join(dir, name),
        fullPage: true,
    });
}

test.describe('BAR-07 Anwenderauswertung', () => {
    test('Calc- und Dispo-Übersicht filtern Gegengeschäft positionsgenau', async ({
        page,
    }) => {
        test.setTimeout(120_000);
        await login(page, 'sales@example.com');

        await page.goto('/kalkulationen');
        await expect(
            page.locator('[data-test="calculations-filter-trade-type"]'),
        ).toBeVisible();
        await expect(
            page.locator('[data-test="calculations-filtered-totals"]'),
        ).toContainText('Gefilterter Werbewert');
        await expect(
            page.locator('[data-test="calculations-filtered-totals"]'),
        ).toContainText('keine Faktura-Umsätze');
        await expect(
            page.locator('[data-test="calculations-barter-gross"]'),
        ).toContainText(/150[,.]00/);
        await screenshot(page, 'calculations-all.png');

        await page
            .locator('[data-test="calculations-filter-trade-type"]')
            .selectOption('barter');
        await expect(
            page.locator('[data-test="calculations-filtered-gross"]'),
        ).toContainText(/150[,.]00/);
        await expect(
            page.locator('[data-test="calculations-filtered-positions"]'),
        ).toHaveText('2');
        await expect(
            page.getByRole('cell', { name: 'Gemischt BAR-07' }),
        ).toBeVisible();
        await expect(
            page.getByRole('cell', { name: 'Nur Gegengeschäft' }),
        ).toBeVisible();
        await expect(
            page.getByRole('cell', { name: 'Nur regulär' }),
        ).toHaveCount(0);
        await screenshot(page, 'calculations-barter.png');

        await page
            .locator('[data-test="calculations-filter-trade-type"]')
            .selectOption('regular');
        await expect(
            page.getByRole('cell', { name: 'Nur regulär' }),
        ).toBeVisible();
        await expect(
            page.getByRole('cell', { name: 'Gemischt BAR-07' }),
        ).toHaveCount(0);
        await expect(
            page.locator('[data-test="calculations-barter-gross"]'),
        ).toContainText(/0[,.]00/);

        await page.goto('/dispoauftraege');
        await expect(
            page.locator('[data-test="dispo-orders-filter-trade-type"]'),
        ).toBeVisible();
        await page
            .locator('[data-test="dispo-orders-filter-trade-type"]')
            .selectOption('barter');
        await expect(
            page.getByRole('cell', { name: 'Gemischt Dispo BAR-07' }),
        ).toBeVisible();
        await expect(
            page.getByRole('cell', { name: 'Regulär Dispo BAR-07' }),
        ).toHaveCount(0);
        await expect(
            page.locator('[data-test="dispo-orders-filtered-gross"]'),
        ).toContainText(/50[,.]00/);
        await expect(
            page.locator('[data-test="dispo-orders-filtered-positions"]'),
        ).toHaveText('1');
        await screenshot(page, 'dispo-orders-barter.png');
    });

    test('Produktmanagement ohne Calc-/Dispo-Recht bleibt gesperrt', async ({
        page,
    }) => {
        await login(page, 'pm@example.com');
        const response = await page.goto('/kalkulationen');
        expect(response?.status()).toBe(403);
        await expect(
            page.locator('[data-test="calculations-filter-trade-type"]'),
        ).toHaveCount(0);
    });
});
