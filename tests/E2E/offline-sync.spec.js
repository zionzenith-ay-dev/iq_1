/*
 * IQSkool — Playwright journey: learning on weak connections and old devices.
 * The app installs (web manifest); every learning step works with JavaScript switched off; with the service worker
 * (public/sw.js, step 1.6) pages a learner opened stay readable offline, unvisited pages show an offline notice,
 * practice done offline is kept in IndexedDB (public/assets/js/offline-sync.js) and marked by the server when the
 * connection returns, and signing out clears the saved pages on a shared device.
 */
'use strict';
const { test, expect } = require('playwright/test');
const fs = require('fs');
const path = require('path');
const { signIn, php, root } = require('./helpers');

const swBuilt = !/STATUS:\s+PLACEHOLDER/.test(fs.readFileSync(path.join(root, 'public/sw.js'), 'utf8'));

test('the web app manifest is valid and linked', async ({ page, request }) => {
  await page.goto('/');
  await expect(page.locator('link[rel=manifest]')).toHaveAttribute('href', '/manifest.webmanifest');
  const res = await request.get('/manifest.webmanifest');
  expect(res.ok()).toBe(true);
  const m = await res.json();
  expect(m.name).toBe('IQSkool');
  expect(m.start_url).toBe('/');
  expect(m.display).toBe('standalone');
  expect(m.icons.length).toBeGreaterThan(0);
});

test.describe('with JavaScript switched off', () => {
  test.use({ javaScriptEnabled: false });

  test('a learner signs in, practises and gets marked @phone', async ({ page }) => {
    const t = JSON.parse(php(`$t = sm_subject('middle-school', 'mathematics')['topics'][1];
      echo json_encode(['code' => $t['code'], 'answers' => array_map(fn ($q) => (int) $q['answer'], array_values(sm_round_items($t, 1)))]);`));
    await signIn(page, 'learner@demo.iqskool.com');
    await page.goto(`/learn/studymate/practice?level=middle-school&subject=mathematics&topic=${t.code}`);
    for (const [i, a] of t.answers.entries()) { await page.locator(`input[name="a[${i}]"][value="${a}"]`).check(); }
    await page.locator('form[action="/handlers/studymate-practice-submit"] button[type=submit]').click();
    await expect(page.getByText(/You got 5 of 5/)).toBeVisible();
  });
});

test('with the service worker, visited pages open offline and offline practice is marked later', async ({ page, context }) => {
  test.skip(!swBuilt, 'Offline support arrives with the service worker in step 1.6');
  const t = JSON.parse(php(`$t = sm_subject('middle-school', 'mathematics')['topics'][0];
    echo json_encode(['code' => $t['code'], 'title' => $t['title'], 'answers' => array_map(fn ($q) => (int) $q['answer'], array_values(sm_round_items($t, 1)))]);`));
  const practice = `/learn/studymate/practice?level=middle-school&subject=mathematics&topic=${t.code}`;
  await signIn(page, 'learner@demo.iqskool.com');
  await page.goto('/learn');
  await page.evaluate(() => navigator.serviceWorker.ready);
  await page.reload();                              // the worker now controls the page
  await page.goto(practice);                        // visited online, so saved for offline
  await expect(page.locator('form[action="/handlers/studymate-practice-submit"]')).toBeVisible();

  await context.setOffline(true);
  await page.goto(practice);
  await expect(page.locator('form[action="/handlers/studymate-practice-submit"]')).toBeVisible();   // the saved copy
  for (const [i, a] of t.answers.entries()) { await page.locator(`input[name="a[${i}]"][value="${a}"]`).check(); }
  await page.locator('form[action="/handlers/studymate-practice-submit"] button[type=submit]').click();
  await expect(page.locator('[data-offline-status]')).toContainText('saved on this device');
  const queued = await page.evaluate(() => new Promise((resolve) => {
    const r = indexedDB.open('iqs-offline', 1);
    r.onsuccess = () => { const q = r.result.transaction('answers').objectStore('answers').count(); q.onsuccess = () => resolve(q.result); };
  }));
  expect(queued).toBeGreaterThanOrEqual(1);
  await page.goto('/learn/rewards');                // never visited: the offline page
  await expect(page.getByRole('heading', { name: 'You are offline' })).toBeVisible();

  await context.setOffline(false);
  await page.goto('/learn');
  await expect(page.locator('[data-offline-status]')).toContainText('marked', { timeout: 15000 });
  await page.goto('/learn/studymate/subject?level=middle-school&subject=mathematics');
  await expect(page.locator('.topic-row', { hasText: t.title }).locator('.chip--win')).toBeVisible();
});

test('signing out clears pages saved for offline', async ({ page }) => {
  test.skip(!swBuilt, 'Offline support arrives with the service worker in step 1.6');
  await signIn(page, 'learner@demo.iqskool.com');
  await page.goto('/learn');
  await page.evaluate(() => navigator.serviceWorker.ready);
  await page.reload();
  expect(await page.evaluate(async () => (await caches.keys()).some((k) => k.endsWith('-pages')))).toBe(true);
  await page.locator('form[action="/handlers/logout"] button').first().click();
  await expect(page).toHaveURL(/\/login/);
  await expect.poll(async () => page.evaluate(async () => (await caches.keys()).some((k) => k.endsWith('-pages')))).toBe(false);
});
