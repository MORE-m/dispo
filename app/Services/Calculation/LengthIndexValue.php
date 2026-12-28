<?php

namespace App\Services\Calculation;

use InvalidArgumentException;

/**
 * PO-SPOT-INDEX-1 / SI-06: Spotlängenindex als Dezimalwert, ohne Float.
 */
final class LengthIndexValue
{
    public const SCALE = 4;

    public const NO_INDEX = '100.0000';

    /**
     * @return numeric-string
     */
    public static function normalize(int|string $value): string
    {
        $raw = is_int($value) ? (string) $value : str_replace(',', '.', trim($value));
        if ($raw === '' || ! is_numeric($raw)) {
            throw new InvalidArgumentException('Ungültiger Spotlängenindex.');
        }

        return bcadd(Decimal::of($raw), '0', self::SCALE);
    }

    public static function isPositive(int|string $value): bool
    {
        try {
            return Decimal::cmp(self::normalize($value), '0') > 0;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /**
     * JSON-/Snapshot-Ausgabe: ganze Zahlen bleiben Integer (Bestandsvertrag),
     * Nachkommastellen als Dezimalstring.
     */
    public static function expose(int|string|null $value): int|string|null
    {
        if ($value === null || $value === '') {
            return null;
        }

        $normalized = self::normalize($value);
        if (str_ends_with($normalized, '.0000')) {
            return (int) $normalized;
        }

        return rtrim(rtrim($normalized, '0'), '.');
    }

    public static function equals(int|string|null $left, int|string|null $right): bool
    {
        if ($left === null || $right === null) {
            return $left === $right;
        }

        return Decimal::cmp(self::normalize($left), self::normalize($right)) === 0;
    }
}
