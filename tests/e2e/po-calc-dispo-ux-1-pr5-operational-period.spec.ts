import { expect, test, type Page } from '@playwright/test';
import { setCustomerConfirmationException } from './helpers/customer-confirmation';
import { ensureWizardCustomerFreitext } from './helpers/wizard-customer';
import { ensureWizardFlightPeriod } from './helpers/wizard-flight-period';
import { ensureWizardInventorySelected } from './helpers/wizard-inventory';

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

async function createDraftDispoOrder(
    page: Page,
    options: { withFlight?: boolean } = {},
) {
    await page.goto('/kalkulationen/neu');
    await expect(
        page.locator('[data-test="campaign-period-start"]'),
    ).toHaveCount(0);
    await ensureWizardCustomerFreitext(page);
    await page.getByRole('button', { name: '2. Werbeelemente' }).click();
    await ensureWizardInventorySelected(page);
    if (options.withFlight) {
        await ensureWizardFlightPeriod(page);
    }
    await page.locator('[data-test="range-spots-0-0"]').fill('10');
    await page.getByRole('button', { name: '3. Konditionen' }).click();
    await page.getByRole('button', { name: 'Speichern', exact: true }).click();
    await expect(page).toHaveURL(/kalkulationen\/\d+/, { timeout: 15_000 });
    await page.getByRole('button', { name: '4. Zusammenfassung' }).click();
    await expect(
        page.locator('[data-test="dispo-order-create-open"]'),
    ).toBeVisible({ timeout: 15_000 });
    await page.locator('[data-test="dispo-order-create-open"]').click();
    await page.locator('[data-test="dispo-order-submit"]').click();
    await expect(page).toHaveURL(/dispoauftraege\/\d+/, { timeout: 15_000 });
}

test.describe('PO-CALC-DISPO-UX-1 PR5 / DISPO-UX-02 Zeitraum', () => {
    test('Kein unabhängiger Header-Zeitraum; Submit ohne Zeitraum scheitert; Ausnahme erlaubt Einreichung', async ({
        page,
    }) => {
        test.setTimeout(180_000);
        await login(page, 'sales@example.com');
        await createDraftDispoOrder(page);

        await expect(
            page.locator('[data-test="dispo-order-header-editor"]'),
        ).toBeVisible();
        await expect(
            page.locator('[data-test="dispo-operational-campaign-starts-on"]'),
        ).toHaveCount(0);
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-primary"]'),
        ).toBeVisible();

        await page.locator('[data-test="dispo-invoice-recipient"]').selectOption(
            'customer',
        );
        await page.locator('[data-test="dispo-briefing"]').fill('PR5 Briefing');
        await page.locator('[data-test="dispo-campaign"]').fill('PR5 Kampagne');
        await page
            .locator('[data-test="dispo-product-title"]')
            .fill('PR5 Produkt');
        await page.locator('[data-test="dispo-order-header-save"]').click();
        await expect(page.getByText('Kopfdaten gespeichert')).toBeVisible({
            timeout: 15_000,
        });
        await expect(page.locator('[data-test="dispo-campaign"]')).toHaveValue(
            'PR5 Kampagne',
        );
        await expect(
            page.locator('[data-test="dispo-product-title"]'),
        ).toHaveValue('PR5 Produkt');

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

        const exception = page.locator(
            '[data-test^="period-unknown-exception-"]',
        );
        await expect(exception.first()).toBeVisible({ timeout: 15_000 });
        await exception.first().click();
        await page
            .locator('[data-test^="period-unknown-reason-"]')
            .first()
            .fill('Flight folgt vom Kunden');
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
    });

    test('Konkreter Flight seedet den Kampagnenzeitraum', async ({ page }) => {
        test.setTimeout(180_000);
        await login(page, 'sales@example.com');
        await createDraftDispoOrder(page, { withFlight: true });

        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('01.03.2027');
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('14.03.2027');
    });
});
