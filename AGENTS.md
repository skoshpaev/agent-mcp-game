# Colony Zero project instructions

## Objective

Build a reproducible, open-source, headless space-colony simulation that any compatible AI agent can manage through REST and MCP. The game is fictional and deterministic; Symfony owns all authoritative rules and state changes. The MVP is a small playable colony, not a dashboard or an AI model integration.

## Architecture principles

- Keep one modular monolith with transport, application, simulation, persistence, and infrastructure responsibilities.
- REST, MCP, and console handlers call the same application services.
- PostgreSQL is the only state store for the current MVP. Do not add Redis unless the user explicitly changes this requirement.
- Observation calls are read-only. A submitted management action is validated and resolves one explicit game turn.
- A game turn represents one fictional hour. The engine, never an agent, calculates authoritative production, consumption, shortages, morale, and alerts.
- Use maintained libraries and verify official documentation and compatibility before adding dependencies. Do not invent MCP SDK APIs.
- Keep Docker images version-pinned. Do not add microservices or infrastructure outside the documented MVP.

## Game invariants

- Resource quantities are integer or fixed-point values, never negative, and never exceed capacity.
- A failed turn must roll back every authoritative change.
- Tick numbers never move backward, and one tick cannot be applied twice by concurrent requests.
- Disabled or unpowered buildings do not produce. Building condition, population, and morale stay within documented bounds.
- Repairs and other actions cannot spend unavailable resources. Retried mutations use idempotency where required.
- Identical starting state, seed, and accepted command sequence produce identical results.
- PostgreSQL transactions and row locks provide durable game progress and per-world concurrency protection.
- Human and AI clients can observe state, but only validated game commands can mutate it.

## Coding conventions

- Write source code, comments, documentation, commit messages, API responses, game terminology, and CLI output in English.
- Use PHP 8.4, strict types, typed properties, explicit return types, small services, and constructor injection.
- Prefer integer or fixed-point game arithmetic. Do not use floating-point accumulation for authoritative resources.
- Do not expose Doctrine entities as transport responses or duplicate rules in controllers and MCP tools.
- Keep source comments in English and add them only where the code needs explanation.

## Security boundaries

- Keep local ports bound to loopback. Never commit credentials or use development secrets outside local development.
- Public MCP access is read-only by default. Protect game-turn mutations with authentication, authorization, validation, transactions, and bounded inputs.
- Local mission creation is a narrow exception: keep its REST endpoint on the loopback-bound command center, require an explicit acknowledgement to the agent-session reset warning, preserve all existing saves, and do not expose the operation through MCP or require a separate secret token.
- Never expose arbitrary SQL, Redis commands, shell execution, filesystem access, or unrestricted HTTP requests through the game interfaces.
- Do not add destructive database reset behavior to normal setup or seed commands.

## Testing and validation

- Add tests with each business feature and keep test state isolated from development data.
- Verify each change with the narrowest relevant checks, then run broader checks when the phase supports them.
- Do not claim checks, endpoints, containers, remote CI, or compatibility that were not actually verified.
- Infrastructure must validate and pass its smoke checks before Symfony business functionality is introduced.
- Record actual commands, results, environmental blockers, limitations, and next work in `docs/roadmap.md` at each phase boundary.

## Git workflow

- Before editing, inspect the current branch, working tree, existing commits, and configured author identity. Preserve existing user changes.
- Use the configured repository owner identity. Do not invent identity or change global Git configuration.
- Create small, coherent Conventional Commits after the related change has been verified and its staged diff reviewed.
- Never create empty commits, rewrite existing history, force-push, commit credentials, or push without explicit authorization.
- Do not claim the repository owner manually authored AI-generated implementation work.

## Resuming work

1. Read this file and `docs/roadmap.md`.
2. Inspect Git status and recent history before editing.
3. Continue with the earliest incomplete phase; do not skip infrastructure gates.
4. Recheck current official documentation before adding packages or protocol configuration.
5. Update the roadmap with evidence before reporting a phase complete.

## Validating completed work

- Use the exact commands recorded in the roadmap and confirm their current output.
- Review the final diff, staged diff, commit history, secrets, and working tree.
- Separate static configuration validation from image builds, container health, application behavior, and protocol compatibility.
- Mark acceptance criteria complete only when each required check has real evidence.
