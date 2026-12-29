<?php

namespace App\Services\Calculation;

use InvalidArgumentException;

/**
 * SPT-009, SPT-015, PO-SPOT-INDEX-1.
 *
 * Reine Längenauflösung gegen eine übergebene Staffel. Keine hartcodierte
 * operative Staffel und kein Jahres-Fallback.
 */
final class SpotLengthIndex
{
    /**
     * Historische 2026-Staffel ausschließlich für Migration, Tests und Doku.
     *
     * @return list<array{min_seconds: int, max_seconds: int|null, index_value: string}>
     */
    public static function operational2026Bands(): array
    {
        return [
            ['min_seconds' => 1, 'max_seconds' => 15, 'index_value' => '110.0000'],
            ['min_seconds' => 16, 'max_seconds' => 24, 'index_value' => '105.0000'],
            ['min_seconds' => 25, 'max_seconds' => 34, 'index_value' => '100.0000'],
            ['min_seconds' => 35, 'max_seconds' => null, 'index_value' => '95.0000'],
        ];
    }

    /**
     * @param  list<array{min_seconds: int, max_seconds: int|null, index_value: int|string}>  $bands
     */
    public static function forSeconds(int $seconds, array $bands): string
    {
        if ($seconds < 1) {
            throw new InvalidArgumentException('Spotlänge muss mindestens 1 Sekunde betragen.');
        }

        foreach ($bands as $band) {
            $min = (int) $band['min_seconds'];
            $max = $band['max_seconds'] === null ? null : (int) $band['max_seconds'];
            if ($seconds < $min) {
                continue;
            }
            if ($max !== null && $seconds > $max) {
                continue;
            }

            return LengthIndexValue::normalize($band['index_value']);
        }

        throw new InvalidArgumentException(
            'Für die Spotlänge '.$seconds.' Sekunden ist kein Index in der Staffel hinterlegt.',
        );
    }

    /**
     * Nur für Unit-Tests der bisherigen 2026-Grenzen, nicht für operative Berechnung.
     */
    public static function forSecondsOperational2026(int $seconds): int
    {
        $exposed = LengthIndexValue::expose(self::forSeconds($seconds, self::operational2026Bands()));
        if (! is_int($exposed)) {
            throw new InvalidArgumentException('Die 2026-Staffel muss ganzzahlige Indexwerte liefern.');
        }

        return $exposed;
    }
}
