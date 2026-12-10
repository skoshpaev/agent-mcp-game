# MCP agent demonstration: recover an energy crisis

This walkthrough starts from a deterministic crisis, lets an MCP client inspect and manage it, and verifies the resulting forecast. It uses the official PHP MCP SDK through Symfony MCP Bundle; game state and turn history are stored in PostgreSQL.

## Start a fresh scenario

Start the local stack and prepare the schema if needed:

```sh
make smoke
make migrate
```

Create a uniquely named energy-crisis replay. The replay creates `energy-crisis-agent-demo` and resolves three baseline turns:

```sh
docker compose exec -T php php bin/console app:scenario:replay energy-crisis agent-demo --turns=3
```

The MCP server is available at `http://127.0.0.1:8080/mcp`. Connect any compatible Streamable HTTP client, then call `list_worlds`, `list_colonies`, and `get_colony_status` for `energy-crisis-agent-demo` / `outpost-7`. Use the reported world version for every action. `forecast_colony_turn` and `app:scenario:evaluate` are read-only.

The fixed baseline leaves a forecast power deficit. Before acting, evaluate the colony:

```sh
docker compose exec -T php php bin/console app:scenario:evaluate energy-crisis-agent-demo outpost-7
```

For the fresh replay, the forecast reports `NOT PASSED`: 36 energy units are unmet. A failed objective is a scenario result, not a transport or command failure.

## Submit an adaptive plan through MCP

Each accepted action advances one hour. The example below uses the initial version numbers from a fresh three-turn replay. In an MCP client, pass these objects as the `arguments` for `advance_colony_turn`; the client supplies the JSON-RPC envelope and session headers.

First, protect the life-support loads and reduce optional power use. Keep the canteen allocation at 120 food points for 12 colonists:

```json
{
  "world_key": "energy-crisis-agent-demo",
  "colony_key": "outpost-7",
  "expected_version": 3,
  "idempotency_key": "energy-rescue-1",
  "food_to_canteen": 120,
  "buildings": [
    {"key": "greenhouse-alpha", "enabled": false},
    {"key": "mining-facility-alpha", "enabled": false},
    {"key": "solar-array-alpha", "priority": 1}
  ]
}
```

Read the result, then evaluate again. In the verified run, the forecast deficit fell from 36 to 5 energy units. Build an additional solar array using the current version:

```json
{
  "world_key": "energy-crisis-agent-demo",
  "colony_key": "outpost-7",
  "expected_version": 4,
  "idempotency_key": "energy-rescue-2",
  "food_to_canteen": 120,
  "buildings": [
    {"key": "solar-array-beta", "type": "solar_array", "level": 1}
  ]
}
```

The new building costs 100 kg of metals and participates in that same turn. The next forecast passes all five objectives: oxygen, water, food, power for enabled buildings, and morale of at least 50.

Finally, restore greenhouse and mining production after the power reserve is stable:

```json
{
  "world_key": "energy-crisis-agent-demo",
  "colony_key": "outpost-7",
  "expected_version": 5,
  "idempotency_key": "energy-rescue-3",
  "food_to_canteen": 120,
  "buildings": [
    {"key": "greenhouse-alpha", "enabled": true},
    {"key": "mining-facility-alpha", "enabled": true}
  ]
}
```

The verified final state had all nine buildings powered, food production restored, morale 61, and no shortage events. Its next-turn forecast passed all five objectives with morale 62. A new MCP action requires the newly observed world version and a fresh idempotency key.

## Authorization and reproducibility

Set `COLONY_COMMAND_TOKEN` in `.env` and configure the MCP client to send `Authorization: Bearer <token>` for `advance_colony_turn`. Never put a real token in a prompt or a committed example. Read-only tools and forecasts do not require the token.

Use a new scenario run key for another demonstration. Scenario seeding never overwrites an existing world; repeating a run key resumes or returns its recorded idempotent replay. The action keys above are examples for that fresh run and must not be reused for different plans.
