/*
 * IQSkool — Playwright journey: the ExamPrep CBT simulator as a candidate meets it — one question at a time with a
 * server clock, answers saved as they go, a flag for review, jumping with the question grid, a confirm before
 * submitting, then the report with the score, readiness and topics to revise. Uses the demo learner (Elite).
 * Step 2.1 · public/learn/examprep/cbt.php
 */
'use strict';
const { test, expect } = require('playwright/test');
const { signIn, php, acceptDialogs } = require('./helpers');

test('learner sits a BECE mock in the CBT simulator and reads the report', async ({ page }) => {
  // Test set-up: close any sitting left open by an earlier run, and move this month's sittings back (one mock per exam
  // a month), so this run starts a new one.
  php(`$p = db_one('SELECT id FROM prf_learner_profiles WHERE user_id = ?', [auth_find_user_by_email('learner@demo.iqskool.com')['id']]);
    db_exec("UPDATE ep_cbt_sessions SET status = 'submitted', correct = 0, pct = 0, submitted_at = UTC_TIMESTAMP(3) WHERE learner_id = ? AND status = 'in_progress'", [$p['id']]);
    db_exec("UPDATE ep_cbt_sessions SET started_at = DATE_SUB(started_at, INTERVAL 40 DAY) WHERE learner_id = ? AND exam_code = 'bece' AND scheduled_id IS NULL AND started_at >= DATE_FORMAT(UTC_TIMESTAMP(), '%Y-%m-01')", [$p['id']]);`);
  acceptDialogs(page);
  await signIn(page, 'learner@demo.iqskool.com');

  await page.goto('/learn/examprep/mocks?exam=bece');
  await page.locator('form[action="/handlers/examprep-cbt-start"] button[type=submit]').first().click();
  await expect(page).toHaveURL(/\/learn\/examprep\/cbt\?session=/);
  const session = new URL(page.url()).searchParams.get('session');
  await expect(page.getByText(/question 1 of \d+/i)).toBeVisible();
  await expect(page.locator('[data-countdown]')).toBeVisible();

  const answers = JSON.parse(php(`echo json_encode(array_map(fn ($r) => (int) ep_item($r)['q']['answer'],
    json_decode((string) db_one('SELECT item_refs FROM ep_cbt_sessions WHERE id = ?', [${JSON.stringify(session)}])['item_refs'], true)));`));
  const n = answers.length;   // 10 from each prepared BECE subject
  expect(n % 10).toBe(0);
  await expect(page.getByText(new RegExp(`question 1 of ${n}`, 'i'))).toBeVisible();

  // Question 1: flag it and move on without answering
  await page.locator('input[name=flag]').check();
  await page.locator('button[name=go][value="1"]').first().click();
  for (let i = 1; i < n; i++) {
    await expect(page.getByText(new RegExp(`question ${i + 1} of ${n}`, 'i'))).toBeVisible();
    await page.locator(`input[name=a][value="${answers[i]}"]`).check();
    const next = i < n - 1 ? page.locator(`#cbt-form .form-actions button[name=go][value="${i + 1}"]`) : page.locator('#cbt-form .form-actions button[name=go]').last();
    await next.click();
  }
  // The grid shows question 1 as flagged and the others as answered
  await expect(page.locator('.cbt__num.is-flagged')).toHaveCount(1);
  await expect(page.locator('.cbt__num.is-answered')).toHaveCount(n - 1);

  await page.locator('button[name=submit]').click();   // confirm() accepted
  await expect(page).toHaveURL(/\/learn\/examprep\/report\?session=/);
  await expect(page.getByText(`You scored ${n - 1} of ${n} (${Math.round(100 * (n - 1) / n)}%)`)).toBeVisible();
  await expect(page.getByText('Topics to revise')).toBeVisible();
  await expect(page.getByText('Not answered').first()).toBeVisible();
});
