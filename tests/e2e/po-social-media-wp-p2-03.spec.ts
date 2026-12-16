import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { expect, test, type Page } from '@playwright/test';

/**
 * WP-P2-03: Social-Anwenderworkflow (isoliert, Port 8091).
 * Wizard → Social → Leistungen → Booster → Zusatzkosten → Speichern → Reload → Dispo.
 */
const root = path.resolve(
    path.dirname(fileURLToPath(import.meta.url)),
    '../..',
);
const fixturePath = path.join(root, 'database/e2e-social-media-wp-p2-03.json');
const e2eDb = path.join(root, 'database/e2e-social-media-wp-p2-03.sqlite');

type Fixture = {
    medium: { id: number; code: string; name: string; bookable: boolean };
    inventory: { id: number; code: string; name: string };
    service_type: { id: number; code: string; name: string };
    price: { id: number; unit_price: string; year: number };
    registry: {
        catalog_pair_status: string;
        current_released_version: string;
        e2e_fake_released: boolean;
    };
    booking_code: string;
};

function loadFixture(): Fixture {
    return JSON.parse(readFileSync(fixturePath, 'utf8')) as Fixture;
}

function sqliteScalar(
    sql: string,
    params: Array<string | number> = [],
): string {
    const php = [
        '$pdo = new PDO("sqlite:" . getenv("SOC_E2E_DB"));',
        '$st = $pdo->prepare(getenv("SOC_E2E_SQL"));',
        '$params = json_decode(getenv("SOC_E2E_PARAMS"), true);',
        '$st->execute($params);',
        '$val = $st->fetchColumn();',
        'echo $val === false || $val === null ? "" : (string) $val;',
    ].join('');

    return execFileSync('php', ['-r', php], {
        encoding: 'utf8',
        env: {
            ...process.env,
            SOC_E2E_DB: e2eDb,
            SOC_E2E_SQL: sql,
            SOC_E2E_PARAMS: JSON.stringify(params),
        },
    }).trim();
}

async function login(page: Page, email = 'sales@example.com') {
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

async function waitForPreview(page: Page) {
    await expect(page.locator('[data-test="preview-loading"]')).toHaveCount(0, {
        timeout: 30_000,
    });
}

async function waitForSchemaReady(page: Page) {
    await expect(page.locator('[data-test="wizard-schema-loading"]')).toHaveCount(
        0,
        { timeout: 60_000 },
    );
}

async function selectInventory(page: Page, inventoryCode: string) {
    const expand = page.locator('[data-test="position-inventory-expand-0"]');
    if (await expand.isVisible()) {
        await expand.click();
    }
    await page
        .locator(`[data-test="position-inventory-tile-0-${inventoryCode}"]`)
        .click();
}

async function saveCalculation(page: Page): Promise<number> {
    await page.getByRole('button', { name: '4. Zusammenfassung' }).click();
    await waitForPreview(page);
    await waitForSchemaReady(page);

    let saved = false;
    for (let attempt = 1; attempt <= 3; attempt++) {
        const saveResponse = page.waitForResponse(
            (response) => {
                const request = response.request();
                const pathname = new URL(request.url()).pathname;

                return (
                    request.method() === 'POST' &&
                    /\/kalkulationen\/?$/.test(pathname) &&
                    response.status() < 400
                );
            },
            { timeout: 30_000 },
        );
        await page.locator('[data-test="wizard-save"]').click();
        try {
            await saveResponse;
            saved = true;
            break;
        } catch {
            await waitForSchemaReady(page);
            await waitForPreview(page);
        }
    }
    expect(saved, 'Kalkulation speichern (POST)').toBe(true);
    await expect(page).toHaveURL(/\/kalkulationen\/\d+$/, { timeout: 60_000 });
    const calcId = Number(
        page.url().match(/\/kalkulationen\/(\d+)/)?.[1] ?? '0',
    );
    expect(calcId).toBeGreaterThan(0);

    return calcId;
}

test.describe.configure({ mode: 'serial' });

test.describe('WP-P2-03 Social Media Browser Workflow', () => {
    test('Isolation und Catalog released/v1 ohne Fake', async () => {
        expect(e2eDb.includes('dispo_mat_core')).toBe(false);
        const fixture = loadFixture();
        expect(fixture.registry.catalog_pair_status).toBe('released');
        expect(fixture.registry.current_released_version).toBe('v1');
        expect(fixture.registry.e2e_fake_released).toBe(false);
        expect(fixture.medium.bookable).toBe(true);
        expect(fixture.booking_code).toBe('US');
        expect(fixture.price.unit_price).toBe('250.00');
    });

    test('Wizard → Leistungen → Booster → Zusatzkosten → Speichern → Reload → Dispo', async ({
        page,
    }) => {
        const fixture = loadFixture();
        await login(page);
        await page.goto('/kalkulationen/neu');
        await page.locator('[data-test="crm-customer-search"]').fill('Social E2E Kunde');
        await page.locator('[data-test="crm-customer-use-freitext"]').click();
        await page.getByRole('button', { name: '2. Werbeelemente' }).click();

        await selectInventory(page, fixture.inventory.code);
        await page
            .locator('[data-test="position-medium-0"]')
            .selectOption({ label: fixture.medium.name });

        await expect(
            page.locator('[data-test="social-media-editor-0"]'),
        ).toBeVisible({ timeout: 30_000 });

        // Sicherstellen, dass mindestens eine Leistungszeile existiert.
        const firstServiceType = page.locator(
            '[data-test="social-line-service-type-0-0"]',
        );
        if (!(await firstServiceType.isVisible().catch(() => false))) {
            await page.locator('[data-test="social-add-line-0"]').click();
        }
        await expect(firstServiceType).toBeVisible({ timeout: 30_000 });

        // Metadaten (Leistungsarten) nachladen abwarten.
        await expect
            .poll(async () => firstServiceType.locator('option').count(), {
                timeout: 30_000,
            })
            .toBeGreaterThan(1);

        await firstServiceType.selectOption({ label: fixture.service_type.name });
        await expect(
            page.locator('[data-test="social-line-unit-price-0-0"]'),
        ).toHaveValue('250.00');
        await page.locator('[data-test="social-line-quantity-0-0"]').fill('2');

        // Zweite Leistung (gleiche Art, Menge 1)
        await page.locator('[data-test="social-add-line-0"]').click();
        await page
            .locator('[data-test="social-line-service-type-0-1"]')
            .selectOption({ label: fixture.service_type.name });
        await page.locator('[data-test="social-line-quantity-0-1"]').fill('1');

        // SOCIAL-V2: Boosterbudget je Leistungszeile (bewusst hinzufügen).
        await page.locator('[data-test="social-line-booster-add-0-0"]').click();
        await page
            .locator('[data-test="social-line-booster-amount-0-0"]')
            .fill('100');

        await page.locator('[data-test="social-add-production-0"]').click();
        await page
            .locator('[data-test="social-production-label-0-0"]')
            .fill('Schnitt');
        await page
            .locator('[data-test="social-production-unit-price-0-0"]')
            .fill('40');

        await waitForPreview(page);
        await expect(
            page.locator('[data-test="social-media-summary-0"]'),
        ).toContainText('Medienpreis');

        // Screenshots: mehrere Leistungen (Vollseite) + Booster/Zusatzkosten (Viewport)
        await page.screenshot({
            path: path.join(
                root,
                'docs/readiness/artifacts/wp-p2-03-social/calc-multi-lines.png',
            ),
            fullPage: true,
        });
        await page
            .locator('[data-test="social-line-booster-amount-0-0"]')
            .scrollIntoViewIfNeeded();
        await page
            .locator('[data-test="social-production-label-0-0"]')
            .scrollIntoViewIfNeeded();
        await page.screenshot({
            path: path.join(
                root,
                'docs/readiness/artifacts/wp-p2-03-social/calc-booster-extras.png',
            ),
            fullPage: false,
        });

        const calcId = await saveCalculation(page);

        const positionId = Number(
            sqliteScalar(
                'select id from calculation_positions where calculation_id=? order by sort limit 1',
                [calcId],
            ),
        );
        expect(positionId).toBeGreaterThan(0);
        expect(
            sqliteScalar(
                'select cast(engine_profile_key as text) from calculation_positions where id=?',
                [positionId],
            ),
        ).toBe('social_media');
        expect(
            Number(
                sqliteScalar(
                    'select cast(media_gross as text) from calculation_positions where id=?',
                    [positionId],
                ),
            ),
        ).toBe(750); // 2*250 + 1*250
        expect(
            Number(
                sqliteScalar(
                    'select cast(social_booster_amount as text) from calculation_positions where id=?',
                    [positionId],
                ),
            ),
        ).toBe(100);
        expect(
            sqliteScalar(
                'select cast(social_booster_model as text) from calculation_positions where id=?',
                [positionId],
            ),
        ).toBe('per_line');
        expect(
            Number(
                sqliteScalar(
                    'select cast(booster_amount as text) from calculation_position_social_lines where calculation_position_id=? order by sort limit 1',
                    [positionId],
                ),
            ),
        ).toBe(100);
        expect(
            Number(
                sqliteScalar(
                    'select count(*) from calculation_position_social_lines where calculation_position_id=?',
                    [positionId],
                ),
            ),
        ).toBe(2);
        expect(
            Number(
                sqliteScalar(
                    'select count(*) from calculation_position_production_lines where calculation_position_id=?',
                    [positionId],
                ),
            ),
        ).toBe(1);

        // Wieder öffnen
        await page.reload();
        await page.getByRole('button', { name: '2. Werbeelemente' }).click();
        await expect(
            page.locator('[data-test="social-media-editor-0"]'),
        ).toBeVisible({ timeout: 30_000 });
        await expect(
            page.locator('[data-test="social-line-0-0"]'),
        ).toBeVisible();
        await expect(
            page.locator('[data-test="social-line-0-1"]'),
        ).toBeVisible({ timeout: 30_000 });
        await expect(
            page.locator('[data-test="social-line-booster-amount-0-0"]'),
        ).toHaveValue(/100/);

        // Screenshots: gespeicherte Kalkulation (Wizard Schritt 2)
        await page.screenshot({
            path: path.join(
                root,
                'docs/readiness/artifacts/wp-p2-03-social/calc-reopened.png',
            ),
            fullPage: true,
        });

        // Dispo-Übernahme nur auf Zusammenfassung (step 4)
        await page.getByRole('button', { name: '4. Zusammenfassung' }).click();
        await waitForPreview(page);
        await expect(
            page.locator('[data-test="dispo-order-create-open"]'),
        ).toBeVisible({ timeout: 30_000 });
        await page.locator('[data-test="dispo-order-create-open"]').click();
        const dialog = page.locator('[data-test="dispo-order-create-dialog"]');
        await expect(dialog).toBeVisible({ timeout: 15_000 });
        const detail = page.locator(
            `[data-test="dispo-order-position-detail-${positionId}"]`,
        );
        await expect(
            page.locator(`[data-test="dispo-order-position-${positionId}"]`),
        ).toHaveAttribute('data-adoptable', '1');
        await expect(detail).toContainText('Social Media');
        await expect(detail).not.toContainText('ungültig');
        // Adoptable Positionen sind vorausgewählt – analog Free-Position-E2E.
        await page.locator('[data-test="dispo-order-submit"]').click();
        await expect(page).toHaveURL(/dispoauftraege\/\d+/, { timeout: 60_000 });
        const orderId = Number(
            page.url().match(/dispoauftraege\/(\d+)/)?.[1] ?? '0',
        );
        expect(orderId).toBeGreaterThan(0);

        expect(
            sqliteScalar(
                'select cast(engine_profile_key as text) from dispo_order_positions where dispo_order_id=? and (line_role is null or line_role=?) order by sort limit 1',
                [orderId, 'media'],
            ),
        ).toBe('social_media');
        expect(
            Number(
                sqliteScalar(
                    'select count(*) from dispo_order_position_social_lines where dispo_order_position_id=(select id from dispo_order_positions where dispo_order_id=? and (line_role is null or line_role=?) order by sort limit 1)',
                    [orderId, 'media'],
                ),
            ),
        ).toBe(2);
        expect(
            Number(
                sqliteScalar(
                    'select count(*) from dispo_order_positions where dispo_order_id=? and line_role=?',
                    [orderId, 'production'],
                ),
            ),
        ).toBe(1);

        await page.screenshot({
            path: path.join(
                root,
                'docs/readiness/artifacts/wp-p2-03-social/e2e-dispo-order.png',
            ),
            fullPage: true,
        });
    });

    test('Admin Leistungsarten und Preise (isoliert)', async ({ page }) => {
        await login(page, 'admin@example.com');
        await page.goto('/administration/social-leistungsarten');
        await expect(page.getByText('Story E2E')).toBeVisible();
        await page.screenshot({
            path: path.join(
                root,
                'docs/readiness/artifacts/wp-p2-03-social/admin-service-types.png',
            ),
            fullPage: true,
        });

        await page.goto('/administration/social-preise');
        await expect(page.getByText('Social E2E Preis').or(page.getByText('250.00'))).toBeVisible();
        await page.screenshot({
            path: path.join(
                root,
                'docs/readiness/artifacts/wp-p2-03-social/admin-prices.png',
            ),
            fullPage: true,
        });
    });
});
