/*
 * IQSkool — Playwright journey: chess against the computer without JavaScript-only controls — pick a piece, see its
 * legal squares, move, and watch the computer reply; an illegal move typed in is refused; resigning ends the game.
 * The rules engine runs on the server (verified by perft in tests). Step 2.2 · includes/games/chess_functions.php
 */
'use strict';
const { test, expect } = require('playwright/test');
const { signIn, acceptDialogs } = require('./helpers');

test('learner plays chess against the computer @phone', async ({ page }) => {
  acceptDialogs(page);
  await signIn(page, 'learner@demo.iqskool.test');
  await page.goto('/play/chess');
  await page.locator('input[name=level][value="1"]').check();
  await page.locator('input[name=color][value=w]').check();
  await page.locator('form[action="/handlers/chess-new"] button[type=submit]').click();
  await expect(page).toHaveURL(/\/play\/chess\/game\?id=/);

  // Pick the e2 pawn: only its legal squares become buttons
  await page.locator('a.is-movable[href$="from=e2"]').click();
  await expect(page.locator('button.is-target[value=e3]')).toBeVisible();
  await expect(page.locator('button.is-target[value=e4]')).toBeVisible();
  await expect(page.locator('button.is-target[value=e5]')).toHaveCount(0);
  await page.locator('button.is-target[value=e4]').click();

  // The computer answers at once; both moves are listed
  await expect(page.getByRole('status').filter({ hasText: /–/ }).first()).toBeVisible();
  await expect(page.locator('.chess-moves li').first()).toContainText('e2–e4');

  // A typed illegal move is refused and the board is unchanged
  const movesBefore = await page.locator('.chess-moves li').first().innerText();
  await page.locator('#chess-move').fill('e4e6');
  await page.locator('form.chess-wrap .form-actions button').click();
  await expect(page.getByText('That move isn’t allowed')).toBeVisible();
  await expect(page.locator('.chess-moves li').first()).toHaveText(movesBefore);

  // Resign (confirm accepted): the game is over
  await page.locator('form[action="/handlers/chess-resign"] button').click();
  await expect(page.locator('a.is-movable')).toHaveCount(0);
});
