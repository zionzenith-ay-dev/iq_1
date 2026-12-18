# IQSkool — Test-Driven Development Guide

> Owner: Tech lead · Last reviewed: 2026-11-18 · Status: Current
> Purpose: **how to write tests** — test types, the test-first loop, fixtures and commands. What is checked before a release (quality bar, matrices, regression pack) is in qa-guide.md; the CI checks are in release-management.md §0. Related: [qa-guide.md](./qa-guide.md) · [build-guide.md](./build-guide.md) · `phpunit.xml.dist` · `tests/`

## 1. Test types

| Type | Folder | What | Runs |
|---|---|---|---|
| Unit | `tests/Unit/` | One function in `includes/`; tests needing the database skip when it is down. Includes content validation for every StudyMate subject and TechKids course | Every push (CI) — live |
| Journeys | `scripts/smoke-test.php`, `scripts/auth-smoke.php` | Every public page and asset, sign-in redirects, hidden files; sign-up, consent, child sign-in, checkout, courses, tutoring, StudyMate and TechKids over real HTTP | Every push (CI) — live |
| Feature (pages) | `tests/Feature/Pages/` | The real page rendered in its own PHP process (`tests/Support/PageClient.php`, base class `PageTestCase`): status, redirect target, one h1, landmarks, strict CSP, CSRF on every POST form, labels tied to fields, page-specific content | Every push (CI) — live for every public and sign-in page; dashboard pages also in `tests/Feature/DashboardPagesTest.php` |
| Feature (API) | `tests/Feature/Api/` | Endpoint responses validated against `openapi.yaml`; errors; rate limits; idempotency | Every push — planned (step 2.6) |
| E2E | `tests/E2E/*.spec.js` | Playwright browser journeys on desktop and phone (`playwright.config.js`): sign-up → consent → pay, StudyMate practice, code lab, CBT mock, chess, lesson plan, Olympiad, low-connection use (offline sync turns on with step 1.6) | Every push (CI) — live |
| Eval | `ai-gateway/evals/` | AI quality and safety thresholds | On AI changes |
| Load | `infra/load-tests/` | Exam-season and contest peaks | Before releases and seasons |

## 2. The loop

1. Write the failing test that states the behaviour ("a Family plan can't have a third child").
2. Write the smallest code to pass it.
3. Refactor; keep PHPStan level 8 and code style clean.
4. Add the denied cases (wrong role, other tenant, missing consent, no entitlement).

## 3. Worked example — Family plan child limit

```php
<?php
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class BillingFunctionsTest extends TestCase
{
    public function test_family_plan_rejects_a_third_child(): void
    {
        $org = make_household_with_plan('bulk.family', children: 2);   // fixture helper
        $result = billing_can_add_child($org['id']);
        self::assertFalse($result['allowed']);
        self::assertSame('billing.child_limit_reached', $result['code']);
    }
}
```

Then implement `billing_can_add_child()` in `includes/billing_functions.php`.

## 4. Fixtures and data

CI builds a fresh MariaDB 11.8 database per run with `db-migrate.php` and loads the demo seeds (locally, use any database that `.env` points to); fixture helpers in `tests/fixtures/`; no production data, ever; demo seeds are for local and staging only.

## 5. What every feature PR must test

Happy path · validation errors · every role denied that should be · cross-tenant access · consent and entitlement gates · money correctness (to the kobo) · events emitted · idempotency on writes.

## 6. Commands

```bash
composer check
```

(lint, architecture check, scaffold check, PHPUnit — the same as CI's first job)

```bash
vendor/bin/phpunit --filter Studymate
```

```bash
composer smoke && composer smoke:auth
```

(with the site running; Docker: `make smoke smoke-auth`)

```bash
E2E_BASE_URL=http://localhost:8080 npm run e2e
```

(browser journeys with the site running and the demo seed loaded)

```bash
composer docs:check
```

(every generated doc matches the code; needs a freshly migrated and seeded database)
