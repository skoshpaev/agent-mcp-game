# Game design

## Premise and player role

The game begins in fictional year 2187. A player or AI agent acts as commander of a remote colony. The simulation is useful without an AI model: compatible agents observe, plan, and issue commands, while the server owns every calculation and result.

The first playable slice focuses on one world and one colony. Additional colonies can be seeded as independent examples, but interplanetary trade, individual colonists, research trees, multiplayer, and spacecraft management are future extensions.

## The agent's management loop

The world advances in discrete turns. One turn is one fictional hour.

1. **Observe:** inspect stocks, production and consumption rates, power budget, buildings, morale, alerts, and history. Observation does not advance time.
2. **Plan:** choose food for the canteen and optionally change up to 16 building settings or construct one building. Building settings let the agent enable or disable an existing building and set its power priority.
3. **Resolve:** submit one turn action. The server validates the plan, performs the power allocation, produces and consumes resources, updates condition and morale, records events and a snapshot, then advances the clock once.
4. **Reassess:** inspect the committed result and make the next decision from the new state.

An agent can make several observation calls before acting. Only the accepted turn action changes the game clock. Stale plans are rejected using the expected world version; retries return the prior result when the same idempotency key is used.

## Resource units

Authoritative amounts use integers. Fixed-point quantities name their scale explicitly; no floating-point accumulation is allowed.

| Resource | Stored unit | Population use | Other use |
| --- | --- | --- | --- |
| Oxygen | Oxygen unit | 1 unit per colonist per turn | Life support |
| Water | Deciliter (0.1 L) | 1 deciliter per colonist per turn | Greenhouse recipes |
| Food | Food point (0.01 ration) | 10 points per colonist per turn | Sent from storage to the canteen |
| Energy | Energy unit | None directly | Buildings draw their full per-turn requirement |
| Metals | Kilogram | None | Construction; repair costs are not implemented yet |

These are simplified game units, not claims of scientific accuracy. The food scale corresponds to 0.1 ration per colonist-hour; the water scale is stored as an integer deciliter so hourly calculations remain exact.

Each stock has a capacity. Production is capped at capacity; consumption and action costs cannot take a stock below zero. Any overflow is reported as a storage event and discarded for that turn.

## Canteen allocation and hunger

The agent submits `food_to_canteen` as an integer number of food points for the next turn. It cannot allocate more than the colony has after that turn's production. The engine calculates demand as `population × 10` points. It consumes the smaller of allocation and demand, leaving any excess allocation in storage. Under-allocation or insufficient inventory creates a food-shortage event and reduces morale.

The action selects a destination and an upper bound; it does not assert that people were fed. The server calculates the actual amount served and resulting morale. Water and oxygen demand are also derived from population and resolved by the server. Shortages never create negative stocks.

The turn service applies the food plan and building commands, resolves current recipes and population needs, updates the world version and tick, and persists the resulting stocks, building settings, morale, events, snapshot, and idempotency response in one transaction. Scheduled events, building wear, repairs, and threshold-based alerts are future mechanics.

## Buildings and power

The initial catalogue contains eight types:

| Building | Main role | Example inputs or outputs |
| --- | --- | --- |
| Habitat | Population capacity and habitation load | Capacity; energy demand |
| Solar Array | Primary energy generation | Energy output varies with condition and scheduled events |
| Battery Storage | Buffers generation and demand | Stored energy, charge/discharge limits |
| Oxygen Generator | Life support | Energy in; oxygen units out |
| Water Extractor | Life support and cultivation | Energy in; deciliters out |
| Greenhouse | Food production | Energy and water in; food points out |
| Mining Facility | Industrial materials | Energy in; kilograms of metals out |
| Maintenance Workshop | Infrastructure upkeep | Energy in; improves maintenance efficiency |

Building definitions hold recipes and limits; building instances hold colony, condition, state, priority, and level. Disabled buildings produce nothing. A building is powered only when the engine can supply its full requirement. Power is assigned by ascending numeric priority (1 is highest), then stable building identifier, so ties resolve deterministically. If generation is short, the battery discharges within its stored energy and per-turn limit before lower-priority buildings are denied power. Surplus generation charges batteries within capacity and charge limits.

For an operating building, output is `floor(base_output × condition / 100)`, after any scheduled event modifier. Condition is an integer from 0 to 100. A building at zero condition is non-operational. Each powered building loses one condition point after its turn; disabled and unpowered buildings do not wear. Repair restores a damaged building to condition 100 for `(100 - condition) × level` kg of metals and prevents wear for that turn. A continuously powered building therefore needs maintenance after 100 operating turns.

An agent can set an existing building's `enabled` value and/or `priority` (integer 1–100) in a turn. Lower priority numbers receive power first, with building key as the deterministic tie-breaker. A plan can contain at most 16 unique building keys. A repair command restores an existing building to condition 100 before power allocation and production. It costs `(100 - condition) × level` kilograms of metals, is charged before production, and the repaired building does not accrue wear during that turn. Repairing a full-condition building is rejected. A repair can share a command with enablement or priority changes, but not construction. A plan can construct at most one building in a turn by providing a new key, catalogue `type`, and level from 1 to 5. Construction costs 100 kg of metals per level, is paid before production, and the new building participates in that same turn's power allocation and recipes. A colony may contain at most 32 buildings. The snapshot records the resulting building configuration.

The initial balance values are integer amounts per level per turn:

| Building | Energy required | Input | Output | Battery transfer limit |
| --- | ---: | --- | --- | ---: |
| Habitat | 15 | — | — | — |
| Solar Array | 0 | — | 120 energy units | — |
| Battery Storage | 0 | — | — | 100 energy units |
| Oxygen Generator | 15 | — | 20 oxygen units | — |
| Water Extractor | 15 | — | 40 deciliters | — |
| Greenhouse | 30 | 20 deciliters of water | 150 food points | — |
| Mining Facility | 20 | — | 10 kilograms of metals | — |
| Maintenance Workshop | 10 | — | — | — |

Outputs are `floor(base output × level × condition / 100)`. Enabled buildings with condition above zero draw their full energy requirement multiplied by level; damaged condition reduces output but not the draw. The server first adds available solar generation and up to the battery's discharge limit, then considers loads in ascending priority and stable key order. A building runs only if its full energy requirement is available. Surplus solar energy charges storage up to the battery's charge limit and the energy stock capacity; remaining excess is discarded and reported.

Recipe inputs are checked against stock from the start of the turn, before any building output is added. A greenhouse cannot consume water extracted during that same turn. A powered recipe without enough input produces nothing and records an input-shortage event; its allocated energy is still consumed. These constants are balance data and are pinned by deterministic simulation tests.

## Turn resolution order

One database transaction resolves the following sequence:

1. Lock and load the current world, verify it is running, and compare the expected version.
2. Validate the agent's command and plan; apply priority/enablement changes and repairs, then charge repair and construction metals.
3. Apply any scheduled events for the next tick (none are currently configured).
4. Calculate generation and available battery discharge.
5. Allocate energy in deterministic priority order.
6. Calculate powered building output using current condition and event modifiers.
7. Add output within storage capacities and record overflow.
8. Calculate and consume greenhouse inputs, population oxygen/water demand, and the agent's canteen allocation. A greenhouse cannot use a resource it produces in that same turn unless a recipe explicitly defines that ordering.
9. Apply morale and colony status rules, then reduce the condition of each powered building by one point unless that building was repaired this turn.
10. Persist stocks, building state, command result, events, and the historical snapshot; increment tick and world version once.
11. Commit the resulting state, events, command record, and historical snapshot in PostgreSQL.

If any validation, rule, or persistence step fails, the entire turn rolls back. Identical state, seed, scheduled events, and command sequence produce identical output.

```mermaid
sequenceDiagram
    autonumber
    participant Transport as REST, MCP, or Console
    participant Turn as Turn application service
    participant DB as PostgreSQL
    participant Engine as Simulation engine
    Transport->>Turn: submit one bounded plan
    Turn->>DB: begin transaction and lock world
    DB-->>Turn: persisted state and expected version
    Turn->>Turn: validate plan and charge construction cost
    Turn->>Engine: resolve energy, production, consumption, and morale
    Engine-->>Turn: bounded stocks, events, and flows
    Turn->>DB: save result, event history, and snapshot
    Turn->>DB: increment tick and version; commit
    DB-->>Turn: committed state
    Turn-->>Transport: result for the agent's next observation
```

## Morale, status, and alerts

Morale is an integer from 0 to 100. If oxygen, water, and food demand are all met, morale recovers one point. An oxygen shortage costs 15 points, while a water or food shortage costs 5 each; penalties stack and morale is clamped to its bounds. These values and the matching `CRITICAL` oxygen and `WARNING` water/food events are covered by simulation tests.

Alerts are created from state transitions or threshold crossings, not repeated unchanged every hour. Severity is `INFO`, `WARNING`, or `CRITICAL`. Oxygen shortfall, loss of habitat support, and repeated essential-resource failure are critical; a temporary deficit or capacity overflow is a warning; recovery and scheduled event transitions are informational. Exact thresholds are versioned balance rules, not model-generated judgments.

Population and morale never become negative, and MVP shortages do not simulate individual deaths. Critical events remain visible to agents so they can choose recovery actions.

## Scenarios

Available deterministic starting scenarios are:

| Key | Initial condition | Objective |
| --- | --- | --- |
| `peaceful-start` | Healthy stocks, morale 75, and all eight buildings enabled at full condition. | Keep life support supplied and morale at or above 50. |
| `energy-crisis` | Empty battery stock and solar array condition 40. | Restore enough power for life support without a critical shortage. |
| `oxygen-shortage` | Empty oxygen stock and a disabled oxygen generator. | Restore oxygen production before the critical shortage worsens. |
| `solar-storm` | Empty battery stock and solar array condition 20. | Maintain life support through reduced solar output. |
| `infrastructure-breakdown` | Six oxygen units and six deciliters of water; the oxygen generator and water extractor have zero condition. | Restore oxygen and water before shortages further reduce morale. |

Every scenario begins at tick 0 with 12 colonists and the same eight building keys, except for the listed condition or enablement changes. `peaceful-start` begins with morale 75 and stocks of oxygen 1,800/5,000 units, water 3,000/10,000 deciliters, food 8,000/15,000 points, energy 1,000/3,000 units, and metals 600/5,000 kilograms (quantity/capacity). Scenario stocks and building overrides are defined in `ScenarioCatalog`; `ScenarioSeeder` writes them to PostgreSQL.

The solar-storm scenario represents storm damage as a fixed starting condition on the solar array. It does not schedule or simulate a changing weather event. Powered-building wear and repair actions are implemented. The maintenance workshop consumes power but does not currently reduce wear or repair costs. The scenario seed commands create a world only when its key is absent; they never reset or overwrite an existing world. Supplying a run key creates a separate world whose key is `<scenario>-<run-key>`.

`app:scenario:replay` runs a fixed, reproducible baseline plan: allocate up to 10 food points per colonist each turn and leave building settings unchanged. It accepts a total target of 1–24 turns and uses stable idempotency keys. Repeating the same scenario and run key returns the recorded turn results without applying a turn twice. Use a different run key for an independent replay.

`app:scenario:evaluate` is read-only. It forecasts one turn using the current affordable canteen allocation and checks oxygen, water, food, power, and a minimum morale of 50. Its result describes the forecast; it does not advance the colony.

## Agent trust boundary

Agents may inspect state and submit bounded intentions. They cannot directly set stock balances, claim production, edit population, execute SQL, or bypass action validation. The simulation returns both the accepted plan and the actual calculated outcome.
