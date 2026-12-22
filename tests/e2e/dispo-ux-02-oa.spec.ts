import { mkdirSync, readFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { expect, test, type Page } from '@playwright/test';
import {
    approveWithExceptionAcknowledgement,
    setCustomerConfirmationException,
} from './helpers/customer-confirmation';
import { expandDispoPositionAdvanced } from './helpers/dispo-details';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const fixturePath = path.join(root, 'database/e2e-po-calc-tkp-d3d4-orders.json');
const screenshotDir = path.join(
    root,
    'docs/readiness/artifacts/dispo-ux-02-period-2026-12-18/screenshots',
);

type Fixture = {
    handoffCalc: {
        id: number;
    };
    oaInProgress: {
        id: number;
        positionId: number;
        calcFlightStart: string;
        calcFlightEnd: string;
    };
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

async function screenshot(page: Page, name: string) {
    mkdirSync(screenshotDir, { recursive: true });
    await page.screenshot({
        path: path.join(screenshotDir, name),
        fullPage: true,
    });
}

async function createDispoFromCalculation(page: Page) {
    await page.getByRole('button', { name: '4. Zusammenfassung' }).click();
    await expect(
        page.locator('[data-test="dispo-order-create-open"]'),
    ).toBeVisible({ timeout: 15_000 });
    await page.locator('[data-test="dispo-order-create-open"]').click();
    await expect(
        page.locator('[data-test="dispo-order-create-dialog"]'),
    ).toBeVisible({ timeout: 15_000 });
    await page.locator('[data-test="dispo-order-submit"]').click();
    await expect(page).toHaveURL(/dispoauftraege\/\d+/, { timeout: 20_000 });
}

test.describe('DISPO-UX-02 OA PERIOD Browserabnahme', () => {
    test('F/P: OA-Auftrag zeigt Logo und Calc-Flight; Konkretisierung aktualisiert den Gesamtzeitraum', async ({
        page,
    }) => {
        const fixture = loadFixture();
        const order = fixture.oaInProgress;

        await login(page, 'disposition@example.com');
        await page.goto(`/dispoauftraege/${order.id}`);
        await expect(
            page.locator('[data-test="dispo-order-status-badge"]'),
        ).toHaveText('In Bearbeitung', { timeout: 20_000 });
        await expect(
            page.locator('[data-test="dispo-order-position-0"] img'),
        ).toHaveAttribute(
            'src',
            '/images/senders/more-kombi-online-audio.png',
        );
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('01.04.2026');
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('30.04.2026');
        await expect(
            page.locator('[data-test="dispo-order-position-period-summary-0"]'),
        ).toContainText('01.04.2026');
        await screenshot(page, 'dispo-oa-complete-campaign-period.png');

        await expect(
            page.locator(
                `[data-test="dispo-order-operational-flight-${order.positionId}"]`,
            ),
        ).toBeVisible();
        await page
            .locator('[data-test="dispo-order-operational-flight-start"]')
            .fill('2026-04-05');
        await page
            .locator('[data-test="dispo-order-operational-flight-end"]')
            .fill('2026-04-20');
        await page
            .locator('[data-test="dispo-order-operational-flight-save"]')
            .click();
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('05.04.2026', { timeout: 15_000 });
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('20.04.2026');
        await expect(
            page.locator('[data-test="dispo-order-position-period-summary-0"]'),
        ).toContainText('05.04.2026');
        await page.reload();
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('20.04.2026');
        await screenshot(page, 'dispo-oa-concretized-period.png');
    });

    test('FINAL-02: Calc-Flight gilt bis zum Abschluss ohne erneute Zeitraum-Eingabe', async ({
        page,
    }) => {
        test.setTimeout(240_000);
        const fixture = loadFixture();
        await login(page, 'sales@example.com');
        await page.goto(`/kalkulationen/${fixture.handoffCalc.id}`);
        await expect(
            page.getByRole('heading', { name: 'Kalkulation' }),
        ).toBeVisible({ timeout: 20_000 });

        await createDispoFromCalculation(page);
        await expect(
            page.locator('[data-test="dispo-order-campaign-period-value"]'),
        ).toContainText('01.04.2026');
        await setCustomerConfirmationException(page);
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

        await logout(page);
        await login(page, 'disposition@example.com');
        await page.goto(detailUrl);
        await expect(
            page.locator('[data-test="dispo-order-status-badge"]'),
        ).toHaveText('Liegt bei Disposition', { timeout: 15_000 });
        await page
            .locator('[data-test="dispo-order-status-action-in_progress"]')
            .click();
        await expect(
            page.locator('[data-test="dispo-order-status-badge"]'),
        ).toHaveText('In Bearbeitung', { timeout: 15_000 });

        await expect(
            page.locator(
                '[data-test="dispo-order-oa-operational-flight-blocker-hint"]',
            ),
        ).toHaveCount(0);
        await expandDispoPositionAdvanced(page, 0);
        await expect(
            page.locator('[data-test="dispo-order-operational-flight-status-set"]'),
        ).toContainText('Kalkulationszeitraum übernommen');
        await expect(
            page.locator('[data-test="dispo-order-operational-flight-start"]'),
        ).toHaveValue('');
        await expect(
            page.locator('[data-test="dispo-order-operational-flight-end"]'),
        ).toHaveValue('');

        await page
            .locator('[data-test="dispo-order-invoice-end-month-4"]')
            .click();
        await page.locator('[data-test="dispo-order-invoice-end-save"]').click();
        await expect(
            page.locator('[data-test="dispo-order-invoice-end-month-4"]'),
        ).toHaveAttribute('aria-pressed', 'true', { timeout: 15_000 });
        await page.reload();
        await expect(
            page.locator('[data-test="dispo-order-status-badge"]'),
        ).toHaveText('In Bearbeitung', { timeout: 15_000 });

        await page
            .locator('[data-test="dispo-order-status-action-disposed"]')
            .click();
        await expect(
            page.locator('[data-test="dispo-order-operational-status-error"]'),
        ).toHaveCount(0);
        await expect(
            page.locator('[data-test="dispo-order-status-badge"]'),
        ).toHaveText('Disponiert', { timeout: 15_000 });
        await page.locator('[data-test="dispo-order-complete-action"]').click();
        await expect(
            page.locator('[data-test="dispo-order-status-badge"]'),
        ).toHaveText('Abgeschlossen', { timeout: 15_000 });
        await screenshot(page, 'dispo-oa-final02-complete-without-reentry.png');
    });
});
