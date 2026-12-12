<?php

declare(strict_types=1);

namespace App\Simulation;

use App\Enum\ColonistProfession;
use InvalidArgumentException;

final readonly class ColonistState
{
    public function __construct(
        public string $key,
        public ColonistProfession $profession,
        public int $health,
        public int $psychologicalCondition,
    ) {
        if (trim($key) === '' || mb_strlen($key) > 64) {
            throw new InvalidArgumentException('Colonist key must contain between 1 and 64 characters.');
        }

        if ($health < 0 || $health > 100) {
            throw new InvalidArgumentException('Colonist health must be between 0 and 100.');
        }

        if ($psychologicalCondition < 0 || $psychologicalCondition > 100) {
            throw new InvalidArgumentException('Colonist psychological condition must be between 0 and 100.');
        }
    }
}
