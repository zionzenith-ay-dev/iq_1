/*
 * IQSkool — shared helpers for the Playwright journeys (tests/E2E/*.spec.js).
 * signIn() uses the demo accounts (password IQSkool-Demo-2026); php() runs a short PHP snippet with the app
 * bootstrap for test-only set-up (e.g. letting a demo learner sit a contest again) — never used to fake a result;
 * mailLink() reads the newest link from the local mail log (MAIL_DRIVER=log, storage/mail/*.eml).
 */
'use strict';
const { expect } = require('playwright/test');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '../..');
const DEMO_PASSWORD = 'IQSkool-Demo-2026';

async function signIn(page, email, password = DEMO_PASSWORD) {
  await page.goto('/login');
  await page.getByLabel('Email').first().fill(email);
  await page.locator('#f-password').fill(password);
  await page.locator('form[action="/handlers/login"] button[type=submit]').click();
  await expect(page).not.toHaveURL(/\/login(\?|$)/);
}

async function signOut(page) {
  const form = page.locator('form[action="/handlers/logout"]').first();
  if (await form.count()) {
    await form.locator('button').click();
    await expect(page).toHaveURL(/\/login/);
  } else {
    await page.context().clearCookies();
  }
}

/** Run PHP with the app loaded; returns what it echoes. Test set-up only. */
function php(code) {
  return execFileSync('php', ['-r', `require ${JSON.stringify(path.join(root, 'includes/bootstrap.php'))}; ${code}`],
    { encoding: 'utf8', cwd: root, env: process.env }).trim();
}

/** Newest link containing `needle` in an email sent to `to` (local mail log). */
async function mailLink(to, needle) {
  const dir = path.join(root, 'storage/mail');
  for (let attempt = 0; attempt < 20; attempt++) {
    const files = fs.existsSync(dir) ? fs.readdirSync(dir).filter((f) => f.endsWith('.eml')).sort().reverse() : [];
    for (const f of files) {
      const raw = fs.readFileSync(path.join(dir, f), 'utf8');
      if (!raw.toLowerCase().includes(`to: <${to.toLowerCase()}>`)) { continue; }
      const text = raw.replace(/=\r?\n/g, '').replace(/=([0-9A-F]{2})/g, (_, h) => String.fromCharCode(parseInt(h, 16)));
      const links = (text.match(/https?:\/\/[^\s<>"]+/g) || []).filter((l) => l.includes(needle));
      if (links.length) { return new URL(links[links.length - 1].replace(/[.>)"]+$/, '')).pathname + new URL(links[links.length - 1]).search; }
    }
    await new Promise((r) => setTimeout(r, 250));
  }
  throw new Error(`No email to ${to} with a link containing ${needle}`);
}

/** Accept the next confirm() dialog (e.g. "Submit your answers?"). */
function acceptDialogs(page) {
  page.on('dialog', (d) => d.accept());
}

const runId = () => Math.random().toString(36).slice(2, 8);

module.exports = { signIn, signOut, php, mailLink, acceptDialogs, runId, DEMO_PASSWORD, root };
