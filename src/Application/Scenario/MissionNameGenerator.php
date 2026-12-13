<?php

declare(strict_types=1);

namespace App\Application\Scenario;

final class MissionNameGenerator
{
    private const WORLD_ADJECTIVES = [
        'Amber', 'Ancient', 'Azure', 'Bright', 'Crimson', 'Distant', 'Golden', 'Hidden',
        'Luminous', 'Quiet', 'Radiant', 'Silver', 'Verdant', 'Violet', 'Wild', 'Winter',
    ];

    private const WORLD_NOUNS = [
        'Aster', 'Beacon', 'Cinder', 'Dawn', 'Eclipse', 'Horizon', 'Meridian', 'Mirage',
        'Nova', 'Odyssey', 'Pioneer', 'Solstice', 'Summit', 'Venture', 'Voyager', 'Zenith',
    ];

    private const COLONY_ADJECTIVES = [
        'Aurora', 'Beacon', 'Crescent', 'Frontier', 'Haven', 'Kepler', 'Lighthouse', 'New',
        'Pioneer', 'Prosperity', 'Redstone', 'Starlight', 'Tranquil', 'Unity', 'Waypoint', 'Westwind',
    ];

    private const COLONY_NOUNS = [
        'Base', 'Camp', 'Crossing', 'Harbor', 'Landing', 'Outpost', 'Refuge', 'Settlement',
        'Station', 'Terrace', 'Valley', 'Village', 'Watch', 'Hearth', 'Gardens', 'Reach',
    ];

    public function worldName(string $seed, int $attempt = 0): string
    {
        return $this->name($seed, 'world', $attempt, self::WORLD_ADJECTIVES, self::WORLD_NOUNS);
    }

    public function colonyName(string $seed, int $attempt = 0): string
    {
        return $this->name($seed, 'colony', $attempt, self::COLONY_ADJECTIVES, self::COLONY_NOUNS);
    }

    /**
     * @param list<string> $firstWords
     * @param list<string> $secondWords
     */
    private function name(string $seed, string $kind, int $attempt, array $firstWords, array $secondWords): string
    {
        $hash = hash('sha256', sprintf('%s:%s:%d', $seed, $kind, $attempt));
        $firstIndex = hexdec(substr($hash, 0, 8)) % count($firstWords);
        $secondIndex = hexdec(substr($hash, 8, 8)) % count($secondWords);
        $suffix = $attempt >= 256 ? ' '.strtoupper(substr($hash, 16, 4)) : '';

        return $firstWords[$firstIndex].' '.$secondWords[$secondIndex].$suffix;
    }
}
