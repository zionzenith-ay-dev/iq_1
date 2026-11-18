# IQSkool — Test-Driven Development Guide

> Owner: Tech lead · Last reviewed: 2026-11-18 · Status: Current
> Purpose: how we write tests first in plain PHP. Related: [qa-guide.md](./qa-guide.md) · [build-guide.md](./build-guide.md) · `phpunit.xml.dist` · `tests/`

## 1. Test types

| Type | Folder | What | Runs |
|---|---|---|---|
| Unit | `tests/Unit/` | One function in `includes/` with a real test database where SQL is involved | Every push |
| Feature (pages) | `tests/Feature/Pages/` | Real HTTP request to a page: status, title, sections, access per role | Every push |
| Feature (API) | `tests/Feature/Api/` | Endpoint responses validated against `openapi.yaml`; errors; rate limits; idempotency | Every push |
| E2E | `tests/E2E/*.spec.js` | Playwright journeys (pay, practice, CBT, chess, offline sync) | Every PR |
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

Each test run uses a fresh MariaDB schema (`iqskool_test`) built from `install.sql`; fixture helpers in `tests/fixtures/`; no production data, ever; demo seeds are for local and staging only.

## 5. What every feature PR must test

Happy path · validation errors · every role denied that should be · cross-tenant access · consent and entitlement gates · money correctness (to the kobo) · events emitted · idempotency on writes.

## 6. Commands

```bash
vendor/bin/phpunit
```

```bash
vendor/bin/phpunit --testsuite Unit --filter Billing
```

```bash
npx playwright test --trace off
```
