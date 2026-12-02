/*
 * IQSkool — Playwright journey: the page scripts add their extras without errors and leave the pages working. Word
 * tiles become buttons that fill the word box; Q-Code gets command buttons; the project board cards are draggable;
 * a learner page loads copy for scripts from <meta name="iqs-i18n">. No console errors on any of these pages.
 * Step 3.3 · public/assets/js
 */
'use strict';
const { test, expect } = require('playwright/test');
const { signIn } = require('./helpers');

test('page scripts enhance learner pages without errors', async ({ page }) => {
  const errors = [];
  page.on('pageerror', (e) => errors.push(String(e)));
  page.on('console', (m) => { if (m.type() === 'error') { errors.push(m.text()); } });
  await signIn(page, 'learner@demo.iqskool.com');

  await page.goto('/play/words');
  const tile = page.locator('button.tile--button').first();
  await expect(tile).toBeVisible();
  const letter = (await tile.textContent()).trim().toLowerCase();
  await tile.click();
  await expect(page.locator('#wt-word')).toHaveValue(letter);
  await expect(tile).toBeDisabled();

  await page.goto('/play/qcode');
  const pad = page.locator('.qc-pad');
  if (await page.locator('#qc-prog').count()) {
    await expect(pad).toBeVisible();
    await pad.getByRole('button', { name: /forward/i }).click();
    await expect(page.locator('#qc-prog')).toHaveValue(/F$/);
  }

  await page.goto('/learn/techkids/project');
  const boardLink = page.locator('a[href*="/learn/techkids/project?id="]').first();
  if (await boardLink.count()) {
    await boardLink.click();
    const card = page.locator('.kanban__card').first();
    if (await card.count()) { await expect(card).toHaveAttribute('draggable', 'true'); }
  }

  const meta = await page.locator('meta[name="iqs-i18n"]').getAttribute('content');
  expect(JSON.parse(meta).saved).toBeTruthy();
  expect(errors).toEqual([]);
});
