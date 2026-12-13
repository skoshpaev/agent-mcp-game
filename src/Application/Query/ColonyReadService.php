<?php

declare(strict_types=1);

namespace App\Application\Query;

use App\Application\Turn\TurnException\ColonyNotFound;
use App\Application\Turn\TurnException\WorldNotFound;
use App\Entity\Colony;
use App\Entity\Colonist;
use App\Entity\SimulationEventRecord;
use App\Entity\TurnSnapshot;
use App\Entity\World;
use App\Enum\ResourceType;
use App\Repository\ColonyRepository;
use App\Repository\ColonistRepository;
use App\Repository\SimulationEventRecordRepository;
use App\Repository\TurnSnapshotRepository;
use App\Repository\WorldRepository;
use App\Enum\WorldStatus;
use App\Simulation\WeatherSchedule;
use App\Simulation\MissionSettings;
use Doctrine\ORM\EntityManagerInterface;

final class ColonyReadService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly WorldRepository $worlds,
        private readonly ColonyRepository $colonies,
        private readonly ColonistRepository $colonists,
        private readonly SimulationEventRecordRepository $events,
        private readonly TurnSnapshotRepository $snapshots,
        private readonly WeatherSchedule $weatherSchedule,
    ) {
    }

    /** @return array{items: list<array<string, mixed>>, page: array{limit: int, has_more: bool, next_cursor: ?string}} */
    public function worlds(int $limit, ?string $afterKey): array
    {
        $rows = $this->worlds->findPageAfterKey($limit + 1, $afterKey);
        $hasMore = count($rows) > $limit;
        $rows = array_slice($rows, 0, $limit);
        $last = $rows === [] ? null : $rows[array_key_last($rows)];

        return [
            'items' => array_map(static fn (World $world): array => [
                'key' => $world->getKey(),
                'name' => $world->getName(),
                'status' => $world->getStatus()->value,
                'tick' => $world->getCurrentTick(),
                'version' => $world->getVersion(),
                'star_distance_milli_au' => $world->getStarDistanceMilliAu(),
            ], $rows),
            'page' => [
                'limit' => $limit,
                'has_more' => $hasMore,
                'next_cursor' => $hasMore && $last !== null ? $last->getKey() : null,
            ],
        ];
    }

    /** @return array{items: list<array<string, mixed>>, page: array{limit: int, has_more: bool, next_cursor: ?string}} */
    public function colonies(string $worldKey, int $limit, ?string $afterKey): array
    {
        $world = $this->worlds->findOneByKey($worldKey);

        if ($world === null) {
            throw new WorldNotFound($worldKey);
        }

        $rows = $this->colonies->findPageByWorldAfterKey($world, $limit + 1, $afterKey);
        $hasMore = count($rows) > $limit;
        $rows = array_slice($rows, 0, $limit);
        $last = $rows === [] ? null : $rows[array_key_last($rows)];
        $colonyIds = [];

        foreach ($rows as $colony) {
            $id = $colony->getId();

            if ($id !== null) {
                $colonyIds[] = $id;
            }
        }

        $livingPopulationByColony = $this->colonists->countLivingByColonyIds($colonyIds);

        return [
            'items' => array_map(static function (Colony $colony) use ($livingPopulationByColony): array {
                $id = $colony->getId();

                return [
                    'key' => $colony->getKey(),
                    'name' => $colony->getName(),
                    'population' => $id !== null ? ($livingPopulationByColony[$id] ?? 0) : 0,
                    'morale' => $colony->getMorale(),
                ];
            }, $rows),
            'page' => [
                'limit' => $limit,
                'has_more' => $hasMore,
                'next_cursor' => $hasMore && $last !== null ? $last->getKey() : null,
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function state(string $worldKey, string $colonyKey): array
    {
        $row = $this->entityManager->getConnection()->fetchAssociative(<<<'SQL'
            SELECT
                world.world_key,
                world.name AS world_name,
                world.status,
                world.current_tick AS tick,
                world.version,
                world.star_distance_milli_au,
                world.game_settings::text AS game_settings,
                colony.colony_key,
                colony.name AS colony_name,
                colony.morale,
                COALESCE((
                    SELECT jsonb_object_agg(stock.resource_type, jsonb_build_object(
                        'quantity', stock.quantity,
                        'capacity', stock.capacity,
                        'production_per_tick', stock.production_per_tick,
                        'consumption_per_tick', stock.consumption_per_tick
                    ))
                    FROM resource_stocks stock
                    WHERE stock.colony_id = colony.id
                ), '{}'::jsonb)::text AS resources,
                COALESCE((
                    SELECT jsonb_agg(jsonb_build_object(
                        'key', building.building_key,
                        'type', building.building_type,
                        'enabled', building.is_enabled,
                        'condition', building.condition_percent,
                        'priority', building.priority,
                        'level', building.level
                    ) ORDER BY building.priority, building.building_key)
                    FROM buildings building
                    WHERE building.colony_id = colony.id
                ), '[]'::jsonb)::text AS buildings
            FROM worlds world
            INNER JOIN colonies colony ON colony.world_id = world.id
            WHERE world.world_key = :worldKey AND colony.colony_key = :colonyKey
            SQL, ['worldKey' => $worldKey, 'colonyKey' => $colonyKey]);

        if ($row === false) {
            $world = $this->worlds->findOneByKey($worldKey);

            if ($world === null) {
                throw new WorldNotFound($worldKey);
            }

            throw new ColonyNotFound($colonyKey);
        }

        $colonists = $this->colonists->findByWorldAndColonyKeys($worldKey, $colonyKey);
        $livingPopulation = count(array_filter($colonists, static fn (Colonist $colonist): bool => $colonist->isAlive()));

        $resourceData = json_decode($row['resources'], true, 512, JSON_THROW_ON_ERROR);
        $settings = MissionSettings::fromArray(json_decode($row['game_settings'], true, 512, JSON_THROW_ON_ERROR));
        $resources = [];

        foreach (ResourceType::cases() as $resourceType) {
            if (isset($resourceData[$resourceType->value])) {
                $resources[$resourceType->value] = $resourceData[$resourceType->value];
                if (in_array($resourceType, [ResourceType::VEGETABLES, ResourceType::GRAIN, ResourceType::ARTIFICIAL_MEAT], true)) {
                    $resources[$resourceType->value]['unit'] = 'grams';
                }
            }
        }

        return [
            'world' => [
                'key' => $row['world_key'],
                'name' => $row['world_name'],
                'status' => WorldStatus::from($row['status'])->value,
                'tick' => (int) $row['tick'],
                'version' => (int) $row['version'],
                'star_distance_milli_au' => (int) $row['star_distance_milli_au'],
                'game_settings' => $settings->toArray(),
                'environment' => [
                    'storm_active' => $this->weatherSchedule->isStorm((int) $row['tick'], $settings, $row['world_key']),
                ],
            ],
            'colony' => [
                'key' => $row['colony_key'],
                'name' => $row['colony_name'],
                'population' => $livingPopulation,
                'morale' => (int) $row['morale'],
            ],
            'colonists' => array_map(self::colonistView(...), $colonists),
            'resources' => $resources,
            'buildings' => json_decode($row['buildings'], true, 512, JSON_THROW_ON_ERROR),
        ];
    }

    /** @return array{items: list<array<string, mixed>>, page: array{limit: int, has_more: bool, next_cursor: ?int}} */
    public function events(string $worldKey, string $colonyKey, int $limit, ?int $beforeId): array
    {
        [, $colony] = $this->findTarget($worldKey, $colonyKey);
        $rows = $this->events->findRecentByColony($colony, $limit + 1, $beforeId);
        $hasMore = count($rows) > $limit;
        $rows = array_slice($rows, 0, $limit);
        $last = $rows === [] ? null : $rows[array_key_last($rows)];

        return [
            'items' => array_map(self::eventView(...), $rows),
            'page' => [
                'limit' => $limit,
                'has_more' => $hasMore,
                'next_cursor' => $hasMore && $last instanceof SimulationEventRecord ? $last->getId() : null,
            ],
        ];
    }

    /** @return array{items: list<array<string, mixed>>, page: array{limit: int, has_more: bool, next_cursor: ?int}} */
    public function snapshots(string $worldKey, string $colonyKey, int $limit, ?int $beforeTick): array
    {
        [, $colony] = $this->findTarget($worldKey, $colonyKey);
        $rows = $this->snapshots->findRecentByColony($colony, $limit + 1, $beforeTick);
        $hasMore = count($rows) > $limit;
        $rows = array_slice($rows, 0, $limit);
        $last = $rows === [] ? null : $rows[array_key_last($rows)];

        return [
            'items' => array_map(self::snapshotView(...), $rows),
            'page' => [
                'limit' => $limit,
                'has_more' => $hasMore,
                'next_cursor' => $hasMore && $last instanceof TurnSnapshot ? $last->getTick() : null,
            ],
        ];
    }

    /** @return array{World, Colony} */
    private function findTarget(string $worldKey, string $colonyKey): array
    {
        $world = $this->worlds->findOneByKey($worldKey);

        if ($world === null) {
            throw new WorldNotFound($worldKey);
        }

        $colony = $this->colonies->findOneByWorldAndKey($world, $colonyKey);

        if ($colony === null) {
            throw new ColonyNotFound($colonyKey);
        }

        return [$world, $colony];
    }

    /** @return array<string, mixed> */
    private static function eventView(SimulationEventRecord $event): array
    {
        return [
            'id' => $event->getId(),
            'tick' => $event->getTick(),
            'type' => $event->getType()->value,
            'severity' => $event->getSeverity()->value,
            'amount' => $event->getAmount(),
            'resource' => $event->getResource()?->value,
            'building_key' => $event->getBuildingKey(),
            'created_at' => $event->getCreatedAt()->format(DATE_ATOM),
        ];
    }

    /** @return array<string, int|string|bool> */
    private static function colonistView(Colonist $colonist): array
    {
        return [
            'key' => $colonist->getKey(),
            'name' => $colonist->getName(),
            'profile' => $colonist->getProfile(),
            'backstory' => $colonist->getBackstory(),
            'profession' => $colonist->getProfession()->value,
            'health' => $colonist->getHealth(),
            'psychological_condition' => $colonist->getPsychologicalCondition(),
            'psychological_status' => $colonist->getPsychologicalStatus()->value,
            'alive' => $colonist->isAlive(),
        ];
    }

    /** @return array<string, mixed> */
    private static function snapshotView(TurnSnapshot $snapshot): array
    {
        return [
            'tick' => $snapshot->getTick(),
            'world_version' => $snapshot->getWorldVersion(),
            'population' => $snapshot->getPopulation(),
            'morale' => $snapshot->getMorale(),
            'resources' => $snapshot->getResources(),
            'buildings' => $snapshot->getBuildings(),
            'created_at' => $snapshot->getCreatedAt()->format(DATE_ATOM),
        ];
    }
}
