# IQSkool — developer shortcuts. Run `make help` for the list. Requires Docker with Compose v2.
COMPOSE = docker compose -f infra/compose.yml
PHP = $(COMPOSE) exec -T app php

.PHONY: help up down build migrate seed seed-demo fresh smoke smoke-auth totp lint logs shell status

help:            ## Show this help
	@grep -E '^[a-z-]+:.*##' Makefile | sed 's/:.*## /\t/'

up:              ## Build and start the stack (http://localhost:8080)
	$(COMPOSE) up -d --build

down:            ## Stop the stack (keeps the database volume)
	$(COMPOSE) down

migrate:         ## Apply database migrations
	$(PHP) scripts/db-migrate.php

status:          ## Show applied, pending and placeholder migrations
	$(PHP) scripts/db-migrate.php --status

seed:            ## Load reference data (price book, levels, courses, exams…)
	$(PHP) scripts/db-seed.php

seed-demo:       ## Load reference + demo data (local/staging only)
	$(PHP) scripts/db-seed.php --demo

fresh:           ## Drop and recreate the database, then migrate and seed demo data
	$(COMPOSE) exec -T db mariadb -uroot -piqskool-root -e "DROP DATABASE IF EXISTS iqskool; CREATE DATABASE iqskool CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL ON iqskool.* TO 'iqskool'@'%';"
	$(MAKE) migrate seed-demo

smoke:           ## Request every public URL and check status, title and headers
	$(PHP) scripts/smoke-test.php http://web

smoke-auth:      ## Sign-up, email links, guardian approval, 2FA, reset and every role (needs seed-demo)
	$(PHP) scripts/auth-smoke.php http://web --mailpit=http://mailpit:8025

totp:            ## Print a staff demo 2FA code: make totp EMAIL=admin@demo.iqskool.test
	$(PHP) scripts/dev/totp.php $(EMAIL)

lint:            ## Syntax-check every PHP file
	$(COMPOSE) exec -T app sh -c "find . -name '*.php' -not -path './vendor/*' -print0 | xargs -0 -n1 php -l | grep -v '^No syntax' || true"

logs:            ## Follow app and web logs
	$(COMPOSE) logs -f app web

shell:           ## Open a shell in the PHP container
	$(COMPOSE) exec app bash
