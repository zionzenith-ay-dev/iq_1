/**
 * IQSkool — accessibility check (step 0.5): runs axe-core (WCAG 2.2 A/AA rules) on key public, learner, parent, tutor
 * and staff pages, including the /admin/ui gallery with all four age-band themes, at desktop and phone widths and in
 * dark mode (chosen with the theme switch's iq_theme cookie; light is the default).
 * Exit code 1 if any violation is found. The site must be running with the demo seed loaded.
 *
 * Usage: node scripts/a11y-check.js [base-url]        (default http://localhost:8080)   ·   npm run a11y
 * Spec: docs/accessibility.md · docs/brand-and-design-system.md §5
 */
'use strict';
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const base = (process.argv[2] || 'http://localhost:8080').replace(/\/$/, '');
const axeSource = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const password = 'IQSkool-Demo-2026';
const root = path.resolve(__dirname, '..');

const groups = [
  { who: null, pages: ['/leaderboard', '/olympiad/event?slug=problem-solving-round-demo', '/developers', '/legal/dpa', '/', '/products', '/pricing', '/cart', '/studymate', '/studymate/middle-school', '/techkids/courses', '/techkids/course?slug=python', '/login', '/login?with=phone', '/register', '/child-login', '/class-login', '/help', '/newsletter', '/help/article?slug=child-safety', '/examprep/exam?slug=bece', '/examprep/exam?slug=waec-wassce', '/etutor/join?code=DEMETUTRKS', '/etutor/join?code=ZZZZZZZZZZ', '/dev/login', '/dev', '/ednet', '/ednet?tab=schools', '/q-fit-academy', '/q-fit-academy/media', '/q-fit-academy/events', '/q-fit-academy/events?view=archive', '/q-fit-academy/register', '/get-a-tutor', '/curriculum', '/curriculum?tab=mindgames', '/curriculum?class=middle-school&subject=mathematics', '/curriculum?tab=mindgames&game=chess', '/pricing-v2', '/invite?for=techkids,ednet'] },
  { who: 'learner@demo.iqskool.com', pages: ['/learn', '/learn/etutoring', '/play/lab', '/play/leagues', '/play/tournaments', '/play/qcode', '/play/qcode?world=lagoon&level=1', '/play/words', '/play/wordgrid', '/play/wordduel', '/play/qlang', '/play/qlang?deck=fr-basics', '/learn/studymate/labs', '/learn/studymate/labs?lab=straight-line-graph', '/learn/studymate/labs?lab=balance-equation', '/learn/studymate/helper', '/learn/techkids/lab', '/learn/techkids/lab?new=1', '/learn/olympiad', '/learn/studymate', '/learn/studymate/subject?level=middle-school&subject=mathematics',
      '/learn/studymate/lesson?level=middle-school&subject=mathematics&topic=algebraic-expressions',
      '/learn/studymate/practice?level=middle-school&subject=mathematics&topic=algebraic-expressions',
      '/learn/techkids', '/learn/techkids/course?slug=python', '/learn/techkids/course?slug=python&m=2', '/learn/reports',
      '/learn/studymate/diagnostic', '/learn/studymate/diagnostic?level=middle-school&subject=mathematics', '/learn/studymate/diagnostic?level=elementary&subject=mathematics&stage=p3-4', '/learn/studymate/subject?level=elementary&subject=mathematics', '/learn/studymate?level=elementary&stage=p1-2', '/learn/studymate?level=a-level', '/learn/studymate/lesson?level=a-level&subject=physics&topic=mechanics', '/learn/studymate/roadmap', '/learn/studymate/review', '/learn/progress', '/learn/assignments', '/learn/rewards',
      '/learn/examprep', '/learn/examprep/mocks?exam=bece', '/learn/examprep/overview?exam=waec-wassce&subject=physics', '/learn/examprep/overview?exam=bece', '/learn/studymate/lesson?level=middle-school&subject=mathematics&topic=whole-numbers-and-number-bases', '/learn/techkids/course?slug=web-design&m=0',
      // Steps that need a sitting: click Start (starts or resumes a mock), then open a report from the history list.
      // One self-started mock a month (PL-081): move this month's finished sittings back first, so Start is enabled.
      { from: '/learn/examprep/mocks?exam=bece', click: 'form[action="/handlers/examprep-cbt-start"] button', expect: '/learn/examprep/cbt',
        reset: `$p = db_one('SELECT id FROM prf_learner_profiles WHERE user_id = ?', [auth_find_user_by_email('learner@demo.iqskool.com')['id']]);
          db_exec("UPDATE ep_cbt_sessions SET started_at = DATE_SUB(started_at, INTERVAL 40 DAY) WHERE learner_id = ? AND scheduled_id IS NULL AND status <> 'in_progress' AND started_at >= DATE_FORMAT(UTC_TIMESTAMP(), '%Y-%m-01')", [$p['id']]);` },
      { from: '/learn/examprep/mocks?exam=bece', follow: 'a[href*="/learn/examprep/report"]', expect: '/learn/examprep/report' },
      '/play', '/play/chess', '/play/chess/puzzles', '/play/chess/puzzles?code=mate-back-rank', '/play/qmaths', '/play/qmaths?world=add&level=1',
      { from: '/play/chess', click: 'form[action="/handlers/chess-new"] button', expect: '/play/chess/game' },
      { from: '/play/chess/puzzles?code=mate-scholars', follow: 'a.is-movable', expect: '/play/chess/puzzles' },
      '/library', '/library/read?item=sample-jss1-maths-workbook', '/learn/techkids/project', '/learn/techkids/portfolio', '/learn/techkids/activity',
      { from: '/learn/techkids/project', follow: 'a[href*="/learn/techkids/project?id="]', expect: '/learn/techkids/project' },
      { from: '/learn/studymate/helper', click: 'form[action="/learn/studymate/helper"] button', expect: '/learn/studymate/helper' },
      { from: '/learn/techkids/lab', follow: 'a[href*="/learn/techkids/lab?id="]', expect: '/learn/techkids/lab' },
      { from: '/learn/olympiad', follow: 'a[href*="/learn/olympiad/contest?id="]', expect: '/learn/olympiad/contest' }] },
  { who: 'parent@demo.iqskool.com', pages: ['/parent', '/account/invite', '/parent/etutoring', '/parent/escrow', '/etutor/join?code=DEMETUTRKS', '/parent/children', '/parent/child', '/parent/approvals', '/parent/consent', '/parent/wellbeing', '/parent/ai', '/parent/tutors', '/parent/reports', '/parent/billing', '/verify-phone', '/account/security',
      '/account/profile', '/account/notifications', '/account/privacy', '/account/devices', '/account/billing', '/notifications', '/account/api-tokens'] },
  { who: 'teacher@demo.iqskool.com', pages: ['/teach', '/teach/etutor', '/teach/etutor/classroom', '/teach/classes', '/teach/assignments', '/teach/mocks', '/teach/profile', '/teach/resource?contribute=1', '/teach/collections', '/teach/planner', '/teach/gradebook', '/teach/report-comments', '/teach/ai/worksheet', '/teach/growth', '/teach/connect', '/teach/connect?c=maths-teachers', '/teach/mentoring', '/teach/events', '/teach/jobs', '/courses/lesson?slug=teacher-productivity&m=0'] },
  { who: 'school@demo.iqskool.com', pages: ['/school', '/school/classes', '/school/teachers', '/school/roster-import', '/school/olympiad', '/school/billing', '/school/seats', '/school/reports', '/school/data'] },
  { who: 'tutor@demo.iqskool.com', pages: ['/tutor', '/teach/etutor', '/tutor/sessions', '/tutor/schedule', '/tutor/students', '/tutor/reviews', '/tutor/payouts', '/tutor/mentoring',
      '/teach/resources', '/teach/resources?ws=middle-school/mathematics/whole-numbers-and-number-bases', '/teach/lesson-plans', '/teach/lesson-plans?from=middle-school/mathematics/whole-numbers-and-number-bases'] },
  { who: 'admin@demo.iqskool.com', staff: true, pages: ['/admin/ui', '/admin', '/admin/users', '/admin/orgs', '/admin/catalog', '/admin/features', '/admin/audit', '/admin/preview', '/finance/refunds', '/admin/data-requests', '/admin/broadcasts', '/admin/ai', '/admin/resource-hub', '/admin/resource-hub?new=1', '/admin/ednet', '/admin/demo-pipeline', '/admin/mentors', '/admin/etutor-pricing', '/finance/payouts'] },
  { who: 'author@demo.iqskool.com', pages: ['/author', '/author/lessons', '/author/lessons?new=1', '/author/items', '/author/items?new=1', '/author/labs', '/author/labs?new=1&engine=fraction_bars', '/author/skills', '/author/levels', '/author/courses', '/author/ebooks', '/author/ebooks?new=1', '/author/ednet', '/author/ednet?new=1', '/author/earnings'] },
  { who: 'exammgr@demo.iqskool.com', staff: true, pages: ['/exam-manager', '/exam-manager/exams', '/exam-manager/exams?code=bece', '/exam-manager/item-bank', '/exam-manager/blueprints',
      '/exam-manager/mocks', '/exam-manager/results'] },
  { who: 'judge@demo.iqskool.com', pages: ['/judge', '/judge/appeals',
      { from: '/judge', follow: 'a[href*="/judge/papers?contest="]', expect: '/judge/papers' }] },
  { who: 'finance@demo.iqskool.com', staff: true, pages: ['/finance', '/finance/orders', '/finance/invoices', '/finance/invoices?status=all', '/finance/affiliates', '/finance/escrow', '/finance/payouts', '/finance/kyc'] },
  { who: 'safeguarding@demo.iqskool.com', staff: true, pages: ['/safeguarding', '/safeguarding/reports', '/safeguarding/incidents', '/safeguarding/consents?q=parent%40demo.iqskool.com',
      { from: '/safeguarding', follow: 'a[href*="/safeguarding/reports?id="]', expect: '/safeguarding/reports' }] },
  { who: 'support@demo.iqskool.com', staff: true, pages: ['/support', '/support/users?q=parent%40demo.iqskool.com', '/support/schools', '/support/help-articles',
      { from: '/support?status=all', follow: 'a[href*="/support?id="]', expect: '/support' }] },
];

/** Current TOTP code for a demo staff account (waits if the code is about to change). */
function totp(email) {
  for (;;) {
    const out = execFileSync('php', [path.join(root, 'scripts/dev/totp.php'), email], { encoding: 'utf8' });
    const m = out.match(/Current code: (\d{6}) \(valid for (\d+)s\)/);
    if (!m) { throw new Error('No TOTP code: ' + out); }
    if (Number(m[2]) >= 5) { return m[1]; }
    execFileSync('sleep', [String(Number(m[2]) + 1)]);
  }
}

async function signIn(page, group) {
  await page.goto(base + '/login');
  await page.fill('#f-email', group.who);
  await page.fill('#f-password', password);
  await Promise.all([page.waitForLoadState('networkidle'), page.click('button[type=submit].btn--primary')]);
  if (group.staff && page.url().includes('/2fa')) {
    await page.fill('input[name=code]', totp(group.who));
    await Promise.all([page.waitForLoadState('networkidle'), page.click('form button[type=submit]')]);
  }
}

(async () => {
  const browser = await chromium.launch();
  let total = 0;
  let pages = 0;
  for (const [viewport, colorScheme] of [[{ width: 1366, height: 900 }, 'light'], [{ width: 390, height: 844 }, 'light'], [{ width: 1366, height: 900 }, 'dark']]) {
    for (const group of groups) {
      const context = await browser.newContext({ viewport, colorScheme, deviceScaleFactor: 1, bypassCSP: true });   // lets the test inject axe; the site's CSP stays strict
      await context.addCookies([{ name: 'iq_theme', value: colorScheme, url: base }]);   // the site is light unless dark is chosen
      const page = await context.newPage();
      if (group.who) { await signIn(page, group); }
      for (const entry of group.pages) {
        let p = entry;
        if (typeof entry === 'object') {   // an action: click a button or follow a link, then check the page it lands on
          if (entry.reset) { execFileSync('php', ['-r', `require ${JSON.stringify(path.join(root, 'includes/bootstrap.php'))}; ${entry.reset}`], { cwd: root }); }
          await page.goto(base + entry.from, { waitUntil: 'networkidle' });
          const target = page.locator(entry.click || entry.follow).first();
          if (await target.count() === 0) { console.log(`skip ${entry.expect}: nothing to ${entry.click ? 'click' : 'follow'} on ${entry.from}`); continue; }
          if (entry.click) {
            await Promise.all([page.waitForLoadState('networkidle'), target.click()]);
          } else {
            await page.goto(new URL(await target.getAttribute('href'), base).href, { waitUntil: 'networkidle' });
          }
          p = new URL(page.url()).pathname + new URL(page.url()).search;
          if (!p.startsWith(entry.expect)) { console.log(`FAIL ${entry.expect}: landed on ${page.url()}`); total++; continue; }
        } else {
          const res = await page.goto(base + p, { waitUntil: 'networkidle' });
          if (!res || res.status() >= 400) { console.log(`FAIL ${p}: HTTP ${res ? res.status() : 'no response'}`); total++; continue; }
          if (new URL(page.url()).pathname !== new URL(base + p).pathname) { console.log(`FAIL ${p}: redirected to ${page.url()}`); total++; continue; }
        }
        await page.addScriptTag({ content: axeSource });
        const result = await page.evaluate(async () => window.axe.run(document, {
          runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] },
          resultTypes: ['violations'],
        }));
        pages++;
        const label = `${viewport.width}px ${colorScheme} ${group.who ? group.who.split('@')[0] : 'visitor'} ${p}`;
        if (result.violations.length === 0) { console.log(`ok   ${label}`); continue; }
        total += result.violations.length;
        console.log(`FAIL ${label}`);
        for (const v of result.violations) {
          console.log(`     [${v.impact}] ${v.id}: ${v.help} (${v.nodes.length}) — e.g. ${v.nodes[0].target.join(' ')}`);
        }
      }
      await context.close();
    }
  }
  await browser.close();
  console.log(total === 0 ? `\nAccessibility check passed (${pages} page views, axe ${require('axe-core/package.json').version}).` : `\n${total} accessibility problem(s).`);
  process.exit(total === 0 ? 0 : 1);
})().catch((e) => { console.error(e); process.exit(1); });
