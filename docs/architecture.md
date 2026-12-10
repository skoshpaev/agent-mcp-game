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
```

## Agent request and turn lifecycle

1. An agent uses read-only MCP tools to inspect worlds, colonies, current stocks, buildings, event severities, and snapshots. It can forecast one turn with a proposed canteen allocation.
2. The agent chooses a plan. A plan may set the food quantity to send to the canteen and change allowed building priorities or enablement, or construct one building.
3. The agent submits one MCP or REST turn command with its bearer token, expected world version, and an idempotency key.
4. The application validates the actor, colony, plan, available stock, limits, and expected version.
5. The simulation acquires database-level protection, applies the plan, resolves one fictional hour, records events and a snapshot, increments the tick/version, and commits atomically.
6. The action response includes the resolved tick, resulting version, state summary, and any rejected or adjusted allocations.
7. The agent reads the new state and decides whether another action is useful.

Read requests, including multiple observations during one agent reasoning cycle, never advance time. The agent supplies intentions and allocations; it never supplies calculated production, consumption, morale, or resulting stock totals.

REST and MCP commands share the same `TurnPlanFactory` and transactional `AdvanceTurn` service. Console can also advance one turn with the simpler food-allocation command. Scheduled events and threshold-based alerts remain future mechanics; event tools return the warning and critical simulation events the engine currently records.

An agent-driven action advances one tick per accepted request. Bounded multi-tick console runs are an operator convenience and must use an explicit documented policy or replay the same validated plan; they are not the default MCP interaction.

```mermaid
sequenceDiagram
    autonumber
    actor Agent
    participant MCP as MCP server
    participant Auth as Command token verifier
    participant App as AdvanceTurn service
    participant DB as PostgreSQL
    participant Sim as Deterministic simulator
    Agent->>MCP: advance_colony_turn(plan, version, key)
    MCP->>Auth: verify bearer token
    Auth-->>MCP: authorized
    MCP->>App: submit validated intent
    App->>DB: begin transaction; lock world; load state
    DB-->>App: current state and version
    App->>App: validate version, plan, and resources
    App->>Sim: resolve one fictional hour
    Sim-->>App: authoritative outcome and events
    App->>DB: persist stocks, snapshot, events, and result
    App->>DB: commit transaction
    DB-->>App: committed state
    App-->>MCP: resolved result and new version
    MCP-->>Agent: result
```

## Module responsibilities

- **Transport:** HTTP controllers, MCP tools/resources/prompts, and Console commands parse bounded inputs and format outputs.
- **Application:** command/query handlers coordinate validation, transactions, authorization, and shared use cases.
- **Simulation:** pure deterministic rules calculate power, production, consumption, condition, morale, events, and alerts.
- **Persistence:** Doctrine entities and repositories load/save PostgreSQL state and history.
- **Infrastructure:** Docker services and PostgreSQL migrations.

No transport contains a second copy of a game rule. Transport DTOs are distinct from Doctrine entities.

## Transaction and ordering boundary

One accepted turn uses a PostgreSQL transaction and a world row lock. The engine checks the expected version, applies authorized plan changes, resolves the tick in documented order, persists new state, history, events, and the command result, then commits. PostgreSQL provides both the authoritative state and the records needed for observations.

## State ownership

- PostgreSQL stores worlds, colonies, stocks, buildings, events, snapshots, command history, and idempotency results.
- Read projections and analytics are derived from PostgreSQL. The MVP does not need a second state store or cache.

## Agent interoperability

MCP is the primary agent interface, while REST and Console expose the same use cases for humans, scripts, and operational work. The official PHP SDK and Symfony MCP Bundle provide protocol handling; tool schemas bound inputs, while shared application services enforce authorization and game rules. No model provider or n8n installation is required for the simulation to run.

## Initial repository layout

Directories are introduced when code needs them. The intended source boundaries are `src/Controller`, `src/Application`, `src/Simulation`, `src/Entity`, `src/Repository`, `src/Infrastructure`, `src/Mcp`, and `src/Command`, with corresponding unit, integration, functional, simulation, and MCP tests under `tests/`.
