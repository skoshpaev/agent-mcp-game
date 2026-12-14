# Implementation roadmap

Colony Zero is built in strict dependency order. Status describes this repository, not intended future behavior. Verification entries contain only commands that have actually been run.

## Ruleset pivot — 2026-12-11

The owner replaced the original eight-building, aggregate-population prototype rules with a headless Planetbase-inspired colony simulation. Phases 0–18 remain historical implementation and verification records for that prototype; they do not mean the new building catalogue, individual colonist survival rules, storms, meteorites, or campaign outcomes are implemented. The prototype's last commit, `2a993c0`, was pushed to `origin/main` at the owner's request before this pivot. The unfinished scheduled-events phase has been re-scoped into the new hazards phase below. Work restarted with individual colonists; Phase 20 has begun with the resource vocabulary.

## Phase status

| Phase | Status | Summary |
| --- | --- | --- |
| 0. Repository foundation | Complete | Project instructions, scope, game loop, architecture, and roadmap are committed. |
| 1. Infrastructure | Complete | Pinned services build, start healthy, and pass host and container smoke checks. |
| 2. Symfony bootstrap | Complete | Symfony 7.4 kernel, mission-control route, JSON health endpoints, console, and functional tests pass locally. |
| 3. PostgreSQL and Doctrine | Complete | Doctrine ORM and versioned migrations persist worlds, colonies, resources, and buildings with database-enforced bounds. |
| 4. Seeds and initial world | Complete | Deterministic scenario seeding is implemented. The original eight-building seed is historical; Phase 20 now creates new Peaceful Start worlds without buildings. |
| 5. Core simulation rules | Complete | Pure integer-based rules resolve building recipes, power, life-support, canteen food, shortages, overflow, and morale. |
| 6. Simulation engine | Complete | Resolve a validated turn atomically, persist events and snapshots, and expose one-shot Console execution. |
| 7. Redis | Out of scope | PostgreSQL covers durable state, idempotency, event history, and read projections for this MVP. |
| 8. REST observation API | Complete | Expose PostgreSQL-backed world and colony state, events, and snapshots with bounded pagination. |
| 9. Game commands | Complete | Authenticated, versioned, idempotent turn commands control building priority and enablement, and construct buildings using metals. |
| 10. MCP foundation | Complete | Official PHP SDK and Symfony Bundle expose a tested Streamable HTTP endpoint. |
| 11. MCP observation tools | Complete | Bounded state, inventory, building, event, history, and deterministic forecast tools. |
| 12. MCP action tools | Complete | Bearer-protected, versioned, idempotent turn actions work through MCP. |
| 13. MCP resources and prompts | Complete | Publish the implemented rulebook, colony status template, and five reusable role prompts. |
| 14. Scenarios and console | Complete | Seed five isolated scenarios, replay fixed plans idempotently, evaluate forecasts, and show persisted mission status. |
| 15. n8n | External integration | n8n is managed separately; the sample observer remains available, but Colony Zero no longer runs or stores n8n. |
| 16. CI and hardening | Complete | PHPStan, PSR-12 style checks, Composer audit, Symfony and Compose lint, and PostgreSQL-backed GitHub Actions are configured. |
| 17. Documentation and demonstration | Complete | Reproducible setup, API/MCP instructions, diagrams, adaptive crisis demonstration, and final end-to-end verification. |
| 18. Building maintenance | Complete | Deterministic wear and resource-costed repairs persist through turns and are available to REST, MCP, and Console clients. |
| 19. Individual colonist records | Complete | Persist and expose each colonist's profile, backstory, profession, health, and psychological condition. |
| 20. Planetbase building catalogue | Complete | The original catalogue was implemented; later revisions leave 26 active structures. Resource costs, shared REST/MCP construction, and deterministic solar output are implemented. Trade is excluded. |
| 21. Survival and campaign outcomes | Complete | Individual survival, profession staffing, canteen access, health/morale services, daily spoilage, persisted deaths, defeat, Starport victory, and terminal-world rejection are implemented. Disabled or unusable buildings do not reserve colonists. |
| 22. Weather, hazards, and alerts | Complete | Deterministic storms and hazards, exterior work restrictions, lightning and meteorite protection, persisted events, and live read-only storm status are implemented. Telescope forecasting is removed. |
| 23. Operator campaign controls | Complete | The command center displays victory and defeat and can start a fresh isolated campaign through a separate operator-authenticated REST endpoint. |
| 24. Agent action audit log | Complete | Registered MCP tool calls persist sanitized arguments, a readable intent, completion status, and result/error description; the Command Center exposes them separately from simulation events. |

## n8n agent workflow export — 2026-12-13

- Added the supplied inactive `Space colony.json` AI-agent workflow export at the repository root, alongside the existing read-only observer example.
- Documented import, MCP endpoint and credential setup, the per-invocation single-turn contract, and the separate scheduled loop in the README, MCP guide, and development guide.
- Verification: the copied JSON parsed successfully and its SHA-256 matched the supplied export; `git diff --check` passed.
- Flow review notes: the system prompt does not mention the new-mission rule that no building can be used until at least one structure has been constructed. The outer 60-second loop can run up to 52 iterations, and its loop condition only checks the run index; consider adding stop conditions for terminal state, blocked/rejected turns, and desired run length. The AI Agent's internal iteration limit is 20, which could also be reduced to limit extra tool calls while retaining the one-advance rule. No workflow logic was changed.

## Retire semiconductors — 2026-12-13

- Removed semiconductors from the active resource enum, factory production, starting stocks, storage capacity, tests, and game rules. The Factory now produces spare parts only.
- Added a forward migration to delete stored stock and related simulation events, remove the resource from saved snapshots and idempotent turn results, strip it from saved mission recipe settings, and tighten resource constraints. Historical migrations remain unchanged so existing migration checksums stay valid.
- Verification: `git diff --check` and `php -l` passed for all changed PHP files. `docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction` applied the migration to the local `colony_zero` database. A post-migration query returned zero semiconductor stocks, events, snapshot entries, saved turn-result entries, and saved recipe outputs; the live colony status response also omitted the resource and showed the Factory outputting spare parts only. Automated tests were not run.

## Health-based production efficiency — 2026-12-13

- Kept the existing minimum health threshold of 40. For eligible staffed work, each worker's resource production contribution is health / 100; recipe inputs scale proportionally and round up, while operating energy demand and service effects are unchanged.
- Health productivity combines with building condition using integer arithmetic. Renewable power generation and buildings without staffing requirements are not affected.
- Psychological condition remains an eligibility threshold at 30; it does not currently scale productivity continuously.
- Oxygen is critical: if end-of-turn production and stocks cannot cover total colonist oxygen demand, all colonists die that turn. A store reaching zero after fully serving demand is safe until the following turn.
- Verification: after CI exposed stale expectations in health production, storage capacity, generated scenario names, zero-condition repairs, and meteorite destruction, the test fixtures and assertions were updated to match current game rules. Applied pending migrations to the isolated test database with `docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction --env=test`. `docker compose exec -T php vendor/bin/phpunit` passed (132 tests, 1,093 assertions); `docker compose exec -T php composer analyse` and `docker compose exec -T php composer style:check` passed after the critical oxygen rule was added.

## Phase 24 — Agent action audit log — 2026-12-12

- Status: complete.
- Added PostgreSQL-backed records for all seven registered MCP tools. Each call is logged before execution and then marked successful or failed; interrupted calls remain visibly started. Logs include read-only observations, forecasts, successful and rejected turn actions, and unscoped world/colony listing calls.
- Credential-like argument keys are recursively removed, authorization headers are never stored, and MCP session identifiers are represented only by a short prefix of a SHA-256 hash.
- Added `GET /api/v1/worlds/{worldKey}/colonies/{colonyKey}/agent-actions` with bounded `limit` and exclusive `before_id` pagination. The selected colony view also includes unscoped setup calls. Simulation events remain in their own endpoint and dashboard tab.
- Added an Agent Actions dashboard tab with human-readable intent and result, tool name, status, timestamp, details, and older-page loading.
- Successful turn-call entries explicitly say the colony advanced one tick and show the resulting tick number. The Resources view plots saved resource quantities by tick and highlights the newest segment; it uses the latest 25 snapshots.
- Scope limitation: MCP protocol discovery, prompt/resource reads, unknown tool names, and requests rejected by MCP schema validation before a tool method runs are not recorded. The audit log covers registered MCP tool invocations.
- `docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction --env=test`: passed; migration `Version20261212211500` applied to the test database.
- `docker compose exec -T php php bin/phpunit tests/Controller/McpApiTest.php`: passed; 1 test, 105 assertions, covering MCP tool audit records, one-tick result text, and paginated REST response.
- `docker compose exec -T php php bin/phpunit tests/Controller/ColonyApiTest.php tests/Integration/AdvanceTurnTest.php`: passed; 37 tests, 341 assertions. REST snapshots and end-of-turn snapshot persistence used by the chart were verified.
- `docker compose exec -T php php bin/console doctrine:schema:validate --env=test`: passed; mappings and test database schema are in sync.
- `docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction`: passed; the additive audit-table migration was applied to the running local Colony Zero database without changing existing game records.
- `docker compose exec -T nginx sh -ec 'wget -qO- http://127.0.0.1/api/v1/worlds/peaceful-start/colonies/outpost-7/agent-actions'`: passed; the live REST endpoint returned an empty paginated response because no MCP calls had been made after enabling the audit log.
- The default database `doctrine:schema:validate` reports an existing schema mismatch. `doctrine:schema:update --dump-sql` attributes it to the separate `n8n` schema and proposes dropping its objects; those SQL statements were inspected but not applied. The isolated test database schema validates cleanly.
- `docker compose exec -T php composer analyse`: passed after the one-tick result update; PHPStan reported no errors.
- `docker compose exec -T php composer style:check`: passed after the one-tick result update; no files required formatting.
- `npm run build --prefix frontend`: passed; Vite built the dashboard, tick trend chart, and image assets.
- `git diff --check`: passed.
- Next: continue with the earliest incomplete roadmap phase; no later game mechanics were added in this phase.

## Survival staffing correction — 2026-12-12

- A live tick-5 snapshot showed food consumption of zero despite an allocation of 120 food points. The disabled `water-extractor-beta` still consumed a Worker during staffing allocation, leaving the powered Canteen unstaffed. The server correctly recorded no food consumption because an unstaffed Canteen cannot serve food.
- Disabled and zero-condition buildings now receive no colonist assignments and do not block workers from staffed, operating buildings. Inactive structures remain in simulation output so their disabled/power status remains observable.
- The live colony is at tick 6 and currently records food consumption of 120 per tick. The historical tick-5 snapshot remains unchanged; game history is not rewritten.
- `docker compose exec -T php php bin/phpunit tests/Simulation/DeterministicTurnSimulatorTest.php`: passed after the fix; 26 tests, 118 assertions, including a regression for a disabled extractor ahead of an enabled Canteen.
- `docker compose exec -T php php bin/phpunit --testsuite Unit`: passed; 28 tests, 152 assertions.
- `docker compose exec -T php php bin/phpunit tests/Controller/ColonyApiTest.php tests/Integration/AdvanceTurnTest.php`: passed; 37 tests, 341 assertions.
- `docker compose exec -T php composer analyse`: passed; no errors.
- `docker compose exec -T php composer style:check`: passed; 0 of 132 files need fixing.
- `git diff --check`: passed.

## Retired production branch — 2026-12-12

- Removed the unsupported combat and autonomous-machine resource stocks, factory output, construction module, and specialist job from active game rules, simulation recipes, staffing, MCP schemas, scenario data, and the command-center building catalogue.
- The active Planetbase catalogue now has 26 structures. Mines require Workers, and the Factory produces spare parts.
- Added a forward migration that deletes the two unused inventory stocks and any retired facility records, remaps affected specialists to Engineers, updates matching seeded profiles, and tightens PostgreSQL checks. The migration is intentionally irreversible because removed balances and building records cannot be reconstructed.
- Applied the migration to both the isolated test database and local development database. Before the local migration, the removed stocks contained 0 units and no affected building records existed; two specialists were remapped. Afterward, queries confirmed zero removed stocks, zero removed building records, and zero obsolete professions.
- `docker compose exec -T php php -l migrations/Version20261212221300.php`: passed; no syntax errors.
- `docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction --env=test`: passed; one migration applied.
- `docker compose exec -T php php bin/phpunit`: passed; 108 tests, 981 assertions.
- `docker compose exec -T php php bin/console doctrine:schema:validate --env=test`: passed; mappings and schema are in sync.
- `docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction`: passed; one migration applied to the local database.
- `npm run build --prefix frontend`: passed; Vite built the command center assets.
- `docker compose exec -T php composer analyse`: passed; no errors.
- `docker compose exec -T php composer style:check`: passed; 0 of 133 files needed fixing.
- `docker compose exec -T php php -l migrations/Version20261212221300.php`: passed; no syntax errors.
- Retired-identifier scan across `src`, `tests`, `frontend/src`, and `docs/game-design.md`: no matches.
- `git diff --check`: passed.
- Next: define the next campaign scope after Phase 24.

## Read-only Command Center — 2026-12-11

- Status: implemented as an operator-facing extension; the simulation phases remain unchanged.
- Added the React dashboard from the supplied design and connected its world, colony, state, event, and snapshot views to the existing read-only `/api/v1` endpoints. The browser sends no turn commands and needs no command token.
- Nginx serves the built page at `/command-center/`; Vite uses a same-origin `/api` proxy for local development. The existing JSON root and health routes are preserved.
- `docker compose config --quiet` and `docker compose --env-file .env.example --profile n8n config --quiet`: passed.
- `docker compose build nginx`: passed; the pinned Node and Nginx stages installed the lockfile dependencies, built the bundle, and copied it into the serving image.
- `npm ci --prefix frontend`: passed; locked frontend dependencies installed. npm reported that the optional `fsevents` install script was not approved; it is not needed on this platform.
- `npm run build --prefix frontend`: passed with Vite 8.4.2; 15 modules transformed and the production bundle generated.
- An isolated Nginx probe first returned `403` because the dashboard location inherited `index.php`; adding `index.html` to that location fixed it. `nginx -t`, the dashboard HTML request, and the built JavaScript request then passed inside the image.
- Updated only the running Nginx service. Its Compose health check passed, and `docker compose exec -T nginx sh -ec 'wget -qO- http://127.0.0.1/command-center/ | grep -q "Colony Zero Command Center" && wget -qO /dev/null http://127.0.0.1/command-center/assets/index-Dllf4UpD.js && wget -qO- http://127.0.0.1/api/v1/worlds'`: passed; the page, bundle, and worlds endpoint were reachable.
- `docker compose exec -T nginx sh -ec 'wget -qO- http://127.0.0.1/api/v1/worlds/peaceful-start/colonies; wget -qO- http://127.0.0.1/api/v1/worlds/peaceful-start/colonies/outpost-7; wget -qO- http://127.0.0.1/api/v1/worlds/peaceful-start/colonies/outpost-7/events; wget -qO- http://127.0.0.1/api/v1/worlds/peaceful-start/colonies/outpost-7/snapshots'`: passed; all four read-only endpoints returned JSON for the seeded colony. No turn command was sent.
- `docker compose ps`: Nginx, PHP, and PostgreSQL were healthy; optional n8n remained running.
- Direct host `curl` to port 8080 was blocked by the command sandbox; the same page and API requests succeeded from the Nginx container. No browser screenshot was taken.
- The existing local `peaceful-start` database row still contains eight prototype buildings and legacy placeholder colonist profiles. Its state was preserved; the dashboard displays the current persisted response. A new empty-start seed is separate game-data work.
- Known limitation: the React page was built and served, and its API routes were queried, but its rendered appearance was not reviewed in a browser.
- Next: resume Phase 20 by implementing construction costs and operational recipes for the Planetbase-inspired catalogue.

## Command Center readability and n8n coexistence — 2026-12-11

- Raised dashboard body text to 18px and increased the smaller labels and controls to at least 15px; responsive overrides now stay at least 14px.
- Removed `--remove-orphans` from the standard Compose startup so starting the core services cannot delete containers in optional profiles. `make n8n-up` now enables the n8n profile in the same build-and-start command.
- `npm run build --prefix frontend`: passed; Vite produced the updated bundle.
- `docker compose config --quiet` and `docker compose --env-file .env.example --profile n8n config --quiet`: passed.
- `make n8n-up`: passed; the n8n profile started with the application and uses the configured `n8n_data` volume.
- `make up`: passed while n8n was running; the n8n container remained running.
- `make smoke`: passed; PostgreSQL, PHP-FPM, Nginx, the JSON health routes, and the dashboard route passed.
- `docker compose --profile n8n exec -T n8n sh -ec 'wget -S -qO- http://127.0.0.1:5678/healthz >/dev/null'`: passed with HTTP 200.
- n8n logs contain repeated `OAuth token request failed` messages, but the container starts and its health endpoint returns HTTP 200. This change addresses Compose profile removal; those OAuth log entries are a separate credential or external integration issue if a specific workflow is failing.
- Existing `config/reference.php` and `.idea/` user changes remain untouched.

## External n8n correction — 2026-12-12

- The owner clarified that n8n is a separate, already-managed service and must not be started as part of the Colony Zero Compose project.
- Removed the in-project n8n service, volume declaration, port setting, `make n8n-up` and `make n8n-import` targets, and profile-specific CI validation. Updated documentation to describe the sample as an external integration.
- Stopped and removed only the project-managed `colony-zero-n8n-1` container created in this project; its named `n8n_data` volume was not removed. The separately managed n8n instance was not touched.
- The observer workflow still requires its HTTP Request node URL to be changed from the old internal `http://nginx` address to a REST URL reachable from the external n8n instance.

## Command Center colony art — 2026-12-12

- Added a 4×4 building illustration atlas and a separate 4×4 colonist portrait atlas. Building cards use their building type to select an illustration; colonist rows show varied portraits.
- Converted the generated atlases to WebP and use those optimized assets in the frontend.
- `npm run build --prefix frontend`: passed; Vite emitted both WebP atlases and the dashboard bundle.
- `docker compose --env-file .env.example config --quiet`: passed.
- `git diff --check`: passed.
- `docker compose build nginx`: passed; the pinned multi-stage image built the dashboard and both WebP files.
- Nginx runtime verification passed; see the Building atlas cleanup entry below for the exact check against the final asset filenames.
- `make smoke`: passed; PostgreSQL, PHP, Nginx, mission control, Command Center, and health routes passed. The active Colony Zero Compose services are Nginx, PHP, and PostgreSQL only.

## Building atlas cleanup — 2026-12-12

- Visual inspection found colored cutout-edge artifacts in the initial transparent building atlas. Replaced it with a clean, opaque 4×4 atlas on the dashboard's dark background and retained the same sprite mapping.
- `npm run build --prefix frontend`: passed; Vite emitted the corrected building atlas, colonist portraits, and dashboard bundle.
- `git diff --check`: passed.
- `docker compose build nginx`: passed.
- `docker compose exec -T nginx sh -ec 'nginx -t && wget -qO- http://127.0.0.1/command-center/ | grep -q "Colony Zero Command Center" && for asset in /usr/share/nginx/html/command-center/assets/*.webp; do test -s "$asset"; wget -qO /dev/null "http://127.0.0.1/command-center/assets/${asset##*/}"; done'`: passed; Nginx served the dashboard and both image assets.

## Colony portrait style — 2026-12-12

- Replaced the crew portraits with a 4×4 atlas of distinct anime-style characters, using the owner's reference for clean linework and cel shading. The dark background matches the avatar cards.
- Converted the atlas to WebP; the file is 257 KB.
- `npm run build --prefix frontend`: passed; Vite emitted the new portrait atlas and dashboard bundle.
- `docker compose build nginx && docker compose up -d --no-deps nginx`: passed; only Colony Zero's Nginx image was rebuilt and refreshed.
- `docker compose exec -T nginx sh -ec 'nginx -t && wget -qO- http://127.0.0.1/command-center/ | grep -q "Colony Zero Command Center" && for asset in /usr/share/nginx/html/command-center/assets/*.webp; do test -s "$asset"; wget -qO /dev/null "http://127.0.0.1/command-center/assets/${asset##*/}"; done'`: passed; Nginx served the dashboard and both atlases.
- `git diff --check`: passed.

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

Implemented in small changes: pinned PHP 8.4-FPM image, Nginx smoke route, Compose with PostgreSQL, health checks, local environment template, Make targets, and smoke checks.

### Acceptance criteria

- `docker compose config --quiet` succeeds.
- PHP image builds with the required extensions and Composer.
- PostgreSQL starts and passes readiness checks.
- Nginx serves the smoke response through PHP-FPM.
- Published ports are bound to loopback and development secrets are not committed.
- Actual verification results and any environmental blocker are recorded.

### Progress and evidence

- Status: complete.
- PHP image: `php:8.4.28-fpm-alpine3.25`, Composer `2.11.3`; extensions `intl`, `opcache`, `pcntl`, `pdo_pgsql`, and `zip` built successfully.
- Services: Nginx `1.30.9-alpine3.24` and PostgreSQL `17.12-alpine3.25`; published ports are bound to loopback, and PostgreSQL uses a named volume.
- `docker compose config --quiet`: passed.
- `docker compose --env-file .env.example config --quiet`: passed.
- `docker compose build`: passed; PHP runtime image built.
- `make help` and `make -n smoke`: passed.
- `make smoke`: passed with PostgreSQL accepting connections, PHP 8.4.28 and Composer 2.11.3 available, and PHP-FPM/Nginx health checks passing.
- `docker compose ps`: the three current services (Nginx, PHP-FPM, PostgreSQL) reported healthy.
- `curl --fail --silent --show-error http://127.0.0.1:8080/healthz` and `/`: passed; returned `ok` and the JSON infrastructure response.
- PDO connection from PHP to PostgreSQL: passed; query returned `colony_zero connected`.
- `git check-ignore -v .env`: confirmed the generated local environment file is ignored.
- The first smoke attempt exposed an incorrect OPcache predicate (`extension_loaded("opcache")`); it was corrected to check `opcache_get_status`, and the complete smoke run passed.
- Infrastructure commits: `4c4d4e7` `build: add pinned PHP 8.4 runtime image`; `2794962` `build: configure nginx and PHP smoke endpoint`; `f69b51a` `build: add local Docker Compose services`; `55fa88c` `build: add local environment and smoke targets`; `1b633a3` `fix: detect OPcache in PHP health checks`.
- Limitations: no Symfony kernel, REST application, or simulation code existed at this phase; local defaults are development-only.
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
- `make smoke`: passed with PHP 8.4.28, Composer 2.11.3, PostgreSQL ready, and Nginx health checks passing.
- Host `curl` requests to `/`, `/health/live`, and `/health/ready`: all returned the expected JSON through Nginx.
- `docker compose ps`: Nginx, PHP-FPM, and PostgreSQL all reported healthy.
- Commit: `b85ecaa` `feat: bootstrap Symfony health endpoints`.
- Limitations: readiness checks only the Symfony application; database dependency checks are deferred until they are integrated. No colony data or gameplay is implemented yet.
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
- The new migration was applied to both development and isolated test databases. All services were healthy during verification; the current PostgreSQL-only stack has three containers.
- Limitations at the end of this phase: turns could be advanced only through Console; REST observation routes were added in Phase 8, while MCP tools remain future work.
- Blockers: none for Phase 6.
- Next: Phase 8, expose PostgreSQL-backed colony observations through REST.

## Phase 7 — Redis (out of scope)

PostgreSQL already provides durable state, row locking, version checks, idempotency results, event history, and snapshots for the current MVP. The user chose to keep the service stack PostgreSQL-only, so Redis, cache invalidation, and Redis coordination are not planned unless a measured need appears.

## Phase 8 — REST observation API

### Work

- Expose pageable world and colony lists, current state, events, and snapshots under `/api/v1`.
- Keep observations read-only, bound result sizes, and return consistent JSON errors.
- Document the request and pagination contract for agent clients.

### Acceptance criteria

- Responses contain persisted simulated state, validate input, bound results, and use consistent errors and API documentation.

### Progress and evidence

- Status: complete.
- Added `GET /api/v1/worlds`, `GET /api/v1/worlds/{worldKey}/colonies`, and `GET /api/v1/worlds/{worldKey}/colonies/{colonyKey}` for versioned state, all five resource stocks and flows, and stable building details.
- Added bounded event and snapshot history routes. Pages default to 25 items, cap at 100, and use exclusive key, event ID, or tick cursors.
- State is returned by one PostgreSQL statement so tick/version, colony values, stocks, and buildings come from one database snapshot. Read requests never advance time.
- Unknown world/colony and invalid query parameters return structured JSON errors with `404` or `400` status codes.
- Added `docs/api.md` with endpoints, sample requests, pagination, and error shapes.
- `php bin/phpunit --testsuite Functional`: passed; 8 tests and 55 assertions, including stable pagination, state contents, history pages, and error responses.
- `php bin/phpunit`: passed; 29 tests and 167 assertions. PHP syntax checks, schema validation in `dev` and `test`, container/YAML lint, and Compose validation also passed.
- `docker compose ps`: the PostgreSQL-only stack has three healthy services (PHP-FPM, Nginx, and PostgreSQL).
- `curl --fail --silent --show-error http://127.0.0.1:8080/api/v1/worlds` and the seeded colony state route: passed through Nginx; returned `peaceful-start`, tick/version 0, 12 colonists, and all five initial stocks.
- Limitations: alerts, energy analytics, and forecasts are not exposed; current reads cover persisted game state and history.
- Blockers: none for Phase 8.
- Next: Phase 9, add validated building and construction management commands.

## Phase 9 — Game commands

### Work

- Add authenticated, versioned turn commands for building priority and enablement, plus simplified construction.
- Persist resulting building configuration in turn snapshots.
- Defer repairs until the simulation has an implemented wear mechanic and defined costs.

### Acceptance criteria

- Valid actions change state, invalid or unauthorized actions are rejected, and all invariants remain true.

### Progress and evidence

- Status: complete.
- Added `POST /api/v1/worlds/{worldKey}/colonies/{colonyKey}/turns` with bearer-token authorization from `COLONY_COMMAND_TOKEN`, strict JSON validation, expected-version checks, and safe idempotency keys. It calls the existing transaction-backed `AdvanceTurn` service.
- Agents may enable/disable a building and set priority from 1–100. Each plan accepts at most 16 unique building commands, one new building per turn, and 32 buildings per colony. Construction costs 100 kg of metals per level and participates in the same turn's simulation.
- Snapshots now persist resulting building configuration. Added a backward-compatible migration that gives existing snapshots an empty building list.
- `make test-integration`: passed; 10 tests and 74 assertions, including application of the new migration.
- `make test-functional`: passed; 15 tests and 94 assertions, covering authorization, malformed requests, building changes, construction cost, snapshot history, retry behavior, stale versions, and rollback when construction metals are insufficient.
- `docker compose exec -T php php bin/phpunit`: passed; 36 tests and 206 assertions.
- `make migrate`: applied `Version20261210183000` to the development database. `doctrine:schema:validate` passed in both `dev` and `test`.
- `lint:container`, `lint:yaml config` (8 files), PHP syntax checks for `src`, `tests`, and `migrations`, `docker compose config --quiet`, and `git diff --check`: passed.
- `docker compose ps`: Nginx, PHP-FPM, and PostgreSQL all reported healthy; no Redis service is configured.
- Commit: `07f6d20` `feat: add authenticated building turn commands`.
- Repairs remain deferred because building wear is not yet implemented.
- Blockers: none for Phase 9.
- Next: Phase 13, add MCP rulebook resources and reusable agent prompts.

## Phase 10 — MCP foundation

### Work

- Verify official PHP SDK and Symfony MCP Bundle versions, compatibility, transport requirements, and supported protocol revision.
- Add the official integration and a real initialization/discovery smoke check.

### Acceptance criteria

- A compatible client initializes and discovers capabilities through the configured endpoint.

### Progress and evidence

- Status: complete.
- Added the official `mcp/sdk` directly and the official Symfony MCP Bundle. Composer resolved `mcp/sdk` 0.9.0, `symfony/mcp-bundle` 0.15.0, and `nyholm/psr7` 1.8.3 for PHP 8.4 and Symfony 7.4.
- The bundle's `composer.json` requires `mcp/sdk:^0.9`; SDK 0.10 is outside that range. Both SDK and Bundle are experimental before 1.0, documented in `docs/mcp.md`.
- Configured Streamable HTTP at `/mcp`, localhost host validation, the bundle's file-backed protocol session store, and disabled STDIO. MCP session state is protocol-only; PostgreSQL remains the sole game-state store.
- `make test-mcp`: passed the real bundle route's protocol initialization, negotiated session, capability discovery, and tool invocation against the isolated PostgreSQL test database.
- `php bin/console debug:mcp`: listed all seven registered tools.
- Host `curl` requests through Nginx returned HTTP 200 for `initialize` and `tools/list` on protocol `2025-11-25`, and for `server/discover`, `tools/list`, and `forecast_colony_turn` on stateless protocol `2026-07-28`.
- `composer require mcp/sdk:^0.9 --no-interaction`: passed; Composer reported no security advisories.
- Blockers: none for Phase 10.
- Follow-on phases 11 and 12 are complete below.

## Phase 11 — MCP observation tools

### Work

- Expose bounded world and colony discovery, current status, events, snapshots, and a deterministic next-turn forecast.
- Include inventory, energy, buildings, and event severity in observations; validate MCP inputs at the protocol boundary.

### Acceptance criteria

- Tools are discoverable, invoke shared query/simulation services, return persisted or calculated game state, and reject invalid inputs.
- Forecasts do not persist changes or advance the world tick.

### Progress and evidence

- Status: complete.
- Added `list_worlds`, `list_colonies`, `get_colony_status`, `get_colony_events`, `get_colony_history`, and `forecast_colony_turn`. Status includes all resource stocks and flows, including energy, plus building configuration. Event severity exposes current warning and critical events.
- Forecasts run the same deterministic simulator against the current stocks and building settings. They report one proposed canteen allocation, stock flows, morale, power assignments, and events without changing persisted state. Scheduled future events are not implemented.
- MCP JSON schemas bound page sizes, cursors, keys, and food allocations. Invalid page limits are rejected by the SDK before calling application services.
- `make test-mcp`: passed; 1 test and 46 assertions, including each observation, the forecast's unchanged tick, and invalid schema rejection.
- Blockers: none for Phase 11.
- Follow-on phase 12 is complete below.

## Phase 12 — MCP action tools

### Work

- Expose one-turn advancement and validated building settings/construction through the shared application command service.
- Require a bearer token, expected version, and idempotency key.

### Acceptance criteria

- Authorized actions persist exactly once; unauthorized actions fail; game rules cannot be bypassed.

### Progress and evidence

- Status: complete.
- Added `advance_colony_turn` with a strict schema for non-negative food allocation and up to 16 building commands, including priority, enablement, supported type, and construction level.
- REST and MCP share `CommandTokenVerifier`, `TurnPlanFactory`, and the transactional `AdvanceTurn` service. The MCP tool reads the bearer header from the active HTTP request; the token is not exposed as a model-supplied tool argument.
- The turn still checks expected world version and world-scoped idempotency in PostgreSQL. Repeating the same request returns the stored result without advancing a second time.
- `make test-mcp`: passed; verifies no-token rejection without state change, authorized turn advancement, and identical-key replay.
- `docker compose exec -T php php bin/phpunit`: passed; 37 tests and 252 assertions.
- `php bin/console lint:container`, `php bin/console lint:yaml config`, and `doctrine:schema:validate` in both `dev` and `test`: passed. `docker compose config --quiet` passed; Nginx, PHP-FPM, and PostgreSQL were healthy.
- `composer validate --no-check-publish`: valid with the existing warning that no project license is selected. `composer audit`: no security advisories found.
- Blockers: none for Phase 12.
- Next: Phase 13, add MCP rulebook resources and reusable commander prompts.

## Phase 13 — MCP resources and prompts

### Work

- Add rulebook resources, supported resource templates, and reusable commander, engineer, resource-manager, crisis-manager, and evaluator prompts.

### Acceptance criteria

- Resources and prompts are discoverable and reflect implemented mechanics.

### Progress and evidence

- Status: complete.
- Added the read-only `colony://rulebook` resource, served from `docs/game-design.md` so MCP clients receive the same units, turn order, buildings, and current feature limits documented for developers.
- Added the `colony_status` resource template for reading live persisted state by world and colony key as JSON.
- Added `colony_commander`, `colony_engineer`, `colony_resource_manager`, `colony_crisis_manager`, and `colony_evaluator` prompts. Each accepts a world and colony key and explains a role-specific, evidence-based workflow using the registered MCP tools.
- `make test-mcp`: passed; 1 protocol test and 71 assertions, including resource/template discovery and reads, all five prompt invocations, and read-only behavior.
- `docker compose exec -T php php bin/phpunit`: passed; 37 tests and 277 assertions.
- Implementation commit: `4d65633 feat: add MCP rulebook and role prompts`.
- Blockers: none for Phase 13.
- Next: Phase 14, details follow.

## Phase 14 — Scenarios and console

### Work

- Add peaceful-start, energy-crisis, oxygen-shortage, solar-storm, and infrastructure-breakdown scenarios with deterministic replay commands.

### Acceptance criteria

- Scenarios are isolated, reproducible, and evaluated against documented objectives; console output reflects persisted state.

### Progress and evidence

- Status: complete.
- Added the `peaceful-start`, `energy-crisis`, `oxygen-shortage`, `solar-storm`, and `infrastructure-breakdown` scenario definitions. Each starts in a separate PostgreSQL world; optional run keys create additional independent worlds. Seeding is idempotent and never overwrites existing state.
- Added `app:scenario:list`, `app:scenario:seed`, and `app:scenario:replay`. Replay uses a fixed food-allocation plan, stable per-turn idempotency keys, and a bounded total of 1–24 turns.
- Added read-only `app:scenario:evaluate` for next-turn oxygen, water, food, power, and morale objectives, and `app:mission:status` for persisted world, colony, stock, and building data.
- The solar-storm fixture starts with a damaged solar array. Scheduled weather effects and repair actions are not implemented; this limitation is documented in `docs/game-design.md`.
- `make test-integration`: passed; 16 tests and 158 assertions, including scenario isolation, state preservation, deterministic replays, command behavior, and read-only evaluation.
- `docker compose exec -T php php bin/phpunit`: passed; 43 tests and 361 assertions.
- `docker compose exec -T php php bin/console list --raw | rg '^(app:scenario|app:mission):'`: listed all five new commands.
- `docker compose exec -T php php bin/console app:scenario:list`: printed all five scenario definitions.
- Commits: `6f6c55f feat: add deterministic colony crisis scenarios`; `17d3d6b feat: add deterministic scenario replay and evaluation`.
- Blockers: none for Phase 14.
- Next: Phase 15, add an optional n8n workflow export and verify it without embedding credentials.

## Phase 15 — n8n

### Work

- Added the pinned `n8nio/n8n:3.5.6` service behind the optional `n8n` profile. It uses PostgreSQL schema `n8n`, a persistent `n8n_data` volume, and a loopback-only host port.
- Added a credential-free webhook-to-REST observer workflow and `make n8n-up` / `make n8n-import` commands. The workflow does not call a model or mutate colony state.
- Documented local import, publishing, invocation, and shutdown in the development guide.

### Acceptance criteria

- n8n is optional; committed workflow JSON contains no secrets; import and actual execution results are recorded separately.
- `make config`: passed after the optional profile was added.
- `make n8n-up`: started `n8nio/n8n:3.5.6`; application, PostgreSQL, and Nginx dependencies were healthy.
- `make n8n-import`: imported one workflow successfully.
- `docker compose --profile n8n exec -T -u node n8n n8n publish:workflow --id=kdb3KU5w2FAHWTYl`: published the imported workflow.
- `curl -fsS -i -X POST http://127.0.0.1:5678/webhook/colony-zero-status -H 'Content-Type: application/json' --data '{"world_key":"peaceful-start","colony_key":"outpost-7"}'`: returned HTTP 200 with the persisted `peaceful-start` / `outpost-7` observation.
- The example has no credentials; the n8n port binds to `127.0.0.1`. The workflow is read-only and requires manual publication after import.
- Commit: `090acdc feat: add optional n8n status workflow`.
- Next: Phase 16, add CI and review hardening.

## Phase 16 — CI and hardening

### Work

- Added Composer-managed PHPStan and PHP CS Fixer checks with project configuration and scripts.
- Added a push and pull-request GitHub Actions workflow with `contents: read`, PHP 8.4, an ephemeral PostgreSQL 17 service, migrations, PHPUnit, static analysis, style, Symfony linting, Compose profile validation, and Composer audit. It requires no production credentials or Redis.
- Reviewed authentication, request validation, body size, pagination, Host restrictions, and loopback-only ports. Added coverage for oversized turn requests.

### Acceptance criteria

- `docker compose exec -T php composer install --no-interaction --prefer-dist --no-progress`: completed from the lock file with no package changes.
- `composer validate`: Composer configuration is valid; it warns that the project has not declared a license.
- `composer audit --locked`: no security advisories found.
- `docker compose exec -T php php bin/console lint:yaml config`: all 11 YAML files passed.
- `docker compose exec -T php php bin/console lint:container --env=test`: passed.
- `docker compose --env-file .env.example config --quiet` and `docker compose --env-file .env.example --profile n8n config --quiet`: both passed.
- `docker compose exec -T php php bin/console doctrine:database:create --if-not-exists --env=test`: the isolated test database already existed.
- `docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction --env=test`: test database was already at the latest migration.
- `docker compose exec -T php php bin/phpunit`: passed; 44 tests and 364 assertions.
- `docker compose exec -T php composer analyse`: PHPStan level 6 passed with no errors.
- `docker compose exec -T php composer style:check`: passed; no files needed changes.
- `ruby -ryaml -e 'workflow = YAML.load_file(".github/workflows/ci.yml"); abort "workflow is not a mapping" unless workflow.is_a?(Hash); puts "workflow YAML parsed"'`: workflow YAML parsed.
- A user-provided GitHub Actions log first showed Composer's post-install `cache:clear` failing because the clean checkout had no `.env`; the workflow now copies `.env.example` to `.env` before installing dependencies. The next hosted run (run `48758701148`) exposed a second missing input: `config/packages/routing.yaml` requires `DEFAULT_URI`, but the example environment did not provide it. Added `DEFAULT_URI=http://localhost` to `.env.example` and the CI job environment. The earlier local smoke did not reproduce the hosted environment closely enough to catch this omission. Commit: `09c46a6` `fix: define default URL for CI`.
- Verification of the `DEFAULT_URI` correction: `ruby -ryaml -e 'workflow = YAML.load_file(".github/workflows/ci.yml"); abort "workflow is not a mapping" unless workflow.is_a?(Hash); puts "workflow YAML parsed"'` printed `workflow YAML parsed`; `git diff --check` passed. In an isolated temporary checkout with `.env` copied from the updated `.env.example`, a local copy of the locked `vendor` tree, and `DEFAULT_URI` explicitly removed from the process environment, `composer install --no-interaction --prefer-dist --no-progress` completed and both `cache:clear` and `assets:install` returned `[OK]`. Packagist DNS was unavailable in that run, so Composer reused the copied locked dependencies and a fresh dependency download was not verified. Hosted run [#5](https://github.com/skoshpaev/agent-mcp-game/actions/runs/48759767154) on commit `03d2150` then passed: the PHP 8.4 / PostgreSQL 17 job completed successfully in 46 seconds, and the workflow finished in 51 seconds.
- The REST and MCP mutation tools require a bearer token; the verifier uses `hash_equals`. REST actions reject bodies over 65,536 bytes and unknown fields. Reads are paginated to at most 100 records, MCP Host access is limited to localhost, and all local service ports bind to loopback.
- Limitations: mutations use one shared `COLONY_COMMAND_TOKEN`; there are no per-agent identities or rate limits. A public deployment needs a trusted access boundary. Composer validation also warns that no software license is declared; no legal choice was inferred.
- Remote CI exposed two clean-checkout environment gaps during Composer post-install. The `.env` and `DEFAULT_URI` failures, corrections, local verification evidence, and successful hosted rerun are recorded above.
- Commits: `3199866 build: add PHP static analysis and style checks`; `ea49520 test: reject oversized colony turn requests`; `ac5671b ci: configure PHP and PostgreSQL quality workflow`.
- Next: Phase 17, finish user-facing documentation and perform the final end-to-end verification.

## Phase 17 — Documentation and demonstration

### Work

- Added a clean-checkout dependency-install target and documented the setup, architecture and turn diagrams, REST and MCP interfaces, optional n8n workflow, security limits, and agent connection flow.
- Added an executable MCP crisis walkthrough: a client observes the colony, forecasts the next turn, sheds optional loads, builds generation capacity, and restores normal production.
- Confirmed the PHP MCP integration uses the official `mcp/sdk` through Symfony MCP Bundle; no custom MCP protocol implementation was introduced.

### Acceptance criteria

- `make install`: passed; Composer installed the locked dependencies in the application container without starting PostgreSQL.
- `HTTP_PORT=8181 POSTGRES_PORT=55433 make COMPOSE='docker compose -p colony-zero-final --env-file .env.example' smoke`: passed in a new, isolated Compose project with healthy Nginx, PHP-FPM, and PostgreSQL containers. Its database volume was separate from the existing development stack.
- The same isolated project ran `make seed`; the host requests to `/health/ready` and the seeded colony route returned `ready` and the expected tick-0 state with 12 colonists.
- A bearer-authorized REST turn returned tick/version 1. Repeating the exact payload with the same idempotency key returned the same tick/version 1 result.
- A real Streamable HTTP MCP session initialized at protocol version `2025-11-25`; `notifications/initialized` returned 202, and `tools/list`, `resources/list`, and `prompts/list` returned seven tools, the rulebook resource, and all five role prompts.
- The MCP agent completed the documented energy-crisis recovery in the isolated database. After the three-turn baseline forecast failed with 36 energy units unmet, the agent disabled optional loads and reprioritized generation, built a solar array, then restored greenhouse and mining production. At tick 6, all nine buildings were powered, morale was 61, food production was restored, and there were no shortage events. The next-turn forecast passed all five objectives with morale 62.
- `docker compose -p colony-zero-final --env-file .env.example exec -T php php bin/console doctrine:database:create --if-not-exists --env=test` and `doctrine:migrations:migrate --no-interaction --env=test`: created a fresh test database and applied all three migrations.
- `docker compose -p colony-zero-final --env-file .env.example exec -T php php bin/phpunit`: passed; 44 tests and 364 assertions.
- `composer analyse`: PHPStan level 6 passed with no errors. `composer style:check`: passed; 0 of 88 files needed changes.
- `composer audit --locked`: no security vulnerability advisories found. Symfony container lint passed.
- The n8n profile and workflow were exercised in Phase 15: the imported, manually published read-only workflow returned the persisted colony state over HTTP 200. Redis remains out of scope by the user's explicit choice; PostgreSQL is the sole database.
- Limitations: the example token is shared across agents; there are no per-agent identities or rate limits. The MCP host allowlist and local port bindings are for local use, not public exposure. Readiness checks application boot and does not probe PostgreSQL. No software license has been selected. Remote GitHub Actions CI has not run because no push or pull request was made.
- Commits: `f96d7d9 build: install locked PHP dependencies before startup`; `2e66500 docs: document MCP agent crisis recovery`. Both are local; no push was performed.
- Blockers: none for the documented local MVP.

## Phase 18 — Building maintenance

### Work

- Apply deterministic condition wear to powered buildings and persist it in the live state, turn result, and history.
- Add authorized repairs with bounded targets, fixed spare-parts costs, and transactional rollback on invalid or unaffordable actions.

### Acceptance criteria

- Each powered building loses one condition point after its operating turn; disabled and unpowered buildings do not wear.
- Repair actions restore condition using server-calculated integer spare-parts costs and cannot spend unavailable parts.
- REST, MCP, Console, snapshots, forecasts, and retries remain consistent with the shared simulation rules.

### Progress and evidence

- Status: complete.
- Implemented one-point wear after each powered turn. Updated condition is returned by the simulation, applied to persisted building state, included in the turn result, and saved in the historical snapshot.
- Added repairs through REST and MCP turn plans and the Console command. Repairs restore condition to 100 at `(100 - condition) × level` spare parts; the simulator validates construction metal and repair spare-parts requirements independently, skips wear for repaired buildings that turn, and rolls back unaffordable actions.
- Added resulting building condition to turn results and read-only forecasts, included repair state in new idempotency payloads while preserving the old serialization for existing non-repair requests, and persisted repair results in PostgreSQL and snapshots.
- No migration was needed because building condition and historical building snapshots already persist in PostgreSQL.
- `php bin/phpunit --testsuite Simulation`: passed; 12 tests and 51 assertions on host PHP 8.5.10.
- `docker compose exec -T php php bin/phpunit`: passed; 54 tests and 433 assertions on PHP 8.4.28, including REST, MCP, Console, persistence, idempotency, and rollback.
- `docker compose exec -T php composer analyse`: PHPStan level 6 passed with no errors.
- `docker compose exec -T php composer style:check`: passed; 0 of 88 files needed changes under PHP 8.4.28.
- `docker compose exec -T php php bin/console app:turn:advance --help`: listed the repeatable `--repair=REPAIR` option.
- `make -n tick WORLD=peaceful-start COLONY=outpost-7 VERSION=0 KEY=repair-check FOOD=120 REPAIRS="oxygen-generator-alpha water-extractor-alpha"`: passed; emitted two bounded `--repair` options.
- `git diff --check`: passed.
- Commits: `cdf23dc` `feat: apply building wear each turn`; `d1c8f20` `feat: add resource-costed building repairs`. Both are local; no push was performed.
- Updated the MCP demonstration to rely on live forecasts because wear changes crisis outcomes turn by turn; its previous numeric values remain historical Phase 17 evidence.
- Limitation: the maintenance workshop does not reduce wear or repair costs. Scheduled events and threshold-based alerts remain unimplemented.
- Follow-up (2026-12-13): repairs now consume `(100 - condition) × level` spare parts before production; construction continues to consume refined metals. The simulator checks each resource pool independently and rolls back a turn if either is insufficient.
- `docker compose exec -T php php bin/phpunit`: passed; 125 tests and 1,079 assertions on PHP 8.4.28, including simulator, REST, MCP, Console, persistence, idempotency, and rollback coverage.
- `docker compose exec -T php composer analyse`: PHPStan passed with no errors.
- `docker compose exec -T php composer style:check`: passed; 0 of 137 files needed changes.
- `git diff --check`: passed.
- Blockers: none.
- Next at the time: prototype Phase 19, deterministic scheduled effects and transition-based alerts. After the ruleset pivot, the active Phase 19 is individual colonist records below.

## Phase 19 — Individual colonist records

### Work

- Add a durable colonist entity and bounded profile fields for identity, backstory, profession, health, and psychological condition.
- Seed stable, reproducible colonist records for each new scenario without overwriting existing worlds.
- Derive the displayed living population from colonist records while preserving transactional turn handling.
- Expose individual records through read-only REST and MCP observations without allowing agents to edit health or psychological state.

### Acceptance criteria

- Each colonist has a stable key, profile, backstory, profession, health from 0 to 100, and psychological condition from 0 to 100.
- Scenario seeding creates the same colonist records on every clean replay and remains a no-op for existing worlds.
- Health and psychological values cannot leave their documented bounds; psychological status is derived using the documented thresholds.
- Read-only REST and MCP views expose each profile without allowing direct agent mutation.
- Unit and PostgreSQL integration tests cover domain invariants, persistence, deterministic seeding, and read-only projection.

### Progress and evidence

- Status: complete; added a bounded Doctrine colonist entity, profession and psychological-status enums, domain invariant tests, and a PostgreSQL migration. The migration preserves the old aggregate population by creating placeholder colonist records for existing colonies. New scenario worlds receive the same 12 named colonists with stable profiles, backstories, professions, and initial psychological condition. REST and MCP expose each record through the shared read-only projection, and displayed population counts colonists with health above zero.
- Prerequisites: PostgreSQL/Doctrine persistence (Phase 3), deterministic scenario seeding (Phase 4), transactional turn resolution (Phase 6), read-only state projections (Phase 8), and authenticated MCP mutations (Phase 12) are present in the repository. The ruleset pivot does not require new infrastructure or dependencies.
- Verification: `docker compose exec -T php php bin/phpunit`: passed, 58 tests and 504 assertions. `docker compose exec -T php php bin/phpunit tests/Integration/ScenarioSeederTest.php`: passed, 3 tests and 97 assertions. `docker compose exec -T php php bin/phpunit tests/Controller/ColonyApiTest.php`: passed, 16 tests and 109 assertions. `docker compose exec -T php php bin/phpunit tests/Controller/McpApiTest.php`: passed, 1 test and 83 assertions. `docker compose exec -T php php bin/console doctrine:schema:validate --env=test`: mapping and schema passed. `docker compose exec -T php composer analyse`: passed with no errors. `docker compose exec -T php composer style:check`: passed; 0 of 94 files needed changes. `git diff --check`: passed. To verify the migration from an empty test database, ran `docker compose exec -T php php bin/console doctrine:database:drop --force --env=test`, `docker compose exec -T php php bin/console doctrine:database:create --if-not-exists --env=test`, `docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction --env=test`, and `docker compose exec -T php php bin/phpunit --testsuite Integration`; the migration applied and integration tests passed, 20 tests and 197 assertions. The development migration command `docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction` applied successfully; a read-only SQL query confirmed `outpost-7` stayed at population 12 and now has 12 colonist records. Commits: `e09747e` persist individual profiles; `7feae1d` seed deterministic profiles; `093770f` expose colonist status; `a8af686` align MCP prompts with current rules.
- Limitations: migrated colonists receive explicit placeholder profiles because the old save contained no personal data. The turn simulator still uses the prototype aggregate population, and health/psychological values do not change during turns; mortality and terminal outcomes belong to Phase 21. The turn action still accepts the prototype canteen field and eight-building catalogue until Phase 20.
- Blockers: the isolated test schema validates cleanly. Development `doctrine:schema:validate` reports a mismatch because the shared development database includes unrelated `n8n` schema objects; the read-only schema diff proposed dropping those objects, and no schema update was applied.
- Next: Phase 20, replace the prototype building catalogue and resource vocabulary with the requested Planetbase-inspired structures and production chains.

## Phase 20 — Planetbase building catalogue

Replace the prototype's eight building types with the 15 base modules and 11 exterior structures in `docs/game-design.md`. Define resource requirements, resource inputs/outputs, power, staffing, storage, capacity, and utility-network rules before enabling each type. A build command constructs immediately when the required stocks are available and never asks for visual coordinates. Add each recipe and command case with focused simulation, persistence, REST, and MCP coverage. No currency or trade system is part of the game.

- Status: complete; active structures have documented refined-metal requirements, recipes, shared REST/MCP construction, and simulation coverage. Solar panels use persisted world distance and deterministic day/night output. No currency, trade, or cargo exchange exists.
- Prerequisites: PostgreSQL persistence, bounded resource stocks, deterministic scenario seeding, and the shared integer-based turn simulator are already implemented and passed their existing verification. No new package or infrastructure is needed for this slice.
- Progress: added the Planetbase raw-material and manufactured-resource inventory alongside the prototype's five types. A migration widened the database check and created empty 5,000-unit stocks for each resource in existing colonies. New scenario seeds and API projections included the full inventory at that time. Commit: `4f515d9` `feat: add Planetbase resource inventory`.
- Progress: refactored the recipe contract and turn resolver to support multiple resource inputs and outputs, check all inputs before consuming any, and treat energy generation as recipe data. Existing prototype recipes keep their prior results; no multi-resource production recipe is enabled yet. Commit: `9bd14e9` `refactor: support multi-resource building recipes`.
- Progress: added the requested Planetbase building identifiers and widened the database constraint without changing existing prototype rows. Unsupported new types round-trip through Doctrine but are rejected in turn plans until construction costs and recipes are defined. Commit: `3fb2648` `feat: add Planetbase building identifiers`.
- Progress: changed newly seeded `peaceful-start` worlds to contain 12 colonists and no buildings. The starting food stock is 8,640 points, calculated as 12 colonists × 10 points per turn × 72 turns. Crisis scenarios retain their prototype structures; regression tests for retired prototype behavior create those structures through an explicit fixture. Existing saved worlds remain untouched by the idempotent seed command. The food rate is now a shared game-balance constant used by simulation, replay, evaluation, and startup seeding. Commit: `1243dcb` `feat: seed empty landing`.
- Progress: documented the first new exterior balance values: Wind Turbine (150 kg metal; 80 energy per level per hour), Power Collector (100 kg metal; 100 energy transfer per level per hour), and Water Extractor (100 kg metal; consumes 15 energy and produces 40 deciliters of water per level per hour). Solar Panel waits for a day/night model; Water Tank waits for per-building storage capacity.
- Progress: implemented the documented rates and per-level refined-metal construction costs for Wind Turbine and Power Collector, and made the existing Water Extractor recipe constructible at its documented cost. Added the two types to the shared REST/MCP turn-command validation; construction payment remains atomic with repairs and occurs before that turn resolves. Commit: `ef7f386` `feat: implement wind power and collection`.
- Progress: defined storage increments before implementation: Power Collector adds 1,000 energy capacity, Water Tank adds 2,500 deciliters of water capacity, and Storage adds 1,000 units to each listed resource stock per level. Base capacities remain scenario-defined; additions are per stock, and capacity remains while a structure is disabled or damaged. Solar Panel awaits day/night rules; spoilage protection awaits its simulation. Trading and cargo loading are out of scope because no trade system exists in the game.
- Progress: persisted each stock's scenario-defined base capacity separately and added one shared deterministic capacity resolver. Power Collectors, Water Tanks, and Storage now expand the specified stock limits by level. Water Tank and Storage construction is accepted through shared REST/MCP validation; both are capacity-only, with no water production or spoilage behavior. Commit: `ae119ec` `feat: add building-based storage capacity`.
- Progress: documented Oxygen Generator construction and operating rates: 100 kg refined metal per level, 15 energy and 10 deciliters of water consumed per level per hour, and 20 oxygen produced per level per hour. The water consumption rate is a new balance value because the rules specified water as an input but did not give a quantity. Commit: `d5535cc` `docs: define oxygen generator water rate`.
- Progress: enabled the documented water input in the shared Oxygen Generator recipe. The server checks water availability before consuming inputs or producing oxygen; water produced during the same turn cannot satisfy that recipe. Existing REST, MCP, and Console paths inherit the rule through the shared simulator. Commit: `029ee07` `feat: consume water for oxygen production`.
- Verification: `docker compose exec -T php php bin/phpunit tests/Unit/BuildingRecipeTest.php`: passed, 4 tests and 13 assertions. `docker compose exec -T php php bin/phpunit tests/Simulation/DeterministicTurnSimulatorTest.php`: passed, 16 tests and 71 assertions. `docker compose exec -T php php bin/phpunit tests/Integration/AdvanceTurnTest.php`: passed, 8 tests and 82 assertions, including persisted water use, oxygen production, and shortage events. `docker compose exec -T php php bin/phpunit`: passed, 74 tests and 721 assertions. `docker compose exec -T php composer analyse`: passed with no errors. `docker compose exec -T php composer style:check`: found 0 of 102 files needing changes. `git diff --check`: passed.
- Progress: replaced the partial construction gate with documented refined-metal requirements for the Planetbase structures. Each supported structure has a deterministic recipe record, and shared REST/MCP turn validation accepts the active catalogue. Bio-Dome uses water to produce food, vegetables, grain, and starch; Mine, Processing Plant, Factory, and Lab implement the documented resource chains. Colonist staffing and amenity effects remain Phase 21 behavior; hazard control effects remain Phase 22 behavior. Trading, traders, currency, and cargo exchange were removed from the active rules.
- Progress: added per-world star distance, an observed `star_distance_milli_au` field, and day/night solar output using integer inverse-square scaling. The migration defaults existing worlds to 1,000 milli-AU. Solar output is active only from 06:00 through 17:59; daylight and multiple distances are covered by simulation tests.
- Verification: `docker compose exec -T php php bin/console doctrine:migrations:execute 'DoctrineMigrations\\Version20261212190000' --down --no-interaction --env=test` and `docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction --env=test`: passed; the corrected migration applied. `docker compose exec -T php php bin/console doctrine:schema:validate --env=test`: mappings and schema passed. Full suite: passed, 80 tests and 835 assertions. `docker compose exec -T php composer analyse`: passed with no errors. `docker compose exec -T php composer style:check`: 0 of 104 files needed changes. The development migration applied successfully; read-only SQL returned `peaceful-start|1000`.
- Verification: `docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction --env=test` and the development equivalent passed and applied the additive migration; `docker compose exec -T php php bin/console doctrine:schema:validate --env=test` reported correct mappings and an in-sync schema.
- Verification: `docker compose exec -T php php bin/phpunit`: passed, 73 tests and 712 assertions. This covers per-level capacity, REST construction and persistence, unchanged capacity on later turns, forecasts, MCP schemas, and preservation of the base capacity. The first full-suite run found an integration SQL fixture that omitted the new required column; the fixture was corrected before the passing run.
- Verification: `docker compose exec -T php composer analyse`: passed with no errors; `docker compose exec -T php composer style:check`: found 0 of 102 files needing changes; `git diff --check`: passed; `make smoke`: passed for PostgreSQL, PHP, Nginx, and health routes.
- Verification: read-only `docker compose exec -T postgres sh -ec 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -At -c "SELECT COUNT(*), COUNT(*) FILTER (WHERE capacity = base_capacity) FROM resource_stocks"'` returned `17|17`, confirming existing stock limits were preserved by the development migration.
- Verification: `docker compose exec -T php php bin/phpunit tests/Unit/BuildingTypeTest.php`: passed, 3 tests and 11 assertions; `docker compose exec -T php php bin/phpunit tests/Unit/BuildingRecipeTest.php`: passed, 3 tests and 8 assertions; `docker compose exec -T php php bin/phpunit tests/Simulation/DeterministicTurnSimulatorTest.php`: passed, 15 tests and 61 assertions.
- Verification: `docker compose exec -T php php bin/phpunit tests/Controller/ColonyApiTest.php`: passed, 18 tests and 150 assertions, including Wind Turbine construction and persistence; `docker compose exec -T php php bin/phpunit tests/Controller/McpApiTest.php`: passed, 1 test and 88 assertions, including the supported construction types.
- Verification: `docker compose exec -T php php bin/phpunit`: passed, 69 tests and 681 assertions; `docker compose exec -T php composer analyse`: passed with no errors; `docker compose exec -T php composer style:check`: found 0 of 100 files needing changes; `git diff --check`: passed.
- Verification for the empty-start change: `docker compose exec -T php php bin/phpunit --filter 'InitialColonySeederTest|ScenarioSeederTest' tests/Integration` passed, 5 tests and 198 assertions. After adapting old behavior tests to use explicit prototype fixtures, `docker compose exec -T php php bin/phpunit` passed, 62 tests and 648 assertions. `docker compose exec -T php composer analyse` passed with no errors; `docker compose exec -T php composer style:check` found 0 of 100 files needing changes; `git diff --check` passed.
- Verification: `docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction --env=test` passed and applied one migration; `docker compose exec -T php php bin/console doctrine:schema:validate --env=test` reported correct mappings and an in-sync schema; `docker compose exec -T php php bin/phpunit tests/Simulation/DeterministicTurnSimulatorTest.php` passed, 12 tests and 51 assertions; `docker compose exec -T php php bin/phpunit tests/Integration/ScenarioSeederTest.php` passed, 3 tests and 172 assertions; `docker compose exec -T php php bin/phpunit` passed, 58 tests and 579 assertions; `docker compose exec -T php composer analyse` passed with no errors; `docker compose exec -T php composer style:check` found 0 of 95 files needing changes; `docker compose exec -T php php -l migrations/Version20261211105900.php` reported no syntax errors; and `git diff --check` passed. `docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction` applied the migration to the existing development database. A read-only query confirmed `outpost-7` retained its five old balances and has 12 new stocks at quantity 0 and capacity 5,000:

  ```sh
  docker compose exec -T postgres sh -ec 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -At' <<'SQL'
  SELECT resource_type || '|' || quantity || '|' || capacity
  FROM resource_stocks
  JOIN colonies ON resource_stocks.colony_id = colonies.id
  WHERE colony_key = 'outpost-7'
  ORDER BY resource_type;
  SQL
  ```

  The recipe refactor also passed `docker compose exec -T php php bin/phpunit` (60 tests, 583 assertions), `docker compose exec -T php composer analyse` (no errors), `docker compose exec -T php composer style:check` (0 of 96 files needed changes), and `git diff --check`. The building identifier migration passed `docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction --env=test` and the development equivalent; each applied one migration. `docker compose exec -T php php bin/console doctrine:schema:validate --env=test` reported correct mappings and an in-sync schema. `docker compose exec -T php php bin/phpunit tests/Unit/BuildingTypeTest.php` passed, 1 test and 1 assertion; `docker compose exec -T php php bin/phpunit tests/Integration/DoctrinePersistenceTest.php` passed, 3 tests and 27 assertions, persisting all 28 types; `docker compose exec -T php php bin/phpunit tests/Controller/ColonyApiTest.php` passed, 17 tests and 110 assertions, including rejection of an unfinished type. The full suite passed, 62 tests and 588 assertions; `composer analyse` reported no errors; `composer style:check` found 0 of 98 files needing changes; `git diff --check` passed.

- Limitations: existing saves retain their prototype buildings; only newly seeded worlds start empty. Utility resources use colony-wide shared stocks and no spatial layout or connection gating. Staffing and colonist-service effects remain Phase 21 work. Storms and defense effects remain Phase 22 work. Storage expands resource capacity, but perishable-stock spoilage is not simulated; trading and cargo exchange do not exist. The 72-hour starting-food figure still uses the prototype food rate until Phase 21 replaces it with individual needs. The development `peaceful-start` save was preserved and still has its original buildings and 8,000 food.
- Blockers: none for Phase 20.
- Next: Phase 21, implement individual colonist survival, profession-based staffing, building service effects, spoilage of perishable supplies, and terminal campaign outcomes.

## Phase 21 — Survival and campaign outcomes

Move from a population scalar to per-colonist needs, profession staffing, health and psychological transitions. Implement death from documented non-meteorite causes, a defeat state when the final colonist dies, and a victory state when the Starport is constructed. Terminal worlds reject further mutating actions. Persist all state transitions atomically and test idempotent retries.

- Status: complete. Living colonists consume individual oxygen, water, and food shares each turn. Shortages apply deterministic health and psychological-condition changes, death is recorded at zero health, and population and morale projections follow living colonists.
- Progress: added documented per-turn need and deprivation values to `docs/game-design.md`; shortages are allocated evenly with tick-rotating remainders. Persisted colonist health and psychological condition update in the same transaction as stocks, events, and snapshots.
- Progress: worlds now persist `defeated` as a terminal status. Starport construction completes the campaign; all colonists dying defeats it. Terminal worlds reject new actions, with Starport victory taking precedence when both outcomes occur on one turn.
- Progress: the simulator assigns qualified living colonists in building priority/key order, one job per person. Partial staffing scales operating levels, while unstaffed levels use no power and produce nothing. Assignments and unstaffed structures are reported in turn and forecast results.
- Follow-up: colonists with health below 40 or psychological condition below 30 are excluded from staffing; exactly 40 health and 30 psychological condition remain eligible. The resulting partial staffing limits building output, power use, and service capacity. `docker compose exec -T php vendor/bin/phpunit` passed (131 tests, 1,101 assertions); `docker compose exec -T php composer analyse` reported no errors; `docker compose exec -T php composer style:check` found 0 of 141 files needing changes; `git diff --check` passed.
- Follow-up verification: `docker compose exec -T php php bin/phpunit` passed (126 tests, 1,082 assertions); `docker compose exec -T php composer analyse` passed with no errors; `docker compose exec -T php composer style:check` found 0 of 137 files needing changes; `git diff --check` passed.
- Progress: powered Canteens gate drinking water and allocated food. Dorms, Cabins, Bars, and Multi-Domes restore psychological condition; Multi-Domes also restore health. Staffed Sick Bays consume existing medical kits to treat the most injured living colonists, and cannot use kits made in that same turn.
- Progress: every 24 turns, food, vegetables, grain, artificial meat, and medicinal plants spoil by 1% rounded up. Any Storage building protects every stock, including when damaged or disabled. Spoilage emits a persisted stock event; the additive migration widens the event constraint.
- Verification: `docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction --env=test` and `docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction`: passed and applied `Version20261212194500`. `docker compose exec -T php php bin/console doctrine:schema:validate --env=test`: mappings correct and schema in sync. `docker compose exec -T php php bin/phpunit`: passed, 90 tests and 894 assertions. `docker compose exec -T php composer analyse`: passed with no errors. `docker compose exec -T php composer style:check`: 0 of 118 files needed changes. `git diff --check`: passed. Targeted `docker compose exec -T php php bin/phpunit tests/Integration/ScenarioWorkflowTest.php`: passed, 4 tests and 32 assertions.
- Limitations: Colonists arrive only during the initial landing; later arrivals are intentionally excluded. Colonists need an operating Canteen to access water or food allocations. Service rates are explicit deterministic game-balance values, not values extracted from Planetbase.
- Commits: `4c8357e` survival outcomes; `6631575` survival rule documentation; `a9e0fc5` profession staffing; `289f2d0` colony services and spoilage.
- Blockers: none for Phase 21.
- Next: Phase 22, deterministic weather, hazards, and alerts.

## Phase 22 — Weather, hazards, and alerts

Implement rare deterministic six-hour storms every 240 turns, with the first storm after turn 96. Storms triple Wind Turbine output, stop Mine and Water Extractor operation, and prevent repairs to exterior structures. One lightning strike occurs during each storm; a Lightning Rod protects exterior buildings and redirects up to 100 energy per level to available Power Collector capacity. Without a rod, lightning disables one exterior structure. A meteorite disables one exterior structure every 720 turns, beginning at turn 360; it never harms colonists. An enabled, staffed, and powered Anti-Meteor Laser plus an enabled, staffed, and powered Control Center protect the whole colony. Telescope forecasting is removed. Persist hazard events and building disablement in the same turn transaction, preserve deterministic replays and idempotent retries, and verify rollback on failed turns.

- Status: complete.
- Progress: added a repeatable 240-hour schedule with six-hour storms beginning after the first 96 hours, one deterministic lightning strike in each storm, and one meteorite event every 720 hours beginning at hour 360. Storm output triples Wind Turbine generation; Mines and Water Extractors pause, and exterior repairs are rejected.
- Progress: Lightning Rods protect exterior buildings and route energy into available Power Collector transfer capacity. A meteorite disables one stable-key-selected exterior building by setting its condition to zero; repairs can restore it. A staffed and powered Control Center plus staffed and powered Anti-Meteor Laser provide colony-wide protection. Disabled building state, condition, events, and snapshots persist in the turn transaction. Existing transaction behavior returns saved results for idempotent retries and rolls hazard events back with a failed turn.
- Progress: removed Telescope from the active enum and MCP construction schema. The additive migration refuses to apply if saved Telescope buildings exist; a read-only development-database query returned `0` such buildings. Colonists arrive only at scenario start; later arrivals are excluded from the campaign.
- Progress: REST and MCP colony status expose read-only `world.environment.storm_active`; forecasts include storm transition events. Tests cover active/inactive status, start/end alerts, storm-cycle repetition, meteorite retries, and failed-turn rollback.
- Commits: `8a10904` deterministic hazard schedule; `6b21333` storm, lightning, meteorite, and Telescope-removal implementation; `f6a8699` read-only weather status.
- Verification: test and development `docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction` applied `Version20261212195602`. `docker compose exec -T php php bin/console doctrine:schema:validate --env=test`: mappings correct and schema in sync. `docker compose exec -T php php bin/phpunit`: passed, 103 tests and 954 assertions. `docker compose exec -T php composer analyse`: no errors. `docker compose exec -T php composer style:check`: 0 of 124 files needed changes. Targeted checks: `tests/Unit/EnvironmentalHazardResolverTest.php` passed, 6 tests and 19 assertions; `tests/Integration/AdvanceTurnTest.php` passed, 12 tests and 117 assertions; `tests/Controller/ColonyApiTest.php` passed, 22 tests and 203 assertions; `tests/Controller/McpApiTest.php` passed, 1 test and 92 assertions. `git diff --check` and PHP syntax checks passed.
- Limitations: weather uses one shared fixed schedule for every world. The selected storm and meteorite intervals and the three-times Wind Turbine multiplier are explicit balance values, not measured Planetbase values. The simulation has no coordinates, so meteorite targeting is deterministic by building key and laser defense covers the whole colony. Radio Antennas and Landing Pads do not create later arrivals; each campaign has only its initial colonists.
- Blockers: none.
- Next: define the next campaign scope.

## Phase 23 — Operator campaign controls

- Scope: show terminal victory/defeat clearly in the command center and let a human operator start a new mission without exposing that capability to the agent.
- Status: complete.
- Progress: the dashboard displays a persistent victory banner for `completed` and defeat banner for `defeated`, and labels terminal worlds in the selector. It asks for the operator token only when starting a mission and keeps that token in page memory.
- Progress: `POST /api/v1/operator/missions` creates a new seeded scenario run with a caller-supplied unique run key. Repeating the same request returns the existing run; previous runs are preserved. The endpoint uses `COLONY_OPERATOR_TOKEN`, rejects the agent's `COLONY_COMMAND_TOKEN`, and is not exposed as an MCP tool.
- Follow-up: Simulation Event Log now displays per-tick resource production, consumption, and resulting stock from existing snapshots alongside discrete alerts and incidents. Existing history is available without a schema migration. Commit: `a232d12`.
- Follow-up verification: `npm run build --prefix frontend` passed; Vite transformed 17 modules. `git diff --check` passed. A local HTTP check could not run because no server was listening on `127.0.0.1:8080`; browser rendering was not verified.
- Commits: `c87e93b` operator-only mission start API; `9a830f9` terminal outcome and fresh-run user interface.
- Historical note: the operator-token requirement recorded below was removed in Phase 25.
- Verification: `docker compose exec -T php php bin/phpunit`: passed, 106 tests and 975 assertions. This covers both terminal statuses in REST observations, an empty fresh Peaceful Start seed, repeat-request idempotency, and rejection of the agent token. `npm run build --prefix frontend`: passed; Vite transformed 17 modules and generated the production bundle. `docker compose exec -T php composer analyse`: passed with no errors. `docker compose exec -T php composer style:check`: passed; 0 of 126 files needed changes. `php bin/console lint:container`, `php bin/console lint:yaml config`, `docker compose config --quiet`, and `git diff --check`: passed.
- Environment notes: running PHPUnit directly on the host failed because the host PostgreSQL role rejected the configured password; the complete suite passed in the project PHP container. Host PHPStan also reached the host's 128 MB memory limit; PHPStan passed in the PHP container.
- Known limitation: the production frontend bundle is built and verified, but no browser session or visual review was performed.
- Blockers: none.
- Next: define the next campaign scope.

## Phase 24 — Operator mission balance settings

- Scope: after operator authentication, let a human configure building recipe rates and deterministic weather probabilities before creating a new mission. Save the configuration with that mission. Do not expose character editing or the controls to MCP agents.
- Status: complete.
- Historical note: the operator-token requirement for mission configuration was removed in Phase 25; mission configuration now uses the local command center with an explicit session-reset warning.
- Progress: added a validated mission-settings value object and baseline configuration for every active building recipe and weather parameter. New worlds persist a normalized settings copy; existing worlds use the baseline. The turn simulator, weather resolver, forecasts, and colony status use the saved configuration. Event probabilities are resolved once per configured cycle from a stable hash of world key, event type, and cycle, so the same mission repeats the same schedule.
- Progress: added an operator-authenticated `GET /api/v1/operator/settings` endpoint and extended `POST /api/v1/operator/missions` to accept validated settings. The command center now checks the operator token, opens the settings editor, and supports tuning building energy use, inputs, outputs, battery transfer, storm period/chance/start/duration/wind multiplier, and meteorite period/chance/first hour. Character profiles, professions, and starting population are not editable.
- Progress: zero-valued recipe inputs and outputs are accepted, allowing operators to disable a particular rate. Added a migration to allow every active resource type in simulation event records; the full suite exposed this older check-constraint omission when a turn produced a medicinal-plant spoilage event.
- Commits: `c25ca7e` settings schema; `0bc2de9` per-world persistence; `30c9547` deterministic simulation integration; `aeb4890` operator-only settings endpoint; `5a175fd` command-center editor; `2b6c503` zero rates; `d6efd2a` Doctrine JSON mapping correction; `1b1ff62` active resource types in event records; `c2a0da9` bounded settings payload; `d5b948b` editor bounds.
- Verification: `docker compose exec -T php php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261213140000' --down --no-interaction --env=test` followed by the corresponding test migration up passed; `docker compose exec -T php php bin/console doctrine:schema:validate --env=test` reported mappings correct and the test schema in sync.
- Verification: `docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction --env=test` applied the event-resource migration; `docker compose exec -T php php bin/phpunit tests/Integration/AdvanceTurnTest.php` passed, 12 tests and 117 assertions.
- Verification: `docker compose exec -T php php bin/phpunit` passed, 119 tests and 1,025 assertions; `docker compose exec -T php composer analyse` passed with no errors; `docker compose exec -T php composer style:check` found 0 of 137 files needing changes; `npm run build --prefix frontend` passed with 17 modules transformed; `git diff --check` passed.
- Verification: `docker compose build nginx` and `docker compose up -d --no-deps nginx` rebuilt and restarted the frontend service. `curl` returned the `/command-center/` page, the served JavaScript bundle contained the settings editor labels, and `/healthz` returned `ok`; Nginx, PHP, and PostgreSQL containers reported healthy.
- Environment limitation: both migrations applied to the local development database, but development `doctrine:schema:validate` reports unrelated objects in its existing `n8n` schema as differences. No `n8n` tables were altered. The isolated test database schema validates cleanly.
- Blockers: none for this phase.
- Next: define the next campaign phase.

### Phase 24 follow-up — Mission presets and condition wear

- Progress: the new-mission form now offers Standard, Easy Start, Storm World, and Harsh Frontier profiles. Presets adjust recipe outputs, deterministic storm and meteorite schedules, Wind Turbine storm output, and building wear; every setting remains editable before mission creation. Colonist data and initial population are unchanged.
- Follow-up: kept the profile selector as the first settings card and sorted both preset cards and building recipe cards alphabetically. The previous screenshot showed an old Nginx bundle; rebuilt and restarted only Colony Zero's Nginx service.
- Progress: mission settings now store integer building condition loss per operating hour (0–100), defaulting to the existing 1 point. The shared simulator applies the saved value to powered buildings; disabled and unpowered structures remain unaffected, and repair actions still skip wear. Older saved settings without this field retain the default.
- Commits: `570587d` configurable building condition wear; `0853085` selectable mission balance presets; `2e3c454` alphabetical profile and recipe cards.
- Verification: `docker compose exec -T php php bin/phpunit tests/Unit/MissionSettingsTest.php` passed (7 tests, 15 assertions); `docker compose exec -T php php bin/phpunit tests/Simulation/DeterministicTurnSimulatorTest.php` passed (28 tests, 134 assertions); `docker compose exec -T php php bin/phpunit tests/Controller/ColonyApiTest.php` passed (27 tests, 240 assertions). The full `docker compose exec -T php php bin/phpunit` suite passed (124 tests, 1,059 assertions). `docker compose exec -T php composer analyse` passed with no errors; `docker compose exec -T php composer style:check` found 0 of 137 files needing changes; `npm run build --prefix frontend` passed with 17 modules transformed; `git diff --check` passed. After the ordering fix, `docker compose build nginx` and `docker compose up -d --no-deps nginx` succeeded; `docker compose ps --format '{{.Service}} {{.State}} {{.Health}} {{.Ports}}'` reported Nginx healthy; GET `/command-center/` returned HTTP 200 and its served JS bundle contained the preset labels and alphabetical sort code.
- Limitations: preset values are initial balance choices, editable by the operator; no browser-based visual review was performed. Build verification does not prove runtime rendering.
- Blockers: none.
- Next: test mission creation and gameplay interactively with each preset, then adjust balance based on observed playthroughs.

## Phase 25 — Token-free mission start confirmation

- Scope: remove the operator secret from the local new-mission workflow. Before creating a new mission, warn the player to stop agent runs, clear agent conversation/memory, and reconnect agents to the new world; require a clear Yes/No choice.
- Status: complete.
- Progress: removed the operator token from the command center, REST controller, Compose configuration, and environment examples. The UI loads mission settings and shows a warning to stop agent workflows, clear prior conversation or memory, and reconnect agents to the new colony. Starting requires an explicit confirmation; the REST request carries `agent_sessions_cleared: true`. This is an acknowledgement, not proof that external n8n or model-provider sessions were cleared. Existing saves remain intact, and the operation is not an MCP tool.
- Verification: `docker compose config --quiet` passed; `docker compose exec -T php php bin/console doctrine:schema:validate --env=test` passed (mapping correct; test database schema in sync); `docker compose exec -T php php bin/phpunit` passed (119 tests, 1,024 assertions); `docker compose exec -T php composer analyse` passed (no errors); `docker compose exec -T php composer style:check` passed (0 of 136 files need fixing); `docker compose exec -T php php bin/console lint:container --env=test` passed; `npm run build --prefix frontend` passed (17 modules transformed); `git diff --check` passed. After restarting Colony Zero only, `/healthz` returned `ok`, the local mission settings endpoint returned valid JSON with 32 building recipes, and the served command-center bundle included the warning and acknowledgement while omitting the operator-token prompt. Nginx, PHP, and PostgreSQL reported healthy; the PHP container no longer had `COLONY_OPERATOR_TOKEN` set.
- Commits: `e6267af` (remove token-based REST authorization), `00db15e` (add session warning and explicit confirmation), `08ef794` (document local confirmation boundary and verification).
- Runtime verification: `docker compose up -d --no-deps php`, `docker compose build nginx`, and `docker compose up -d --no-deps nginx` completed. Read-only requests to `http://127.0.0.1:8080/healthz`, `/api/v1/operator/settings`, `/command-center/`, and `/command-center/assets/index-D_egFnGz.js` succeeded; the settings response was valid JSON with 32 building recipes. `docker compose exec -T php sh -c 'if printenv COLONY_OPERATOR_TOKEN >/dev/null; then exit 1; else exit 0; fi'` confirmed the obsolete variable is absent, and `docker compose ps --format '{{.Service}} {{.State}} {{.Health}}'` reported all three Colony Zero services healthy.
- Limitations: external agent sessions and model-provider memory cannot be enumerated or reset by Colony Zero. The local REST acknowledgement is not authentication; Docker Compose loopback binding is the network boundary.
- Blockers: none.
- Next: define the next campaign phase.

## Phase 26 — Airlock access prerequisite

- Scope: require at least one constructed Airlock before any building can operate.
- Status: complete.
- Progress: the shared simulator blocks building staffing, power use, recipe inputs and outputs, services, added storage capacity, and spoilage protection until an Airlock exists. It emits an `airlock_required` event on each pre-Airlock turn, including an empty start; the amount counts other buildings that are blocked. REST, MCP, forecasts, and actual turns all use this same simulation rule. Once built, existing structures operate under normal conditions.
- Verification: `docker compose exec -T php php bin/phpunit tests/Simulation/DeterministicTurnSimulatorTest.php` passed (27 tests, 132 assertions); the combined run of `ColonyApiTest.php`, `McpApiTest.php`, `AdvanceTurnTest.php`, and `DeterministicTurnSimulatorTest.php` passed (68 tests, 604 assertions); `docker compose exec -T php php bin/phpunit` passed (121 tests, 1,052 assertions). The integration test confirms the read-only forecast stays at the same tick and reports zero building production before the Airlock; it then builds the Airlock and verifies production resumes. `docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction --env=test` and the development equivalent applied the event-type migration. `docker compose exec -T php php bin/console doctrine:schema:validate --env=test` passed; `docker compose exec -T php composer analyse` reported no errors; `docker compose exec -T php composer style:check` found 0 of 137 files needing changes; `docker compose exec -T php php bin/console lint:container --env=test`, `docker compose exec -T php php -l migrations/Version20261213160000.php`, and `git diff --check` passed.
- Commit: `0c82721` (`feat: require airlock for building operation`).
- Limitations: building records remain visible while locked; their construction is still allowed before the Airlock, but none can operate until the prerequisite exists.
- Blockers: none.
- Next: define the next campaign phase.

## Phase 27 — Ingredient-based rations and diet diversity

- Scope: compose fresh meals from vegetables, grain, and artificial meat; serve partial rations when supplies are short; improve psychological recovery from diet diversity; retain stored food as emergency standard rations.
- Status: complete.
- Progress: one food point consumes 1 g of each ingredient used. The canteen uses maximum available variety in order: three ingredients, two, then one, followed by stored food points. A three-ingredient meal adds 2 psychological-condition points, two ingredients add 1, and a single ingredient or stored food adds none; mixed meals use the integer-truncated average bonus. A food shortage serves what is available and persists normally instead of rejecting the turn.
- Progress: Bio-Domes now produce 20,000 g each of vegetables and grain per hour; Labs produce 4,000 g of artificial meat; Greenhouses no longer produce packaged food. Ingredient stocks and storage capacity use grams, and the additive migration converts saved balances, snapshots, and mission recipe settings while preserving their physical quantities. The command center labels gram-based recipe controls; turn and forecast responses expose the diet bonus.
- Verification: `docker compose exec -T php vendor/bin/phpunit` passed (131 tests, 1,101 assertions); `docker compose exec -T php composer analyse` passed with no errors; `docker compose exec -T php composer style:check` found 0 of 141 files needing changes; `npm run build --prefix frontend` passed (17 modules transformed); test and development databases applied `Version20261213180000`; test schema validation passed; `git diff --check` passed.
- Commits: `dd52d00` ration composition and morale; `4c2e2a1` ingredient production and gram conversion; `aae3983` rules and API documentation.
- Limitation: development schema validation reports unrelated schema drift because the database also contains an `n8n` schema. `doctrine:schema:update --dump-sql` was read-only and showed it would drop n8n objects, so it was not executed. Test database metadata is in sync.
- Blockers: none for ration behavior.
- Next: balance actual production and starting reserves against a complete playthrough.

## Phase completion record

At each phase boundary, update the phase status and evidence above with completed work, commands, actual results, commit hashes, limitations, blockers, and the next phase. Never infer completion from configuration alone.

## Phase 28 — Operator save management

- Scope: let a human operator permanently delete an individual colony or an entire world from the local command center; keep deletion outside MCP. Document how an agent chooses its target world and colony.
- Status: implementation complete; database deletion behavior still needs runtime verification.
- Progress: added token-free local operator `DELETE` endpoints. Each request must confirm the selected world or colony display name exactly. Deleting a colony cascades its game state and removes its associated agent action records; deleting a world removes all its colonies and scoped agent action records. The command center now offers separate Delete station and Delete world controls with a consequence summary and exact-name confirmation. REST and MCP target selection are documented: list worlds, then list colonies for the selected world; dashboard selectors do not change the agent's configured keys.
- Verification: `php -l src/Controller/OperatorSaveController.php`, `php bin/console debug:router api_operator_world_delete`, `php bin/console debug:router api_operator_colony_delete`, `npm run build` from `frontend/`, and `git diff --check` passed. No integration tests, database deletion, or browser interaction were run.
- Limitations: deletion routes are registered and frontend bundles successfully, but endpoint behavior against PostgreSQL and visual confirmation of the dialogs remain unverified.
- Blockers: none.
- Next: verify deletion against isolated test data and inspect the command-center confirmation flow in a browser.

## Phase 29 — Destroy buildings at zero condition

- Scope: remove a building from the colony when its condition reaches zero and record the destruction.
- Status: implementation complete; migration and persistence behavior need runtime verification.
- Progress: turn resolution now identifies zero-condition buildings, emits a critical `building_destroyed` event, removes them from persistence and the end-of-turn building snapshot, and returns their keys in `buildings.destroyed`. Repairs to a zero-condition building are rejected. A zero-condition Airlock no longer unlocks building operation or capacity. The meteorite rule now removes its target because the strike sets condition to zero.
- Verification: PHP syntax checks for the simulator, outcome, turn application, forecast service, event enum, and migration passed; `php bin/console lint:container` and `git diff --check` passed. `docker compose exec -T php php bin/console doctrine:migrations:status` showed only `Version20261213190000` pending, and `docker compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction` applied it successfully. No tests were run. Runtime behavior and existing zero-condition saves remain to be verified.
- Limitations: older saves that already contain zero-condition buildings will remove them on the next accepted turn.
- Blockers: none.
- Next: verify the migration and turn persistence against isolated test data.

## Phase 30 — Peaceful Start bootstrap supplies and Starport costs

- Scope: keep the starting colony empty, provide enough stocks for a three-day bootstrap, and make Starport construction require resources produced by the colony.
- Progress: new Peaceful Start worlds now begin with 864 oxygen, 1,000 deciliters of water, 8,640 stored food points, 1,000 energy, and 1,300 kg refined metal; no buildings or other resource stocks are pre-seeded. The metal reserve equals the cost of the Airlock, Solar Array, Canteen, Oxygen Generator, Water Extractor, Bio-Dome, Greenhouse, Lab, Mining Facility, and Processing Plant.
- Progress: Starport construction now costs 2,000 kg refined metal and 1,000 kg bioplastic per level. Construction requirements are validated and deducted independently for each resource; an insufficient stock rejects the turn before any change is persisted. This makes the starting inventory insufficient for immediate victory and requires metal and bioplastic production from iron ore and starch.
- Verification: `php vendor/bin/phpunit tests/Unit/BuildingTypeTest.php` passed (3 tests, 36 assertions); `php vendor/bin/phpunit tests/Simulation/DeterministicTurnSimulatorTest.php` passed (32 tests, 147 assertions); `docker compose exec -T php php vendor/bin/phpunit tests/Integration/AdvanceTurnTest.php` passed (14 tests, 148 assertions); `docker compose exec -T php php vendor/bin/phpunit tests/Integration/InitialColonySeederTest.php` passed (2 tests, 20 assertions); `docker compose exec -T php php vendor/bin/phpunit tests/Controller/ColonyApiTest.php` passed (27 tests, 245 assertions). The first full suite found one stale console assertion for the previous oxygen reserve; after correcting it, `docker compose exec -T php php vendor/bin/phpunit` passed (136 tests, 1,114 assertions). `docker compose exec -T php composer analyse` passed with no errors; `docker compose exec -T php composer style:check` found 0 of 148 files needing changes; `git diff --check` passed.
- Limitations: only newly created worlds use the revised startup package; existing saves remain unchanged.
- Blockers: none.
- Next: start a fresh mission and assess whether the bootstrap reserve and Starport production time feel balanced during play.

## GitHub Actions failure review — 2026-12-14

- The latest completed `main` workflow before this review was run #23 at `cf0c3e8`; it failed in `Run PHPUnit` after 44 seconds. PHPUnit reported 132 tests, 1 error, and 4 failures. The detailed log showed: a test still expecting repair of a zero-condition building; a rejected-turn test expecting a destroyed-building result even though the turn rolled back; a replay equality check comparing randomly generated world and colony display names; and stale storage-capacity and health-scaled production expectations.
- Updated the repair test to assert rejection, the rejected-turn test to assert no destruction, and replay comparisons to ignore generated display names while still comparing simulation state. Refreshed capacity and worker-health production expectations to the current Airlock/storage and scaling rules.
- Local verification on the current working tree: `docker compose exec -T php php bin/phpunit` passed (136 tests, 1,114 assertions); `docker compose exec -T php composer analyse` passed; `docker compose exec -T php composer style:check` found 0 of 148 files needing changes; `php bin/console lint:container` and `php bin/console lint:yaml config` passed; `npm run build --prefix frontend` passed; `docker compose config --quiet` and `git diff --check` passed.
- Environment limitation: `composer audit` could not reach Packagist because DNS/network access to `repo.packagist.org` was unavailable. The Actions run also emitted a Node.js 20 deprecation warning for `actions/setup-node@v4`; this was a warning, not the failing step.
- Status: the fixes are present in the local working tree and have not yet been pushed, so GitHub Actions remains red on the currently published commit. Re-run CI after the verified changes are committed and pushed.
