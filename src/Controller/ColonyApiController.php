<?php

declare(strict_types=1);

namespace App\Controller;

use App\Application\Query\ColonyReadService;
use App\Application\AgentActivity\AgentActionReadService;
use App\Application\Turn\TurnException\ColonyNotFound;
use App\Application\Turn\TurnException\WorldNotFound;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/v1/worlds/{worldKey}/colonies/{colonyKey}', name: 'api_colony_')]
final class ColonyApiController
{
    public function __construct(private readonly ColonyReadService $reader, private readonly AgentActionReadService $agentActions)
    {
    }

    #[Route('/agent-actions', name: 'agent_actions', methods: ['GET'])]
    public function agentActions(Request $request, string $worldKey, string $colonyKey): JsonResponse
    {
        try {
            return new JsonResponse($this->agentActions->forColony(
                $worldKey,
                $colonyKey,
                ApiRequestParameters::integer($request, 'limit', 25, 1, 100),
                ApiRequestParameters::optionalInteger($request, 'before_id', 1, PHP_INT_MAX),
            ));
        } catch (InvalidQueryParameter $exception) {
            return ApiErrorResponse::create('invalid_query_parameter', $exception->getMessage(), 400);
        } catch (WorldNotFound $exception) {
            return ApiErrorResponse::create('world_not_found', $exception->getMessage(), 404);
        } catch (ColonyNotFound $exception) {
            return ApiErrorResponse::create('colony_not_found', $exception->getMessage(), 404);
        }
    }

    #[Route('', name: 'state', methods: ['GET'])]
    public function state(string $worldKey, string $colonyKey): JsonResponse
    {
        try {
            return new JsonResponse($this->reader->state($worldKey, $colonyKey));
        } catch (WorldNotFound $exception) {
            return ApiErrorResponse::create('world_not_found', $exception->getMessage(), 404);
        } catch (ColonyNotFound $exception) {
            return ApiErrorResponse::create('colony_not_found', $exception->getMessage(), 404);
        }
    }

    #[Route('/events', name: 'events', methods: ['GET'])]
    public function events(Request $request, string $worldKey, string $colonyKey): JsonResponse
    {
        try {
            return new JsonResponse($this->reader->events(
                $worldKey,
                $colonyKey,
                ApiRequestParameters::integer($request, 'limit', 25, 1, 100),
                ApiRequestParameters::optionalInteger($request, 'before_id', 1, PHP_INT_MAX),
            ));
        } catch (InvalidQueryParameter $exception) {
            return ApiErrorResponse::create('invalid_query_parameter', $exception->getMessage(), 400);
        } catch (WorldNotFound $exception) {
            return ApiErrorResponse::create('world_not_found', $exception->getMessage(), 404);
        } catch (ColonyNotFound $exception) {
            return ApiErrorResponse::create('colony_not_found', $exception->getMessage(), 404);
        }
    }

    #[Route('/snapshots', name: 'snapshots', methods: ['GET'])]
    public function snapshots(Request $request, string $worldKey, string $colonyKey): JsonResponse
    {
        try {
            return new JsonResponse($this->reader->snapshots(
                $worldKey,
                $colonyKey,
                ApiRequestParameters::integer($request, 'limit', 25, 1, 100),
                ApiRequestParameters::optionalInteger($request, 'before_tick', 1, PHP_INT_MAX),
            ));
        } catch (InvalidQueryParameter $exception) {
            return ApiErrorResponse::create('invalid_query_parameter', $exception->getMessage(), 400);
        } catch (WorldNotFound $exception) {
            return ApiErrorResponse::create('world_not_found', $exception->getMessage(), 404);
        } catch (ColonyNotFound $exception) {
            return ApiErrorResponse::create('colony_not_found', $exception->getMessage(), 404);
        }
    }
}
