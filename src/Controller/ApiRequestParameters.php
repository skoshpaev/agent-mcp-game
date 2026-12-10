<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;

final class ApiRequestParameters
{
    public static function integer(Request $request, string $name, int $default, int $minimum, int $maximum): int
    {
        return self::optionalInteger($request, $name, $minimum, $maximum) ?? $default;
    }

    public static function optionalInteger(Request $request, string $name, int $minimum, int $maximum): ?int
    {
        $query = $request->query->all();
        $value = $query[$name] ?? null;

        if ($value === null) {
            return null;
        }

        if (!is_string($value)) {
            throw new InvalidQueryParameter($name, sprintf('must be an integer between %d and %d', $minimum, $maximum));
        }

        $parsed = filter_var($value, FILTER_VALIDATE_INT);

        if ($parsed === false || $parsed < $minimum || $parsed > $maximum) {
            throw new InvalidQueryParameter($name, sprintf('must be an integer between %d and %d', $minimum, $maximum));
        }

        return $parsed;
    }

    public static function optionalCursor(Request $request, string $name): ?string
    {
        $query = $request->query->all();
        $value = $query[$name] ?? null;

        if ($value === null) {
            return null;
        }

        if (!is_string($value) || trim($value) === '' || mb_strlen($value) > 64) {
            throw new InvalidQueryParameter($name, 'must contain 1 to 64 non-blank characters');
        }

        return $value;
    }
}
