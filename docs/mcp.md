# MCP server

Colony Zero exposes a Model Context Protocol (MCP) server over Streamable HTTP at `http://localhost:8080/mcp`. The local Docker setup accepts `localhost`, `127.0.0.1`, and `host.docker.internal` for clients running in Docker Desktop containers. Keep this list explicit; do not disable host validation. Observation and forecast tools are read-only. The turn-action tool requires the same bearer token as REST commands.

To connect a compatible MCP client, choose Streamable HTTP and use `http://127.0.0.1:8080/mcp` as the local server URL. The client performs protocol initialization and capability discovery; no model-provider key is required. Set `COLONY_COMMAND_TOKEN` in `.env` and configure the client to send `Authorization: Bearer <token>` when it invokes `advance_colony_turn`. Read-only observations, history, forecasts, resources, and prompts do not require the token.

## Available tools

`list_worlds(limit, after_key)` and `list_colonies(world_key, limit, after_key)` discover worlds and colonies with bounded keyset pagination.

`get_colony_status(world_key, colony_key)` returns the current world tick and version, the count of living colonists, morale, all individual colonist profiles and condition, resource stocks and flows, and building settings. Each colonist includes a stable key, name, profile, backstory, profession, health, psychological condition, and derived status. Energy stock and flows are included in the resource map. Event history includes warning and critical severity information.

`get_colony_events(world_key, colony_key, limit, before_id)` reads recent simulation events. `get_colony_history(world_key, colony_key, limit, before_tick)` reads saved turn snapshots.

`forecast_colony_turn(world_key, colony_key, food_to_canteen)` is a read-only next-hour forecast. It returns estimated stock changes, power allocation, resulting building condition, food served and diversity bonus, morale, and events without saving anything or advancing the clock. Food is composed by the server from available vegetables, grain, and artificial meat, then topped up from stored food points.

`advance_colony_turn(world_key, colony_key, expected_version, idempotency_key, food_to_canteen, buildings)` advances exactly one hour. `food_to_canteen` is a target for the number of food points to serve; the server composes the meal using the colony's pantry and applies the diversity bonus to psychological recovery. The tool schema limits inputs, and the shared game service performs final validation and resolution.

The read-only rulebook and colony status describe the current rules and colonists. Agents should use live tool schemas and the server's reported inventory rather than guessing recipe output or meal composition.

The first client invocation discovers the tool through the MCP protocol, then calls it:

1. Initialize the connection and negotiate a supported protocol revision.
2. Read the `colony://rulebook` resource and, when role guidance is useful, list prompts.
3. List tools and inspect their input schemas.
4. Call `list_worlds`, then `list_colonies` with the selected world key.
5. Call `get_colony_status`, and optionally inspect events or history.
6. Alternatively, read `colony://worlds/{world_key}/colonies/{colony_key}/status` for the current state of a known colony.
7. Call `forecast_colony_turn` with a proposed food allocation to preview one hour under current building settings.
8. Call `advance_colony_turn` with the current version, a new idempotency key, food allocation, and optional building commands.

An n8n AI Agent example that follows a one-turn-per-invocation contract is available as [`Space colony.json`](../Space%20colony.json). Its export and connection setup are described in the [development guide](development.md#external-n8n-workflows). The workflow can invoke the agent repeatedly on its own schedule, so stop it when the mission ends or before changing missions.

Run the local MCP protocol check with `make test-mcp`. It initializes a client session; discovers tools, resources, a resource template, and prompts; reads the rulebook and colony status; rejects invalid schemas and an unauthenticated action; proves observations and forecasts leave the world tick unchanged; advances one authorized turn; and proves an identical retry does not advance twice. `php bin/console debug:mcp` lists the registered capabilities.

## Rulebook and role prompts

The read-only `colony://rulebook` resource serves the target rules and implementation status from `docs/game-design.md`. The `colony_status` resource template returns the current persisted state as JSON at `colony://worlds/{world_key}/colonies/{colony_key}/status`. Five prompts are available: `colony_commander`, `colony_engineer`, `colony_resource_manager`, `colony_crisis_manager`, and `colony_evaluator`. Each takes `world_key` and `colony_key` and gives the selected role a bounded task and the relevant MCP workflow. Prompts guide the agent; they do not call tools or change state.

## Configuration

The MCP HTTP route is configured in `config/packages/mcp.yaml` and imported by `config/routes/mcp.yaml`. The registry is limited to the application's `App\Mcp\` services. STDIO transport is disabled. The bundle's default file-backed MCP session store holds protocol state only; it does not contain authoritative game data. PostgreSQL remains the only game-state store.

The implementation uses the official PHP MCP SDK and its Symfony integration: `symfony/mcp-bundle` 0.15.0, `mcp/sdk` 0.9.0, and `nyholm/psr7` 1.8.3. The bundle's Composer metadata requires SDK `^0.9`; the newer SDK 0.10 is outside that compatible range, so both direct and transitive requirements are pinned accordingly. The [SDK](https://github.com/modelcontextprotocol/php-sdk) and [bundle](https://symfony.com/doc/current/ai/bundles/mcp-bundle.html) are experimental before their 1.0 releases. The official bundle uses the official PHP SDK; Colony Zero does not implement its own MCP protocol.

## Security and next steps

Set `COLONY_COMMAND_TOKEN` in `.env` and configure the MCP client to send `Authorization: Bearer <token>` when calling `advance_colony_turn`. Read-only tools do not require the token. Each accepted action checks the expected version and idempotency key through the same PostgreSQL transaction service as REST. The local host allowlist is not remote transport security; do not expose the endpoint publicly without HTTPS and an appropriate authentication setup.
