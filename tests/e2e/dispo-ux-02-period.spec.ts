import { mkdirSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { expect, test, type Page } from '@playwright/test';
import { adoptFreitext } from './helpers/crm-wizard-picker';
import {
    approveWithExceptionAcknowledgement,
    setCustomerConfirmationException,
} from './helpers/customer-confirmation';
import { ensureWizardCustomerFreitext } from './helpers/wizard-customer';
import { ensureWizardFlightPeriod } from './helpers/wizard-flight-period';
import { ensureWizardInventorySelected } from './helpers/wizard-inventory';

const screenshotDir = path.resolve(
    path.dirname(fileURLToPath(import.meta.url)),
    '../../docs/readiness/artifacts/dispo-ux-02-period-2026-12-18/screenshots',
);

const RECIPIENT_REQUIRED =
    'Vor der Einreichung muss ein Rechnungsempfänger festgelegt werden.';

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

async function fillSpotPosition(
    page: Page,
    index: number,
    start?: string,
    end?: string,
) {
    await ensureWizardInventorySelected(page, index);
    if (start && end) {
        await ensureWizardFlightPeriod(page, index, start, end);
    }
    await page.locator(`[data-test="range-spots-${index}-0"]`).fill('10');
}

async function saveCalculation(page: Page) {
    await page.getByRole('button', { name: '3. Konditionen' }).click();
    await page.getByRole('button', { name: 'Speichern', exact: true }).click();
    await expect(page).toHaveURL(/kalkulationen\/\d+/, { timeout: 20_000 });
}

async function openCreateDialog(page: Page) {
    await page.getByRole('button', { name: '4. Zusammenfassung' }).click();
    await expect(
        page.locator('[data-test="dispo-order-create-open"]'),
    ).toBeVisible({ timeout: 15_000 });
    await page.locator('[data-test="dispo-order-create-open"]').click();
    await expect(
        page.locator('[data-test="dispo-order-create-dialog"]'),
    ).toBeVisible({ timeout: 15_000 });
    await expect(
        page.locator('[data-test="dispo-order-select-all"]'),
    ).toBeVisible({ timeout: 15_000 });
}

async function createDispoFromCalculation(
    page: Page,
    selectedIndexes?: number[],
) {
    await openCreateDialog(page);
    if (selectedIndexes) {
        await page.locator('[data-test="dispo-order-select-all"]').click();
        const boxes = page.locator(
            '[data-test^="dispo-order-position-checkbox-"]',
        );
        await expect(boxes.first()).toBeVisible({ timeout: 15_000 });
        const count = await boxes.count();
        expect(count).toBeGreaterThan(0);
        for (const index of selectedIndexes) {
            expect(index).toBeLessThan(count);
            await boxes.nth(index).click();
        }
    }
    await page.locator('[data-test="dispo-order-submit"]').click();
    await expect(page).toHaveURL(/dispoauftraege\/\d+/, { timeout: 20_000 });
}

async function startNewCalculation(page: Page) {
    await page.goto('/kalkulationen/neu');
    await ensureWizardCustomerFreitext(page, `UX02 ${Date.now()}`);
    await page.getByRole('button', { name: '2. Werbeelemente' }).click();
}

async function saveCustomerRecipient(page: Page) {
    await page.locator('[data-test="dispo-invoice-recipient"]').selectOption(
        'customer',
    );
    await page.locator('[data-test="dispo-order-header-save"]').click();
    await expect(page.getByText('Kopfdaten gespeichert')).toBeVisible({
        timeout: 15_000,
    });
}

async function screenshot(page: Page, name: string) {
    mkdirSync(screenshotDir, { recursive: true });
    await page.screenshot({
        path: path.join(screenshotDir, name),
        fullPage: true,
    });
}

test.describe('DISPO-UX-02 PERIOD Browserabnahme', () => {
    test('O/T23: neue Kalkulation ohne vorausgewählte Ausnahme', async ({
        page,
    }) => {
        await login(page, 'sales@example.com');
        await startNewCalculation(page);
        await ensureWizardInventorySelected(page);
        const exception = page.locator(
            '[data-test="period-unknown-exception-0"]',
        );
        await expect(exception).toBeVisible({ timeout: 15_000 });
        await expect(exception).not.toBeChecked();
        await expect(
            page.locator('[data-test="flight-period-start-0"]'),
        ).toHaveValue('');
        await expect(
            page.locator('[data-test="flight-period-end-0"]'),
        ).toBeVisible();
        await screenshot(page, 'calc-new-exception-unchecked.png');

        await exception.click();
        await expect(
            page.locator('[data-test="flight-period-start-0"]'),
        ).toHaveCount(0);
        await expect(
            page.locator('[data-test="flight-period-end-0"]'),
        ).toHaveCount(0);
        await expect(
            page.locator('[data-test="period-unknown-reason-0"]'),
        ).toBeVisible();
        await screenshot(page, 'calc-new-exception-checked.png');

        await exception.click();
        await expect(
            page.locator('[data-test="flight-period-start-0"]'),
        ).toBeVisible();
        await expect(
            page.locator('[data-test="period-unknown-reason-0"]'),
        ).toHaveCount(0);
    });

    test('A/T05: drei Positionen ergeben 01.03.–28.03.2027', async ({
        page,
    }) => {
        await login(page, 'sales@example.com');
        await startNewCalculation(page);
        await fillSpotPosition(page, 0, '2027-03-01', '2027-03-14');
        await page.locator('[data-test="add-manual-position"]').click();
        await fillSpotPosition(page, 1, '2027-03-08', '2027-03-21');
        await page.locator('[data-test="add-manual-position"]').click();
        await fillSpotPosition(page, 2, '2027-03-20', '2027-03-28');
        await page.getByRole('button', { name: '1. Grunddaten' }).click();
        await expect(
            page.locator('[data-test="derived-campaign-period-value"]'),
        ).toContainText('2027-03-01');
        await expect(
            page.locator('[data-test="derived-campaign-period-value"]'),
        ).toContainText('2027-03-28');
        await saveCalculation(page);
        await page.reload();
        await page.getByRole('button', { name: '1. Grunddaten' }).click();
        await expect(
            page.locator('[data-test="derived-campaign-period-value"]'),
        ).toContainText('2027-03-01');
        await expect(
            page.locator('[data-test="derived-campaign-period-value"]'),
        ).toContainText('2027-03-28');
        await screenshot(page, 'calc-three-positions-period.png');

        await createDispoFromCalculation(page);
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('01.03.2027');
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('28.03.2027');
        await expect(
            page.locator('[data-test="dispo-order-position-period-summary-0"]'),
        ).toContainText('01.03.2027');
        await screenshot(page, 'dispo-spot-complete-campaign-period.png');
    });

    test('B/C: Position ändern, hinzufügen, entfernen, Save/Reopen, Dispo-Übernahme', async ({
        page,
    }) => {
        await login(page, 'sales@example.com');
        await startNewCalculation(page);
        await fillSpotPosition(page, 0, '2027-03-01', '2027-03-14');
        await page.locator('[data-test="add-manual-position"]').click();
        await fillSpotPosition(page, 1, '2027-03-08', '2027-03-21');
        await saveCalculation(page);
        const calcUrl = page.url();

        await page.getByRole('button', { name: '2. Werbeelemente' }).click();
        await ensureWizardFlightPeriod(page, 1, '2027-03-10', '2027-03-22');
        await page.locator('[data-test="add-manual-position"]').click();
        await fillSpotPosition(page, 2, '2027-03-20', '2027-03-28');
        await saveCalculation(page);
        await page.goto(calcUrl);
        await page.getByRole('button', { name: '2. Werbeelemente' }).click();
        await expect(
            page.locator('[data-test="flight-period-end-1"]'),
        ).toHaveValue('2027-03-22');
        await page.locator('[data-test="position-remove-2"]').click();
        await saveCalculation(page);
        await page.getByRole('button', { name: '1. Grunddaten' }).click();
        await expect(
            page.locator('[data-test="derived-campaign-period-value"]'),
        ).toContainText('2027-03-01');
        await expect(
            page.locator('[data-test="derived-campaign-period-value"]'),
        ).toContainText('2027-03-22');

        await createDispoFromCalculation(page);
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('22.03.2027');
        const dispoUrl = page.url();
        await page.reload();
        await expect(page).toHaveURL(dispoUrl);
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('22.03.2027');
    });

    test('D/T19: Teilübernahme bestimmt den Gesamtzeitraum', async ({
        page,
    }) => {
        await login(page, 'sales@example.com');
        await startNewCalculation(page);
        await fillSpotPosition(page, 0, '2027-03-01', '2027-03-14');
        await page.locator('[data-test="add-manual-position"]').click();
        await fillSpotPosition(page, 1, '2027-04-01', '2027-04-10');
        await saveCalculation(page);
        await createDispoFromCalculation(page, [0]);
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('01.03.2027');
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('14.03.2027');
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).not.toContainText('10.04.2027');
        await expect(
            page.locator('[data-test="dispo-order-position-1"]'),
        ).toHaveCount(0);
    });

    test('G/H/I/T12-T14: Einreichung ohne Zeitraum, Ausnahme ohne/mit Begründung', async ({
        page,
    }) => {
        await login(page, 'sales@example.com');
        await startNewCalculation(page);
        await fillSpotPosition(page, 0);
        await saveCalculation(page);
        await createDispoFromCalculation(page);

        await saveCustomerRecipient(page);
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
        await expect(
            page.locator('[data-test^="period-unknown-reason-"]').first(),
        ).toBeVisible();
        await page
            .locator('[data-test^="period-unknown-save-"]')
            .first()
            .click();
        await expect(page.getByRole('alert').first()).toContainText(
            /Begründung/i,
            { timeout: 10_000 },
        );

        await page.locator('[data-test="dispo-order-submit-open"]').click();
        await page.locator('[data-test="dispo-order-submit-confirm"]').click();
        await expect(
            page.locator('[data-test="dispo-order-submit-error"]'),
        ).toContainText(/Zeitraum|Begründung|Ausnahme/i, { timeout: 15_000 });
        await page
            .locator('[data-test="dispo-order-submit-dialog"]')
            .getByRole('button', { name: 'Abbrechen' })
            .click();
        await expect(
            page.locator('[data-test="dispo-order-status-badge"]'),
        ).toHaveText('Entwurf');

        await page
            .locator('[data-test^="period-unknown-reason-"]')
            .first()
            .fill('Kunde liefert Flight nach');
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

    test('J/F: Ausnahme konkretisieren aktualisiert den Gesamtzeitraum', async ({
        page,
    }) => {
        await login(page, 'sales@example.com');
        await startNewCalculation(page);
        await fillSpotPosition(page, 0);
        await saveCalculation(page);
        await createDispoFromCalculation(page);
        await setCustomerConfirmationException(page);

        await page
            .locator('[data-test^="period-unknown-exception-"]')
            .first()
            .click();
        await page
            .locator('[data-test^="period-unknown-reason-"]')
            .first()
            .fill('Flight folgt');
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
        const editor = page.locator(
            '[data-test^="dispo-order-operational-flight-"]',
        );
        await expect(editor.first()).toBeVisible({ timeout: 15_000 });
        await page
            .locator('[data-test="dispo-order-operational-flight-start"]')
            .fill('2027-03-01');
        await page
            .locator('[data-test="dispo-order-operational-flight-end"]')
            .fill('2027-03-14');
        await page
            .locator('[data-test="dispo-order-operational-flight-save"]')
            .click();
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('01.03.2027', { timeout: 15_000 });
        await expect(
            page.locator('[data-test="dispo-order-position-period-summary-0"]'),
        ).toContainText('01.03.2027');
        await expect(
            page.locator('[data-test="dispo-order-position-period-summary-0"]'),
        ).not.toContainText('Ausnahme');
        await page.reload();
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('14.03.2027');
        await expect(
            page.locator('[data-test="dispo-order-position-period-summary-0"]'),
        ).not.toContainText('Ausnahme');
    });

    test('L/REV-04/REV-07: Kampagne und Produkt speichern; RE-Pflicht', async ({
        page,
    }) => {
        await login(page, 'sales@example.com');
        await startNewCalculation(page);
        await fillSpotPosition(page, 0, '2027-03-01', '2027-03-14');
        await saveCalculation(page);
        await createDispoFromCalculation(page);

        await expect(
            page.locator('[data-test="dispo-invoice-recipient"]'),
        ).toHaveValue('');
        await page.locator('[data-test="dispo-campaign"]').fill('UX02 Kampagne');
        await page
            .locator('[data-test="dispo-product-title"]')
            .fill('UX02 Produkt');
        await page.locator('[data-test="dispo-order-header-save"]').click();
        await expect(page.getByText('Kopfdaten gespeichert')).toBeVisible({
            timeout: 15_000,
        });
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('01.03.2027');

        await page.reload();
        await expect(page.locator('[data-test="dispo-campaign"]')).toHaveValue(
            'UX02 Kampagne',
        );
        await expect(
            page.locator('[data-test="dispo-product-title"]'),
        ).toHaveValue('UX02 Produkt');
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('14.03.2027');

        await setCustomerConfirmationException(page);
        await page.locator('[data-test="dispo-invoice-recipient"]').selectOption(
            '',
        );
        await page.locator('[data-test="dispo-order-header-save"]').click();
        await expect(page.getByText('Kopfdaten gespeichert')).toBeVisible({
            timeout: 15_000,
        });
        await page.locator('[data-test="dispo-order-submit-open"]').click();
        await page.locator('[data-test="dispo-order-submit-confirm"]').click();
        await expect(
            page.locator('[data-test="dispo-order-submit-error"]'),
        ).toContainText(RECIPIENT_REQUIRED, { timeout: 15_000 });
        await page
            .locator('[data-test="dispo-order-submit-dialog"]')
            .getByRole('button', { name: 'Abbrechen' })
            .click();
        await expect(
            page
                .locator('[data-test="dispo-order-header-editor"]')
                .getByText(RECIPIENT_REQUIRED),
        ).toBeVisible();
        await expect(
            page.locator('[data-test="dispo-order-status-badge"]'),
        ).toHaveText('Entwurf');

        await saveCustomerRecipient(page);
        await page.locator('[data-test="dispo-order-submit-open"]').click();
        await page.locator('[data-test="dispo-order-submit-confirm"]').click();
        await expect(
            page.locator('[data-test="dispo-order-status-badge"]'),
        ).toHaveText('Wartet auf Vertriebsfreigabe', { timeout: 20_000 });
    });

    test('REV-07: Agentur als Rechnungsempfänger mit gültigem Account', async ({
        page,
    }) => {
        await login(page, 'sales@example.com');
        await startNewCalculation(page);
        await fillSpotPosition(page, 0, '2027-03-01', '2027-03-14');
        await saveCalculation(page);
        await createDispoFromCalculation(page);

        await expect(
            page.locator('[data-test="dispo-invoice-recipient"]'),
        ).toHaveValue('');
        await adoptFreitext(page, 'dispo-crm-agency', `UX02 Agentur ${Date.now()}`);
        await page.locator('[data-test="dispo-invoice-recipient"]').selectOption(
            'agency',
        );
        await page.locator('[data-test="dispo-order-header-save"]').click();
        await expect(page.getByText('Kopfdaten gespeichert')).toBeVisible({
            timeout: 15_000,
        });
        await setCustomerConfirmationException(page);
        await page.locator('[data-test="dispo-order-submit-open"]').click();
        await page.locator('[data-test="dispo-order-submit-confirm"]').click();
        await expect(
            page.locator('[data-test="dispo-order-status-badge"]'),
        ).toHaveText('Wartet auf Vertriebsfreigabe', { timeout: 20_000 });
        await expect(
            page.locator('[data-test="dispo-order-invoice-recipient-readonly"]'),
        ).toContainText('Agentur');
    });

    test('M/N/P: Rechnung per Ende, Zeitstempel, Logo, Rollen', async ({
        page,
    }) => {
        await login(page, 'sales@example.com');
        await startNewCalculation(page);
        await fillSpotPosition(page, 0, '2027-03-01', '2027-03-14');
        await saveCalculation(page);
        await createDispoFromCalculation(page);
        await setCustomerConfirmationException(page);
        await page.locator('[data-test="dispo-order-submit-open"]').click();
        await page.locator('[data-test="dispo-order-submit-confirm"]').click();
        await expect(
            page.locator('[data-test="dispo-order-status-badge"]'),
        ).toHaveText('Wartet auf Vertriebsfreigabe', { timeout: 20_000 });

        await expect(page.getByText('Erstellt am')).toBeVisible();
        await expect(page.getByText('Zuletzt bearbeitet')).toBeVisible();
        await expect(page.getByText('Eingereicht am')).toBeVisible();
        await expect(
            page.locator('[data-test="dispo-order-position-inventory-0"]'),
        ).toContainText('Radio Hamburg');
        await expect(
            page.locator('[data-test="dispo-order-position-0"] img'),
        ).toHaveAttribute('alt', 'Radio Hamburg');
        await expect(
            page.locator('[data-test="dispo-order-position-0"] img'),
        ).toHaveAttribute('src', '/images/senders/radio-hamburg.png');
        await screenshot(page, 'dispo-spot-logo-period.png');

        const detailUrl = page.url();
        await logout(page);
        await login(page, 'sales-b@example.com');
        await page.goto(detailUrl);
        await approveWithExceptionAcknowledgement(page);

        await logout(page);
        await login(page, 'disposition@example.com');
        await page.goto(detailUrl);
        await expect(
            page.locator('[data-test="dispo-order-status-badge"]'),
        ).toHaveText('Liegt bei Disposition', { timeout: 15_000 });
        await expect(
            page.locator('[data-test="dispo-order-invoice-end-options"]'),
        ).toBeVisible();
        await expect(
            page.locator('[data-test="dispo-order-invoice-end-month-2027-03"]'),
        ).toBeVisible();
        await page
            .locator('[data-test="dispo-order-invoice-end-month-input"]')
            .fill('2027-04');
        await page.locator('[data-test="dispo-order-invoice-end-add"]').click();
        await page.locator('[data-test="dispo-order-invoice-end-save"]').click();
        await expect(
            page.locator('[data-test="dispo-order-invoice-end-month-2027-03"]'),
        ).toBeVisible({ timeout: 15_000 });
        await expect(
            page.locator('[data-test="dispo-order-invoice-end-month-2027-04"]'),
        ).toBeVisible();
        await page.reload();
        await expect(
            page.locator('[data-test="dispo-order-invoice-end-month-2027-03"]'),
        ).toBeVisible({ timeout: 15_000 });
        await screenshot(page, 'dispo-spot-invoice-end.png');

        await logout(page);
        await login(page, 'sales@example.com');
        await page.goto(detailUrl);
        await expect(
            page.locator('[data-test="dispo-order-invoice-end-readonly"]'),
        ).toContainText('März');
        await expect(
            page.locator('[data-test="dispo-order-invoice-end-readonly"]'),
        ).toContainText('April');
    });

    test('K/T20/T21: historischer Auftrag und Revision behalten den Zeitraum', async ({
        page,
    }) => {
        test.setTimeout(240_000);
        await login(page, 'sales@example.com');
        await startNewCalculation(page);
        await fillSpotPosition(page, 0, '2027-03-01', '2027-03-14');
        await page.locator('[data-test="add-manual-position"]').click();
        await fillSpotPosition(page, 1, '2027-03-08', '2027-03-21');
        await page.locator('[data-test="add-manual-position"]').click();
        await fillSpotPosition(page, 2, '2027-03-20', '2027-03-28');
        await saveCalculation(page);
        await createDispoFromCalculation(page);
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('01.03.2027');
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('28.03.2027');

        await saveCustomerRecipient(page);
        await setCustomerConfirmationException(page);
        await page.locator('[data-test="dispo-order-submit-open"]').click();
        await page.locator('[data-test="dispo-order-submit-confirm"]').click();
        await expect(
            page.locator('[data-test="dispo-order-status-badge"]'),
        ).toHaveText('Wartet auf Vertriebsfreigabe', { timeout: 20_000 });

        const historicalUrl = page.url();
        await logout(page);
        await login(page, 'sales-b@example.com');
        await page.goto(historicalUrl);
        await page.locator('[data-test="dispo-order-reject-open"]').click();
        await page
            .locator('[data-test="dispo-order-reject-reason"]')
            .fill('UX02 Revision Zeitraum');
        await page.locator('[data-test="dispo-order-reject-confirm"]').click();
        await expect(
            page.locator('[data-test="dispo-order-status-badge"]'),
        ).toHaveText('Freigabe abgelehnt', { timeout: 15_000 });
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('01.03.2027');
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('28.03.2027');

        await logout(page);
        await login(page, 'sales@example.com');
        await page.goto(historicalUrl);
        await page.locator('[data-test="dispo-order-revise-open"]').click();
        await expect(page).toHaveURL(/kalkulationen\/\d+/, { timeout: 20_000 });
        await page.getByRole('button', { name: '4. Zusammenfassung' }).click();
        await page.locator('[data-test="dispo-order-create-open"]').click();
        await page.locator('[data-test="dispo-order-submit"]').click();
        await expect(page).toHaveURL(/dispoauftraege\/\d+/, { timeout: 20_000 });
        await expect(
            page.locator('[data-test="dispo-order-status-badge"]'),
        ).toHaveText('Entwurf');
        await expect(
            page.locator('[data-test="dispo-order-revises-link"]'),
        ).toContainText('Nachbesserung von');
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('01.03.2027');
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('28.03.2027');
        await expect(
            page.locator('[data-test="dispo-order-position-period-summary-0"]'),
        ).toContainText('01.03.2027');

        await page.goto(historicalUrl);
        await expect(
            page.locator('[data-test="dispo-order-status-badge"]'),
        ).toHaveText('Freigabe abgelehnt');
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('01.03.2027');
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('28.03.2027');
        await page.reload();
        await expect(
            page.locator('[data-test="dispo-order-status-badge"]'),
        ).toHaveText('Freigabe abgelehnt');
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('28.03.2027');
    });
});
