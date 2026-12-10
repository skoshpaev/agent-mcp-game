# REST observation API

The read-only API is rooted at `/api/v1`. It reads current state, events, and snapshots directly from PostgreSQL. Observation calls do not advance the world.

## Endpoints

| Method and path | Purpose |
| --- | --- |
| `GET /api/v1/worlds` | List worlds in key order. |
| `GET /api/v1/worlds/{worldKey}/colonies` | List colonies in a world in key order. |
| `GET /api/v1/worlds/{worldKey}/colonies/{colonyKey}` | Read the current world, colony, inventory, and buildings. |
| `GET /api/v1/worlds/{worldKey}/colonies/{colonyKey}/events` | Read recent simulation events. |
| `GET /api/v1/worlds/{worldKey}/colonies/{colonyKey}/snapshots` | Read historical colony snapshots. |

Example:

```sh
curl --fail --silent --show-error \
  http://127.0.0.1:8080/api/v1/worlds/peaceful-start/colonies/outpost-7
```

The state response includes the world's `tick` and `version`, colony population and morale, each resource's quantity, capacity and latest per-turn flows, and every building's enabled state, condition, priority, and level. Agents use the returned version when submitting a turn.

## Pagination

All list and history endpoints accept `limit`, defaulting to 25 and capped at 100. The response includes `page.has_more` and `page.next_cursor`.

- Worlds and colonies use `after` with the last returned key, for example `?limit=25&after=peaceful-start`. URL-encode keys that contain reserved characters.
- Events use exclusive `before_id`, for example `?limit=25&before_id=81`.
- Snapshots use exclusive `before_tick`, for example `?limit=25&before_tick=20`.

Continue while `has_more` is true, passing the returned `next_cursor` to the same endpoint. Cursors are exclusive, so pages do not repeat the last item.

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

Unknown worlds and colonies return `404`. Invalid or out-of-range query parameters return `400` with code `invalid_query_parameter`. A page limit must be an integer from 1 to 100.
