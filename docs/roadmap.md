# Implementation roadmap

Colony Zero is built in strict dependency order. Status describes this repository, not intended future behavior. Verification entries contain only commands that have actually been run.

## Phase status

| Phase | Status | Summary |
| --- | --- | --- |
| 0. Repository foundation | Complete | Project instructions, scope, game loop, architecture, and roadmap are committed. |
| 1. Infrastructure | Complete | Pinned services build, start healthy, and pass host and container smoke checks. |
| 2. Symfony bootstrap | Complete | Symfony 7.4 kernel, mission-control route, JSON health endpoints, console, and functional tests pass locally. |
| 3. PostgreSQL and Doctrine | Complete | Doctrine ORM and versioned migrations persist worlds, colonies, resources, and buildings with database-enforced bounds. |
| 4. Seeds and initial world | Complete | A fixed Peaceful Start world seeds 12 colonists, five bounded stocks, and all eight building types without overwriting existing state. |
| 5. Core simulation rules | Complete | Pure integer-based rules resolve building recipes, power, life-support, canteen food, shortages, overflow, and morale. |
| 6. Simulation engine | Complete | Resolve a validated turn atomically, persist events and snapshots, and expose one-shot Console execution. |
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

Implemented in small changes: pinned PHP 8.4-FPM image, Nginx smoke route, Compose with PostgreSQL and Redis, health checks, local environment template, Make targets, and smoke checks.

### Acceptance criteria

- `docker compose config --quiet` succeeds.
- PHP image builds with the required extensions and Composer.
- PostgreSQL and Redis start and pass readiness checks.
- Nginx serves the smoke response through PHP-FPM.
- Published ports are bound to loopback and development secrets are not committed.
- Actual verification results and any environmental blocker are recorded.

### Progress and evidence

- Status: complete.
- PHP image: `php:8.4.28-fpm-alpine3.25`, Composer `2.11.3`; extensions `intl`, `opcache`, `pcntl`, `pdo_pgsql`, and `zip` built successfully.
- Services: Nginx `1.30.9-alpine3.24`, PostgreSQL `17.12-alpine3.25`, and Redis `8.12.2-alpine3.23`; ports are bound to loopback. Redis persistence is disabled; PostgreSQL uses a named volume.
- `docker compose config --quiet`: passed.
- `docker compose --env-file .env.example config --quiet`: passed.
- `docker compose build`: passed; PHP runtime image built.
- `make help` and `make -n smoke`: passed.
- `make smoke`: passed. PostgreSQL accepted connections; Redis returned `PONG`; PHP reported 8.4.28 and Composer 2.11.3; PHP-FPM health check passed; Nginx health check passed.
- `docker compose ps`: all four services reported healthy.
- `curl --fail --silent --show-error http://127.0.0.1:8080/healthz` and `/`: passed; returned `ok` and the JSON infrastructure response.
- PDO connection from PHP to PostgreSQL: passed; query returned `colony_zero connected`.
- `git check-ignore -v .env`: confirmed the generated local environment file is ignored.
- The first smoke attempt exposed an incorrect OPcache predicate (`extension_loaded("opcache")`); it was corrected to check `opcache_get_status`, and the complete smoke run passed.
- Infrastructure commits: `4c4d4e7` `build: add pinned PHP 8.4 runtime image`; `2794962` `build: configure nginx and PHP smoke endpoint`; `f69b51a` `build: add local Docker Compose services`; `55fa88c` `build: add local environment and smoke targets`; `1b633a3` `fix: detect OPcache in PHP health checks`.
- Limitations: no Symfony kernel, REST application, or simulation code exists yet; local defaults are development-only.
- Blockers: none for Phase 1.
- Next: Phase 2, Symfony bootstrap.

## Phase 2 — Symfony bootstrap

### Work

- Install the minimal Symfony application after infrastructure is verified.
- Configure dependency injection, routes, logging, and environment handling.
- Add `GET /`, `GET /health/live`, and `GET /health/ready` plus focused functional tests.

### Acceptance criteria

- Symfony serves through Nginx and Console runs.
- Health endpoints return valid JSON and their functional tests pass.

### Progress and evidence

- Status: complete.
- Added the Symfony 7.4 kernel, Composer manifest and lock file, runtime configuration, console entrypoint, and front controller. The root route returns the mission-control message; liveness and readiness return JSON.
- `make test-functional`: passed; 3 tests and 15 assertions.
- `composer validate --no-check-publish`: valid. Composer reports that no license is specified; the project license remains undecided.
- `php bin/console lint:container`: passed.
- `php bin/console lint:yaml config`: passed; all 6 YAML files are valid.
- `make smoke`: passed with PHP 8.4.28, Composer 2.11.3, PostgreSQL and Redis ready, and Nginx health checks passing.
- Host `curl` requests to `/`, `/health/live`, and `/health/ready`: all returned the expected JSON through Nginx.
- `docker compose ps`: Nginx, PHP-FPM, PostgreSQL, and Redis all reported healthy.
- Commit: `b85ecaa` `feat: bootstrap Symfony health endpoints`.
- Limitations: readiness checks only the Symfony application; database and Redis dependency checks are deferred until they are integrated. No colony data or gameplay is implemented yet.
- Blockers: none for Phase 2.
- Next: configure Doctrine and PostgreSQL persistence in Phase 3.

## Phase 3 — PostgreSQL and Doctrine

### Work

- Configure Doctrine, domain enums, entities, repositories, and explicit migrations incrementally.
- Add foreign keys, unique/check constraints, indexes, and repository tests.

### Acceptance criteria

- Migrations apply to an empty database, schema validation succeeds, and persistence tests pass.

### Progress and evidence

- Status: complete.
- Added Doctrine ORM 3.8.0, DoctrineBundle 3.4.2, Doctrine Migrations Bundle 4.0.1, and DBAL 4.6.0 for the PHP 8.4 / Symfony 7.4 stack. The PHP image now includes `mbstring`, required by DoctrineBundle.
- Added `World`, `Colony`, `ResourceStock`, and `Building` entities, enums for world state, five resource types, and eight building types, plus repositories with stable lookup and operating-order methods.
- Added one PostgreSQL migration with foreign keys, unique keys, and database checks for resource bounds, population, morale, building state, world tick/version, and allowed enum values.
- Added `make migrate`, `make test-unit`, `make test-functional`, and `make test-integration`. Integration tests create and migrate the isolated `colony_zero_test` database; test rows roll back after each test.
- `make migrate`: applied `Version20261210153228` to the main `colony_zero` database.
- `make test-integration`: passed; 2 tests and 15 assertions, including a real PostgreSQL rejection of a negative resource quantity.
- `make test-unit`: passed; 4 tests and 4 assertions.
- `make test-functional`: passed; 3 tests and 15 assertions.
- `php bin/phpunit`: passed; 9 tests and 34 assertions.
- `doctrine:schema:validate` in both `dev` and `test`: mapping and database schema are in sync.
- `docker compose config --quiet`, `make smoke`, `php bin/console lint:container`, and `php bin/console lint:yaml config`: passed. All four services reported healthy.
- `composer validate --no-check-publish`: valid with the existing warning that the project has not selected a license. `composer audit`: no security advisories found.
- Commit: `b1021e1` `feat: add Doctrine colony persistence`.
- Limitations: no world or colony seed data, resource production, or turn resolution exists yet. Health readiness still probes only the application.
- Blockers: none for Phase 3.
- Next: seed a deterministic initial world, colony, stocks, and buildings in Phase 4.

## Phase 4 — Seeds and initial world

### Work

- Add deterministic fictional identifiers and seed one world, colony, resource inventory, buildings, and scenario fixtures.
- Ensure seed operations never silently overwrite an existing game.

### Acceptance criteria

- Repeated seed setup is reproducible and yields internally consistent population, storage, production, and building data.

### Progress and evidence

- Status: complete.
- Added the deterministic `peaceful-start` world and `outpost-7` colony: 12 colonists, morale 75, tick 0, all five resources, and one enabled full-condition instance of each of the eight building types.
- Seed stock quantities/capacities: oxygen 1,800/5,000; water 3,000/10,000; food 8,000/15,000; energy 1,000/3,000; metals 600/5,000. Units follow `docs/game-design.md`.
- Added `app:world:seed` and `make seed`. The command applies pending migrations, creates the scenario only when its stable world key is absent, and reports a no-op when it already exists.
- `make seed`: created the scenario in the local development database. Running `app:world:seed` again reported that the world exists and made no changes.
- `make test-integration`: passed; 4 tests and 35 assertions, including exact stock/building contents and proof that repeat seeding preserves changed stock.
- `php bin/phpunit`: passed; 11 tests and 54 assertions.
- `doctrine:schema:validate` in both `dev` and `test`: passed.
- `php bin/console lint:container`, `php bin/console lint:yaml config`, `composer validate --no-check-publish`, and `composer audit`: passed; Composer still warns that the project license is undecided, and reports no security advisories.
- All four Docker services reported healthy.
- Commit: `20589e8` `feat: seed the peaceful start colony`.
- Limitations: the seed has no production recipes or event schedule yet; those values and the deterministic resource resolver are Phase 5 work.
- Blockers: none for Phase 4.
- Next: implement resource arithmetic, building recipes, energy allocation, and shortage rules in Phase 5.

## Phase 5 — Core simulation rules

### Work

- Implement fixed-point resource arithmetic, production recipes, life-support demand, energy allocation, building condition, and capacities.
- Add unit tests for shortages and all game invariants.

### Acceptance criteria

- Rules execute independently of HTTP; resources never go below zero or above capacity; identical inputs yield identical results.

### Progress and evidence

- Status: complete.
- Added immutable simulation inputs and outcomes plus a pure `DeterministicTurnSimulator`; it does not read Doctrine entities, HTTP state, or external services.
- Pinned per-level recipes: solar generation 120 energy; oxygen generation 20 for 15 energy; water generation 40 deciliters for 15 energy; greenhouse output 150 food points for 30 energy and 20 deciliters of turn-start water; mining output 10 kg for 20 energy; habitat 15 energy; maintenance workshop 10 energy; battery charge/discharge 100 energy.
- Implemented integer condition and level scaling, deterministic power order (priority then stable key), battery limits, recipe input ordering, capacity overflow, food-to-canteen validation, population oxygen/water/food demand, shortage events, and morale changes.
- Morale recovers by 1 when essential demands are met; shortages subtract 15 for oxygen and 5 each for water and food, clamped to 0–100.
- Same-turn water extraction is unavailable to the greenhouse; an under-supplied recipe records an event and produces nothing. Canteen allocation above available post-production food is rejected.
- `make test-simulation`: passed; 7 tests and 34 assertions.
- `php bin/phpunit`: passed; 18 tests and 88 assertions.
- PHP syntax checks for all source, test, and migration files: passed.
- `php bin/console lint:container`, `php bin/console lint:yaml config`, and Doctrine schema validation in both `dev` and `test`: passed.
- `docker compose config --quiet`: passed; all four services reported healthy.
- Commit: `c48f4f7` `feat: resolve deterministic colony resource rules`.
- Limitations: the resolver is not yet connected to PostgreSQL or advancing a world tick; no command action or history is persisted yet.
- Blockers: none for Phase 5.
- Next: apply one validated plan in a single locked, transactional world tick and persist its result in Phase 6.

## Phase 6 — Simulation engine

### Work

- Apply one accepted management plan inside a deterministic transaction with database concurrency protection.
- Persist idempotency results, simulation events, and per-turn colony snapshots.
- Expose one-shot turn execution; agents remain in control of when another turn begins.

### Acceptance criteria

- A successful action advances the world once; failed actions roll back; concurrent requests cannot apply one tick twice; replay is deterministic.

### Progress and evidence

- Status: complete.
- Added `AdvanceTurn`, which locks and refreshes the world row inside a PostgreSQL transaction, rejects paused worlds and stale versions, and serializes concurrent actions on that world.
- Added a per-world idempotency key and payload digest. Repeating the same request returns its stored result; reusing the key for another payload is rejected.
- Accepted food allocations now persist resource balances and per-turn flows, morale, the incremented tick and version, simulation events, a colony snapshot, and the command result in the same transaction.
- Added `app:turn:advance` and `make tick`. Current agent actions control food sent to the canteen; building controls, scheduled events, wear, and alerts remain future work.
- `php bin/phpunit --testsuite Integration`: passed; 10 integration tests and 74 assertions, including output persistence, event/snapshot records, idempotent replay, version conflicts, sequential turns, and rollback of invalid allocations.
- `php bin/phpunit`: passed; 24 tests and 127 assertions.
- PHP syntax checks for all files under `src`, `tests`, and `migrations`: passed.
- `doctrine:schema:validate` in both `dev` and `test`: passed; `lint:container`, `lint:yaml config` (8 files), and `docker compose config --quiet`: passed.
- Console smoke on the isolated `colony_zero_test` database: seeded the scenario, advanced version 0 to tick/version 1, and repeated the identical request; both invocations returned the same result. The temporary test scenario was deleted afterward.
- The new migration was applied to both development and isolated test databases. All four local containers were healthy at the start of the phase.
- Limitations: observation routes and MCP tools are not implemented yet; use the Console command to advance a turn.
- Blockers: none for Phase 6.
- Next: Phase 7, add rebuildable Redis projections and post-commit coordination.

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
