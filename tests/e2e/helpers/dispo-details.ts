import { expect, type Page } from '@playwright/test';

/** REV-06: eingeklappte Dispo-Details vor Assertions öffnen. */
export async function expandDispoDetails(
    page: Page,
    dataTest: string,
): Promise<void> {
    const details = page.locator(`[data-test="${dataTest}"]`);
    await expect(details).toBeVisible({ timeout: 15_000 });
    await details.evaluate((el: HTMLDetailsElement) => {
        el.open = true;
    });
}

export async function expandDispoPositionAdvanced(
    page: Page,
    index = 0,
): Promise<void> {
    await expandDispoDetails(page, `dispo-order-position-advanced-${index}`);
}
