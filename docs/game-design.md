# Game design

## Active ruleset

Colony Zero is a headless, turn-based colony survival simulation inspired by [Planetbase](https://store.playstation.com/en-au/product/EP2502-CUSA09873_00-MADWPLANETBASE00). The PlayStation Store describes Planetbase as a strategy game about keeping settlers supplied with oxygen, food, and water while they gather energy, mine metal, grow food, and establish a self-sufficient outpost. This document is the human- and agent-readable rulebook for the active game. The server is authoritative; `docs/roadmap.md` records implementation and verification history.

There is no visual map, placement grid, or construction animation. An authorized MCP, REST, or Console build command names a building and the server constructs it immediately if the required resources are in stock. A turn can construct at most one building, a colony can contain at most 32 buildings, and building levels range from 1 to 5. Construction and every other accepted management action resolve one fictional hour. Observation remains read-only.

The simulation is deterministic. PostgreSQL stores the authoritative world, colonies, individual colonists, stocks, buildings, events, snapshots, and idempotency records. The agent submits intentions; Symfony validates and resolves all game effects.

## Objectives and failure

- The agent wins when it constructs a Starport.
- The agent loses when every colonist in the colony is dead.
- A colony cannot continue advancing after either terminal outcome.
- A meteorite can destroy a building, but cannot kill or injure colonists.
- A storm increases Wind Turbine output according to the documented integer multiplier.

## Initial colony

A new `Peaceful Start` save begins with 12 colonists and no buildings. The colony has 864 oxygen units, 1,000 deciliters of water, 8,640 food points, 1,000 energy units, and 1,300 kilograms of refined metal. All other resource stocks, including iron ore and bioplastic, start empty. Oxygen, water, and food provide roughly three days of survival without production. The refined-metal starter reserve covers a complete bootstrap chain—Airlock, Solar Array, Canteen, Oxygen Generator, Water Extractor, Bio-Dome, Greenhouse, Lab, Mining Facility, and Processing Plant—if spent only on those buildings. Each turn can construct at most one building.

At 10 points per colonist per turn, 8,640 stored food points cover 72 turns for 12 colonists if the full demand is allocated. Stored food is an emergency supply of standard rations. A turn is one fictional hour. Existing seeded saves are preserved; the empty state applies to newly created worlds.

## Colonists

Each colonist is an independently persisted character with a stable identity, profile, backstory, profession, physical health, and psychological condition/status. Health and psychological condition use bounded integer values from 0 to 100. Condition 60–100 is `stable`, 30–59 is `strained`, and 0–29 is `critical`; health zero overrides the psychological category with `deceased`. Death is terminal for that character. Population shown in observations is derived from living colonists, not independently edited by an agent.

Professions determine which production and service jobs a colonist can staff. The supported job families are workers, biologists, engineers, medics, and guards. A colonist with health below 40 or psychological condition below 30 is unavailable for all work; health 40 and psychological condition 30 are eligible. Ineligible colonists remain alive and continue to consume survival resources, but do not staff production or service buildings. Eligible workers contribute a health productivity coefficient equal to health / 100: a staffed worker at 60 health contributes 60% of one building level's resource output. For multi-level buildings, the coefficients of assigned workers are summed; recipe inputs scale with the same coefficient and round up to whole units, while resource output rounds down. Building power demand is unchanged. Health does not scale service effects. Psychological condition currently gates work at 30 but has no gradual productivity coefficient. The agent cannot set health or psychological condition directly.

### Individual survival

Each living colonist needs 1 oxygen unit, 1 deciliter of water, and 10 food points per turn. One full fresh ration is 100 g each of vegetables, grain, and artificial meat (100 food points). The canteen automatically composes as many requested food points as possible from available ingredients, prioritizing three-ingredient meals, then two-ingredient meals, then single-ingredient meals. Each food point uses 1 g of every ingredient in that meal. Stored food points are served as standard rations after fresh ingredients and do not add a diversity bonus. The agent's `food_to_canteen` allocation caps food served for that turn; any unfilled demand becomes a shortage. Available oxygen, water, and served food are shared evenly; any remainder rotates by tick and colonist key so a fixed individual is not always shorted first.

When oxygen, water, and the full food demand are met, colonists recover the usual psychological-condition points plus a diet-diversity bonus: meals using one ingredient add 0, two ingredients add 1, and all three add 2 points for that turn. The bonus is averaged across food served and truncated down, so mixed meals or stored rations can reduce it. The existing 100-point psychological-condition ceiling still applies.

Oxygen is critical: if the colony cannot serve the full oxygen demand for a turn, every colonist dies immediately, even if the shortage is only one unit. If the full demand is served, colonists survive that turn even when the oxygen store reaches zero afterward. Missing water costs 15 health and 5 psychological-condition points. Each missing food point costs 1 health for every 2 missing points, rounded up; any food deficit also costs 5 psychological-condition points. A colonist with all needs met regains 1 psychological-condition point. Health and psychological condition never fall below zero. A colonist who dies remains in the colony record. Death events are recorded. Colony morale is the integer average psychological condition among living colonists, or zero when none remain.

The campaign is defeated when no colonists remain alive. Constructing a Starport wins the campaign. Starport victory takes precedence if it is constructed on the same turn the final colonist dies. A terminal world rejects further turn commands.

## Buildings

At least one Airlock must be constructed before the colony can operate any building. Until then, buildings remain visible but do not receive staff, consume power or recipe inputs, produce resources, provide services or capacity, or prevent resource spoilage. The simulation records an `airlock_required` warning each turn until an Airlock exists; its amount is the number of other buildings currently blocked. Once an Airlock exists, building operation follows the normal enabled, condition, staffing, power, and input rules.

The catalogue has two groups. Building names below are stable API concepts; snake-case identifiers are used in commands. The descriptions are the Colony Zero requirements supplied by the project owner.

### Base modules

| Building | Role |
| --- | --- |
| Airlock | Only surface entrance and exit for the pressurized base. |
| Connection | Sealed passage that joins base modules and carries oxygen, water, and power. |
| Oxygen Generator | Produces breathable air; consumes power and water. |
| Canteen | Provides drinking water, prepared meals, and television-based morale recovery. |
| Bio-Dome | Lets biologists grow vegetables and grain for fresh rations and produces starch. |
| Dorm | Shared bunks provide high-capacity sleeping space. |
| Cabin | Private one-person room; restores rest faster than a dorm bunk. |
| Sick Bay | Medics treat injury, radiation exposure, and illness using medical kits. |
| Storage | Protects stored materials from outdoor spoilage and increases resource capacity. |
| Processing Plant | Workers refine iron ore into metal and starch into bioplastic. |
| Factory | Engineers produce spare parts. |
| Lab | Biologists synthesize meat and make medical kits from medicinal plants. |
| Control Center | Operates the power grid and enables colony-wide anti-meteor defense. |
| Bar | Drinks and arcade machines restore psychological well-being. |
| Multi-Dome | Large recreation complex that improves mood and health through sport, plants, and rest areas. |

### Exterior structures

| Building | Role |
| --- | --- |
| Solar Panel | Generates 120 energy per level per hour between 06:00 and 17:59 at 1 AU; output follows inverse-square distance scaling. |
| Wind Turbine | Generates power from wind, including during the night and storms on windy worlds. |
| Power Collector | Stores surplus energy for night or calm periods. |
| Water Extractor | Pumps groundwater for life support, cultivation, and drinking fountains. |
| Water Tank | Stores water for droughts or power shortages. |
| Mine | Workers extract iron ore from a rocky deposit. |
| Landing Pad | Provides a touchdown point for the scenario's initial arrival; no later ships arrive. |
| Starport | Records campaign victory when constructed; it does not trigger another arrival. |
| Radio Antenna | Has no arrival effect in the single-landing campaign. |
| Anti-Meteor Laser | Automatically intercepts meteorites across the colony when operated from a Control Center. |
| Lightning Rod | Protects exterior structures from lightning on storm worlds and routes discharge energy to batteries. |

The simulation does not ask for coordinates or render a base. Every constructed building is attached to colony-wide utility stocks for power, water, and oxygen. Connections are recorded as buildings but do not gate access to those shared stocks; there is no spatial layout or network segmentation. Mines assume an accessible iron deposit in each scenario. Staff assignments and staffing shortages are Phase 21 behavior.

The command schema also accepts several compatibility building types in addition to the catalogue above. Their current effects are listed so clients do not infer behavior from their names:

| Compatibility type | Metal required per level | Current effect |
| --- | ---: | --- |
| Habitat | 100 kg | Consumes 15 energy per hour; does not add living capacity or provide a service. |
| Solar Array | 100 kg | Produces 120 energy per level every hour; unlike Solar Panel, it does not follow the daylight cycle. |
| Battery Storage | 100 kg | Transfers up to 100 energy per level between the energy stock and buildings; does not add storage capacity. |
| Mining Facility | 100 kg | Consumes 20 energy and produces 10 kg iron ore per level per hour without Worker staffing. It does not produce refined metal. |
| Maintenance Workshop | 100 kg | Consumes 10 energy per hour; has no production or repair effect. Repairs are turn actions and spend spare parts. |
| Greenhouse | 100 kg | Consumes 30 energy and 20 deciliters of water; produces 100 g medicinal plants (0.1 kg) per hour without a profession assignment. |

These types remain accepted by the MCP turn schema. The names above describe their implemented effects, including where those effects differ from the main building catalogue.

## Resources and production

All authoritative quantities are non-negative integers with explicit storage capacities. The ruleset includes:

| Resource key | Stored unit |
| --- | --- |
| `oxygen` | Oxygen unit |
| `water` | Deciliter |
| `food` | Stored standard-ration food point (0.01 ration) |
| `energy` | Energy unit |
| `metals` | Kilogram of refined metal |
| `vegetables` | Gram |
| `grain` | Gram |
| `artificial_meat` | Gram |
| `starch` | Kilogram |
| `iron_ore` | Kilogram |
| `bioplastic` | Kilogram |
| `spare_parts` | Item |
| `medicinal_plants` | Gram (1 kg = 1,000 units) |
| `medical_kits` | Item |

New raw-material and manufactured-resource stocks start empty with a capacity of 5,000 units each. Medicinal plants are stored in grams and have a base capacity of 5,000,000 g (5,000 kg). Recipe quantities, power draws, staffing, and construction resource requirements are balance data; each will be versioned in the code and recorded here before its feature is marked complete.

### Construction resource requirements

Construction consumes the listed resources from the colony's stock. All buildings require refined metal; the Starport also requires bioplastic. Requirements scale with building level. There is no currency or exchange with other parties.

| Building | Construction resources required per level |
| --- | ---: |
| Airlock | 100 kg metal |
| Connection | 50 kg metal |
| Oxygen Generator | 100 kg metal |
| Canteen | 150 kg metal |
| Bio-Dome | 150 kg metal |
| Dorm | 150 kg metal |
| Cabin | 100 kg metal |
| Sick Bay | 150 kg metal |
| Storage | 200 kg metal |
| Processing Plant | 250 kg metal |
| Factory | 300 kg metal |
| Lab | 150 kg metal |
| Control Center | 300 kg metal |
| Bar | 150 kg metal |
| Multi-Dome | 250 kg metal |
| Solar Panel | 100 kg metal |
| Wind Turbine | 150 kg metal |
| Power Collector | 100 kg metal |
| Water Extractor | 100 kg metal |
| Water Tank | 100 kg metal |
| Mine | 150 kg metal |
| Landing Pad | 300 kg metal |
| Starport | 2,000 kg metal and 1,000 kg bioplastic |
| Radio Antenna | 100 kg metal |
| Anti-Meteor Laser | 350 kg metal |
| Lightning Rod | 100 kg metal |

### Construction requirements and operating rates

Construction resources are removed from stock when a building is created. The Starport is deliberately a late-game objective: its metal and bioplastic costs exceed the Peaceful Start reserve, so the colony must first establish production from iron ore and starch. A failed construction does not consume resources or advance the turn. Repairs consume `(100 - condition) × level` spare parts before production and restore the building to full condition; construction continues to consume refined metals. A building whose condition reaches zero is destroyed, removed from the colony, and recorded as a `building_destroyed` event; zero-condition buildings cannot be repaired. Operating rates are per building level per fictional hour and use integer units. Building condition scales production using the simulator's existing integer rule. These recipes are the baseline for a new mission; an operator may override energy use, recipe inputs and outputs, battery transfer, and condition loss before starting it. Powered buildings lose the configured number of condition points per operating hour (default 1); disabled or unpowered buildings do not wear, and repairs skip wear for that turn. Condition loss is an integer from 0 to 100. Construction costs and colonist profiles are not operator-editable.

### Mission presets

The new-mission panel offers four starting profiles. Each profile copies the current baseline settings into the editable mission form; subsequent edits are saved with the new world. Presets do not alter colonist profiles, the starting population, or construction costs.

| Preset | Production | Storms | Meteorites | Building condition loss per operating hour |
| --- | --- | --- | --- | ---: |
| Standard | Baseline recipes | Baseline schedule | Baseline schedule | 1 |
| Easy Start | 150% of each recipe output | Disabled | Disabled | 0 |
| Storm World | Baseline recipes | Every 48 hours, 24 hours long; Wind Turbine output is multiplied by 5 | Every 96 hours, beginning at hour 96 | 2 |
| Harsh Frontier | 50% of each recipe output | Every 72 hours, 18 hours long | Every 72 hours, beginning at hour 72 | 8 |

The storm and meteorite chances in the two hazard presets are 100% per configured period. Weather remains deterministic for each world's seed and settings.

| Building | Metal required per level | Operating rate per level |
| --- | ---: | --- |
| Oxygen Generator | 100 kg metal | Consumes 15 energy and 10 deciliters of water; produces 20 oxygen per hour. |
| Solar Panel | 100 kg metal | Generates 120 energy per level per daylight hour at 1 AU. |
| Wind Turbine | 150 kg metal | Generates 80 energy per hour in neutral weather. |
| Power Collector | 100 kg metal | Charges or discharges up to 100 energy per hour; it does not create energy. |
| Water Extractor | 100 kg metal | Consumes 15 energy and produces 40 deciliters of water per hour. |
| Water Tank | 100 kg metal | Adds 2,500 deciliters of water capacity per level. |
| Storage | 200 kg metal | Adds 1,000 capacity units per level to each listed resource stock. |
| Canteen | 150 kg metal | Consumes 10 energy per hour; provides water and allocated food service while powered and staffed. |
| Greenhouse | 100 kg metal | Consumes 30 energy and 20 deciliters of water; produces 100 g medicinal plants (0.1 kg) per hour. |
| Bio-Dome | 150 kg metal | Consumes 30 energy and 20 deciliters of water; produces 20,000 g vegetables, 20,000 g grain, and 10 kg starch per hour. |
| Dorm | 150 kg metal | Consumes 5 energy per hour; restores 1 psychological-condition point per level. |
| Cabin | 100 kg metal | Consumes 5 energy per hour; restores 2 psychological-condition points per level. |
| Sick Bay | 150 kg metal | Consumes 15 energy per hour; treats one living colonist per level with a medical kit, restoring 10 health. |
| Processing Plant | 250 kg metal | Consumes 20 energy, 4 kg iron ore, and 3 kg starch; produces 4 kg refined metal and 3 kg bioplastic per hour. |
| Factory | 300 kg metal | Consumes 30 energy, 4 kg refined metal, and 2 kg bioplastic; produces 2 spare parts per hour. |
| Lab | 150 kg metal | Consumes 15 energy and 2 kg medicinal plants; produces 4,000 g artificial meat and 1 medical kit per hour. |
| Control Center | 300 kg metal | Consumes 20 energy per hour and enables the colony-wide Anti-Meteor Laser defense. |
| Bar | 150 kg metal | Consumes 10 energy per hour; restores 3 psychological-condition points per level. |
| Multi-Dome | 250 kg metal | Consumes 40 energy per hour; restores 4 psychological-condition and 1 health point per level. |
| Mine | 150 kg metal | Consumes 20 energy; produces 10 kg iron ore per hour. |
| Radio Antenna | 100 kg metal | Consumes 10 energy per hour; does not summon additional ships or colonists during this single-landing campaign. |
| Anti-Meteor Laser | 350 kg metal | Consumes 25 energy per hour; with an operating Control Center, prevents meteorite strikes across the colony. |

### Staffing requirements

The engine assigns workers at the start of each turn in building priority order, then building-key order. Each living colonist may take one job per turn. Every staffed building level requires one colonist with the listed profession; each Mine level requires one Worker. Partially staffed buildings operate only their staffed levels; unstaffed levels use no power and produce nothing. Disabled or zero-condition buildings reserve no workers. Assignments and unstaffed building keys are included in turn and forecast results. Automated structures and accommodations do not require staff.

Powered service buildings affect the whole colony because the headless simulation has no room placement or resident assignments. A powered, staffed Canteen is required to access drinking water and any food allocation; it also restores 1 psychological-condition point per level. Dorms restore 1 psychological-condition point per level, Cabins 2, Bars 3, and Multi-Domes 4. A Multi-Dome also restores 1 health per level. Each powered, staffed Sick Bay can treat one living injured colonist per level each turn, chosen by lowest health then key; each patient uses one medical kit and regains 10 health. A kit produced by the Lab during the current turn is not available for treatment until the next turn. Services cannot revive a deceased colonist.

| Building | Staff per level |
| --- | --- |
| Oxygen Generator | Engineer |
| Canteen | Worker |
| Bio-Dome | Biologist |
| Sick Bay | Medic |
| Processing Plant | Worker |
| Factory | Engineer |
| Lab | Biologist |
| Control Center | Engineer |
| Bar | Worker |
| Multi-Dome | Worker |
| Water Extractor | Worker |
| Mine | Worker |
| Landing Pad | Worker |
| Radio Antenna | Engineer |
| Anti-Meteor Laser | Guard |

### Building-based storage capacity

Each stock retains its scenario-defined base capacity. Storage buildings add a deterministic per-level capacity to the relevant stock; the increments are independent per resource, not one shared pool, because stock units differ. A damaged or disabled storage building still occupies space and keeps its capacity until it is removed; damage and disabling do not destroy structures.

| Building | Stock receiving added capacity | Capacity per level |
| --- | --- | ---: |
| Power Collector | `energy` | 1,000 energy units |
| Water Tank | `water` | 2,500 deciliters |
| Storage | `food`, `metals`, `starch`, `iron_ore`, `bioplastic`, `spare_parts`, `medical_kits` | 1,000 units for each stock |
| Storage | `vegetables`, `grain`, `artificial_meat`, `medicinal_plants` | 1,000 kg (1,000,000 g) per level |

Solar output is zero from 18:00 through 05:59. Each world stores its star distance in milli-AU (1,000 milli-AU = 1 AU); output is calculated with integer inverse-square scaling and truncated down. Every 24 turns, unprotected food, vegetables, grain, artificial meat, and medicinal plants lose 1%, rounded up to at least one unit when stock remains. A Storage building prevents spoilage for all stocks even while disabled or damaged. There is no currency, market, exchange, trade, trader, or cargo-loading system.

Production chains are server-owned. In particular:

- Oxygen generators consume power and water to supply breathable air.
- Greenhouses consume water and staffed growing time to produce medicinal plants.
- Bio-Domes consume water and staffed growing time to produce vegetables, grain, and starch.
- Canteens turn available vegetables, grain, and artificial meat into fresh rations; stored food points cover any remaining allocation.
- Processing Plants convert iron ore to metal and starch to bioplastic.
- Factories produce spare parts from documented inputs.
- Labs produce artificial meat and medical kits from documented inputs.
- Mines require a rocky deposit and Workers.
- Power Collectors and Water Tanks buffer energy and water without creating either resource.

The engine calculates production, consumption, shortages, spoilage, overflow, staffing, and resource caps. Agents cannot claim output or directly edit balances.

### Tick resolution order

Each accepted command resolves one hour. The simulator applies the following rules in order:

1. Determine the weather and hazards for the next tick from the saved mission settings and world key.
2. Validate and pay all construction resources and repair costs in spare parts. Repairs restore the selected building to condition 100 before it operates. Exterior repairs are rejected during a storm.
3. Check for an Airlock. Without one, every other building is blocked for this tick: it has no staff, power use, production, services, storage capacity, or spoilage protection.
4. Assign available colonists to enabled, nonzero-condition, staffed buildings by ascending priority, then building key. A colonist can fill one level of work. Health must be at least 40 and psychological condition at least 30 to work.
5. Generate energy, including solar output and storm-adjusted wind output. Solar Panels generate from 06:00 through 17:59 and scale by the inverse square of star distance. Allocate available energy to buildings in ascending priority and then building-key order. Batteries discharge to cover deficits and charge from surplus within their transfer and storage limits.
6. Powered buildings check recipe inputs. If any required input is short, that building produces nothing. Inputs produced by another building during this same tick cannot be reused as recipe inputs until a later tick. Accepted outputs are capped at stock capacity; excess is recorded as overflow. Building output is scaled by its condition and level using integer arithmetic.
7. The Canteen uses its powered and staffed state to serve the requested food allocation and provide access to water. It composes fresh rations in maximum-diversity order, then uses stored food. Oxygen is consumed from shared stock. Colonists receive available needs as evenly as possible; remainder assignment rotates between ticks.
8. Apply shortages and update each colonist's health and psychological condition. Then apply powered services, including recreation recovery and available Sick Bay treatment. A Sick Bay treats the most injured eligible living colonists first, using one medical kit per person; newly produced kits are available on the following tick.
9. Apply daily spoilage, hazard damage, and building condition wear, then persist resource flows, events, colonists, buildings, and the resulting snapshot together. Any rejected action rolls back the entire tick.

Building production is based on its condition at the start of operation for that tick; configured wear is then applied to the resulting condition. Disabled or unpowered buildings do not produce or accrue routine wear. Power consumption is recorded for buildings that receive power even if their material inputs later prove insufficient.

## Environment and damage

By default, storms occur deterministically for six hours every 240 turns, beginning after turn 96. Before a mission starts, the operator can configure storm probability per period, period, start hour, duration, and Wind Turbine multiplier. During storms, Mines and Water Extractors stop operating and exterior repairs are rejected. One lightning strike occurs during each active storm; an operating Lightning Rod protects all exterior structures and routes up to 100 energy per level into available Power Collector capacity. Without a rod, lightning disables one exterior structure.

By default, one meteorite strike is scheduled every 720 turns, beginning on turn 360. Before a mission starts, the operator can configure meteorite probability per period, period, and first strike hour. Each event probability is resolved from a stable hash of the mission world key, event type, and cycle number; repeating the same world and settings repeats the same events. A meteorite strike sets the target exterior building's condition to zero, so it is destroyed and removed; the strike never harms colonists. An enabled, staffed, and powered Anti-Meteor Laser prevents the strike when an enabled, staffed, and powered Control Center is also present. Protection is colony-wide because the simulation has no coordinates. Weather and strike selection are resolved by the server in a stable order. Colonists arrive only with the initial landing; no later arrivals occur.

## Agent turn and security boundary

1. The agent reads colony status, colonist profiles and condition, resource stocks, buildings, forecasts, and event history. These calls never advance time.
2. The agent submits a bounded management action: allocate food to the Canteen; change a building's enabled state or priority; repair one or more buildings; or construct at most one new building. A colony may have at most 32 buildings, and each building level must be from 1 to 5.
3. The application authenticates and validates the request, locks the world row, checks the expected version and affordability, and calls the shared simulation service. A turn action includes the observed world version, an idempotency key, and the Canteen food allocation.
4. The simulation resolves one hour in a documented deterministic order and persists resources, colonist state, buildings, events, snapshots, and the idempotency result in one PostgreSQL transaction.
5. The agent inspects the committed result and chooses its next action.

Only validated commands can mutate state. A failed action rolls back completely and does not advance time. Repeating the same request with the same idempotency key returns the original result; reusing that key for a different request is rejected. Identical initial state, seed, and accepted command sequence produce identical outcomes.

## Implementation status

This ruleset supersedes the original eight-building, aggregate-population prototype. Phase 19 persists individual colonist profiles. Phase 20 added the requested building identifiers, documented resource requirements and baseline recipes, shared REST/MCP construction, building-based capacity, and a deterministic solar cycle. The Telescope and unused manufacturing branches were removed; 26 Planetbase structures remain active. Phase 21 resolves individual needs, profession staffing, health and psychological changes, building service effects, medical treatment, spoilage, deaths, defeat, Starport victory, and terminal-world rejection. Phase 22 resolves deterministic storms, outdoor work restrictions, lightning strikes, meteorites, colony-wide laser defense, and weather status observations. The initial landing is the only colonist arrival; there are no follow-up ships. There is no currency or trade system.
