<?php

declare(strict_types=1);

namespace App\Controller;

use App\Application\Query\ColonyReadService;
use App\Application\Turn\TurnException\WorldNotFound;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/v1/worlds', name: 'api_world_')]
final class WorldApiController
{
    public function __construct(private readonly ColonyReadService $reader)
    {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        try {
            return new JsonResponse($this->reader->worlds(
                ApiRequestParameters::integer($request, 'limit', 25, 1, 100),
                ApiRequestParameters::optionalCursor($request, 'after'),
            ));
        } catch (InvalidQueryParameter $exception) {
            return ApiErrorResponse::create('invalid_query_parameter', $exception->getMessage(), 400);
        }
    }

    #[Route('/{worldKey}/colonies', name: 'colonies', methods: ['GET'])]
    public function colonies(Request $request, string $worldKey): JsonResponse
    {
        try {
            return new JsonResponse($this->reader->colonies(
                $worldKey,
                ApiRequestParameters::integer($request, 'limit', 25, 1, 100),
                ApiRequestParameters::optionalCursor($request, 'after'),
            ));
        } catch (InvalidQueryParameter $exception) {
            return ApiErrorResponse::create('invalid_query_parameter', $exception->getMessage(), 400);
        } catch (WorldNotFound $exception) {
            return ApiErrorResponse::create('world_not_found', $exception->getMessage(), 404);
        }
    }
}
