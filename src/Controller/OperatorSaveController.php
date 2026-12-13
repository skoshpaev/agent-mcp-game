<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\ColonyRepository;
use App\Repository\WorldRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class OperatorSaveController
{
    public function __construct(
        private readonly WorldRepository $worlds,
        private readonly ColonyRepository $colonies,
        private readonly EntityManagerInterface $entityManager,
        private readonly Connection $connection,
    ) {
    }

    #[Route('/api/v1/operator/worlds/{worldKey}', name: 'api_operator_world_delete', methods: ['DELETE'])]
    public function deleteWorld(Request $request, string $worldKey): JsonResponse
    {
        $confirmation = $this->confirmation($request);

        if ($confirmation instanceof JsonResponse) {
            return $confirmation;
        }

        return $this->connection->transactional(function () use ($worldKey, $confirmation): JsonResponse {
            $world = $this->worlds->findOneByKeyForUpdate($worldKey);

            if ($world === null) {
                return ApiErrorResponse::create('world_not_found', sprintf('World "%s" was not found.', $worldKey), 404);
            }

            if ($confirmation !== $world->getName()) {
                return ApiErrorResponse::create('confirmation_mismatch', 'Type the world name exactly to confirm deletion.', 422);
            }

            $this->connection->delete('agent_action_logs', ['world_key' => $worldKey]);
            $this->entityManager->remove($world);
            $this->entityManager->flush();

            return new JsonResponse(['deleted' => true, 'world_key' => $worldKey]);
        });
    }

    #[Route('/api/v1/operator/worlds/{worldKey}/colonies/{colonyKey}', name: 'api_operator_colony_delete', methods: ['DELETE'])]
    public function deleteColony(Request $request, string $worldKey, string $colonyKey): JsonResponse
    {
        $confirmation = $this->confirmation($request);

        if ($confirmation instanceof JsonResponse) {
            return $confirmation;
        }

        return $this->connection->transactional(function () use ($worldKey, $colonyKey, $confirmation): JsonResponse {
            $world = $this->worlds->findOneByKeyForUpdate($worldKey);

            if ($world === null) {
                return ApiErrorResponse::create('world_not_found', sprintf('World "%s" was not found.', $worldKey), 404);
            }

            $colony = $this->colonies->findOneByWorldAndKey($world, $colonyKey);

            if ($colony === null) {
                return ApiErrorResponse::create('colony_not_found', sprintf('Colony "%s" was not found in world "%s".', $colonyKey, $worldKey), 404);
            }

            if ($confirmation !== $colony->getName()) {
                return ApiErrorResponse::create('confirmation_mismatch', 'Type the colony name exactly to confirm deletion.', 422);
            }

            $this->connection->delete('agent_action_logs', ['world_key' => $worldKey, 'colony_key' => $colonyKey]);
            $this->entityManager->remove($colony);
            $this->entityManager->flush();

            return new JsonResponse(['deleted' => true, 'world_key' => $worldKey, 'colony_key' => $colonyKey]);
        });
    }

    private function confirmation(Request $request): string|JsonResponse
    {
        $contentType = strtolower(trim(explode(';', $request->headers->get('Content-Type', ''), 2)[0]));

        if ($contentType !== 'application/json') {
            return ApiErrorResponse::create('unsupported_media_type', 'Deletion requests must use application/json.', 415);
        }

        $body = $request->getContent();

        if (strlen($body) > 1024) {
            return ApiErrorResponse::create('request_too_large', 'Deletion requests cannot exceed 1024 bytes.', 413);
        }

        try {
            $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return ApiErrorResponse::create('invalid_json', 'Request body must contain a valid JSON object.', 400);
        }

        if (!is_array($data) || array_is_list($data) || !is_string($data['confirmation'] ?? null)) {
            return ApiErrorResponse::create('invalid_confirmation', 'Request body must contain a confirmation string.', 400);
        }

        return $data['confirmation'];
    }
}
