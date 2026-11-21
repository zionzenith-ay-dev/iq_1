/*
 * IQSkool — Playwright journey: a teacher drafts a lesson plan from a StudyMate topic, edits it, sees a plan without
 * objectives stopped, saves it, shares it in Resources, opens the print view, and deletes it. Step 2.4 ·
 * public/teach/lesson-plans.php · includes/ednet_functions.php en_lp_from_topic()
 */
'use strict';
const { test, expect } = require('playwright/test');
const { signIn, acceptDialogs, runId } = require('./helpers');

test('teacher drafts, saves, shares, prints and deletes a lesson plan', async ({ page }) => {
  const name = `E2E plan ${runId()}`;
  acceptDialogs(page);
  await signIn(page, 'teacher@demo.iqskool.test');
  await page.goto('/teach/lesson-plans');

  // Start from the first StudyMate topic offered
  await page.locator('#lp-from').selectOption({ index: 1 });
  await page.locator('form[action="/teach/lesson-plans"] button[type=submit]').click();
  await expect(page.getByText('Drafted from the StudyMate lesson')).toBeVisible();
  await expect(page.locator('#f-objectives')).not.toHaveValue('');

  // Objectives are required
  await page.locator('#f-topic').fill(name);
  const objectives = await page.locator('#f-objectives').inputValue();
  await page.locator('#f-objectives').fill('');
  await page.locator('button[name=action][value=save]').click();
  // The browser stops the form (required field); the server refuses it too (scripts/auth-smoke.php §15f)
  expect(await page.locator('#f-objectives').evaluate((el) => el.validity.valueMissing)).toBe(true);
  await expect(page).toHaveURL(/from=/);

  await page.locator('#f-topic').fill(name);
  await page.locator('#f-objectives').fill(objectives + '\nExplain the idea to a partner in one sentence.');
  await page.locator('button[name=action][value=save]').click();
  await expect(page.getByText('Lesson plan saved.')).toBeVisible();
  await expect(page).toHaveURL(/\/teach\/lesson-plans\?id=/);

  await page.locator('button[name=action][value=share]').click();
  await expect(page.locator('button[name=action][value=unshare]')).toBeVisible();

  await page.getByRole('link', { name: 'View and print' }).first().click();
  await expect(page.getByRole('heading', { name })).toBeVisible();
  await expect(page.getByText('Explain the idea to a partner in one sentence.')).toBeVisible();
  await expect(page.locator('button[data-print]')).toBeVisible();

  await page.goBack();
  await page.locator('button[name=action][value=delete]').click();
  await expect(page.getByText('Lesson plan deleted.')).toBeVisible();
  await expect(page.getByText(name)).toHaveCount(0);
});
