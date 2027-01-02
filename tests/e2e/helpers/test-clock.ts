/**
 * CI-2027: Gegenstück zu Tests\Support\TestClock für Playwright und Vitest.
 * Muss mit TestClock::REFERENCE_DATE übereinstimmen.
 */
const DAY_MS = 86_400_000;

export const TEST_REFERENCE_DATE =
    process.env.DISPO_TEST_DATE || '2026-12-30';

export function testClockOffsetMs(systemNow: number = Date.now()): number {
    const reference = Date.parse(`${TEST_REFERENCE_DATE}T00:00:00Z`);

    return reference - (systemNow - (systemNow % DAY_MS));
}

export function testNow(): Date {
    const systemNow = Date.now();

    return new Date(systemNow + testClockOffsetMs(systemNow));
}
