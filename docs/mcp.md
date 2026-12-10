# MCP server

Colony Zero exposes a Model Context Protocol (MCP) server over Streamable HTTP at `http://localhost:8080/mcp`. The local Docker setup accepts `localhost` and `127.0.0.1`; remote hostnames are not enabled. Observation and forecast tools are read-only. The turn-action tool requires the same bearer token as REST commands.

## Available tools

`list_worlds(limit, after_key)` and `list_colonies(world_key, limit, after_key)` discover worlds and colonies with bounded keyset pagination.

`get_colony_status(world_key, colony_key)` returns the current world tick and version, colony population and morale, all resource stocks and flows, and building settings. Energy stock and flows are included in the resource map. Event history includes warning and critical severity information.

`get_colony_events(world_key, colony_key, limit, before_id)` reads recent simulation events. `get_colony_history(world_key, colony_key, limit, before_tick)` reads saved turn snapshots.

`forecast_colony_turn(world_key, colony_key, food_to_canteen)` simulates the next hour using current buildings and the proposed food allocation. It returns estimated stock changes, power allocation, food served, morale, and events without saving anything or advancing the clock. It does not include future scheduled events, which are not yet implemented.

`advance_colony_turn(world_key, colony_key, expected_version, idempotency_key, food_to_canteen, buildings)` applies one authorized management plan and advances exactly one hour. `buildings` may contain up to 16 unique settings or construction commands. The tool schema limits food allocation and building-command values; the shared game services perform final validation and resolution.

The first client invocation discovers the tool through the MCP protocol, then calls it:

1. Initialize the connection and negotiate a supported protocol revision.
2. List tools and inspect their input schemas.
3. Call `list_worlds`, then `list_colonies` with the selected world key.
4. Call `get_colony_status`, and optionally inspect events or history.
5. Call `forecast_colony_turn` with a proposed food allocation to preview one hour under current building settings.
6. Call `advance_colony_turn` with the current version, a new idempotency key, food allocation, and optional building commands.

Run the local MCP protocol check with `make test-mcp`. It initializes a client session, discovers all tools, rejects invalid schemas, proves reads and forecasts leave the world tick unchanged, rejects an unauthenticated action, advances one authorized turn, and proves an identical retry does not advance twice. `php bin/console debug:mcp` lists the registered capabilities.

## Configuration

The MCP HTTP route is configured in `config/packages/mcp.yaml` and imported by `config/routes/mcp.yaml`. The registry is limited to the application's `App\Mcp\` services. STDIO transport is disabled. The bundle's default file-backed MCP session store holds protocol state only; it does not contain authoritative game data. PostgreSQL remains the only game-state store.

The implementation uses the official PHP MCP SDK and its Symfony integration: `symfony/mcp-bundle` 0.15.0, `mcp/sdk` 0.9.0, and `nyholm/psr7` 1.8.3. The bundle's Composer metadata requires SDK `^0.9`; the newer SDK 0.10 is outside that compatible range, so both direct and transitive requirements are pinned accordingly. The [SDK](https://github.com/modelcontextprotocol/php-sdk) and [bundle](https://symfony.com/doc/current/ai/bundles/mcp-bundle.html) are experimental before their 1.0 releases. The official bundle uses the official PHP SDK; Colony Zero does not implement its own MCP protocol.

## Security and next steps

Set `COLONY_COMMAND_TOKEN` in `.env` and configure the MCP client to send `Authorization: Bearer <token>` when calling `advance_colony_turn`. Read-only tools do not require the token. Each accepted action checks the expected version and idempotency key through the same PostgreSQL transaction service as REST. The local host allowlist is not remote transport security; do not expose the endpoint publicly without HTTPS and an appropriate authentication setup.
