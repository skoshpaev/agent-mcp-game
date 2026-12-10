# Architecture

## Runtime shape

Colony Zero is a modular monolith. REST, MCP, and Console are separate entry points that call shared application services. Game rules live below those transports, and PostgreSQL owns durable state.

```mermaid
flowchart LR
    Agents[Human and AI agents] --> Rest[REST API]
    Agents --> Mcp[MCP server]
    Operators[Mission control CLI] --> Console[Symfony Console]
    Rest --> App[Application services]
    Mcp --> App
    Console --> App
    App --> Simulation[Deterministic simulation]
    Simulation --> Postgres[(PostgreSQL: authoritative state)]
    App --> Redis[(Redis: rebuildable projections and coordination)]
```

## Agent request and turn lifecycle

1. An agent uses read-only tools to inspect current tick, world version, stock levels, production, energy allocation, buildings, alerts, and recent events.
2. The agent chooses a plan. A plan may set the food quantity to send to the canteen and change allowed building priorities or enablement.
3. The agent submits one authorized turn command with its expected world version and an idempotency key.
4. The application validates the actor, colony, plan, available stock, limits, and expected version.
5. The simulation acquires database-level protection, applies the plan, resolves one fictional hour, records events and a snapshot, increments the tick/version, and commits atomically.
6. The action response includes the resolved tick, resulting version, state summary, and any rejected or adjusted allocations.
7. The agent reads the new state and decides whether another action is useful.

Read requests, including multiple observations during one agent reasoning cycle, never advance time. The agent supplies intentions and allocations; it never supplies calculated production, consumption, morale, or resulting stock totals.

The current transactional action accepts only canteen food allocation and is available through `app:turn:advance` / `make tick`. REST observations, MCP tools, building controls, scheduled events, and alerts are subsequent roadmap work.

An agent-driven action advances one tick per accepted request. Bounded multi-tick console runs are an operator convenience and must use an explicit documented policy or replay the same validated plan; they are not the default MCP interaction.

## Module responsibilities

- **Transport:** HTTP controllers, MCP tools/resources/prompts, and Console commands parse bounded inputs and format outputs.
- **Application:** command/query handlers coordinate validation, transactions, authorization, and shared use cases.
- **Simulation:** pure deterministic rules calculate power, production, consumption, condition, morale, events, and alerts.
- **Persistence:** Doctrine entities and repositories load/save PostgreSQL state and history.
- **Infrastructure:** Redis projections, cache invalidation, optional coordination locks, streams, and Docker services.

No transport contains a second copy of a game rule. Transport DTOs are distinct from Doctrine entities.

## Transaction and ordering boundary

One accepted turn uses a PostgreSQL transaction and a world row lock or equivalent database concurrency guard. The engine checks the expected version, applies authorized plan changes, resolves the tick in documented order, persists new state plus history and command result, then commits. Redis cache invalidation and event publication happen after commit; Redis is never the sole concurrency guarantee or durable event record.

If delivery between PostgreSQL commit and Redis publication later requires stronger guarantees, add a transactional outbox. Do not claim PostgreSQL and Redis commit atomically.

## State ownership

- PostgreSQL stores worlds, colonies, stocks, buildings, events, snapshots, command history, and idempotency results.
- Redis stores tick/version-aware read projections, short-lived analytics, coordination locks, counters, and bounded streams.
- Losing Redis must only cause cache misses or delayed live projections. Durable progress is reconstructed from PostgreSQL.

## Agent interoperability

MCP is the primary agent interface, while REST and Console expose the same use cases for humans, scripts, and operational work. The protocol layer describes tools and validates schemas; the application layer enforces authorization and game rules. No model provider or n8n installation is required for the simulation to run.

## Initial repository layout

Directories are introduced when code needs them. The intended source boundaries are `src/Controller`, `src/Application`, `src/Simulation`, `src/Entity`, `src/Repository`, `src/Infrastructure`, `src/Mcp`, and `src/Command`, with corresponding unit, integration, functional, simulation, and MCP tests under `tests/`.
