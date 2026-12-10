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

Advance a food-only turn from Console with `make tick WORLD=peaceful-start COLONY=outpost-7 VERSION=0 KEY=operator-1 FOOD=120`. Agents can use the MCP tools documented in [the MCP guide](mcp.md), or the authenticated `POST /api/v1/worlds/{worldKey}/colonies/{colonyKey}/turns` route documented in [the API guide](api.md). `expected_version` must match the latest observation; reuse the same idempotency key only when retrying the identical request. Each accepted action advances one fictional hour.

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

## Dependencies

Before installing a dependency, verify its official package name, current supported version, PHP requirements, Symfony compatibility, transport/protocol constraints where relevant, and maintained status. Record known experimental limitations. Commit `composer.lock` with the dependency change.

## Verification

Run the narrowest relevant check for each change, then the broader phase checklist. Distinguish configuration parsing, image builds, container readiness, application behavior, and MCP interoperability. Record the exact command and actual result. Do not describe an unrun check as passing.

The final verification plan is maintained in the supplied project specification and will be turned into executable commands as their underlying features are introduced. Test databases must be isolated from development data.

## Simulation change checklist

- Define units and integer/fixed-point arithmetic.
- Preserve stock bounds, deterministic ordering, and tick semantics.
- Keep agent intentions separate from authoritative calculations.
- Verify transaction rollback, concurrency, idempotency, and history where relevant.
- Confirm REST, MCP, and Console call the same application service.

REST, Console, and MCP now use the shared turn application service. `make test-mcp` exercises MCP initialization, discovery, tool-schema validation, read-only observation and forecast, bearer-token authorization, successful turn advancement, and idempotent replay against the isolated PostgreSQL test database.
