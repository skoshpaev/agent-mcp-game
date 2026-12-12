<?php

declare(strict_types=1);

namespace App\Application\AgentActivity;

use App\Application\Turn\TurnException\ColonyNotFound;
use App\Application\Turn\TurnException\WorldNotFound;
use App\Entity\AgentActionLog;
use App\Repository\AgentActionLogRepository;
use App\Repository\ColonyRepository;
use App\Repository\WorldRepository;

final class AgentActionReadService
{
    public function __construct(
        private readonly WorldRepository $worlds,
        private readonly ColonyRepository $colonies,
        private readonly AgentActionLogRepository $actions,
    ) {
    }

    /** @return array{items: list<array<string, mixed>>, page: array{limit: int, has_more: bool, next_cursor: ?int}} */
    public function forColony(string $worldKey, string $colonyKey, int $limit, ?int $beforeId): array
    {
        $world = $this->worlds->findOneByKey($worldKey);

        if ($world === null) {
            throw new WorldNotFound($worldKey);
        }

        $colony = $this->colonies->findOneByWorldAndKey($world, $colonyKey);

        if ($colony === null) {
            throw new ColonyNotFound($colonyKey);
        }

        $rows = $this->actions->findRecentForColony($worldKey, $colonyKey, $limit + 1, $beforeId);
        $hasMore = count($rows) > $limit;
        $rows = array_slice($rows, 0, $limit);
        $last = $rows === [] ? null : $rows[array_key_last($rows)];

        return [
            'items' => array_map(self::view(...), $rows),
            'page' => [
                'limit' => $limit,
                'has_more' => $hasMore,
                'next_cursor' => $hasMore && $last instanceof AgentActionLog ? $last->getId() : null,
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function view(AgentActionLog $action): array
    {
        return [
            'id' => $action->getId(),
            'tool' => $action->getToolName(),
            'description' => $action->getDescription(),
            'details' => $action->getDetails(),
            'status' => $action->getStatus()->value,
            'result_description' => $action->getResultDescription(),
            'client_session' => $action->getClientSessionHash() === null ? null : substr($action->getClientSessionHash(), 0, 12),
            'created_at' => $action->getCreatedAt()->format(DATE_ATOM),
            'completed_at' => $action->getCompletedAt()?->format(DATE_ATOM),
        ];
    }
}
