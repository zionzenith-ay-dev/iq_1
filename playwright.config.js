/*
 * IQSkool — Playwright configuration for the browser journeys in tests/E2E (step 0.2 · docs/qa-guide.md).
 * The site must be running with the demo seed loaded (CI: PHP built-in server on :8080 after the PHP journeys).
 *
 *   E2E_BASE_URL=http://localhost:8080 npx playwright test --trace off      (npm run e2e)
 *
 * One worker: the journeys share the demo accounts. Chromium only (the target devices are Android phones and
 * school PCs); a phone-sized project runs the same journeys at 390px wide.
 */
'use strict';
const { defineConfig, devices } = require('playwright/test');

module.exports = defineConfig({
  testDir: 'tests/E2E',
  testMatch: '*.spec.js',
  timeout: 60000,
  expect: { timeout: 8000 },
  workers: 1,
  fullyParallel: false,
  retries: process.env.CI ? 1 : 0,
  reporter: process.env.CI ? [['list'], ['github']] : 'list',
  use: {
    baseURL: (process.env.E2E_BASE_URL || 'http://localhost:8080').replace(/\/$/, ''),
    trace: 'off',
    screenshot: 'only-on-failure',
    locale: 'en-NG',
    timezoneId: 'Africa/Lagos',
  },
  projects: [
    { name: 'desktop', use: { ...devices['Desktop Chrome'] } },
    { name: 'phone', use: { ...devices['Pixel 7'] }, grep: /@phone/ },
  ],
});
