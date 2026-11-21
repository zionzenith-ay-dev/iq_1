/*
 * IQSkool — Playwright journey: in the TechKids code lab a learner writes an HTML and CSS page, saves it, sees it in
 * the preview (a sandboxed frame: scripts are removed and never run), and adds it to their portfolio. Step 1.3 ·
 * public/learn/techkids/lab-preview.php
 */
'use strict';
const { test, expect } = require('playwright/test');
const { signIn, runId } = require('./helpers');

test('learner builds a page in the code lab and shares it to the portfolio', async ({ page }) => {
  const title = `My E2E page ${runId()}`;
  let alerted = false;
  page.on('dialog', async (d) => { alerted = true; await d.dismiss(); });
  await signIn(page, 'learner@demo.iqskool.test');

  await page.goto('/learn/techkids/lab?new=1');
  await page.locator('form[action="/handlers/tk-lab-save"] input[name=title]').fill(title);
  await page.locator('#lab-code').fill('<h1 class="hello">Hello from Lagos</h1><style>.hello{color:green}</style><script>alert("x")</script>');
  await page.locator('form[action="/handlers/tk-lab-save"] button[type=submit]').first().click();
  await expect(page).toHaveURL(/\/learn\/techkids\/lab\?id=/);

  // The preview shows the page, with the style applied and the script gone
  const frame = page.frameLocator('iframe.lab-preview');
  await expect(frame.locator('h1')).toHaveText('Hello from Lagos');
  await expect(frame.locator('h1')).toHaveCSS('color', 'rgb(0, 128, 0)');
  await expect(frame.locator('script')).toHaveCount(0);
  await expect(page.locator('iframe.lab-preview')).toHaveAttribute('sandbox', '');
  expect(alerted).toBe(false);

  // Share it to the portfolio
  await page.locator('form input[name=action][value=share]').locator('xpath=..').locator('button').click();
  await page.goto('/learn/techkids/portfolio');
  await expect(page.getByText(title).first()).toBeVisible();
});
