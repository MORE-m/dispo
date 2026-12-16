import { expect, test, type Page } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';
import { ensureWizardInventorySelected } from './helpers/wizard-inventory';

/**
 * CALC-DISCOUNT-01: Positionsrabatte unter 2. Werbeelemente,
 * Zusammenfassung unter 3. Konditionen ohne zweite Pflege.
 */
const shotDir = path.resolve(
    'docs/readiness/artifacts/po-go-calc-discount-01-2026-12-16/browser',
);

async function login(page: Page, email = 'sales@example.com') {
    await page.context().clearCookies();
    await page.goto('/login');
    await expect(page.locator('#email')).toBeVisible({ timeout: 30_000 });
    await page.locator('#email').fill(email);
    await page.locator('#password').fill('password');
    await page.locator('button[type="submit"]').first().click();
    await page.waitForFunction(
        () => !window.location.pathname.includes('/login'),
        undefined,
        { timeout: 30_000 },
    );
}

async function selectMediumByCodeOrLabel(
    page: Page,
    index: number,
    code: string,
    labelHint: RegExp,
) {
    const select = page.locator(`[data-test="position-medium-${index}"]`);
    await expect(select).toBeVisible({ timeout: 30_000 });
    const byCode = select.locator(`option[value="${code}"]`);
    if ((await byCode.count()) > 0) {
        const value = await byCode.getAttribute('value');
        await select.selectOption(value!);
        return;
    }
    const byLabel = select
        .locator('option')
        .filter({ hasText: labelHint })
        .first();
    await expect(byLabel).toBeAttached({ timeout: 15_000 });
    const value = await byLabel.getAttribute('value');
    expect(value).toBeTruthy();
    await select.selectOption(value!);
}

async function forceInventory(
    page: Page,
    index: number,
    code: string,
    label: string,
    inventoryId?: number,
) {
    const select = page.locator(`[data-test="position-inventory-${index}"]`);
    await expect(select).toBeAttached({ timeout: 30_000 });
    if (inventoryId !== undefined) {
        await select.selectOption(String(inventoryId), { force: true });
        await expect(select).toHaveValue(String(inventoryId), {
            timeout: 15_000,
        });
        return;
    }
    const picker = page.locator(
        `[data-test="position-inventory-picker-${index}"]`,
    );
    if ((await picker.getAttribute('data-expanded')) !== 'true') {
        const expand = page.locator(
            `[data-test="position-inventory-expand-${index}"]`,
        );
        if ((await expand.count()) > 0) {
            await expand.click();
        }
    }
    const tile = page.locator(
        `[data-test="position-inventory-tile-${index}-${code}"]`,
    );
    if ((await tile.count()) > 0) {
        await tile.click({ force: true });
    } else {
        await ensureWizardInventorySelected(page, index, { code, label });
    }
    await expect(select).not.toHaveValue('', { timeout: 15_000 });
}

async function fillMinimalSpots(page: Page, index: number) {
    const rangeSpots = page.locator(`[data-test="range-spots-${index}-0"]`);
    const scheduleSpots = page
        .locator(`[data-test^="planner-schedule-spots-${index}-"]`)
        .first();
    if ((await rangeSpots.count()) > 0) {
        await rangeSpots.fill('50');
        return;
    }
    if ((await scheduleSpots.count()) > 0) {
        await scheduleSpots.fill('20');
        return;
    }
    // SWF ohne vorausgefüllten Range: Range anlegen
    const addRange = page.locator(`[data-test="range-add-${index}"]`);
    if ((await addRange.count()) > 0) {
        await addRange.click();
        await page.locator(`[data-test="range-spots-${index}-0"]`).fill('20');
    }
}

async function addPositionDiscount(page: Page, index: number, percent: string) {
    const panel = page.locator(
        `[data-test="position-discounts-panel-${index}"]`,
    );
    await expect(panel).toBeVisible({ timeout: 30_000 });
    const add = page.locator(
        `[data-test="positions.${index}.position_discounts-add"]`,
    );
    await expect(add).toBeVisible({ timeout: 15_000 });
    await add.click();
    const percentInput = page.locator(
        `[data-test="positions.${index}.position_discounts-percent-0"]`,
    );
    await expect(percentInput).toBeVisible({ timeout: 15_000 });
    await percentInput.fill(percent);
}

test.describe('CALC-DISCOUNT-01 Positionsrabatt-UX', () => {
    test.setTimeout(300_000);

    test('Werbeelemente: 3 Positionsrabatte inkl. gleiches Inventar; Konditionen nur Summary + Auftrag', async ({
        page,
    }) => {
        fs.mkdirSync(shotDir, { recursive: true });

        await login(page);
        await page.goto('/kalkulationen/neu');
        const search = page.locator('[data-test="crm-customer-search"]');
        if (await search.isVisible().catch(() => false)) {
            await search.fill('CALC-DISCOUNT-01 Browser');
            const freitext = page.locator(
                '[data-test="crm-customer-use-freitext"]',
            );
            if (await freitext.isVisible().catch(() => false)) {
                await freitext.click();
            }
        } else {
            await page.getByLabel('Kunde').fill('CALC-DISCOUNT-01 Browser');
        }
        await page.getByLabel('Kampagne').fill('CALC-DISCOUNT-01 UX');
        await page.getByRole('button', { name: '2. Werbeelemente' }).click();

        // Position 0: Radio Hamburg · Werbespot
        await forceInventory(page, 0, 'inv_radio_hamburg', 'Radio Hamburg', 3);
        await selectMediumByCodeOrLabel(page, 0, '1', /^Werbespot$/);
        await fillMinimalSpots(page, 0);
        await addPositionDiscount(page, 0, '20');

        // Position 1: gleiches Inventar, anderes Werbemittel
        await page.locator('[data-test="add-manual-position"]').click();
        await forceInventory(page, 1, 'inv_radio_hamburg', 'Radio Hamburg', 3);
        await selectMediumByCodeOrLabel(
            page,
            1,
            '14',
            /Trailer\/Vorpr\. Element Station Voice/,
        );
        await fillMinimalSpots(page, 1);
        await addPositionDiscount(page, 1, '10');

        // Position 2: anderes Inventar (Kombi) · Werbespot
        await page.locator('[data-test="add-manual-position"]').click();
        await forceInventory(
            page,
            2,
            'inv_more_hamburg_kombi',
            'MORE Hamburg-Kombi',
            1,
        );
        await selectMediumByCodeOrLabel(page, 2, '1', /^Werbespot$/);
        await fillMinimalSpots(page, 2);
        await addPositionDiscount(page, 2, '5');

        await page.screenshot({
            path: path.join(shotDir, '01-werbeelemente-positionsrabatte.png'),
            fullPage: true,
        });

        // Labels müssen Inventar + Werbemittel zeigen
        await expect(
            page.getByText(/Positionsrabatte – Radio Hamburg ·/i).first(),
        ).toBeVisible();
        await expect(
            page.locator('[data-test="position-discounts-panel-0"]'),
        ).toBeVisible();
        await expect(
            page.locator('[data-test="position-discounts-panel-1"]'),
        ).toBeVisible();
        await expect(
            page.locator('[data-test="position-discounts-panel-2"]'),
        ).toBeVisible();

        // Konditionen: Summary + Auftrag, keine zweite Positions-Add-Buttons
        await page.getByRole('button', { name: '3. Konditionen' }).click();
        await expect(
            page.locator('[data-test="position-discounts-summary"]'),
        ).toBeVisible({ timeout: 30_000 });
        await expect(
            page.locator('[data-test="positions.0.position_discounts-add"]'),
        ).toHaveCount(0);
        await expect(
            page.locator('[data-test="order_discounts-add"]'),
        ).toBeVisible();

        await page.locator('[data-test="order_discounts-add"]').click();
        await page
            .locator('[data-test="order_discounts-percent-0"]')
            .fill('10');

        await page.screenshot({
            path: path.join(shotDir, '02-konditionen-summary-auftrag.png'),
            fullPage: true,
        });

        // Speichern
        const saveBtn = page.locator('[data-test="wizard-save"]');
        if ((await saveBtn.count()) > 0) {
            await saveBtn.click();
        } else {
            await page.getByRole('button', { name: /^Speichern$/i }).click();
        }
        await expect(page).toHaveURL(/\/kalkulationen\/\d+/, {
            timeout: 90_000,
        });
        const editUrl = page.url();

        await page.screenshot({
            path: path.join(shotDir, '03-nach-speichern.png'),
            fullPage: true,
        });

        // Reopen → Werbeelemente: Positionsrabatte noch da
        await page.goto(editUrl);
        await page.getByRole('button', { name: '2. Werbeelemente' }).click();
        await expect(
            page.locator(
                '[data-test="positions.0.position_discounts-percent-0"]',
            ),
        ).toHaveValue(/^(20|20\.0+)$/);
        await expect(
            page.locator(
                '[data-test="positions.1.position_discounts-percent-0"]',
            ),
        ).toHaveValue(/^(10|10\.0+)$/);
        await expect(
            page.locator(
                '[data-test="positions.2.position_discounts-percent-0"]',
            ),
        ).toHaveValue(/^(5|5\.0+)$/);
        const inv0 = await page
            .locator('[data-test="position-inventory-0"]')
            .inputValue();
        const inv2 = await page
            .locator('[data-test="position-inventory-2"]')
            .inputValue();
        expect(inv2).not.toEqual('');
        expect(inv2).not.toEqual(inv0);
        await expect(
            page.locator('[data-test="position-discounts-panel-2"]'),
        ).toContainText(/MORE Hamburg-Kombi|Werbespot/i);

        // Gesamtrabatt nach Reopen unter Konditionen
        await page.getByRole('button', { name: '3. Konditionen' }).click();
        await expect(
            page.locator('[data-test="order_discounts-percent-0"]'),
        ).toHaveValue(/^(10|10\.0+)$/);

        // Bearbeiten: Positionsrabatt 20 → 15
        await page.getByRole('button', { name: '2. Werbeelemente' }).click();
        await page
            .locator('[data-test="positions.0.position_discounts-percent-0"]')
            .fill('15');
        await expect(
            page.locator(
                '[data-test="positions.0.position_discounts-percent-0"]',
            ),
        ).toHaveValue('15');

        // Entfernen: Positionsrabatt Position 2
        await page
            .locator('[data-test="positions.2.position_discounts-remove-0"]')
            .click();
        await expect(
            page.locator(
                '[data-test="positions.2.position_discounts-percent-0"]',
            ),
        ).toHaveCount(0);

        await page.screenshot({
            path: path.join(shotDir, '04-reopen-werbeelemente.png'),
            fullPage: true,
        });

        const saveAgain = page.locator('[data-test="wizard-save"]');
        if ((await saveAgain.count()) > 0) {
            await saveAgain.click();
        } else {
            await page.getByRole('button', { name: /^Speichern$/i }).click();
        }
        await expect(page).toHaveURL(/\/kalkulationen\/\d+/, {
            timeout: 90_000,
        });

        // Pflicht: Dispo-Übernahme inkl. Positionsrabatte
        await page.getByRole('button', { name: '4. Zusammenfassung' }).click();
        const openDispo = page.locator('[data-test="dispo-order-create-open"]');
        await expect(openDispo).toBeVisible({ timeout: 30_000 });
        await openDispo.click();
        await expect(
            page.locator('[data-test="dispo-order-create-dialog"]'),
        ).toBeVisible({ timeout: 15_000 });
        await page.locator('[data-test="dispo-order-submit"]').click();
        await expect(page).toHaveURL(/\/dispoauftraege\/\d+/, {
            timeout: 60_000,
        });
        await expect(page.locator('body')).toContainText(/15\s*%|Rabatt/i);

        await page.screenshot({
            path: path.join(shotDir, '05-dispo.png'),
            fullPage: true,
        });
    });
});
