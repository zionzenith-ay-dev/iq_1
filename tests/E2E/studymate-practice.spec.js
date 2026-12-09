/*
 * IQSkool — Playwright journey: a learner opens a StudyMate topic, reads the lesson, practises, sees which answers
 * were wrong with explanations, tries again and masters the topic (80% or more), then sees it ticked on the subject
 * page. Uses the demo learner (Elite plan); answers come from the reviewed content files (round 1, the first 5 questions). Step 1.2 · docs/content-guide.md
 */
'use strict';
const { test, expect } = require('playwright/test');
const { signIn, php } = require('./helpers');

test('learner practises a topic and masters it @phone', async ({ page }) => {
  const topic = JSON.parse(php(`$s = sm_subject('middle-school', 'mathematics'); $t = $s['topics'][2];
    echo json_encode(['code' => $t['code'], 'title' => $t['title'], 'answers' => array_map(fn ($q) => (int) $q['answer'], array_values(sm_round_items($t, 1)))]);`));
  const url = `/learn/studymate/practice?level=middle-school&subject=mathematics&topic=${topic.code}`;
  await signIn(page, 'learner@demo.iqskool.com');

  await page.goto(`/learn/studymate/lesson?level=middle-school&subject=mathematics&topic=${topic.code}`);
  await expect(page.getByRole('heading', { name: topic.title }).first()).toBeVisible();

  // First try: two answers wrong
  await page.goto(url);
  for (const [i, right] of topic.answers.entries()) {
    const options = await page.locator(`input[name="a[${i}]"]`).count();
    const choice = i < 2 ? (right + 1) % options : right;
    await page.locator(`input[name="a[${i}]"][value="${choice}"]`).check();
  }
  await page.locator('form[action="/handlers/studymate-practice-submit"] button[type=submit]').click();
  await expect(page.getByText(/You got 3 of 5 \(60%\)/)).toBeVisible();
  await expect(page.getByText('Topic mastered')).toHaveCount(0);

  // Second try: all right
  for (const [i, right] of topic.answers.entries()) {
    await page.locator(`input[name="a[${i}]"][value="${right}"]`).check();
  }
  await page.locator('form[action="/handlers/studymate-practice-submit"] button[type=submit]').click();
  await expect(page.getByText(/You got 5 of 5 \(100%\)/)).toBeVisible();
  await expect(page.getByText('Topic mastered').first()).toBeVisible();

  await page.goto('/learn/studymate/subject?level=middle-school&subject=mathematics');
  await expect(page.locator('.topic-row', { hasText: topic.title }).locator('.chip--win')).toBeVisible();
});
