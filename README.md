# COLONY ZERO

**Headless Space Colony Simulator**
**MCP-enabled AI Agent Playground**

> Mission Control uplink initialized.

Colony Zero is a fictional, turn-based colony management simulation. It is designed so any compatible AI agent can inspect the same authoritative colony state, submit a management plan, and let the server resolve the consequences.

## Agent turn loop

1. Read the colony state, inventories, buildings, alerts, and history.
2. Choose a plan, including how much food to send to the canteen and which buildings should receive power first.
3. Submit one validated turn action.
4. The simulation applies the plan and advances one fictional hour in a database transaction.
5. Read the resulting state and decide what to do next.

Observation requests never advance the game. The simulation, rather than the agent, calculates production, consumption, shortages, morale, alerts, and the next authoritative state.

## Project status

Repository foundation and Docker infrastructure are complete and pass local smoke checks. Symfony and colony gameplay are the next phases.

## Quick start

Run the verified infrastructure setup and smoke check:

```sh
make smoke
```

With the default local port, verify the PHP-FPM response through Nginx:

```sh
curl --fail --silent --show-error http://127.0.0.1:8080/
```

The current response is an infrastructure smoke response, not a game API:

```json
{"service":"colony-zero","status":"infrastructure-ready"}
```

Local services bind to loopback. The generated `.env` contains development-only values and is ignored by Git.

## Scope

The MVP is a modular PHP/Symfony application with PostgreSQL as durable game state, Redis for disposable projections and coordination, a REST API, an MCP server, console commands, deterministic scenarios, and an optional n8n integration. It requires no external language model or paid service.

See [the roadmap](docs/roadmap.md), [game design](docs/game-design.md), and [architecture](docs/architecture.md).
