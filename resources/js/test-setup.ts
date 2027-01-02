import '@testing-library/jest-dom/vitest';
import { configure } from '@testing-library/react';
import { afterEach, beforeEach, vi } from 'vitest';
import { testNow } from '../../tests/e2e/helpers/test-clock';

configure({ testIdAttribute: 'data-test' });

// CI-2027: nur das Datum wird kontrolliert, Timer laufen normal weiter.
const controlledNow = testNow();
vi.setSystemTime(controlledNow);
beforeEach(() => {
    vi.setSystemTime(controlledNow);
});
afterEach(() => {
    vi.useRealTimers();
});
