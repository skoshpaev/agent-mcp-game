<?php

declare(strict_types=1);

namespace App\Controller;

use App\Application\Scenario\ScenarioCatalog;
use App\Application\Scenario\ScenarioSeeder;
use App\Security\OperatorTokenVerifier;
use App\Simulation\MissionSettings;
use InvalidArgumentException;
use JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class OperatorMissionController
{
    public function __construct(
        private readonly ScenarioCatalog $scenarios,
        private readonly ScenarioSeeder $seeder,
        private readonly OperatorTokenVerifier $operatorTokens,
    ) {
    }

    #[Route('/api/v1/operator/settings', name: 'api_operator_mission_settings', methods: ['GET'])]
    public function settings(Request $request): JsonResponse
    {
        if (!$this->operatorTokens->isAuthorized($request->headers->get('Authorization'))) {
            return $this->unauthorized();
        }

        return new JsonResponse(['settings' => MissionSettings::defaults()->toArray()]);
    }

    #[Route('/api/v1/operator/missions', name: 'api_operator_mission_start', methods: ['POST'])]
    public function start(Request $request): JsonResponse
    {
        if (!$this->operatorTokens->isAuthorized($request->headers->get('Authorization'))) {
            return $this->unauthorized();
        }

        $contentType = strtolower(trim(explode(';', $request->headers->get('Content-Type', ''), 2)[0]));

        if ($contentType !== 'application/json') {
            return ApiErrorResponse::create('unsupported_media_type', 'Mission requests must use application/json.', 415);
        }

        $body = $request->getContent();

        if (strlen($body) > 16384) {
            return ApiErrorResponse::create('request_too_large', 'Mission requests cannot exceed 16384 bytes.', 413);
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
            $unknownFields = array_diff(array_keys($data), ['scenario', 'run_key', 'settings']);

            if ($unknownFields !== []) {
                throw new InvalidArgumentException(sprintf('Mission request contains unsupported fields: %s.', implode(', ', $unknownFields)));
            }

            $scenarioKey = $data['scenario'] ?? 'peaceful-start';
            $runKey = $data['run_key'] ?? null;
            $settings = $data['settings'] ?? [];

            if (!is_string($scenarioKey) || !is_string($runKey) || !is_array($settings) || array_is_list($settings) && $settings !== []) {
                throw new InvalidArgumentException('scenario and run_key must be strings, and settings must be an object.');
            }

            $scenario = $this->scenarios->get($scenarioKey);
            $seed = $this->seeder->seed($scenario->key, $runKey, $settings);

            return new JsonResponse([
                'created' => $seed->created,
                'world_key' => $seed->worldKey,
                'colony_key' => $seed->colonyKey,
                'scenario' => $scenario->key,
            ], $seed->created ? 201 : 200);
        } catch (InvalidArgumentException $exception) {
            return ApiErrorResponse::create('invalid_mission_request', $exception->getMessage(), 422);
        }
    }

    private function unauthorized(): JsonResponse
    {
        $response = ApiErrorResponse::create('unauthorized', 'A valid operator bearer token is required.', 401);
        $response->headers->set('WWW-Authenticate', 'Bearer');

        return $response;
    }
}
