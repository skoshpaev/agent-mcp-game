# Game design

## Active ruleset

Colony Zero is a headless, turn-based colony survival simulation inspired by [Planetbase](https://store.playstation.com/en-au/product/EP2502-CUSA09873_00-MADWPLANETBASE00). The PlayStation Store describes Planetbase as a strategy game about keeping settlers supplied with oxygen, food, and water while they gather energy, mine metal, grow food, make robots, and establish a self-sufficient outpost. Colony Zero uses the building catalogue and custom rules specified below; this document describes the target rules, while `docs/roadmap.md` records what the code currently implements.

There is no visual map, placement grid, or construction animation. An authorized MCP, REST, or Console build command names a building and the server constructs it immediately if the colony can pay its costs. Construction and every other accepted management action resolve one fictional hour. Observation remains read-only.

The simulation is deterministic. PostgreSQL stores the authoritative world, colonies, individual colonists, stocks, buildings, events, snapshots, and idempotency records. The agent submits intentions; Symfony validates and resolves all game effects.

## Objectives and failure

- The agent wins when it constructs a Starport.
- The agent loses when every colonist in the colony is dead.
- A colony cannot continue advancing after either terminal outcome.
- A meteorite can disable a building, but cannot kill or injure colonists.
- A storm increases energy output according to the affected generator and storm rules. Those integer multipliers are balance data and must be documented and tested when weather is implemented.

## Initial colony

A new `Peaceful Start` save begins with 12 colonists and no buildings. The colony has 1,800 oxygen units, 3,000 deciliters of water, 8,640 food points, 1,000 energy units, and 600 kilograms of refined metal. Other resource stocks start empty.

At the current prototype food rate of 10 points per colonist per turn, 8,640 food points cover 72 turns for 12 colonists when the full demand is allocated. A turn is one fictional hour. This is a stock estimate, not yet a survival guarantee: food still uses the prototype allocation rule, and individual hunger, health loss, death, and defeat are Phase 21 work. Existing seeded saves are preserved; the empty state applies to newly created worlds.

## Colonists

Each colonist is an independently persisted character with a stable identity, profile, backstory, profession, physical health, and psychological condition/status. Health and psychological condition use bounded integer values from 0 to 100. Condition 60–100 is `stable`, 30–59 is `strained`, and 0–29 is `critical`; health zero overrides the psychological category with `deceased`. Death is terminal for that character. Population shown in observations is derived from living colonists, not independently edited by an agent.

Professions determine which production and service jobs a colonist can staff. The first supported job families are workers, biologists, engineers, medics, guards, and roboticists. Staffing, individual needs, health changes, psychological status transitions, and death rules are introduced in later roadmap phases; the agent cannot set any of these values directly.

## Buildings

The catalogue has two groups. Building names below are stable API concepts; snake-case identifiers are used in commands. The descriptions are the Colony Zero requirements supplied by the project owner.

### Base modules

| Building | Role |
| --- | --- |
| Airlock | Only surface entrance and exit for the pressurized base. |
| Connection | Sealed passage that joins base modules and carries oxygen, water, and power. |
| Oxygen Generator | Produces breathable air; consumes power and water. |
| Canteen | Provides drinking water, prepared meals, and television-based morale recovery. |
| Bio-Dome | Lets biologists grow vegetables and grain; produces food and starch. |
| Dorm | Shared bunks provide high-capacity sleeping space. |
| Cabin | Private one-person room; restores rest faster than a dorm bunk. |
| Sick Bay | Medics treat injury, radiation exposure, and illness using medical kits. |
| Storage | Protects stored materials from outdoor spoilage and increases resource capacity. |
| Processing Plant | Workers refine iron ore into metal and starch into bioplastic. |
| Factory | Engineers produce spare parts, semiconductors, and weapons. |
| Lab | Biologists synthesize meat and make medical kits from medicinal plants. |
| Control Center | Operates the power grid, meteor radar, defense turrets, and landing pads. |
| Robotics Facility | Builds and repairs transport, mining, and construction robots. |
| Bar | Drinks and arcade machines restore psychological well-being. |
| Multi-Dome | Large recreation complex that improves mood and health through sport, plants, and rest areas. |

### Exterior structures

| Building | Role |
| --- | --- |
| Solar Panel | Generates power during daylight; output depends on distance from the star. |
| Wind Turbine | Generates power from wind, including during the night and storms on windy worlds. |
| Power Collector | Stores surplus energy for night or calm periods. |
| Water Extractor | Pumps groundwater for life support, cultivation, and drinking fountains. |
| Water Tank | Stores water for droughts or power shortages. |
| Mine | Workers and mining robots extract iron ore from a rocky deposit. |
| Landing Pad | Receives small colonist and visitor ships. |
| Starport | Receives large passenger ships; its construction wins the game. |
| Radio Antenna | Increases the frequency of colonist ship arrivals. |
| Telescope | Warns of incoming meteorites and solar flares when linked to a Control Center. |
| Anti-Meteor Laser | Automatically intercepts meteorites in range when operated from a Control Center. |
| Lightning Rod | Protects exterior structures from lightning on storm worlds and routes discharge energy to batteries. |

The simulation does not ask for coordinates or render a base. The initial implementation will model connections and operating coverage as explicit, deterministic game state rather than infer them from a visual layout.

## Resources and production

All authoritative quantities are non-negative integers with explicit storage capacities. The ruleset includes:

| Resource key | Stored unit |
| --- | --- |
| `oxygen` | Oxygen unit |
| `water` | Deciliter |
| `food` | Food point (0.01 ration; retained from the prototype while the meal system is rebuilt) |
| `energy` | Energy unit |
| `metals` | Kilogram of refined metal |
| `vegetables` | Kilogram |
| `grain` | Kilogram |
| `artificial_meat` | Kilogram |
| `starch` | Kilogram |
| `iron_ore` | Kilogram |
| `bioplastic` | Kilogram |
| `spare_parts` | Item |
| `semiconductors` | Item |
| `weapons` | Item |
| `medicinal_plants` | Kilogram |
| `medical_kits` | Item |
| `robots` | Unit |

New raw-material and manufactured-resource stocks start empty with a capacity of 5,000 units each. Recipe quantities, power draws, staffing, and construction costs are balance data; each will be versioned in the code and recorded here before its feature is marked complete.

### Construction costs

Construction costs are paid in refined metal per building level. These are Colony Zero balance values; trade has no role in construction or resource acquisition.

| Building | Cost per level |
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
| Robotics Facility | 300 kg metal |
| Bar | 150 kg metal |
| Multi-Dome | 250 kg metal |
| Solar Panel | 100 kg metal |
| Wind Turbine | 150 kg metal |
| Power Collector | 100 kg metal |
| Water Extractor | 100 kg metal |
| Water Tank | 100 kg metal |
| Mine | 150 kg metal |
| Landing Pad | 300 kg metal |
| Starport | 600 kg metal |
| Radio Antenna | 100 kg metal |
| Telescope | 150 kg metal |
| Anti-Meteor Laser | 350 kg metal |
| Lightning Rod | 100 kg metal |

### Initial construction and operating rates

Construction costs are paid in refined metal when a building is created. Operating rates are per building level per fictional hour and use integer units. Building condition scales production using the simulator's existing integer rule. These first recipes describe a neutral-weather baseline; the later weather phase will add deterministic storm modifiers.

| Building | Construction cost per level | Operating rate per level |
| --- | ---: | --- |
| Oxygen Generator | 100 kg metal | Consumes 15 energy and 10 deciliters of water; produces 20 oxygen per hour. |
| Wind Turbine | 150 kg metal | Generates 80 energy per hour in neutral weather. |
| Power Collector | 100 kg metal | Charges or discharges up to 100 energy per hour; it does not create energy. |
| Water Extractor | 100 kg metal | Consumes 15 energy and produces 40 deciliters of water per hour. |
| Water Tank | 100 kg metal | Adds 2,500 deciliters of water capacity per level. |
| Storage | 200 kg metal | Adds 1,000 capacity units per level to each listed cargo stock. |

### Building-based storage capacity

Each stock retains its scenario-defined base capacity. Storage buildings add a deterministic per-level capacity to the relevant stock; the increments are independent per resource, not one shared pool, because stock units differ. A damaged or disabled storage building still occupies space and keeps its capacity until it is removed; damage and disabling do not destroy structures.

| Building | Stock receiving added capacity | Capacity per level |
| --- | --- | ---: |
| Power Collector | `energy` | 1,000 energy units |
| Water Tank | `water` | 2,500 deciliters |
| Storage | `food`, `metals`, `vegetables`, `grain`, `artificial_meat`, `starch`, `iron_ore`, `bioplastic`, `spare_parts`, `semiconductors`, `weapons`, `medicinal_plants`, `medical_kits`, `robots` | 1,000 units for each stock |

Solar Panel operation is deferred until a deterministic day/night and star-distance model can represent daylight-only output. Storage capacity is implemented independently from future spoilage protection. Trading, traders, and cargo loading are outside the game scope; there is no trade simulation.

Production chains are server-owned. In particular:

- Oxygen generators consume power and water to supply breathable air.
- Bio-Domes consume water and staffed growing time to produce vegetables, grain, and starch.
- Processing Plants convert iron ore to metal and starch to bioplastic.
- Factories produce spare parts, semiconductors, and weapons from documented inputs.
- Labs produce artificial meat and medical kits from documented inputs.
- Mines require a rocky deposit and workers or mining robots.
- Power Collectors and Water Tanks buffer energy and water without creating either resource.

The engine calculates production, consumption, shortages, spoilage, overflow, staffing, and resource caps. Agents cannot claim output or directly edit balances.

## Environment and damage

Storms are deterministic scheduled conditions. They accelerate energy generation under the documented storm and generator rules. Lightning affects exterior structures and can be redirected by a Lightning Rod into battery storage. Solar flares and meteorites can be forecast by a Telescope connected to an operating Control Center.

A meteorite strike disables one eligible building until repaired. It never harms colonists. Anti-Meteor Lasers may prevent strikes only when their power, range, ammunition/operating costs, and Control Center requirements are satisfied. Weather, warnings, strike selection, and repairs are resolved by the server in a stable order.

## Agent turn and security boundary

1. The agent reads colony status, colonist profiles and condition, resource stocks, buildings, forecasts, and event history. These calls never advance time.
2. The agent submits a bounded management action such as constructing a building, changing its operation, assigning a supported policy, or repairing damage.
3. The application authenticates and validates the request, locks the world row, checks the expected version and affordability, and calls the shared simulation service.
4. The simulation resolves one hour in a documented deterministic order and persists resources, colonist state, buildings, events, snapshots, and the idempotency result in one PostgreSQL transaction.
5. The agent inspects the committed result and chooses its next action.

Only validated commands can mutate state. A failed action rolls back completely. Repeated requests with the same idempotency key return the original result. Identical initial state, seed, and accepted command sequence produce identical outcomes.

## Implementation status

This ruleset supersedes the original eight-building, aggregate-population prototype. Existing code and completed roadmap phases remain historical evidence of the prototype; they do not imply that the new catalogue, individual survival rules, or campaign outcomes are implemented. Phase 19 now persists individual colonist profiles. Phase 20 is in progress: the resource vocabulary, multi-resource recipe foundation, 28 stable building identifiers, and an empty Peaceful Start seed with a 72-hour food reserve are present. Wind Turbine, Power Collector, Water Extractor, Water Tank, and Storage costs and energy/storage behavior are implemented. Storage capacity does not yet protect against spoilage. Trading, traders, and cargo loading are not part of the game. Most new building types still lack complete costs and operating rules and are rejected in turn plans.
