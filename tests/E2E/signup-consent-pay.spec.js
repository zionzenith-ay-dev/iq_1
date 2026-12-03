/*
 * IQSkool — Playwright journey: a parent signs up (straight in), confirms their email from the link, adds a child (which records the guardian's
 * consent and sets the child's PIN), buys the Pro plan for the child through checkout, and sees it on their billing page.
 * Payment uses the local mock gateway (/dev/paystack, APP_ENV=local with no Paystack key); the journey is skipped
 * where real keys are set. Step 0.9 · docs/billing.md · docs/auth-guide.md
 */
'use strict';
const { test, expect } = require('playwright/test');
const { mailLink, runId } = require('./helpers');

test('parent signs up, adds a child with consent and pays for Pro @phone', async ({ page }) => {
  const id = runId();
  const email = `e2e.parent.${id}@example.test`;
  const password = 'Jollof rice on Sunday 12';

  // Sign up as a parent
  await page.goto('/register?role=parent');
  await page.locator('input[name=role][value=parent]').check();
  await page.locator('#f-name').fill('Amaka E2E');
  await page.locator('#f-email').fill(email);
  await page.locator('#f-password').fill(password);
  await page.locator('[data-reveal="f-password"]').click();   // Show the password
  await expect(page.locator('#f-password')).toHaveAttribute('type', 'text');
  await page.locator('form[action="/handlers/register"] button[type=submit]').click();
  await expect(page).toHaveURL(/\/parent/);   // straight in, no inbox step first
  await expect(page.getByText('Confirm your email address')).toBeVisible();

  // Confirm the email from the link (adding a child needs it): back on the dashboard
  await page.goto(await mailLink(email, '/verify-email?token='));
  await expect(page).toHaveURL(/\/parent/);
  await expect(page.getByText('Confirm your email address')).toHaveCount(0);

  // Add a child: consent is required
  await page.goto('/children/add');
  await page.locator('#f-name').fill('Chidi');
  await page.locator('#f-birth_month').selectOption('3');
  await page.locator('#f-birth_year').selectOption(String(new Date().getFullYear() - 9));
  await page.locator('input[name=method][value=pin]').check();
  await page.locator('#f-pin').fill('3851');
  await page.locator('form[action="/handlers/add-child"] button[type=submit]').click();
  await expect(page.locator('.field__error, [role=alert]').first()).toBeVisible();   // no consent ticked yet
  await page.locator('#f-pin').fill('3851');
  await page.locator('input[name=consent]').check();
  await page.locator('form[action="/handlers/add-child"] button[type=submit]').click();
  await expect(page.getByText('Chidi').first()).toBeVisible();

  // Buy Pro for the child
  await page.goto('/parent/billing');
  const buy = page.locator('a[href*="type=plan"][href*="code=plan.pro"]').first();
  await expect(buy).toBeVisible();
  await buy.click();
  await expect(page).toHaveURL(/\/checkout/);
  await expect(page.getByText('Chidi').first()).toBeVisible();
  await page.locator('form[action="/handlers/checkout-create"] button[type=submit]').click();
  if (!page.url().includes('/dev/paystack')) {
    test.skip(true, 'Paystack keys are set: the mock gateway is not used here');
  }
  await page.locator('button[name=outcome][value=success]').click();
  await expect(page).toHaveURL(/\/checkout\/return/);
  await expect(page.getByText('Payment received')).toBeVisible();

  // The plan shows on the billing page with a receipt
  await page.goto('/account/billing');
  await expect(page.getByText('Pro — Chidi')).toBeVisible();
  const receipt = page.getByRole('row', { name: /IQS-\d{6}-[0-9A-F]+ .* Paid/ }).first();
  await expect(receipt).toBeVisible();
  // Open the receipt by its link (on phones the receipts table scrolls sideways, so the link can sit off-screen)
  const href = await receipt.getByRole('link', { name: 'View receipt' }).getAttribute('href');
  expect(href).toMatch(/invoice=/);
  await page.goto(href);
  await expect(page.getByText(/Pro plan, 3 months/).first()).toBeVisible();
});
