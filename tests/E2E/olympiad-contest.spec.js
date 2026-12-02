/*
 * IQSkool — Playwright journey: a learner registers for an Olympiad contest for their age group, starts it in secure
 * mode (one attempt, server timer, no answers on the page), saves part-way, finishes, sees the marked result with an
 * award, and the certificate verifies publicly. Uses the demo learner (14) and the demo 12–14 contest.
 * Step 3.1 · includes/olympiad_functions.php
 */
'use strict';
const { test, expect } = require('playwright/test');
const { signIn, php } = require('./helpers');

const CONTEST = 'December Maths Challenge (demo)';

test('learner enters a contest, finishes it and gets a certificate', async ({ page, context }) => {
  // Test set-up: the demo learner may have sat this contest in an earlier run; one attempt is the rule, so clear it.
  const setup = JSON.parse(php(`$c = db_one("SELECT id FROM ol_contests WHERE name = ?", [${JSON.stringify(CONTEST)}]);
    $p = db_one('SELECT id FROM prf_learner_profiles WHERE user_id = ?', [auth_find_user_by_email('learner@demo.iqskool.com')['id']]);
    foreach (['ol_submissions', 'ol_results', 'ol_registrations'] as $t) { db_exec("DELETE FROM $t WHERE contest_id = ? AND learner_id = ?", [$c['id'], $p['id']]); }
    $a = []; foreach (ol_problems($c['id'], true) as $pr) { $a[$pr['position']] = ['kind' => $pr['kind'], 'answer' => (string) $pr['answer']]; }
    echo json_encode(['id' => $c['id'], 'answers' => $a]);`));
  await signIn(page, 'learner@demo.iqskool.com');

  await page.goto('/learn/olympiad');
  const card = page.locator('li, article, .row-card').filter({ hasText: CONTEST }).first();
  await card.locator('form[action="/handlers/olympiad-register"] button').click();
  await page.goto(`/learn/olympiad/contest?id=${setup.id}`);
  await page.locator('form[action="/handlers/olympiad-contest"] input[name=action][value=start]').locator('xpath=..').locator('button').click();
  await expect(page.getByText('Time left')).toBeVisible();

  // Secure mode: no answers or explanations on the page
  const body = await page.content();
  for (const a of Object.values(setup.answers)) {
    if (a.kind !== 'mcq') { expect(body).not.toContain(`value="${a.answer}"`); }
  }

  // Answer, save part-way, then finish
  const entries = Object.entries(setup.answers);
  for (const [pos, a] of entries) {
    if (a.kind === 'mcq') { await page.locator(`input[name="a[${pos}]"][value="${a.answer}"]`).check(); }
    else { await page.locator(`#ol-${pos}`).fill(a.answer); }
    if (pos === entries[0][0]) {
      await page.locator('button[name=action][value=save]').click();
      await expect(page.getByText('Time left')).toBeVisible();
    }
  }
  await page.locator('button[name=action][value=finish]').click();
  await expect(page.getByText(/gold/i).first()).toBeVisible();

  // The result is listed with a certificate that anyone can verify
  await page.goto('/learn/olympiad');
  const cert = page.locator('a[href^="/verify-certificate?code=OL-"]').filter({ hasText: CONTEST }).first();   // its own contest's certificate
  await expect(cert).toBeVisible();
  const href = await cert.getAttribute('href');
  await context.clearCookies();
  await page.goto(href);
  await expect(page.getByText(CONTEST).first()).toBeVisible();
});
