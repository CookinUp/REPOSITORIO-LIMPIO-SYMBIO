<?php

declare(strict_types=1);

/** Compares recipe names without letting the database collation decide identity. */
final class RecipeNameMatch
{
    public static function key(string $name): string
    {
        $collapsed = preg_replace('/[\p{Z}\x09-\x0D\x{0085}]+/u', ' ', $name);
        if ($collapsed === null) {
            throw new InvalidArgumentException('El nombre no es UTF-8 válido.');
        }
        // Do not strip accents or punctuation, or depend on optional PHP extensions.
        return mb_strtolower(trim($collapsed, ' '), 'UTF-8');
    }

    /** Returns every matching candidate, preserving original names and IDs. */
    public static function candidates(string $name, iterable $authorizedRows): array
    {
        $nameKey = self::key($name);
        $matches = [];
        if ($nameKey === '') {
            return $matches;
        }
        foreach ($authorizedRows as $row) {
            if (self::key($row['name']) === $nameKey) {
                $matches[] = $row;
            }
        }
        return $matches;
    }

    /** Groups repeated names by source position; never collapses recipes. */
    public static function repeatedPositions(array $names): array
    {
        $groups = [];
        foreach ($names as $position => $name) {
            $key = self::key($name);
            if ($key !== '') {
                $groups[$key][] = $position;
            }
        }
        return array_values(array_filter($groups, static fn(array $positions): bool => count($positions) > 1));
    }
}
