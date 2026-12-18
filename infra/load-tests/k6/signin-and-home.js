// IQSkool — k6 load test: visitors browse public pages, adults sign in and open their home page.
// Run against staging only, with seeded demo data:   k6 run -e BASE_URL=https://staging.iqskool.com infra/load-tests/k6/signin-and-home.js
// Targets (infra/load-tests/README.md): p95 < 800 ms on pages, < 300 ms on /healthz, under 1% errors.
// Staging must have BOT_MIN_SECONDS=0 and no Turnstile keys while this runs, and the load generator's address added to
// the edge rate-limit allowlist; restore both afterwards. docs/security-qa-checklist.md SQ-O07, SQ-U05
import http from 'k6/http';
import { check, sleep, group } from 'k6';

const BASE = __ENV.BASE_URL || 'http://localhost:8080';
const PASSWORD = __ENV.DEMO_PASSWORD || 'IQSkool-Demo-2026';
const ADULTS = ['parent@demo.iqskool.com', 'tutor@demo.iqskool.com', 'teacher@demo.iqskool.com', 'paydemo1@demo.iqskool.com', 'paydemo2@demo.iqskool.com'];

export const options = {
  scenarios: {
    browse: { executor: 'ramping-vus', exec: 'browse', startVUs: 0, stages: [{ duration: '1m', target: 100 }, { duration: '3m', target: 300 }, { duration: '1m', target: 0 }] },
    signin: { executor: 'ramping-vus', exec: 'signin', startVUs: 0, stages: [{ duration: '1m', target: 20 }, { duration: '3m', target: 60 }, { duration: '1m', target: 0 }] },
  },
  thresholds: {
    http_req_failed: ['rate<0.01'],
    'http_req_duration{kind:page}': ['p(95)<800'],
    'http_req_duration{kind:health}': ['p(95)<300'],
  },
};

const page = (path) => http.get(`${BASE}${path}`, { tags: { kind: 'page' }, redirects: 0 });

export function browse() {
  group('public pages', () => {
    for (const p of ['/', '/pricing', '/studymate', '/examprep', '/login']) {
      check(page(p), { 'page 200': (r) => r.status === 200 });
      sleep(Math.random() * 2);
    }
    check(http.get(`${BASE}/healthz`, { tags: { kind: 'health' } }), { 'health ok': (r) => r.status === 200 });
  });
}

export function signin() {
  const jar = http.cookieJar();
  jar.clear(BASE);
  const form = page('/login');
  const csrf = (form.body.match(/name="_csrf" value="([a-f0-9]+)"/) || [])[1];
  const email = ADULTS[Math.floor(Math.random() * ADULTS.length)];
  const res = http.post(`${BASE}/handlers/login`, { _csrf: csrf, email, password: PASSWORD, website: '' }, { tags: { kind: 'page' }, redirects: 0 });
  check(res, { 'signed in (303)': (r) => r.status === 303 && !String(r.headers.Location).startsWith('/login') });
  const home = http.get(`${BASE}${res.headers.Location || '/'}`, { tags: { kind: 'page' } });
  check(home, { 'home 200': (r) => r.status === 200, 'home not cached': (r) => String(r.headers['Cache-Control']).includes('no-store') });
  sleep(1 + Math.random() * 3);
}
