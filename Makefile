COMPOSE := docker compose

.PHONY: help init config build up down status logs smoke test-functional

help:
	@printf '%s\n' \
		'init         Create .env from .env.example when missing' \
		'config       Validate the Compose configuration' \
		'build        Build local service images' \
		'up           Build and start local services' \
		'down         Stop services and preserve the PostgreSQL volume' \
		'status       Show service status' \
		'logs         Follow service logs' \
		'smoke        Start services and verify PHP, Nginx, PostgreSQL, and Redis' \
		'test-functional  Run Symfony HTTP functional tests'

init:
	@if [ ! -f .env ]; then cp .env.example .env; fi

config:
	$(COMPOSE) config --quiet

build: init
	$(COMPOSE) build

up: init
	$(COMPOSE) up --detach --build

down:
	$(COMPOSE) down

status:
	$(COMPOSE) ps

logs:
	$(COMPOSE) logs --follow --tail=100

smoke: up
	$(COMPOSE) exec -T postgres sh -ec 'pg_isready -U "$$POSTGRES_USER" -d "$$POSTGRES_DB"'
	$(COMPOSE) exec -T redis sh -ec 'test "$$(redis-cli --no-auth-warning -a "$$REDIS_PASSWORD" ping)" = PONG'
	$(COMPOSE) exec -T php php -r 'echo PHP_VERSION, PHP_EOL; foreach (["intl", "pcntl", "pdo_pgsql", "zip"] as $$extension) { if (!extension_loaded($$extension)) { fwrite(STDERR, $$extension . " missing\n"); exit(1); } } if (!function_exists("opcache_get_status")) { fwrite(STDERR, "opcache missing\n"); exit(1); }'
	$(COMPOSE) exec -T php composer --version
	$(COMPOSE) exec -T nginx sh -ec 'test "$$(wget -qO- http://127.0.0.1/healthz)" = ok && wget -qO- http://127.0.0.1/ | grep -q "MISSION CONTROL" && wget -qO- http://127.0.0.1/health/live | grep -q status && wget -qO- http://127.0.0.1/health/ready | grep -q ready'

test-functional: up
	$(COMPOSE) exec -T php php bin/phpunit
