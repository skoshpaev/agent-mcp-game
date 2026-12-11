# Development guide

## Development sequence

1. Read `AGENTS.md`, `docs/roadmap.md`, `docs/architecture.md`, and `docs/game-design.md`.
2. Complete and verify Docker infrastructure before adding Symfony behavior.
3. Implement one roadmap phase at a time and update the evidence after each phase.
4. Add focused tests with each business rule and command.
5. Inspect the diff and staged diff before creating each Conventional Commit.

## Local environment

The project targets PHP 8.4 and Symfony 7.4 LTS in Docker. PostgreSQL is the only state store. Local service ports must bind to loopback. An example file supplies local-only values, including the `COLONY_COMMAND_TOKEN` required by REST and MCP turn commands, and `make smoke` copies it to `.env` when needed. Replace local credentials before sharing a deployment. Never commit `.env` or real credentials.

`make smoke` creates `.env` from `.env.example` if it is missing, builds and starts the services, and checks PHP extensions, Composer, PostgreSQL readiness, and the Nginx routes. The root route and JSON health endpoints are served by Symfony.

The verified host routes are `curl --fail --silent --show-error http://127.0.0.1:8080/`, `/health/live`, and `/health/ready`. Readiness currently confirms the Symfony kernel is available; it does not yet probe PostgreSQL. Apply schema changes with `make migrate`, then create the initial world with `make seed`. The seed command never overwrites an existing world. Run domain checks with `make test-unit`, HTTP checks with `make test-functional`, persistence checks with `make test-integration` (isolated `colony_zero_test` database), and pure simulation-rule checks with `make test-simulation`.

Advance a turn from Console with `make tick WORLD=peaceful-start COLONY=outpost-7 VERSION=0 KEY=operator-1 FOOD=120`. Use `REPAIRS="oxygen-generator-alpha"` to repair a building; repeat building keys separated by spaces to repair more than one. A repair restores condition to 100 for `(100 - condition) × level` kg of metals. Agents can use the MCP tools documented in [the MCP guide](mcp.md), or the authenticated `POST /api/v1/worlds/{worldKey}/colonies/{colonyKey}/turns` route documented in [the API guide](api.md). `expected_version` must match the latest observation; reuse the same idempotency key only when retrying the identical request. Each accepted action advances one fictional hour.

## Scenarios and mission control

List scenarios and create an isolated crisis world with a unique run key:

```sh
docker compose exec -T php php bin/console app:scenario:list
docker compose exec -T php php bin/console app:scenario:seed energy-crisis --run-key=agent-demo
```

Replay a fixed baseline plan from tick zero, assess the next-turn objectives without mutation, and inspect the persisted state:

```sh
docker compose exec -T php php bin/console app:scenario:replay oxygen-shortage replay-01 --turns=3
docker compose exec -T php php bin/console app:scenario:evaluate energy-crisis-agent-demo outpost-7
docker compose exec -T php php bin/console app:mission:status energy-crisis-agent-demo outpost-7
```

Scenario seeding never overwrites an existing world. Replay commands use fixed plans and idempotency keys; rerunning with the same scenario and run key returns prior results. Use a new run key to create an independent replay. The replay limit is 24 turns.

For a complete MCP-managed recovery from a replayed energy crisis, see the [agent demonstration](agent-demo.md).

## Optional n8n observer

n8n is not required by the simulator or MCP server. Its optional Compose profile uses the existing PostgreSQL server in a separate `n8n` schema and keeps instance data and encryption keys in the `n8n_data` volume. No Redis service is used.

The normal `make up` command leaves optional-profile containers alone. Use `make n8n-up` to start Colony Zero and n8n together; it enables the profile in the same Compose operation.

Start n8n, import the example workflow, then open `http://127.0.0.1:5678`, review the imported draft, and publish it in the editor:

```sh
make n8n-up
make n8n-import
```

The workflow is read-only: it accepts a world and colony key, fetches the persisted REST observation, and returns that JSON. After publishing, call it with:

```sh
curl --fail-with-body --silent --show-error \
  -X POST http://127.0.0.1:5678/webhook/colony-zero-status \
  -H 'Content-Type: application/json' \
  --data '{"world_key":"peaceful-start","colony_key":"outpost-7"}'
```

Stop only the optional service with `docker compose --profile n8n stop n8n`; its PostgreSQL schema and named volume remain in place.

## Dependencies

Before installing a dependency, verify its official package name, current supported version, PHP requirements, Symfony compatibility, transport/protocol constraints where relevant, and maintained status. Record known experimental limitations. Commit `composer.lock` with the dependency change.

## Verification

Run the narrowest relevant check for each change, then the broader phase checklist. Distinguish configuration parsing, image builds, container readiness, application behavior, and MCP interoperability. Record the exact command and actual result. Do not describe an unrun check as passing.

`docs/roadmap.md` records phase status, exact verification commands, results, and limitations. Test databases must be isolated from development data.

## Continuous integration and code quality

The GitHub Actions workflow runs on pushes and pull requests with an ephemeral PostgreSQL 17 service and read-only repository permissions. It does not use Redis or production credentials. Run its local quality checks with:

```sh
docker compose exec -T php composer validate
docker compose exec -T php composer audit --locked
docker compose exec -T php php bin/console lint:yaml config
docker compose exec -T php php bin/console lint:container --env=test
docker compose exec -T php composer analyse
docker compose exec -T php composer style:check
docker compose exec -T php php bin/phpunit
docker compose --env-file .env.example config --quiet
docker compose --env-file .env.example --profile n8n config --quiet
```

`composer validate` currently reports that no software license is declared. The project has not selected a license.

## Simulation change checklist

- Define units and integer/fixed-point arithmetic.
- Preserve stock bounds, deterministic ordering, and tick semantics.
- Keep agent intentions separate from authoritative calculations.
- Verify transaction rollback, concurrency, idempotency, and history where relevant.
- Confirm REST, MCP, and Console call the same application service.

REST, Console, and MCP now use the shared turn application service. `make test-mcp` exercises MCP initialization, discovery, tool-schema validation, read-only observation and forecast, bearer-token authorization, successful turn advancement, and idempotent replay against the isolated PostgreSQL test database.
