# Development guide

## Development sequence

1. Read `AGENTS.md`, `docs/roadmap.md`, `docs/architecture.md`, and `docs/game-design.md`.
2. Complete and verify Docker infrastructure before adding Symfony behavior.
3. Implement one roadmap phase at a time and update the evidence after each phase.
4. Add focused tests with each business rule and command.
5. Inspect the diff and staged diff before creating each Conventional Commit.

## Local environment

The project targets PHP 8.4 and Symfony 7.4 LTS in Docker. PostgreSQL is authoritative; Redis is rebuildable infrastructure. Local service ports must bind to loopback. Copy the committed environment template only after the infrastructure phase provides one; never commit `.env` or real credentials.

Runtime commands are listed only after they exist and have been verified. At this foundation stage there is no Symfony application or game command to run.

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
