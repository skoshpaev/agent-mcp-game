# COLONY ZERO

**Headless Space Colony Simulator**
**MCP-enabled AI Agent Playground**

> Mission Control uplink initialized.

Colony Zero is a fictional, turn-based colony management simulation. It is designed so any compatible AI agent can inspect the same authoritative colony state, submit a management plan, and let the server resolve the consequences.

## Agent turn loop

1. Read the colony state, inventories, buildings, alerts, and history.
2. Choose how much food to allocate to the canteen and whether to change building priorities, enablement, or construct one building.
3. Submit one validated turn action.
4. The simulation applies the plan and advances one fictional hour in a database transaction.
5. Read the resulting state and decide what to do next.

Observation requests never advance the game. The simulation, rather than the agent, calculates production, consumption, shortages, morale, alerts, and the next authoritative state.

## Project status

Repository foundation, Docker infrastructure, Symfony 7.4, PostgreSQL persistence, five deterministic starting scenarios, transactional turn resolution, REST observations and commands, and a Streamable HTTP MCP server are implemented and verified. MCP clients can read the rulebook and live colony status, select a role prompt, inspect current state and history, forecast one turn, and submit an authenticated, versioned, idempotent action. Console commands list and seed scenarios, replay a deterministic plan, evaluate the next-turn forecast, and display persisted mission status. n8n examples are provided for an independently managed n8n instance, including the [one-iteration colony agent workflow](Space%20colony.json).

## Quick start

Run the verified infrastructure setup and smoke check:

```sh
make smoke
make migrate
make seed
```

With the default local port, verify the PHP-FPM response through Nginx:

```sh
curl --fail --silent --show-error http://127.0.0.1:8080/
```

The root route displays the mission-control uplink message:

```json
{"service":"colony-zero","message":"MISSION CONTROL UPLINK INITIALIZED"}
```

The JSON health routes are `GET /health/live` and `GET /health/ready`. Readiness currently confirms that Symfony can boot; it does not yet check PostgreSQL availability. `make migrate` applies the versioned schema to PostgreSQL. Local services bind to loopback. The generated `.env` contains development-only values and is ignored by Git.

Run the verified HTTP functional tests with:

```sh
make test-functional
make test-unit
make test-integration
make test-simulation
make test-mcp
```

The integration target creates and migrates the isolated `colony_zero_test` database before running repository and database-constraint checks. The main database is not reset.

`make seed` creates the fixed `peaceful-start` world and `outpost-7` colony when absent. Re-running it reports that the world exists and leaves its state unchanged.

## Colony Command Center

`make up` builds and serves the read-only React dashboard at [http://127.0.0.1:8080/command-center/](http://127.0.0.1:8080/command-center/). It reads the REST API from the same origin, refreshes colony state every 10 seconds, and never advances a turn. It does not send the command token to the browser or submit management actions.

For frontend development, run `make frontend-install` once, start the backend with `make up`, then run `make frontend-dev` in another terminal and open [http://127.0.0.1:5173/](http://127.0.0.1:5173/). Vite forwards `/api` requests to the local backend at `127.0.0.1:8080`.

To inspect and run the crisis scenarios, see [the scenario and mission-control commands](docs/development.md#scenarios-and-mission-control). Each run uses its own world key; scenario seeding does not reset an existing world.

Advance one turn from the console with an observed world version and a unique request key:

```sh
make tick WORLD=peaceful-start COLONY=outpost-7 VERSION=0 KEY=operator-1 FOOD=120
```

The command prints the server-calculated state, events, and resource flows. Use the returned version and a new key for the next turn. Repeating the exact request with the same key returns the saved result without advancing time twice. The application rejects stale versions and rolls back invalid actions. REST and MCP turn commands require the `COLONY_COMMAND_TOKEN` bearer token; the example value is for local development and must be replaced before sharing a deployment. Agents can change building priority or enablement, repair a building to condition 100 for `(100 - condition) × level` spare parts, and construct one building per turn using the refined metals listed for each type. Pass `REPAIRS="oxygen-generator-alpha"` to `make tick` to repair that building in a Console turn.

## Scope

The MVP is a modular PHP/Symfony application with PostgreSQL as its sole durable state store, a REST API, an MCP server, console commands, deterministic scenarios, and an optional n8n integration. It requires no external language model or paid service.

## Example agent requests

These are illustrative instructions an agent could receive; they are not recorded simulator responses:

- What is the current status of Outpost 7?
- Investigate the energy deficit and identify which buildings are operating below capacity.
- Estimate which resource will be depleted first if current production and consumption continue.
- Develop a recovery plan using the available resources and building management actions.

## Connect an MCP client

Use Streamable HTTP at `http://127.0.0.1:8080/mcp`. Read-only tools work without a token; set `COLONY_COMMAND_TOKEN` from `.env` in the client's `Authorization: Bearer <token>` header when it submits a turn. See the [MCP guide](docs/mcp.md) for tool, resource, and prompt details.

See [the roadmap](docs/roadmap.md), [game design](docs/game-design.md), and [architecture](docs/architecture.md).

REST observations, turn commands, and pagination are documented in [the API guide](docs/api.md). MCP observation, forecast, authorization, and action tools are documented in [the MCP guide](docs/mcp.md).
Follow the [agent-managed energy crisis demonstration](docs/agent-demo.md) to see an MCP client recover a scenario and restore normal production.
The n8n workflow exports and setup notes are documented in [the development guide](docs/development.md#external-n8n-workflows).
