<?php

declare(strict_types=1);

namespace App\Application\AgentActivity;

use App\Enum\AgentActionStatus;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\Types;
use Symfony\Component\HttpFoundation\RequestStack;
use Throwable;

final class AgentActionRecorder
{
    public function __construct(
        private readonly Connection $connection,
        private readonly RequestStack $requests,
    ) {
    }

    /**
     * @param array<string, mixed> $arguments
     * @param callable(): mixed $operation
     */
    public function record(string $toolName, array $arguments, callable $operation): mixed
    {
        $safeArguments = $this->safeArguments($arguments);
        $worldKey = is_string($safeArguments['world_key'] ?? null) ? $safeArguments['world_key'] : null;
        $colonyKey = is_string($safeArguments['colony_key'] ?? null) ? $safeArguments['colony_key'] : null;
        $sessionId = $this->requests->getCurrentRequest()?->headers->get('Mcp-Session-Id');
        $sessionHash = is_string($sessionId) && $sessionId !== '' ? hash('sha256', $sessionId) : null;
        $description = $this->describe($toolName, $safeArguments);
        $createdAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        $id = (int) $this->connection->fetchOne(<<<'SQL'
            INSERT INTO agent_action_logs (
                tool_name, world_key, colony_key, description, details, status,
                client_session_hash, created_at
            ) VALUES (
                :toolName, :worldKey, :colonyKey, :description, :details, :status,
                :sessionHash, :createdAt
            ) RETURNING id
            SQL, [
                'toolName' => $toolName,
                'worldKey' => $worldKey,
                'colonyKey' => $colonyKey,
                'description' => $description,
                'details' => $safeArguments,
                'status' => AgentActionStatus::STARTED->value,
                'sessionHash' => $sessionHash,
                'createdAt' => $createdAt,
            ], [
                'details' => Types::JSON,
                'createdAt' => Types::DATETIMETZ_IMMUTABLE,
            ]);

        try {
            $result = $operation();
        } catch (Throwable $exception) {
            $this->finish($id, AgentActionStatus::FAILED, mb_substr($exception->getMessage(), 0, 500));

            throw $exception;
        }

        $this->finish($id, AgentActionStatus::SUCCEEDED, $this->describeResult($toolName, $result));

        return $result;
    }

    /** @param array<string, mixed> $arguments
     * @return array<string, mixed>
     */
    private function safeArguments(array $arguments): array
    {
        $safe = [];

        foreach ($arguments as $key => $value) {
            if (preg_match('/token|authorization|password|secret|credential/i', (string) $key) === 1) {
                continue;
            }

            $safe[$key] = is_array($value) ? $this->safeArguments($value) : $value;
        }

        return $safe;
    }

    /** @param array<string, mixed> $arguments */
    private function describe(string $toolName, array $arguments): string
    {
        $world = is_string($arguments['world_key'] ?? null) ? $arguments['world_key'] : null;
        $colony = is_string($arguments['colony_key'] ?? null) ? $arguments['colony_key'] : null;
        $target = $colony !== null && $world !== null ? sprintf('%s (%s)', $colony, $world) : ($world ?? 'available colonies');

        return match ($toolName) {
            'list_worlds' => 'Listed available worlds.',
            'list_colonies' => sprintf('Listed colonies in world %s.', $target),
            'get_colony_status' => sprintf('Read status for colony %s.', $target),
            'get_colony_events' => sprintf('Read simulation events for colony %s.', $target),
            'get_colony_history' => sprintf('Read turn history for colony %s.', $target),
            'forecast_colony_turn' => sprintf('Forecast the next turn for colony %s.', $target),
            'advance_colony_turn' => $this->describeTurnAction($target, $arguments),
            default => sprintf('Called MCP tool %s.', $toolName),
        };
    }

    /** @param array<string, mixed> $arguments */
    private function describeTurnAction(string $target, array $arguments): string
    {
        $parts = [];
        $food = $arguments['food_to_canteen'] ?? null;

        if (is_int($food)) {
            $parts[] = sprintf('allocated %d food points', $food);
        }

        foreach ($arguments['buildings'] ?? [] as $building) {
            if (!is_array($building) || !is_string($building['key'] ?? null)) {
                continue;
            }

            $key = $building['key'];
            $type = is_string($building['type'] ?? null) ? $this->humanize($building['type']) : null;

            if ($type !== null) {
                $parts[] = sprintf('requested construction of %s (%s)', $type, $key);
            } elseif (($building['repair'] ?? false) === true) {
                $parts[] = sprintf('requested repair of %s', $key);
            } else {
                $parts[] = sprintf('changed operations for %s', $key);
            }
        }

        return sprintf('Submitted one-turn plan for colony %s%s.', $target, $parts === [] ? '' : ': '.implode('; ', $parts));
    }

    private function describeResult(string $toolName, mixed $result): string
    {
        if (!is_array($result)) {
            return 'The tool returned successfully.';
        }

        if (in_array($toolName, ['advance_colony_turn', 'get_colony_status'], true)) {
            $world = $result['world'] ?? [];

            if (is_array($world) && is_int($world['tick'] ?? null)) {
                return $toolName === 'advance_colony_turn'
                    ? sprintf('Advanced one tick; the colony is now at tick %d.', $world['tick'])
                    : sprintf('Read colony state at turn %d.', $world['tick']);
            }
        }

        if ($toolName === 'forecast_colony_turn' && is_array($result['forecast'] ?? null)) {
            $tick = $result['forecast']['tick'] ?? null;

            return is_int($tick)
                ? sprintf('Calculated a read-only forecast for turn %d.', $tick)
                : 'Calculated a read-only colony forecast.';
        }

        if (isset($result['items']) && is_array($result['items'])) {
            return sprintf('Returned %d records.', count($result['items']));
        }

        return 'The tool returned successfully.';
    }

    private function humanize(string $value): string
    {
        return ucwords(str_replace(['_', '-'], ' ', $value));
    }

    private function finish(int $id, AgentActionStatus $status, string $resultDescription): void
    {
        $this->connection->update('agent_action_logs', [
            'status' => $status->value,
            'result_description' => trim($resultDescription) !== '' ? mb_substr($resultDescription, 0, 500) : 'The tool returned without a result description.',
            'completed_at' => new \DateTimeImmutable('now', new \DateTimeZone('UTC')),
        ], ['id' => $id], [
            'completed_at' => Types::DATETIMETZ_IMMUTABLE,
        ]);
    }
}
