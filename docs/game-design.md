# Game design

## Premise and player role

The game begins in fictional year 2187. A player or AI agent acts as commander of a remote colony. The simulation is useful without an AI model: compatible agents observe, plan, and issue commands, while the server owns every calculation and result.

The first playable slice focuses on one world and one colony. Additional colonies can be seeded as independent examples, but interplanetary trade, individual colonists, research trees, multiplayer, and spacecraft management are future extensions.

## The agent's management loop

The world advances in discrete turns. One turn is one fictional hour.

1. **Observe:** inspect stocks, production and consumption rates, power budget, buildings, morale, alerts, and history. Observation does not advance time.
2. **Plan:** choose an allocation for the next turn. The key explicit allocation is how many available food points go from storage to the canteen. The agent may also set bounded building priorities or enable/disable a building.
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
| Metals | Kilogram | None | Repairs and construction |

These are simplified game units, not claims of scientific accuracy. The food scale corresponds to 0.1 ration per colonist-hour; the water scale is stored as an integer deciliter so hourly calculations remain exact.

Each stock has a capacity. Production is capped at capacity; consumption and action costs cannot take a stock below zero. Any overflow is reported as a storage event and discarded for that turn.

## Canteen allocation and hunger

The agent submits `food_to_canteen` as an integer number of food points for the next turn. It cannot allocate more than the colony has after that turn's production. The engine calculates demand as `population × 10` points. It consumes the smaller of allocation and demand, leaving any excess allocation in storage. Under-allocation or insufficient inventory creates a food-shortage event and reduces morale.

The action selects a destination and an upper bound; it does not assert that people were fed. The server calculates the actual amount served and resulting morale. Water and oxygen demand are also derived from population and resolved by the server. Shortages never create negative stocks.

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

For an operating building, output is `floor(base_output × condition / 100)`, after any scheduled event modifier. Condition is an integer from 0 to 100. A building at zero condition is non-operational. Active buildings accumulate wear at the documented maintenance interval; powered workshops reduce wear but do not silently create repair materials.

The exact recipe constants are balance data and will be pinned with simulation tests when Phase 5 is implemented. The rules above define ordering and invariants so balance changes cannot change semantics accidentally.

## Turn resolution order

One database transaction resolves the following sequence:

1. Lock and load the current world, verify it is running, and compare the expected version.
2. Validate the agent's command and plan; apply accepted priority/enablement changes.
3. Apply scheduled events for the next tick.
4. Calculate generation and available battery discharge.
5. Allocate energy in deterministic priority order.
6. Calculate powered building output using current condition and event modifiers.
7. Add output within storage capacities and record overflow.
8. Calculate and consume greenhouse inputs, population oxygen/water demand, and the agent's canteen allocation. A greenhouse cannot use a resource it produces in that same turn unless a recipe explicitly defines that ordering.
9. Apply building wear, maintenance effects, morale, colony operational status, and threshold-based alerts.
10. Persist stocks, building state, command result, events, and the historical snapshot; increment tick and world version once.
11. Commit, then invalidate/update Redis projections and publish committed events.

If any validation, rule, or persistence step fails, the entire turn rolls back. Identical state, seed, scheduled events, and command sequence produce identical output.

## Morale, status, and alerts

Morale is an integer from 0 to 100. A fully supplied turn can recover one morale point; a shortage applies a documented penalty, with oxygen shortage more severe than food or water shortage. Penalties, recovery, and event thresholds are constants covered by simulation tests.

Alerts are created from state transitions or threshold crossings, not repeated unchanged every hour. Severity is `INFO`, `WARNING`, or `CRITICAL`. Oxygen shortfall, loss of habitat support, and repeated essential-resource failure are critical; a temporary deficit or capacity overflow is a warning; recovery and scheduled event transitions are informational. Exact thresholds are versioned balance rules, not model-generated judgments.

Population and morale never become negative, and MVP shortages do not simulate individual deaths. Critical events remain visible to agents so they can choose recovery actions.

## Scenarios

Seeded scenarios use fixed identifiers and seeds: `peaceful-start`, `energy-crisis`, `oxygen-shortage`, `solar-storm`, and `infrastructure-breakdown`. Each scenario defines its initial tick, population, stocks, buildings, scheduled events, objective, and optional evaluation criteria. Creating a scenario never silently overwrites an existing world.

The implemented `peaceful-start` seed creates world `peaceful-start` and colony `outpost-7` at tick 0, with 12 colonists and morale 75. Initial stocks are oxygen 1,800/5,000 units, water 3,000/10,000 deciliters, food 8,000/15,000 points, energy 1,000/3,000 units, and metals 600/5,000 kilograms (quantity/capacity). It creates one enabled, full-condition instance of each building type. Stable building keys and initial priorities are defined in `InitialColonySeeder`; lower numbers receive power first. Re-running the seed command leaves an existing world's state untouched. Production recipes and event schedules are introduced in later simulation phases.

## Agent trust boundary

Agents may inspect state and submit bounded intentions. They cannot directly set stock balances, claim production, edit population, execute SQL, invoke Redis commands, or bypass action validation. The simulation returns both the accepted plan and the actual calculated outcome.
