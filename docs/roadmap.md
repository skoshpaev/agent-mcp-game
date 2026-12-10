# Implementation roadmap

Colony Zero is built in strict dependency order. Status describes this repository, not intended future behavior. Verification entries contain only commands that have actually been run.

## Phase status

| Phase | Status | Summary |
| --- | --- | --- |
| 0. Repository foundation | Complete | Project instructions, scope, game loop, architecture, and roadmap are committed. |
| 1. Infrastructure | Not started | Build PHP-FPM, Nginx, PostgreSQL, and Redis with health checks and smoke commands. |
| 2. Symfony bootstrap | Not started | Add Symfony kernel, configuration, health routes, and initial tests. |
| 3. PostgreSQL and Doctrine | Not started | Add persistence, entities, migrations, constraints, and repository checks. |
| 4. Seeds and initial world | Not started | Create reproducible world, colony, stocks, buildings, and scenarios. |
| 5. Core simulation rules | Not started | Implement resource arithmetic, allocation, production, consumption, and invariants. |
| 6. Simulation engine | Not started | Resolve transactional deterministic turns, events, history, and execution modes. |
| 7. Redis | Not started | Add rebuildable projections, cache invalidation, counters, locks, and event streams. |
| 8. REST observation API | Not started | Expose real world state, history, analytics, and forecasts. |
| 9. Game commands | Not started | Add validated repair, priority, enablement, construction, authorization, and idempotency. |
| 10. MCP foundation | Not started | Verify and configure the official compatible SDK and transport. |
| 11. MCP observation tools | Not started | Expose tested read-only colony observations. |
| 12. MCP action tools | Not started | Expose authorized, validated game commands. |
| 13. MCP resources and prompts | Not started | Publish mechanics, resources, and reusable agent prompts. |
| 14. Scenarios and console | Not started | Add reproducible scenarios and mission-control commands. |
| 15. n8n | Not started | Add an optional credential-free workflow export and verify import/execution where possible. |
| 16. CI and hardening | Not started | Add automated quality checks, security review, and CI configuration. |
| 17. Documentation and demonstration | Not started | Finish reproducible setup, API/MCP instructions, diagrams, and full verification. |

## Phase 0 — Repository foundation

### Acceptance criteria

- Project conventions and security boundaries exist in `AGENTS.md`.
- README, architecture, game rules, development guide, and this roadmap describe one consistent project.
- The request-driven agent turn loop is explicit: observations do not mutate time; one accepted management action advances one turn.
- Existing files and user changes are preserved.
- Git identity is configured from the owner's existing settings, and the repository has meaningful initial commits.

### Progress and evidence

- Status: complete.
- Initial inspection: the workspace was empty and was not yet a Git repository; no user files or changes were present.
- Git identity was available from `/Users/koshpaevsv/.gitconfig` and was not modified.
- `python3 -c` required-file and relative-Markdown-link check: passed for seven project Markdown files; no required files or local links were missing.
- `git diff --cached --check`: passed for each staged documentation change.
- Commits: `5dbe2d9` `docs: define Colony Zero scope and roadmap`; `14e59c4` `docs: document agent turns and simulation architecture`; `9daa4b7` `chore: establish project conventions and ignore rules`.
- Limitations: no license has been selected; the project contains no application code yet.
- Blockers: none for Phase 0.
- Next: implement and validate Phase 1 infrastructure.

## Phase 1 — Infrastructure

Implement the services in small changes: pinned PHP 8.4-FPM image, Nginx smoke route, Compose with PostgreSQL and Redis, health checks, local environment template, Make targets, then smoke checks.

### Acceptance criteria

- `docker compose config --quiet` succeeds.
- PHP image builds with the required extensions and Composer.
- PostgreSQL and Redis start and pass readiness checks.
- Nginx serves the smoke response through PHP-FPM.
- Published ports are bound to loopback and development secrets are not committed.
- Actual verification results and any environmental blocker are recorded.

### Progress and evidence

- Status: not started.
- Do not begin Symfony business functionality until the infrastructure checks pass or an unavoidable execution blocker is recorded.

## Phase 2 — Symfony bootstrap

### Work

- Install the minimal Symfony application after infrastructure is verified.
- Configure dependency injection, routes, logging, and environment handling.
- Add `GET /`, `GET /health/live`, and `GET /health/ready` plus focused functional tests.

### Acceptance criteria

- Symfony serves through Nginx and Console runs.
- Health endpoints return valid JSON and their functional tests pass.

## Phase 3 — PostgreSQL and Doctrine

### Work

- Configure Doctrine, domain enums, entities, repositories, and explicit migrations incrementally.
- Add foreign keys, unique/check constraints, indexes, and repository tests.

### Acceptance criteria

- Migrations apply to an empty database, schema validation succeeds, and persistence tests pass.

## Phase 4 — Seeds and initial world

### Work

- Add deterministic fictional identifiers and seed one world, colony, resource inventory, buildings, and scenario fixtures.
- Ensure seed operations never silently overwrite an existing game.

### Acceptance criteria

- Repeated seed setup is reproducible and yields internally consistent population, storage, production, and building data.

## Phase 5 — Core simulation rules

### Work

- Implement fixed-point resource arithmetic, production recipes, life-support demand, energy allocation, building condition, and capacities.
- Add unit tests for shortages and all game invariants.

### Acceptance criteria

- Rules execute independently of HTTP; resources never go below zero or above capacity; identical inputs yield identical results.

## Phase 6 — Simulation engine

### Work

- Apply accepted management plans inside deterministic, transactional turns with database concurrency protection.
- Add scheduled events, snapshots, alerts, turn-based execution, and a bounded continuous loop.

### Acceptance criteria

- A successful action advances the world once; failed actions roll back; concurrent requests cannot apply one tick twice; replay is deterministic.

## Phase 7 — Redis

### Work

- Add cache-aside projections, tick/version-aware invalidation, operational counters, expiring coordination locks, and bounded event streams.

### Acceptance criteria

- Cache hits/misses and invalidation are verified; Redis loss does not lose durable state; committed events are not published before commit.

## Phase 8 — REST observation API

### Work

- Expose worlds, colonies, inventories, buildings, alerts, events, snapshots, energy balance, and bounded forecasts under `/api/v1`.

### Acceptance criteria

- Responses contain persisted simulated state, validate input, bound results, and use consistent errors and API documentation.

## Phase 9 — Game commands

### Work

- Add repair, priority, enable/disable, simplified construction, authenticated commands, history, and idempotency.

### Acceptance criteria

- Valid actions change state, invalid or unauthorized actions are rejected, and all invariants remain true.

## Phase 10 — MCP foundation

### Work

- Verify official PHP SDK and Symfony MCP Bundle versions, compatibility, transport requirements, and supported protocol revision.
- Add the official integration and a real initialization/discovery smoke check.

### Acceptance criteria

- A compatible client initializes and discovers capabilities through the configured endpoint.

## Phase 11 — MCP observation tools

### Work

- Implement bounded, validated, read-only world, colony, resource, building, alert, event, energy, history, and forecast tools.

### Acceptance criteria

- Tools are discoverable, invoke shared application services, return actual state, and reject invalid inputs.

## Phase 12 — MCP action tools

### Work

- Expose turn advancement and validated management commands with explicit authorization and expected-version/idempotency support.

### Acceptance criteria

- Authorized actions persist exactly once; unauthorized actions fail; game rules cannot be bypassed.

## Phase 13 — MCP resources and prompts

### Work

- Add rulebook resources, supported resource templates, and reusable commander, engineer, resource-manager, crisis-manager, and evaluator prompts.

### Acceptance criteria

- Resources and prompts are discoverable and reflect implemented mechanics.

## Phase 14 — Scenarios and console

### Work

- Add peaceful-start, energy-crisis, oxygen-shortage, solar-storm, and infrastructure-breakdown scenarios with deterministic replay commands.

### Acceptance criteria

- Scenarios are isolated, reproducible, and evaluated against documented objectives; console output reflects persisted state.

## Phase 15 — n8n

### Work

- Add optional profile, credential-free workflow exports, import instructions, and a non-LLM workflow where practical.

### Acceptance criteria

- n8n is optional; committed workflow JSON contains no secrets; import and actual execution results are recorded separately.

## Phase 16 — CI and hardening

### Work

- Add minimal-permission GitHub Actions for PHP, Composer, PostgreSQL, Redis, migrations, tests, static analysis, style, Symfony linting, Compose validation, and dependency audit.
- Review transport authorization, secret handling, and database/Redis failure behavior.

### Acceptance criteria

- Local checks pass and remote CI is reported only after an actual remote run.

## Phase 17 — Documentation and demonstration

### Work

- Finish reproducible setup, architecture and tick diagrams, API/MCP examples, scenario replay, n8n instructions, limitations, and full verification.

### Acceptance criteria

- A new developer can reproduce the verified application, and a compatible MCP client can inspect and manage a colony through actual game state.

## Phase completion record

At each phase boundary, update the phase status and evidence above with completed work, commands, actual results, commit hashes, limitations, blockers, and the next phase. Never infer completion from configuration alone.
