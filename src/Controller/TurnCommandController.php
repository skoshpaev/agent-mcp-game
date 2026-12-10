<?php

declare(strict_types=1);

namespace App\Controller;

use App\Application\Turn\AdvanceTurn;
use App\Application\Turn\TurnException\ColonyNotFound;
use App\Application\Turn\TurnException\IdempotencyConflict;
use App\Application\Turn\TurnException\WorldNotFound;
use App\Application\Turn\TurnException\WorldNotRunning;
use App\Application\Turn\TurnException\WorldVersionConflict;
use App\Application\Turn\TurnPlanFactory;
use InvalidArgumentException;
use JsonException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class TurnCommandController
{
    public function __construct(
        private readonly AdvanceTurn $turns,
        #[Autowire('%env(COLONY_COMMAND_TOKEN)%')]
        private readonly string $commandToken,
    ) {
    }

    #[Route('/api/v1/worlds/{worldKey}/colonies/{colonyKey}/turns', name: 'api_colony_turn', methods: ['POST'])]
    public function advance(Request $request, string $worldKey, string $colonyKey): JsonResponse
    {
        if (!$this->isAuthorized($request)) {
            $response = ApiErrorResponse::create('unauthorized', 'A valid bearer token is required.', 401);
            $response->headers->set('WWW-Authenticate', 'Bearer');

            return $response;
        }

        $body = $request->getContent();

        if (strlen($body) > 65536) {
            return ApiErrorResponse::create('request_too_large', 'Turn requests cannot exceed 65536 bytes.', 413);
        }

        $contentType = strtolower(trim(explode(';', $request->headers->get('Content-Type', ''), 2)[0]));

        if ($contentType !== 'application/json') {
            return ApiErrorResponse::create('unsupported_media_type', 'Turn requests must use application/json.', 415);
        }

        try {
            $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return ApiErrorResponse::create('invalid_json', 'Request body must contain a valid JSON object.', 400);
        }

        if (!is_array($data) || array_is_list($data)) {
            return ApiErrorResponse::create('invalid_json', 'Request body must contain a valid JSON object.', 400);
        }

        try {
            $unknownFields = array_diff(array_keys($data), ['expected_version', 'idempotency_key', 'food_to_canteen', 'buildings']);

            if ($unknownFields !== []) {
                throw new InvalidArgumentException(sprintf('Turn request contains unsupported fields: %s.', implode(', ', $unknownFields)));
            }

            $expectedVersion = $data['expected_version'] ?? null;
            $idempotencyKey = $data['idempotency_key'] ?? null;

            if (!is_int($expectedVersion) || $expectedVersion < 0) {
                throw new InvalidArgumentException('expected_version must be a non-negative integer.');
            }

            if (!is_string($idempotencyKey) || preg_match('/^[A-Za-z0-9._:-]{1,64}$/D', $idempotencyKey) !== 1) {
                throw new InvalidArgumentException('idempotency_key must contain 1 to 64 safe ASCII characters.');
            }

            $plan = TurnPlanFactory::fromArray(array_intersect_key($data, ['food_to_canteen' => true, 'buildings' => true]));
            $result = $this->turns->advance($worldKey, $colonyKey, $expectedVersion, $idempotencyKey, $plan);

            return new JsonResponse($result->toArray());
        } catch (InvalidArgumentException $exception) {
            return ApiErrorResponse::create('invalid_turn_command', $exception->getMessage(), 422);
        } catch (WorldNotFound $exception) {
            return ApiErrorResponse::create('world_not_found', $exception->getMessage(), 404);
        } catch (ColonyNotFound $exception) {
            return ApiErrorResponse::create('colony_not_found', $exception->getMessage(), 404);
        } catch (WorldVersionConflict|IdempotencyConflict|WorldNotRunning $exception) {
            return ApiErrorResponse::create('turn_conflict', $exception->getMessage(), 409);
        }
    }

    private function isAuthorized(Request $request): bool
    {
        $authorization = $request->headers->get('Authorization', '');

        return $this->commandToken !== ''
            && preg_match('/\ABearer\s+(\S+)\z/i', $authorization, $matches) === 1
            && hash_equals($this->commandToken, $matches[1]);
    }
}
