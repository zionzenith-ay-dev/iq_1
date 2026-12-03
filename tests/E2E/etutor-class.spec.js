/*
 * IQSkool — Playwright journey: eTutor. A parent opens an educator's registration link, chooses the child and lands on
 * the class checkout; the educator then sees the child among their students and schedules a lesson in the live
 * classroom. Uses the demo link DEMETUTRKS (database/seeds/demo/etutor_samples.sql). Step 2.4 · public/etutor/join.php
 */
'use strict';
const { test, expect } = require('playwright/test');
const { signIn, signOut, php } = require('./helpers');

test('a parent joins an educator through their link and the educator schedules a lesson', async ({ page }) => {
  // Test set-up: start from a clean link — Ada not yet in the class, no waiting place.
  php(`$ada = db_one("SELECT id FROM prf_learner_profiles WHERE display_name = 'Ada' AND user_id IS NULL")['id'];
    db_exec("UPDATE en_etutor_subscriptions SET status = 'cancelled' WHERE learner_id = ? AND offer_id = '6a1f7c52-9b0d-5e8a-8c43-2d5e91b07f61' AND status = 'pending_payment'", [$ada]);`);

  await page.goto('/etutor/join?code=DEMETUTRKS');
  await expect(page.getByRole('heading', { level: 1 })).toContainText('Join your educator');
  await expect(page.getByText('JSS Maths clinic')).toBeVisible();
  await expect(page.getByRole('link', { name: 'I’m a parent' })).toBeVisible();

  await signIn(page, 'parent@demo.iqskool.com');
  await page.goto('/etutor/join?code=DEMETUTRKS');
  await page.getByLabel('Ada').check();
  await page.getByLabel('Pay for').selectOption('1');
  await page.getByRole('button', { name: /^Join / }).click();
  await expect(page).toHaveURL(/\/checkout\?type=etutoring&booking=/);
  await expect(page.getByText(/JSS Maths clinic/).first()).toBeVisible();
  await expect(page.getByText('₦15,000').first()).toBeVisible();   // junior high price from the price list (database/seeds/reference/etutor_pricing.sql)

  await page.goto('/parent/etutoring');
  await expect(page.getByText('Waiting for payment').first()).toBeVisible();
  await signOut(page);

  await signIn(page, 'teacher@demo.iqskool.com');
  await page.goto('/teach/etutor');
  await expect(page.getByRole('cell', { name: 'Ada', exact: true })).toBeVisible();
  await page.goto('/teach/etutor/classroom');
  await expect(page.getByRole('cell', { name: /JSS Maths clinic/ })).toBeVisible();
});
