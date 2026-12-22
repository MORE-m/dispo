import { expect, type Page } from '@playwright/test';

/**
 * DISPO-UX-02 / REV-01: Submit braucht einen konkreten Positionszeitraum.
 * Setzt den Wizard-Flight, ohne eine Ausnahme vorauszuwählen.
 */
export async function ensureWizardFlightPeriod(
    page: Page,
    positionIndex = 0,
    start = '2027-03-01',
    end = '2027-03-14',
): Promise<void> {
    const startInput = page.locator(
        `[data-test="flight-period-start-${positionIndex}"]`,
    );
    await expect(startInput).toBeVisible({ timeout: 15_000 });
    await startInput.fill(start);
    await page
        .locator(`[data-test="flight-period-end-${positionIndex}"]`)
        .fill(end);
}
