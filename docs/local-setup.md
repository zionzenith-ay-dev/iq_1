# IQSkool — Local Setup and How to Test

> Owner: Tech lead · Last reviewed: 2026-11-18 · Status: Current (steps verified on 2026-11-18)
> Purpose: run IQSkool on your own computer and check that it works. Related: [README](../README.md) · [build-guide.md](./build-guide.md) · [qa-guide.md](./qa-guide.md)

## 1. What you get today

The public website (home, all module pages including the Resource Hub, pricing from the database, StudyMate levels, 23 TechKids courses, exams, help, legal, contact and school-demo forms), the database (62 tables) with reference data, and the tools to migrate, seed and smoke-test. Signed-in areas (dashboards, learning, payments) are placeholders that answer **501 "not built yet"** until their steps in [a0_dev.md](./a0_dev.md) are built.

## 2. Option A — Docker (recommended)

**You need:** Git, Docker Desktop (Windows/macOS) or Docker Engine with Compose v2 (Linux), and `make`. On Windows, use WSL2 (Ubuntu) and run the commands inside it.

```bash
git clone https://github.com/zionzenith-ay-dev/iq_1.git iqskool
```

```bash
cd iqskool
```

```bash
cp .env.example .env
```

```bash
make up
```

`make up` builds the PHP image and starts four containers: `app` (PHP-FPM 8.3), `web` (Nginx on port 8080), `db` (MariaDB 11.8 on port 3307) and `redis`. The first build takes a few minutes.

```bash
make migrate
```

```bash
make seed-demo
```

Expected: "ran 62 … placeholders skipped 108" and "Seeding complete." Then open **http://localhost:8080**.

```bash
make smoke
```

Expected last line: **"All checks passed (70 URLs)."**

**Without `make`** (same steps):

```bash
docker compose -f infra/compose.yml up -d --build
```

```bash
docker compose -f infra/compose.yml exec app php scripts/db-migrate.php
```

```bash
docker compose -f infra/compose.yml exec app php scripts/db-seed.php --demo
```

```bash
docker compose -f infra/compose.yml exec app php scripts/smoke-test.php http://web
```

Optional mail catcher (for later steps that send email): `docker compose -f infra/compose.yml --profile mail up -d`, then http://localhost:8025.

## 3. Option B — without Docker

**You need:** PHP 8.3 (extensions `pdo_mysql`, `mbstring`; `redis` and `intl` optional), MariaDB 11.8, Git.

1. Create the database and user (in the MariaDB client as root):

```sql
CREATE DATABASE iqskool CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'iqskool'@'localhost' IDENTIFIED BY 'iqskool';
GRANT ALL ON iqskool.* TO 'iqskool'@'localhost';
```

2. Configure and load data:

```bash
cp .env.example .env
```

```bash
php scripts/db-migrate.php
```

```bash
php scripts/db-seed.php --demo
```

3. Start the site with the built-in server and the dev router (same clean URLs as Nginx):

```bash
php -S localhost:8080 -t public scripts/dev-router.php
```

4. In a second terminal:

```bash
php scripts/smoke-test.php http://localhost:8080
```

## 4. Test it by hand (10 minutes)

| # | Do | Expect |
|---|---|---|
| 1 | Open `/` on desktop and on a phone-sized window | Navigation bar (desktop) or Menu button (phone); seven module cards; pricing preview Pro ₦4,500, Family ₦7,500, School ₦3,500 |
| 2 | Open `/pricing`, click **12 months (−20%)** | Pro shows ₦3,600/month billed ₦43,200; Genius ₦7,200/month billed ₦86,400 |
| 3 | Open `/techkids/courses`, filter **Elite** and age **14** | Java, Mobile App Development, Game Development, IoT and Robotics, Computer Networking (Business Intelligence starts at 15) |
| 4 | Open a course, e.g. `/techkids/course?slug=data-analysis` | Ages, plan, duration, outcomes, modules, projects |
| 5 | Open `/studymate`, then **A-Level** | Four levels; A-Level subjects and linked exam |
| 6 | Open `/resource-hub`, then the **Sample: Partner coding robot kit** | Partner-pick badge, disclosure, "Partner links are shown to signed-in parents…" (no link for visitors) |
| 7 | `/contact`: submit with a bad email | Field errors under each field; your text kept |
| 8 | `/contact`: submit correctly | Green "Thank you" message |
| 9 | Check the ticket was stored (command below) | One row with your name and topic |
| 10 | `/schools`: send a demo request | Green message; a `school_demo` ticket |
| 11 | Open `/nope` and `/studymate/_level` | Branded 404 page |
| 12 | Open `/status` | All systems operational |
| 13 | Open `/learn` | "not built yet (step 0.8)" — expected until that step is built |

```bash
docker compose -f infra/compose.yml exec db mariadb -uiqskool -piqskool iqskool -e "SELECT kind, name, subject, created_at FROM sup_tickets ORDER BY created_at DESC LIMIT 5"
```

## 5. Everyday commands

| Command | What it does |
|---|---|
| `make up` / `make down` | Start / stop (data is kept in the `dbdata` volume) |
| `make status` | Applied, pending and placeholder migrations |
| `make migrate` | Apply new migrations and regenerate `database/*.sql` |
| `make seed` / `make seed-demo` | Reference data / plus demo data (both safe to re-run) |
| `make fresh` | Drop and rebuild the database with demo data |
| `make smoke` | Check every public URL |
| `make lint` | Syntax-check all PHP |
| `make logs` / `make shell` | Follow logs / open a shell in the PHP container |
| `python3 scaffold.py --check` | Confirm every planned file exists |

App logs (JSON lines with request IDs) are in `storage/logs/app-YYYY-MM-DD.log`.

## 6. Troubleshooting

| Problem | Fix |
|---|---|
| Port 8080 or 3307 already in use | Stop the other service, or change the ports in `infra/compose.yml` |
| "Prices are temporarily unavailable" / empty course list | The database isn't migrated or seeded: run `make migrate seed-demo` |
| `make migrate` can't connect | Wait for the `db` container to be healthy (`docker compose -f infra/compose.yml ps`), then retry |
| Image build fails at `pecl install redis` (restricted network) | Build with `docker compose -f infra/compose.yml build --build-arg WITH_REDIS=0 app`; sessions then use files |
| You ever see PHP code in the browser | The web server config is wrong — use `infra/docker/nginx/default.conf` as is; `make smoke` fails in this case |
| Changes to CSS/JS don't show | Hard refresh; asset URLs carry a version from the file time |
| Start completely clean | `docker compose -f infra/compose.yml down -v` (deletes the database volume), then step 2 again |

## 7. How this was verified

On 2026-11-18 the stack was started with Docker Compose. It ran `make migrate`, `make seed-demo`, `make smoke` (70 URLs, including returning visitors with a session cookie), `make fresh`, and Option B with the PHP built-in server. Pages were also rendered in Chromium at desktop and phone sizes with no console errors. In that sandbox, image builds couldn't reach Debian's package mirror or PECL, so it used a test image with the same PHP version and settings. On a normal network, `make up` builds `infra/docker/php/Dockerfile` as written.
