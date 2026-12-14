# REST API

The API is rooted at `/api/v1`. Observation calls read current state, events, and snapshots directly from PostgreSQL and do not advance the world. An accepted turn command applies one management plan and advances the world once. Simulation events are alerts and incidents; per-turn resource production, consumption, and ending stock are recorded in snapshots. The command center combines both in Simulation Event Log.

## Endpoints

| Method and path | Purpose |
| --- | --- |
| `GET /api/v1/rulebook` | Read the complete Markdown game rulebook. |
| `GET /api/v1/worlds` | List worlds in key order. |
| `GET /api/v1/worlds/{worldKey}/colonies` | List colonies in a world in key order. |
| `GET /api/v1/worlds/{worldKey}/colonies/{colonyKey}` | Read the current world (including `environment.storm_active`), colony, inventory, and buildings. |
| `GET /api/v1/worlds/{worldKey}/colonies/{colonyKey}/events` | Read recent simulation alerts and incidents. |
| `GET /api/v1/worlds/{worldKey}/colonies/{colonyKey}/agent-actions` | Read recent MCP tool calls, including human-readable intent, outcome, and status. |
| `GET /api/v1/worlds/{worldKey}/colonies/{colonyKey}/snapshots` | Read historical colony snapshots, including each resource's production, consumption, and resulting stock per turn. |
| `POST /api/v1/worlds/{worldKey}/colonies/{colonyKey}/turns` | Submit one authorized management plan and resolve one turn. |
| `GET /api/v1/operator/settings` | Read baseline mission settings for the local command center. |
| `POST /api/v1/operator/missions` | Start a fresh isolated mission after explicit session-reset confirmation. |
| `DELETE /api/v1/operator/worlds/{worldKey}` | Permanently delete a world and all its colonies after exact-name confirmation. |
| `DELETE /api/v1/operator/worlds/{worldKey}/colonies/{colonyKey}` | Permanently delete one colony after exact-name confirmation. |

The command center is served at `/command-center/`. It reads colony data through the `GET` endpoints and can start a new isolated mission or delete a selected world or colony through local operator endpoints. Deletion requires typing the selected display name exactly. Deleting a colony removes its simulation history and related agent action records; deleting a world removes all of its colonies and related records. These endpoints are not exposed through MCP. The command center cannot advance a game turn.

## How an agent selects a world and colony

MCP does not automatically inherit the world and colony selected in the command center. An agent calls `list_worlds` to see available worlds, then calls `list_colonies` with the chosen `world_key`. The agent or its workflow supplies those keys to status, forecast, and turn tools. A workflow can pin keys in its prompt or choose them dynamically from the list results. Starting a new mission creates a new world and colony key; update the agent workflow's target keys before resuming it.

## Start a new mission

The settings endpoint returns the baseline recipe and weather configuration. The command center loads these values and lets the player tune building energy use, resource inputs and outputs, battery transfer, and deterministic storm and meteorite schedules. It does not edit the starting colonists.

Before starting, the command center tells the player to stop agent workflows, clear their previous conversation or memory, and reconnect them to the new world and colony. It cannot clear memory held by n8n or an AI provider. The player confirms this by choosing “Yes, start new mission”; the REST request must include `agent_sessions_cleared: true`. This flag acknowledges the warning; it is not a credential and the server cannot verify external agent sessions. The MCP server does not expose these operations. Docker Compose binds the local web service to loopback.

The mission endpoint creates a new scenario run and never overwrites or deletes an existing save. Each run key must be unique; retrying the same request returns the existing run without changing it. The new mission stores a validated copy of the submitted settings; future changes affect only new missions.

```sh
curl --fail --silent --show-error \
  -H 'Content-Type: application/json' \
  --data '{"scenario":"peaceful-start","run_key":"player-run-20261212-1","agent_sessions_cleared":true,"settings":{"recipes":{"greenhouse":{"outputs":{"medicinal_plants":1}}},"weather":{"storm_probability_percent":25}}}' \
  http://127.0.0.1:8080/api/v1/operator/missions
```

`scenario` must name a catalog scenario. `run_key` must be a lowercase slug of at most 32 characters. `agent_sessions_cleared` must be `true`; otherwise, the mission is not created. `settings` is optional; omitted settings use the baseline returned by `GET /api/v1/operator/settings`. The server rejects unknown recipe, resource, or weather fields, non-integer or out-of-range values, and invalid storm windows. Each probability is applied once per configured event cycle using a stable hash of the world key, event type, and cycle number. Mission requests are bounded to 16,384 bytes. The response returns the new world and colony keys. For operator-created missions, display names are generated from the world key, so retrying the same run keeps the same names while separate missions receive varied, collision-checked names. The initial state is seeded with that scenario's starting resources and buildings.

Example:

```sh
curl --fail --silent --show-error \
  http://127.0.0.1:8080/api/v1/worlds/peaceful-start/colonies/outpost-7
```

The state response includes the world's `tick` and `version`, living-colonist population, morale, each colonist's stable key, name, profile, backstory, profession, health, psychological condition, and derived status, each resource's quantity, capacity and latest per-turn flows, and every building's enabled state, condition, priority, and level. Agents use the returned version when submitting a turn. Colonists are sorted by stable key. Population is counted from colonist records with health above zero.

## Pagination

All list and history endpoints accept `limit`, defaulting to 25 and capped at 100. The response includes `page.has_more` and `page.next_cursor`.

- Worlds and colonies use `after` with the last returned key, for example `?limit=25&after=peaceful-start`. URL-encode keys that contain reserved characters.
- Events use exclusive `before_id`, for example `?limit=25&before_id=81`.
- Agent actions use exclusive `before_id`, for example `?limit=25&before_id=81`.
- Snapshots use exclusive `before_tick`, for example `?limit=25&before_tick=20`.

Continue while `has_more` is true, passing the returned `next_cursor` to the same endpoint. Cursors are exclusive, so pages do not repeat the last item.

## Agent action log

The agent action endpoint records calls to the seven registered MCP tools, including read-only observations, forecasts, successful turn submissions, and rejected turn submissions. A record is created before the tool runs and then marked `succeeded` or `failed`; an interrupted request can therefore remain `started`. The colony view includes its own tool calls and unscoped setup calls such as listing worlds and colonies. Each item includes a readable intent description, sanitized tool arguments, result or error summary, timestamps, and an optional short hash of the MCP session identifier. Authorization headers and credential-like arguments are never stored. MCP protocol discovery, resource and prompt reads, unknown tool names, and calls rejected by schema validation before a tool runs are outside this tool-call log. Simulation events remain available separately at `/events`.

## Submit a turn

Set `COLONY_COMMAND_TOKEN` in the local environment. The example value in `.env.example` is for local development only. Send it as a bearer token. Use the current `world.version` from a state observation and a new `idempotency_key` for each intended action:

The turn endpoint still accepts the prototype command fields and building catalogue while Phase 20 replaces them with the Planetbase-inspired action set. Consult `docs/roadmap.md` for implemented functionality; the new target rules in `docs/game-design.md` do not imply every command is already available.

```sh
curl --fail --silent --show-error \
  -H "Authorization: Bearer ${COLONY_COMMAND_TOKEN}" \
  -H 'Content-Type: application/json' \
  --data '{
    "expected_version": 0,
    "idempotency_key": "agent-turn-1",
    "food_to_canteen": 120,
    "buildings": [
      {"key": "greenhouse-alpha", "priority": 1, "enabled": true},
      {"key": "solar-array-beta", "type": "solar_array", "level": 1}
    ]
  }' \
  http://127.0.0.1:8080/api/v1/worlds/peaceful-start/colonies/outpost-7/turns
```

`expected_version` is a non-negative integer. `idempotency_key` is 1–64 safe ASCII characters. `food_to_canteen` is required and is measured in food points. `buildings` is optional and accepts at most 16 unique building commands. For an existing building, set `enabled`, `priority` (1–100, lower numbers receive power first), or both. Set `repair` to `true` to restore that building to full condition. Repair requires `(100 - condition) × level` spare parts, charged before production; a repaired building does not accrue wear during that turn. Repairing a building already at full condition or at zero condition is rejected. A building that reaches zero condition is removed at the end of the turn and appears in the `buildings.destroyed` result with a `building_destroyed` event. For construction, provide a new `key`, supported `type`, and optional `level` (1–5). Construction requires every resource listed for that building in `docs/game-design.md`, multiplied by level; the Starport requires both refined metal and bioplastic. At most one building may be constructed per turn, and a colony may contain at most 32 buildings. New buildings can operate during the turn in which they are built. Construction requirements are checked before any are deducted; insufficient stock rejects and rolls back the entire turn.

`food_to_canteen` is a serving target measured in food points. The server composes fresh meals from available vegetables, grain, and artificial meat in maximum-diversity order, then uses stored food points for any remaining target; an ingredient shortage serves a partial amount and is recorded as a food shortage. One food point consumes 1 g of every ingredient in that portion.

The whole plan is validated and resolved in one PostgreSQL transaction. An accepted action stores its resulting state, event list, building-inclusive snapshot, and response, including a `buildings.condition` map of resulting condition by building key. Repeating the same payload with the same world-scoped key returns the saved response without another turn. Reusing that key for another payload is rejected.

## Errors

Errors use a stable JSON shape:

```json
{
  "error": {
    "code": "world_not_found",
    "message": "World \"missing-world\" was not found."
  }
}
```

Unknown worlds and colonies return `404`. Invalid or out-of-range query parameters return `400` with code `invalid_query_parameter`. A page limit must be an integer from 1 to 100. Turn requests return `401` without a valid bearer token, `400` for malformed JSON, `409` for stale versions or conflicting idempotency keys, and `422` for invalid plans or insufficient repair or construction resources. Unsupported content types return `415`; request bodies over 65,536 bytes return `413`.
