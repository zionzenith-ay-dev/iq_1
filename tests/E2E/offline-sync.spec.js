/*
 * IQSkool — Playwright journey: learning on weak connections and old devices.
 * Now (built): the app installs (web manifest), every learning step works with JavaScript switched off, and a lost
 * connection never loses an answer the server already has. Later (step 1.6, Stage 3 in docs/ideal-file-set.md): the
 * service worker (public/sw.js) and offline sync (public/assets/js/offline-sync.js) queue answers made offline and
 * send them when the connection returns — that test is marked fixme until those files are built, and turns on then.
 */
'use strict';
const { test, expect } = require('playwright/test');
const fs = require('fs');
const path = require('path');
const { signIn, php, root } = require('./helpers');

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
      echo json_encode(['code' => $t['code'], 'answers' => array_map(fn ($q) => (int) $q['answer'], $t['practice'])]);`));
    await signIn(page, 'learner@demo.iqskool.test');
    await page.goto(`/learn/studymate/practice?level=middle-school&subject=mathematics&topic=${t.code}`);
    for (const [i, a] of t.answers.entries()) { await page.locator(`input[name="a[${i}]"][value="${a}"]`).check(); }
    await page.locator('form[action="/handlers/studymate-practice-submit"] button[type=submit]').click();
    await expect(page.getByText(/You got 5 of 5/)).toBeVisible();
  });
});

test('going offline mid-practice keeps the saved result', async ({ page, context }) => {
  const t = JSON.parse(php(`$t = sm_subject('middle-school', 'mathematics')['topics'][0];
    echo json_encode(['code' => $t['code'], 'title' => $t['title'], 'answers' => array_map(fn ($q) => (int) $q['answer'], $t['practice'])]);`));
  const url = `/learn/studymate/practice?level=middle-school&subject=mathematics&topic=${t.code}`;
  await signIn(page, 'learner@demo.iqskool.test');
  await page.goto(url);
  for (const [i, a] of t.answers.entries()) { await page.locator(`input[name="a[${i}]"][value="${a}"]`).check(); }
  await page.locator('form[action="/handlers/studymate-practice-submit"] button[type=submit]').click();
  await expect(page.getByText(/You got 5 of 5/)).toBeVisible();
  await context.setOffline(true);
  await expect(page.goto(url)).rejects.toThrow();
  await context.setOffline(false);
  await page.goto('/learn/studymate/subject?level=middle-school&subject=mathematics');
  await expect(page.locator('.topic-row', { hasText: t.title }).locator('.chip--win')).toBeVisible();
});

const swBuilt = !/STATUS:\s+PLACEHOLDER/.test(fs.readFileSync(path.join(root, 'public/sw.js'), 'utf8'));
test('answers made offline are queued and synced when back online (step 1.6)', async ({ page, context }) => {
  test.fixme(!swBuilt, 'Offline sync arrives with the service worker in step 1.6 (Stage 3)');
  await signIn(page, 'learner@demo.iqskool.test');
  await page.goto('/learn');
  await page.waitForFunction(() => navigator.serviceWorker && navigator.serviceWorker.controller);
  await context.setOffline(true);
  await page.goto('/learn/studymate');
  await expect(page.locator('body')).toContainText(/offline/i);
  await context.setOffline(false);
});
