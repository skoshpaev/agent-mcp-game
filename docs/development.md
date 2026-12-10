# Development guide

## Development sequence

1. Read `AGENTS.md`, `docs/roadmap.md`, `docs/architecture.md`, and `docs/game-design.md`.
2. Complete and verify Docker infrastructure before adding Symfony behavior.
3. Implement one roadmap phase at a time and update the evidence after each phase.
4. Add focused tests with each business rule and command.
5. Inspect the diff and staged diff before creating each Conventional Commit.

## Local environment

The project targets PHP 8.4 and Symfony 7.4 LTS in Docker. PostgreSQL is authoritative; Redis is rebuildable infrastructure. Local service ports must bind to loopback. An example file supplies local-only values, and `make smoke` copies it to `.env` when needed. Never commit `.env` or real credentials.

`make smoke` creates `.env` from `.env.example` if it is missing, builds and starts the services, and checks PHP extensions, Composer, PostgreSQL readiness, Redis `PING`, and the Nginx routes. It passed on Docker Desktop on 2026-12-10. The root route and JSON health endpoints are served by Symfony.

The verified host routes are `curl --fail --silent --show-error http://127.0.0.1:8080/`, `/health/live`, and `/health/ready`. Readiness currently confirms the Symfony kernel is available; it does not yet probe PostgreSQL or Redis. Apply schema changes with `make migrate`, then create the initial world with `make seed`. The seed command never overwrites an existing world. Run domain checks with `make test-unit`, HTTP checks with `make test-functional`, persistence checks with `make test-integration` (isolated `colony_zero_test` database), and pure simulation-rule checks with `make test-simulation`.

Advance one turn with `make tick WORLD=peaceful-start COLONY=outpost-7 VERSION=0 KEY=operator-1 FOOD=120`. `VERSION` must match the world version returned by the latest observation or turn. Use a fresh `KEY` for a new action; retry the identical action with the same key if its response was lost. The current action accepts only canteen food allocation. Building priority and enablement controls are planned for a later phase.

## Dependencies

Before installing a dependency, verify its official package name, current supported version, PHP requirements, Symfony compatibility, transport/protocol constraints where relevant, and maintained status. Record known experimental limitations. Commit `composer.lock` with the dependency change.

## Verification

Run the narrowest relevant check for each change, then the broader phase checklist. Distinguish configuration parsing, image builds, container readiness, application behavior, and MCP interoperability. Record the exact command and actual result. Do not describe an unrun check as passing.

The final verification plan is maintained in the supplied project specification and will be turned into executable commands as their underlying features are introduced. Test databases and Redis namespaces must be isolated from development data.

## Simulation change checklist

- Define units and integer/fixed-point arithmetic.
- Preserve stock bounds, deterministic ordering, and tick semantics.
- Keep agent intentions separate from authoritative calculations.
- Verify transaction rollback, concurrency, idempotency, and history where relevant.
- Confirm REST, MCP, and Console call the same application service.

The turn application service and one-shot Console command are implemented. Redis projections, REST observations, MCP transport, and broader building-management actions remain future phases.
