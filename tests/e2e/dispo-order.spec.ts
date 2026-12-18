import { expect, test, type Page } from '@playwright/test';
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

async function saveSimpleCalculation(page: Page) {
    await page.goto('/kalkulationen/neu');
    await page.getByRole('button', { name: '2. Werbeelemente' }).click();
    await ensureWizardInventorySelected(page);
    await page.locator('[data-test="range-spots-0-0"]').fill('10');
    await page.getByRole('button', { name: '3. Konditionen' }).click();
    await page.getByRole('button', { name: 'Speichern', exact: true }).click();
    await expect(page).toHaveURL(/kalkulationen\/\d+/, { timeout: 15_000 });
}

async function openDispoOrderDialog(page: Page) {
    await page.getByRole('button', { name: '4. Zusammenfassung' }).click();
    await expect(page.locator('[data-test="dispo-order-create-open"]')).toBeVisible({
        timeout: 15_000,
    });
    await page.locator('[data-test="dispo-order-create-open"]').click();
}

test('Vertrieb legt Dispoauftrag aus Kalkulation an', async ({ page }) => {
    test.setTimeout(120_000);
    await login(page, 'sales@example.com');
    await saveSimpleCalculation(page);

    await openDispoOrderDialog(page);
    await expect(page.locator('[data-test="dispo-order-create-dialog"]')).toBeVisible();
    await expect(
        page.locator('[data-test="dispo-order-create-saved-positions-hint"]'),
    ).toContainText(
        'Für den Dispoauftrag werden die zuletzt gespeicherten Kalkulationspositionen verwendet.',
    );
    await expect(
        page.locator('[data-test="dispo-order-create-saved-positions-hint"]'),
    ).toContainText(
        'Nicht gespeicherte Änderungen im Wizard werden nicht übernommen.',
    );
    await expect(
        page.locator('[data-test="dispo-order-create-no-replace-hint"]'),
    ).toHaveCount(0);
    await page.locator('[data-test="dispo-order-submit"]').click();

    await expect(page).toHaveURL(/dispoauftraege\/\d+/, { timeout: 15_000 });
    await expect(
        page.locator('[data-test="dispo-order-source-calculation-isolation-hint"]'),
    ).toContainText(
        'Dieser Dispoauftrag enthält den Kalkulationsstand bei seiner Erstellung.',
    );
    await expect(page.locator('[data-test="dispo-order-status-badge"]')).toHaveText(
        'Entwurf',
    );
    await expect(page.locator('[data-test="dispo-order-net-total"]')).toContainText(
        /€/,
    );
    await expect(
        page.locator('[data-test="dispo-order-campaign-period-primary"]'),
    ).toBeVisible();
    await expect(
        page.locator('[data-test="dispo-order-campaign-period-history"]'),
    ).toBeVisible();
    await expect(page.locator('[data-test="dispo-order-sync-calc-dynamic-fields"]')).toHaveCount(0);
    await expect(page.locator('#dispo-order-billing-special-features-help')).toBeVisible();

    await page.locator('[data-test="dispo-order-billing-special-features"]').fill(
        'Rechnung E2E',
    );
    await page.locator('[data-test="dispo-order-disposition-notes"]').fill('Dispo E2E');
    await page.locator('[data-test="dispo-order-save-system-notes"]').click();
    await expect(page.getByText('Dispoauftrag gespeichert.')).toBeVisible({
        timeout: 15_000,
    });

    await page.reload();
    await expect(page.locator('[data-test="dispo-order-billing-special-features"]')).toHaveValue(
        'Rechnung E2E',
    );
    await expect(page.locator('[data-test="dispo-order-disposition-notes"]')).toHaveValue(
        'Dispo E2E',
    );

    const orderNumber = await page.locator('h1').first().textContent();

    await page.goto('/dispoauftraege');
    await expect(page.locator('[data-test="dispo-orders-table"]')).toBeVisible();
    await expect(page.getByText(orderNumber ?? '')).toBeVisible();
});

test('Create-Dialog weist bei bestehenden Aufträgen auf keine automatische Ersetzung hin', async ({
    page,
}) => {
    test.setTimeout(120_000);
    await login(page, 'sales@example.com');
    await saveSimpleCalculation(page);
    const calculationUrl = page.url();

    await openDispoOrderDialog(page);
    await page.locator('[data-test="dispo-order-submit"]').click();
    await expect(page).toHaveURL(/dispoauftraege\/\d+/, { timeout: 15_000 });

    await page.goto(calculationUrl);
    await openDispoOrderDialog(page);
    await expect(
        page.locator('[data-test="dispo-order-create-isolation-hint"]'),
    ).toBeVisible();
    await expect(
        page.locator('[data-test="dispo-order-create-no-replace-hint"]'),
    ).toContainText(
        'Ein neuer Dispoauftrag ersetzt oder storniert bestehende Aufträge nicht automatisch.',
    );
    // Default wählt bereits übernommene Positionen ab; erneute Wahl bleibt möglich (DSP-001).
    await page.locator('[data-test="dispo-order-select-all"]').click();
    await expect(page.locator('[data-test="dispo-order-submit"]')).toBeEnabled();
});

test('Disposition sieht Liste und Detail ohne Anlageaktion', async ({ page }) => {
    test.setTimeout(120_000);
    await login(page, 'sales@example.com');
    await saveSimpleCalculation(page);
    await openDispoOrderDialog(page);
    await page.locator('[data-test="dispo-order-submit"]').click();
    await expect(page).toHaveURL(/dispoauftraege\/\d+/, { timeout: 15_000 });
    const detailUrl = page.url();

    await page.context().clearCookies();
    await login(page, 'disposition@example.com');
    await page.goto('/dispoauftraege');
    await expect(page.locator('[data-test="dispo-orders-table"]')).toBeVisible();
    await expect(page.locator('[data-test="dispo-order-create-open"]')).toHaveCount(0);

    await page.goto(detailUrl);
    await expect(page.locator('[data-test="dispo-order-status-badge"]')).toHaveText(
        'Entwurf',
    );
});

test('Mobiler Ablauf für Dispoauftrag-Anlage', async ({ page }) => {
    test.setTimeout(120_000);
    await page.setViewportSize({ width: 390, height: 844 });
    await login(page, 'sales@example.com');
    await saveSimpleCalculation(page);

    await openDispoOrderDialog(page);
    await expect(page.locator('[data-test="dispo-order-create-dialog"]')).toBeVisible();
    await page.locator('[data-test="dispo-order-submit"]').click();
    await expect(page).toHaveURL(/dispoauftraege\/\d+/, { timeout: 15_000 });
    await expect(page.locator('[data-test="dispo-order-status-badge"]')).toBeVisible();
});
