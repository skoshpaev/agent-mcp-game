COMPOSE := docker compose

.PHONY: help init config build install up down status logs smoke migrate seed tick frontend-install frontend-build frontend-dev n8n-up n8n-import test-unit test-functional test-integration test-simulation test-mcp

help:
	@printf '%s\n' \
		'init         Create .env from .env.example when missing' \
		'config       Validate the Compose configuration' \
		'build        Build local service images' \
		'install      Install locked PHP dependencies before app startup' \
		'frontend-install  Install locked frontend dependencies' \
		'frontend-build  Build the command center frontend' \
		'frontend-dev  Run the command center frontend with the local API proxy' \
		'up           Build and start local services' \
		'down         Stop services and preserve the PostgreSQL volume' \
		'status       Show service status' \
		'logs         Follow service logs' \
		'n8n-up       Start the optional n8n service profile' \
		'n8n-import   Import the Colony Zero status-observer workflow into n8n' \
		'smoke        Start services and verify PHP, Nginx, and PostgreSQL' \
		'migrate      Apply pending PostgreSQL schema migrations' \
		'seed         Create the deterministic Peaceful Start world when it is absent' \
		'tick         Advance one turn: make tick WORLD=peaceful-start COLONY=outpost-7 VERSION=0 KEY=agent-1 FOOD=120 [REPAIRS="oxygen-generator-alpha"]' \
		'test-unit  Run domain invariant tests' \
		'test-functional  Run Symfony HTTP functional tests' \
		'test-integration  Run Doctrine persistence tests against the isolated test database' \
		'test-simulation  Run deterministic colony rule tests' \
		'test-mcp  Run MCP initialization, discovery, and invocation tests'

init:
	@if [ ! -f .env ]; then cp .env.example .env; fi

config:
	$(COMPOSE) config --quiet

build: init
	$(COMPOSE) build

install: init
	$(COMPOSE) run --build --rm --no-deps php composer install --no-interaction --prefer-dist --no-progress

frontend-install:
	npm ci --prefix frontend

frontend-build:
	npm run build --prefix frontend

frontend-dev:
	npm run dev --prefix frontend

up: install
	$(COMPOSE) up --detach --build --remove-orphans

down:
	$(COMPOSE) down

status:
	$(COMPOSE) ps

logs:
	$(COMPOSE) logs --follow --tail=100

smoke: up
	$(COMPOSE) exec -T postgres sh -ec 'pg_isready -U "$$POSTGRES_USER" -d "$$POSTGRES_DB"'
	$(COMPOSE) exec -T php php -r 'echo PHP_VERSION, PHP_EOL; foreach (["intl", "mbstring", "pcntl", "pdo_pgsql", "zip"] as $$extension) { if (!extension_loaded($$extension)) { fwrite(STDERR, $$extension . " missing\n"); exit(1); } } if (!function_exists("opcache_get_status")) { fwrite(STDERR, "opcache missing\n"); exit(1); }'
	$(COMPOSE) exec -T php composer --version
	$(COMPOSE) exec -T nginx sh -ec 'test "$$(wget -qO- http://127.0.0.1/healthz)" = ok && wget -qO- http://127.0.0.1/ | grep -q "MISSION CONTROL" && wget -qO- http://127.0.0.1/command-center/ | grep -q "Colony Zero Command Center" && wget -qO- http://127.0.0.1/health/live | grep -q status && wget -qO- http://127.0.0.1/health/ready | grep -q ready'

migrate: up
	$(COMPOSE) exec -T php php bin/console doctrine:migrations:migrate --no-interaction

seed: migrate
	$(COMPOSE) exec -T php php bin/console app:world:seed

tick: up
	@test -n "$(WORLD)" -a -n "$(COLONY)" -a -n "$(VERSION)" -a -n "$(KEY)" -a -n "$(FOOD)" || { printf '%s\n' 'Set WORLD, COLONY, VERSION, KEY, and FOOD.' >&2; exit 2; }
	$(COMPOSE) exec -T php php bin/console app:turn:advance "$(WORLD)" "$(COLONY)" "$(VERSION)" "$(KEY)" "$(FOOD)" $(foreach building,$(REPAIRS),--repair="$(building)")

n8n-up: up
	$(COMPOSE) --profile n8n up --detach n8n

n8n-import: n8n-up
	$(COMPOSE) --profile n8n exec -T -u node n8n n8n import:workflow --input=/opt/colony-zero/workflows/colony-status-observer.json

test-unit: up
	$(COMPOSE) exec -T php php bin/phpunit --testsuite Unit

test-functional: up
	$(COMPOSE) exec -T php php bin/phpunit --testsuite Functional

test-integration: up
	$(COMPOSE) exec -T php php bin/console doctrine:database:create --if-not-exists --env=test
	$(COMPOSE) exec -T php php bin/console doctrine:migrations:migrate --no-interaction --env=test
	$(COMPOSE) exec -T php php bin/phpunit --testsuite Integration

test-simulation: up
	$(COMPOSE) exec -T php php bin/phpunit --testsuite Simulation

test-mcp: up
	$(COMPOSE) exec -T php php bin/console doctrine:database:create --if-not-exists --env=test
	$(COMPOSE) exec -T php php bin/console doctrine:migrations:migrate --no-interaction --env=test
	$(COMPOSE) exec -T php php bin/phpunit tests/Controller/McpApiTest.php
