<?php

declare(strict_types=1);

namespace App\Enum;

use InvalidArgumentException;

enum ColonistPsychologicalStatus: string
{
    case STABLE = 'stable';
    case STRAINED = 'strained';
    case CRITICAL = 'critical';
    case DECEASED = 'deceased';

    public static function fromCondition(int $health, int $condition): self
    {
        if ($health < 0 || $health > 100 || $condition < 0 || $condition > 100) {
            throw new InvalidArgumentException('Colonist health and psychological condition must be between 0 and 100.');
        }

        if ($health === 0) {
            return self::DECEASED;
        }

        return match (true) {
            $condition >= 60 => self::STABLE,
            $condition >= 30 => self::STRAINED,
            default => self::CRITICAL,
        };
    }
}
