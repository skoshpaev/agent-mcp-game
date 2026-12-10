# ADR 0001: Agent-managed, request-driven turns

- Status: accepted
- Date: 2026-12-10

## Context

Colony Zero must be usable by arbitrary compatible agents without delegating game rules to a model. Agents need to inspect a colony, choose resource and building priorities, and see the concrete consequence of each decision. If every request advanced the clock, a harmless status read or tool-discovery request could consume supplies and create hidden time changes.

## Decision

Read-only observation requests never advance time. The agent's explicit, authorized management action carries a bounded turn plan and advances exactly one fictional hour. The first plan includes a food-point allocation to the canteen and may include supported building priority or enablement changes. The engine checks the expected world version, calculates every consequence, records the result transactionally, and returns the new state. The agent then observes and decides again.

The agent may request multiple observations while reasoning. A multi-tick console operation is a separate operator feature and must state which policy or validated plan it repeats.

## Consequences

- Agents control the colony through stable, typed intentions rather than direct database access.
- Simulation calculations and authority are independent of model provider.
- Stale or retried requests can be rejected or deduplicated using world version and idempotency keys.
- One successful agent action has a clear, auditable effect on exactly one turn.
- Recipe rates and shortage penalties need deterministic tests before those mechanics are accepted as implemented.
