import { expect, test, type Page } from '@playwright/test';
import { ensureWizardInventorySelected } from './helpers/wizard-inventory';

async function loginAsSales(page: Page) {
    await page.goto('/login');
    await expect(page.locator('[data-test="login-button"]')).toBeEnabled();
    await page.locator('#email').fill('sales@example.com');
    await page.locator('#password').fill('password');
    await page.locator('[data-test="login-button"]').click();
    await page.waitForFunction(
        () => !window.location.pathname.includes('/login'),
        undefined,
        { timeout: 30_000 },
    );
}

function waitForNextPreview(page: Page) {
    return page.waitForResponse(
        (response) =>
            response.url().includes('vorschau') &&
            response.request().method() === 'POST',
        { timeout: 15_000 },
    );
}

async function fillBudgetElement(
    page: Page,
    index: number,
    config: {
        name: string;
        lengthSeconds?: number;
        startHour: string;
        endHour: string;
    },
) {
    if (index > 0) {
        await page.locator('[data-test="add-budget-element"]').click();
    }

    const card = page.locator(`[data-test="budget-element-${index}"]`);
    await card.locator(`#budget-element-inventory-${index}`).selectOption({
        label: config.name,
    });

    if (config.lengthSeconds !== undefined) {
        await card
            .locator(`#budget-element-length-${index}`)
            .fill(String(config.lengthSeconds));
    }

    await card.locator('#budget-start-0').selectOption(config.startHour);
    await card.locator('#budget-end-0').selectOption(config.endHour);
}

async function fillBudgetElements(
    page: Page,
    senders: Array<{ name: string }>,
) {
    await expect(page.locator('[data-test="budget-elements-step"]')).toBeVisible();

    for (let index = 0; index < senders.length; index++) {
        await fillBudgetElement(page, index, {
            name: senders[index].name,
            startHour: '8',
            endHour: '12',
        });
    }
}

async function waitForCalculationPreview(page: Page) {
    await expect(page.locator('[data-test="preview-loading"]')).toHaveCount(0, {
        timeout: 15_000,
    });
    await expect(
        page.locator('[data-test="preview-net-total"]').first(),
    ).toBeVisible({ timeout: 15_000 });
    await expect(
        page.locator('[data-test="preview-net-total"]').first(),
    ).toContainText(/€/);
}

test('Health-Endpunkt antwortet', async ({ request }) => {
    const response = await request.get('/health');
    expect(response.ok()).toBeTruthy();
    await expect(response.json()).resolves.toMatchObject({ status: 'ok' });
});

test('Startseite ist erreichbar', async ({ page }) => {
    await page.goto('/');
    await expect(
        page.getByRole('heading', { name: 'Kalkulation und Disposition' }),
    ).toBeVisible();
});

test('Kalkulationen erfordern Anmeldung', async ({ page }) => {
    await page.goto('/kalkulationen');
    await expect(page).toHaveURL(/login/);
});

test('Wizard markiert Kalkulationen in der Navigation als aktiv', async ({
    page,
}) => {
    await loginAsSales(page);
    await page.goto('/kalkulationen/neu');

    const navLink = page.locator('[data-sidebar="menu-button"]', {
        hasText: 'Kalkulationen',
    });
    await expect(navLink).toHaveAttribute('aria-current', 'page');
    await expect(navLink).toHaveClass(/bg-primary/);
});

test('CAL-001 Mehrsender-Wizard mit Durchschnitt und Konditionen', async ({
    page,
}) => {
    await loginAsSales(page);
    await page.goto('/kalkulationen/neu');

    await page.getByRole('button', { name: '2. Werbeelemente' }).click();
    await ensureWizardInventorySelected(page);
    await page.locator('[data-test="range-end-0-0"]').selectOption('9');
    await page.locator('[data-test="range-spots-0-0"]').fill('10');
    await page.locator('[data-test="position-length-seconds-0"]').fill('30');
    await waitForCalculationPreview(page);

    await page.getByRole('button', { name: 'Werbeelement hinzufügen' }).click();
    await Promise.all([
        page.waitForResponse(
            (response) =>
                response.url().includes('/kalkulationen/feldschema') &&
                response.request().method() === 'POST' &&
                response.ok(),
            { timeout: 15_000 },
        ),
        page.locator('[data-test="position-inventory-1"]').selectOption({
            label: 'ROCK ANTENNE Hamburg',
        }),
    ]);
    await page.locator('[data-test="range-start-1-0"]').selectOption('10');
    await page.locator('[data-test="range-end-1-0"]').selectOption('11');
    await page.locator('[data-test="range-spots-1-0"]').fill('5');
    await page.locator('[data-test="position-length-seconds-1"]').fill('20');
    await waitForCalculationPreview(page);

    await page.getByRole('button', { name: '3. Konditionen' }).click();
    await page.getByRole('button', { name: 'Speichern', exact: true }).click();
    await expect(page).toHaveURL(/kalkulationen\/\d+/, { timeout: 15_000 });
    await expect(page.getByText('Kalkulation gespeichert')).toBeVisible();
    await page.getByRole('button', { name: '2. Werbeelemente' }).click();
    await expect(
        page.locator('[data-test="position-inventory-0"] option:checked'),
    ).toHaveText('Radio Hamburg');
    await expect(
        page.locator('[data-test="position-inventory-1"] option:checked'),
    ).toHaveText('ROCK ANTENNE Hamburg');
});

test('BUD-008 Budgetvorschlag ohne manuelle Spotangabe', async ({ page }) => {
    test.setTimeout(120_000);
    await loginAsSales(page);
    await page.goto('/kalkulationen/neu');

    await page.getByRole('radio', { name: /Mit Budget planen/i }).click({ force: true });
    await page.getByLabel('Zielbudget N/N').fill('500');
    await expect(
        page.getByRole('button', { name: '2. Planungsrahmen' }),
    ).toBeVisible();
    await page.getByRole('button', { name: 'Weiter' }).click();
    await fillBudgetElements(page, [
        { name: 'Radio Hamburg' },
        { name: 'ROCK ANTENNE Hamburg' },
    ]);
    await expect(page.locator('[data-test="range-spots-0-0"]')).toHaveCount(0);

    await page.getByRole('button', { name: 'Weiter zu Konditionen' }).click();
    await expect(page.locator('[data-test="budget-conditions-step"]')).toBeVisible();

    const proposeResponse = page.waitForResponse(
        (response) =>
            response.url().includes('budget-vorschlag') &&
            response.request().method() === 'POST',
    );
    await page.locator('[data-test="budget-propose"]').click();
    const proposalJson = await (await proposeResponse).json();
    await expect(page.locator('[data-test="budget-proposal-result"]')).toBeVisible({
        timeout: 15_000,
    });
    await expect(page.locator('[data-test="budget-proposal-step"]')).toBeVisible();
    await expect(page.locator('[data-test="budget-apply-hint"]')).toBeVisible();
    await expect(page.locator('[data-test="wizard-save"]')).toHaveCount(0);
    await expect(page.locator('body')).not.toContainText('validation.');
    expect(proposalJson.proposal.spots_per_sender).toBeGreaterThan(0);

    await page.setViewportSize({ width: 1440, height: 900 });
    await page.screenshot({
        path: 'docs/screenshots/budget-step-4-proposal-desktop.png',
    });
    await page.getByRole('button', { name: 'Stundenverteilung' }).first().click();
    await page.screenshot({
        path: 'docs/screenshots/budget-step-4-hour-distribution.png',
    });
    await page.setViewportSize({ width: 390, height: 844 });
    await page.screenshot({
        path: 'docs/screenshots/budget-step-4-proposal-mobile.png',
    });
    await page.setViewportSize({ width: 1440, height: 900 });

    await page.getByRole('button', { name: 'Eingaben ändern' }).click();
    await page.getByLabel('Zielbudget N/N').fill('600');
    await page.getByRole('button', { name: '4. Budgetvorschlag' }).click();
    await expect(page.locator('[data-test="budget-proposal-status"]')).toContainText(
        'Neuoptimierung',
    );
    await page.screenshot({
        path: 'docs/screenshots/budget-step-4-stale-after-change.png',
    });
    await expect(page.locator('[data-test="budget-apply"]')).toBeDisabled();

    await page.getByRole('button', { name: '3. Konditionen' }).click();
    const recalculateResponse = page.waitForResponse(
        (response) =>
            response.url().includes('budget-vorschlag') &&
            response.request().method() === 'POST',
    );
    await page.locator('[data-test="budget-propose"]').click();
    await recalculateResponse;

    await page.locator('[data-test="budget-apply"]').click();
    await expect(page.locator('[data-test="budget-applied-hint"]')).toBeVisible({
        timeout: 15_000,
    });
    await expect(page.locator('[data-test="budget-elements-step"]')).toHaveCount(0);
    await expect(page.locator('[data-test="position-inventory-0"]')).toBeVisible();
    await expect(page.locator('[data-test="range-spots-0-0"]')).toBeVisible();
    await expect(page.locator('[data-test="position-total-spots-0"]')).toBeVisible();
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.screenshot({
        path: 'docs/screenshots/budget-after-apply-desktop.png',
    });
    await page.setViewportSize({ width: 390, height: 844 });
    await page.screenshot({
        path: 'docs/screenshots/budget-after-apply-mobile.png',
    });
    await page.setViewportSize({ width: 1440, height: 900 });

    const firstSpotField = page.locator('[data-test="range-spots-0-0"]');
    const originalSpots = await firstSpotField.inputValue();
    await firstSpotField.fill(String(Number(originalSpots) + 1));
    await waitForCalculationPreview(page);
    await page.screenshot({
        path: 'docs/screenshots/budget-after-manual-edit-desktop.png',
    });

    await page.getByRole('button', { name: '3. Konditionen' }).click();
    await page.getByRole('button', { name: '4. Zusammenfassung' }).click();
    await waitForCalculationPreview(page);
    await page.screenshot({
        path: 'docs/screenshots/budget-summary-after-apply-desktop.png',
    });

    await page.locator('[data-test="wizard-save"]').click();
    await expect(page).toHaveURL(/kalkulationen\/\d+/, { timeout: 15_000 });
    await expect(page.getByText('Kalkulation gespeichert')).toBeVisible();
    await expect(page.locator('body')).not.toContainText('validation.');
    await expect(page.locator('body')).not.toContainText(
        'validation.min.numeric',
    );
    await expect(page.locator('[data-test="budget-applied-hint"]')).toBeVisible();
    await expect(page.locator('[data-test="budget-elements-step"]')).toHaveCount(0);
    await page.getByRole('button', { name: '2. Werbeelemente' }).click();
    await expect(page.locator('[data-test="range-spots-0-0"]')).toHaveValue(
        String(Number(originalSpots) + 1),
    );
    await page.reload();
    await page.getByRole('button', { name: '2. Werbeelemente' }).click();
    await expect(page.locator('[data-test="range-spots-0-0"]')).toHaveValue(
        String(Number(originalSpots) + 1),
    );
    await expect(page.locator('body')).not.toContainText('validation.');
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.screenshot({
        path: 'docs/screenshots/budget-after-reload-desktop.png',
    });
    await page.setViewportSize({ width: 390, height: 844 });
    await page.screenshot({
        path: 'docs/screenshots/budget-after-reload-mobile.png',
    });
    await expect(page.getByText('Noch kein Budgetvorschlag berechnet')).toHaveCount(0);
});

test('BUD-010 Budget-Abschlussablauf mit individuellen Zeiträumen', async ({
    page,
}) => {
    test.setTimeout(180_000);
    const targetBudget = '5000';
    await loginAsSales(page);
    await page.goto('/kalkulationen/neu');

    await page.getByRole('radio', { name: /Mit Budget planen/i }).click({ force: true });
    await page.getByLabel('Zielbudget N/N').fill(targetBudget);
    await page.getByRole('button', { name: 'Weiter' }).click();

    await fillBudgetElement(page, 0, {
        name: 'Radio Hamburg',
        lengthSeconds: 30,
        startHour: '6',
        endHour: '12',
    });
    await fillBudgetElement(page, 1, {
        name: 'ROCK ANTENNE Hamburg',
        lengthSeconds: 30,
        startHour: '14',
        endHour: '18',
    });
    await expect(page.locator('[data-test="range-spots-0-0"]')).toHaveCount(0);

    await page.getByRole('button', { name: 'Weiter zu Konditionen' }).click();
    await expect(page.locator('[data-test="ae-enabled"]')).not.toBeChecked();

    const proposeResponse = page.waitForResponse(
        (response) =>
            response.url().includes('budget-vorschlag') &&
            response.request().method() === 'POST',
    );
    await page.locator('[data-test="budget-propose"]').click();
    const proposalJson = await (await proposeResponse).json();
    const proposal = proposalJson.proposal;

    await expect(page.locator('[data-test="budget-proposal-result"]')).toBeVisible({
        timeout: 15_000,
    });
    await expect(page.locator('[data-test="wizard-save"]')).toHaveCount(0);
    await expect(page.locator('[data-test="budget-apply-hint"]')).toBeVisible();
    await expect(page.locator('[data-test="budget-next-package-exceeds"]')).toBeVisible();

    expect(proposal.spots_per_sender).toBeGreaterThan(0);
    expect(proposal.positions[0].total_spot_count).toBe(proposal.positions[1].total_spot_count);
    expect(Number(proposal.nn_invest)).toBeLessThanOrEqual(Number(targetBudget));
    expect(Number(proposal.remainder)).toBeGreaterThanOrEqual(0);
    expect(proposal.next_package_exceeds_budget).toBe(true);

    for (const range of proposal.positions[0].time_ranges ?? []) {
        expect(range.start_hour).toBeGreaterThanOrEqual(6);
        expect(range.start_hour).toBeLessThan(12);
    }
    for (const range of proposal.positions[1].time_ranges ?? []) {
        expect(range.start_hour).toBeGreaterThanOrEqual(14);
        expect(range.start_hour).toBeLessThan(18);
    }

    await page.locator('[data-test="budget-apply"]').click();
    await expect(page.locator('[data-test="budget-applied-hint"]')).toBeVisible({
        timeout: 15_000,
    });
    await expect(page.locator('[data-test="budget-elements-step"]')).toHaveCount(0);
    await expect(page.locator('[data-test="position-inventory-0"]')).toBeVisible();
    await expect(page.locator('[data-test="range-spots-0-0"]')).toBeVisible();
    await expect(page.locator('[data-test="position-total-spots-0"]')).toBeVisible();
    await expect(page.locator('[data-test="range-gross-0-0"]')).toBeVisible();

    await page.setViewportSize({ width: 1440, height: 900 });
    await page.screenshot({
        path: 'docs/screenshots/budget-after-apply-desktop.png',
    });
    await page.setViewportSize({ width: 390, height: 844 });
    await page.screenshot({
        path: 'docs/screenshots/budget-after-apply-mobile.png',
    });
    await page.setViewportSize({ width: 1440, height: 900 });

    const firstSpotField = page.locator('[data-test="range-spots-0-0"]');
    const originalSpots = Number(await firstSpotField.inputValue());
    const totalSpotsLocator = page.locator('[data-test="position-total-spots-0"]');
    const originalTotal = Number(
        (await totalSpotsLocator.textContent())?.replace(/[^\d]/g, '') ?? '0',
    );
    const previewResponse = page.waitForResponse(
        (response) =>
            response.url().includes('vorschau') &&
            response.request().method() === 'POST',
        { timeout: 15_000 },
    );
    await firstSpotField.fill(String(originalSpots + 1));
    await previewResponse;
    await waitForCalculationPreview(page);

    await expect(page.locator('[data-test="budget-applied-hint"]')).toContainText(
        'manuell angepasst',
    );
    await expect(totalSpotsLocator).toContainText(String(originalTotal + 1));
    await expect(firstSpotField).toHaveValue(String(originalSpots + 1));

    await page.screenshot({
        path: 'docs/screenshots/budget-after-manual-edit-desktop.png',
    });

    await page.getByRole('button', { name: '3. Konditionen' }).click();
    await page.getByRole('button', { name: '4. Zusammenfassung' }).click();
    await waitForCalculationPreview(page);
    await page.screenshot({
        path: 'docs/screenshots/budget-summary-after-apply-desktop.png',
    });

    await page.locator('[data-test="wizard-save"]').click();
    await expect(page).toHaveURL(/kalkulationen\/\d+/, { timeout: 15_000 });
    await expect(page.getByText('Kalkulation gespeichert')).toBeVisible();
    await expect(page.locator('body')).not.toContainText('validation.');

    const savedUrl = page.url();
    await page.getByRole('button', { name: '2. Werbeelemente' }).click();
    await expect(firstSpotField).toHaveValue(String(originalSpots + 1));
    await expect(totalSpotsLocator).toContainText(String(originalTotal + 1));

    await page.goto(savedUrl);
    await page.getByRole('button', { name: '2. Werbeelemente' }).click();
    await expect(firstSpotField).toHaveValue(String(originalSpots + 1));
    await expect(page.locator('[data-test="budget-elements-step"]')).toHaveCount(0);
    await expect(page.locator('[data-test="budget-applied-hint"]')).toBeVisible();
    await expect(page.getByText('Noch kein Budgetvorschlag berechnet')).toHaveCount(0);
    await expect(page.locator('body')).not.toContainText('validation.');

    await page.setViewportSize({ width: 1440, height: 900 });
    await page.screenshot({
        path: 'docs/screenshots/budget-after-reload-desktop.png',
    });
    await page.setViewportSize({ width: 390, height: 844 });
    await page.screenshot({
        path: 'docs/screenshots/budget-after-reload-mobile.png',
    });
});

test('BUD-009 Budget-Wizard Screenshots der Eingabeschritte', async ({ page }) => {
    await loginAsSales(page);
    await page.goto('/kalkulationen/neu');

    await page.getByRole('radio', { name: /Mit Budget planen/i }).click({ force: true });
    await page.getByLabel('Zielbudget N/N').fill('750');
    await page.screenshot({
        path: 'docs/screenshots/budget-step-1-budget-input.png',
    });

    await expect(
        page.getByRole('button', { name: '2. Planungsrahmen' }),
    ).toBeVisible();
    await page.getByRole('button', { name: 'Weiter' }).click();
    await fillBudgetElements(page, [
        { name: 'Radio Hamburg' },
        { name: 'ROCK ANTENNE Hamburg' },
    ]);
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.screenshot({
        path: 'docs/screenshots/budget-step-2-elements-desktop.png',
    });
    await page.setViewportSize({ width: 390, height: 844 });
    await page.screenshot({
        path: 'docs/screenshots/budget-step-2-elements-mobile.png',
    });
    await page.setViewportSize({ width: 1440, height: 900 });

    await page.getByRole('button', { name: 'Weiter zu Konditionen' }).click();
    await page.screenshot({
        path: 'docs/screenshots/budget-step-3-conditions.png',
    });
});

test('Preiszeiträume, gestaffelte Rabatte und AE bleiben persistent', async ({
    page,
}) => {
    test.setTimeout(120_000);
    await loginAsSales(page);
    await page.goto('/kalkulationen/neu');

    await page.getByRole('button', { name: '2. Werbeelemente' }).click();
    await ensureWizardInventorySelected(page);
    await page.locator('[data-test="position-length-seconds-0"]').fill('30');
    await page.locator('[data-test="range-start-0-0"]').selectOption('8');
    await page.locator('[data-test="range-end-0-0"]').selectOption('12');
    await page.locator('[data-test="range-day-0-0"]').selectOption('mo_fr');
    await page.locator('[data-test="range-spots-0-0"]').fill('10');
    await page.locator('[data-test="range-add-0"]').click();
    await page.locator('[data-test="range-start-0-1"]').selectOption('14');
    await page.locator('[data-test="range-end-0-1"]').selectOption('18');
    await page.locator('[data-test="range-day-0-1"]').selectOption('mo_fr');
    await page.locator('[data-test="range-spots-0-1"]').fill('20');
    await expect(page.locator('[data-test="position-total-spots-0"]')).toContainText(
        '30',
    );
    await expect(page.getByText('30 Spots')).toBeVisible();
    await waitForCalculationPreview(page);
    await expect(page.locator('[data-test="range-gross-0-0"]')).toContainText(
        '300,00',
    );
    await expect(page.locator('[data-test="range-gross-0-1"]')).toContainText(
        '900,00',
    );

    await page.setViewportSize({ width: 1440, height: 900 });
    await page.screenshot({
        path: 'docs/screenshots/wizard-step-2-time-ranges-desktop.png',
    });
    await page.setViewportSize({ width: 390, height: 844 });
    await page.screenshot({
        path: 'docs/screenshots/wizard-step-2-time-ranges-mobile.png',
    });
    await page.setViewportSize({ width: 1440, height: 900 });

    // CALC-DISCOUNT-01: Positionsrabatte unter 2. Werbeelemente
    await page.locator('[data-test="positions.0.position_discounts-add"]').click();
    await page
        .locator('[data-test="positions.0.position_discounts-type-0"]')
        .selectOption('quantity');
    await page
        .locator('[data-test="positions.0.position_discounts-percent-0"]')
        .fill('10');
    await page.locator('[data-test="positions.0.position_discounts-add"]').click();
    await page
        .locator('[data-test="positions.0.position_discounts-type-1"]')
        .selectOption('special');
    await page
        .locator('[data-test="positions.0.position_discounts-percent-1"]')
        .fill('5');
    // CALC-DISCOUNT-01: Bruttoausgangswert neben Positionsrabatten unter Werbeelemente
    await expect(page.getByText('Bruttoausgangswert')).toBeVisible();
    await expect(page.getByText('Bruttoausgangswert')).not.toContainText('–');

    await page.getByRole('button', { name: '3. Konditionen' }).click();
    await page.locator('[data-test="order_discounts-add"]').click();
    await page.locator('[data-test="order_discounts-type-0"]').selectOption('quantity');
    const discountedPreview = waitForNextPreview(page);
    await page.locator('[data-test="order_discounts-percent-0"]').fill('10');
    await discountedPreview;
    await waitForCalculationPreview(page);
    await expect(
        page.locator('[data-test="preview-net-total"]').first(),
    ).not.toContainText('1.200,00');

    await expect(page.locator('[data-test="ae-enabled"]')).not.toBeChecked();
    await expect(page.locator('[data-test="preview-net-total"]').first()).toContainText(
        /€/,
    );
    await expect(page.locator('[data-test="ae-deduction"]')).toHaveCount(0);
    await expect(
        page.locator('[data-test="summary-position-total-0"]'),
    ).toContainText('1.026,00');
    await expect(
        page.locator('[data-test="summary-after-position-total"]'),
    ).toContainText('1.026,00');
    await expect(
        page.locator('[data-test="summary-order-discount-0"]'),
    ).toContainText('−102,60');
    await expect(
        page.locator('[data-test="summary-after-order-total"]'),
    ).toContainText('923,40');
    await expect(page.getByText('Rabatte Auftrag')).toHaveCount(0);
    await expect(page.getByText(/10\.0000/)).toHaveCount(0);

    await page.screenshot({
        path: 'docs/screenshots/wizard-step-3-conditions-desktop.png',
    });
    await page.setViewportSize({ width: 390, height: 844 });
    await page
        .locator('[data-test="calculation-summary"]')
        .evaluate((element) => element.scrollIntoView({ block: 'start' }));
    await expect(
        page.locator('[data-test="summary-after-order-total"]'),
    ).toBeVisible();
    await page.screenshot({
        path: 'docs/screenshots/wizard-step-3-conditions-mobile.png',
    });
    await page.setViewportSize({ width: 1440, height: 900 });

    const netWithoutAe = await page
        .locator('[data-test="preview-net-total"]')
        .first()
        .innerText();
    const aePreview = waitForNextPreview(page);
    await page.locator('[data-test="ae-enabled"]').check();
    await aePreview;
    await waitForCalculationPreview(page);
    await expect(page.locator('[data-test="ae-deduction"]')).toContainText(/€/);
    const netWithAe = await page
        .locator('[data-test="preview-net-total"]')
        .first()
        .innerText();
    expect(netWithAe).not.toBe(netWithoutAe);

    await page.getByRole('button', { name: '4. Zusammenfassung' }).click();
    await expect(page.getByText('Media-Brutto')).toBeVisible();

    const saveResponse = page.waitForResponse(
        (response) =>
            response.request().method() === 'POST' &&
            /\/kalkulationen\/?$/.test(new URL(response.url()).pathname),
    );
    await page.getByRole('button', { name: 'Speichern', exact: true }).click();
    await saveResponse;
    await expect(page).toHaveURL(/kalkulationen\/\d+/, { timeout: 20_000 });
    await expect(page.getByText('Kalkulation gespeichert')).toBeVisible({
        timeout: 10_000,
    });

    await page.reload();
    await page.getByRole('button', { name: '2. Werbeelemente' }).click();
    await expect(page.locator('[data-test="range-start-0-0"]')).toHaveValue('8');
    await expect(page.locator('[data-test="range-end-0-0"]')).toHaveValue('12');
    await expect(page.locator('[data-test="range-spots-0-0"]')).toHaveValue('10');
    await expect(page.locator('[data-test="range-start-0-1"]')).toHaveValue('14');
    await expect(page.locator('[data-test="range-end-0-1"]')).toHaveValue('18');
    await expect(page.locator('[data-test="range-spots-0-1"]')).toHaveValue('20');
    await expect(page.locator('[data-test="position-total-spots-0"]')).toContainText(
        '30',
    );
    // CALC-DISCOUNT-01: Positionsrabatte unter 2. Werbeelemente
    await expect(
        page.locator('[data-test="positions.0.position_discounts-percent-0"]'),
    ).toHaveValue(/10/);
    await expect(
        page.locator('[data-test="positions.0.position_discounts-percent-1"]'),
    ).toHaveValue(/5/);

    await page.getByRole('button', { name: '3. Konditionen' }).click();
    await expect(page.locator('[data-test="order_discounts-percent-0"]')).toHaveValue(
        /10/,
    );
    await expect(page.locator('[data-test="ae-enabled"]')).toBeChecked();
});

test('Neue Kalkulation startet ohne AE und zeigt keinen AE-Abzug', async ({
    page,
}) => {
    await loginAsSales(page);
    await page.goto('/kalkulationen/neu');
    await page.getByRole('button', { name: '2. Werbeelemente' }).click();
    await ensureWizardInventorySelected(page);
    await page.locator('[data-test="range-spots-0-0"]').fill('10');
    await waitForCalculationPreview(page);

    await page.getByRole('button', { name: '3. Konditionen' }).click();
    await expect(page.locator('[data-test="ae-enabled"]')).not.toBeChecked();
    await expect(page.locator('[data-test="ae-deduction"]')).toHaveCount(0);
});
