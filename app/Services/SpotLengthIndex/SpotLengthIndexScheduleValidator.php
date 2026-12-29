<?php

namespace App\Services\SpotLengthIndex;

use App\Services\Calculation\LengthIndexValue;
use Illuminate\Validation\ValidationException;

/**
 * PO-SPOT-INDEX-1: Aktivierungsfähige Staffel muss lückenlos, überschneidungsfrei
 * und ab Sekunde 1 bis unbegrenzt sein.
 */
final class SpotLengthIndexScheduleValidator
{
    /**
     * @param  array<int, mixed>  $bands
     * @return list<array{min_seconds: int, max_seconds: int|null, index_value: string, sort: int}>
     */
    public function normalize(array $bands, bool $forActivation): array
    {
        if ($bands === []) {
            throw ValidationException::withMessages([
                'bands' => 'Mindestens ein Längenbereich ist erforderlich.',
            ]);
        }

        $normalized = [];
        foreach ($bands as $offset => $band) {
            if (! is_array($band)) {
                throw ValidationException::withMessages([
                    "bands.{$offset}" => 'Der Längenbereich ist ungültig.',
                ]);
            }

            $min = $this->positiveInt($band['min_seconds'] ?? null, "bands.{$offset}.min_seconds", 'Die untere Sekundengrenze muss eine ganze Zahl ab 1 sein.');
            $maxRaw = $band['max_seconds'] ?? null;
            $max = null;
            if ($maxRaw !== null && $maxRaw !== '') {
                $max = $this->positiveInt($maxRaw, "bands.{$offset}.max_seconds", 'Die obere Sekundengrenze muss eine ganze Zahl ab 1 sein.');
                if ($max < $min) {
                    throw ValidationException::withMessages([
                        "bands.{$offset}.max_seconds" => 'Die obere Sekundengrenze darf nicht unter der unteren liegen.',
                    ]);
                }
            }

            $indexRaw = $band['index_value'] ?? null;
            if ($indexRaw === null || $indexRaw === '') {
                throw ValidationException::withMessages([
                    "bands.{$offset}.index_value" => 'Jeder Längenbereich benötigt einen Indexwert.',
                ]);
            }
            if (! is_numeric(is_string($indexRaw) ? str_replace(',', '.', $indexRaw) : $indexRaw) || ! LengthIndexValue::isPositive(is_int($indexRaw) || is_string($indexRaw) ? $indexRaw : (string) $indexRaw)) {
                throw ValidationException::withMessages([
                    "bands.{$offset}.index_value" => 'Der Indexwert muss eine positive Zahl sein und darf Nachkommastellen enthalten.',
                ]);
            }

            $normalized[] = [
                'min_seconds' => $min,
                'max_seconds' => $max,
                'index_value' => LengthIndexValue::normalize(is_int($indexRaw) || is_string($indexRaw) ? $indexRaw : (string) $indexRaw),
                'sort' => $offset,
            ];
        }

        usort($normalized, static function (array $left, array $right): int {
            return $left['min_seconds'] <=> $right['min_seconds']
                ?: (($left['max_seconds'] ?? PHP_INT_MAX) <=> ($right['max_seconds'] ?? PHP_INT_MAX));
        });

        foreach ($normalized as $sort => $band) {
            $normalized[$sort]['sort'] = $sort;
        }

        if ($forActivation) {
            $this->assertActivatable($normalized);
        }

        return $normalized;
    }

    /**
     * @param  list<array{min_seconds: int, max_seconds: int|null, index_value: string, sort: int}>  $bands
     */
    public function assertActivatable(array $bands): void
    {
        if ($bands === []) {
            throw ValidationException::withMessages([
                'bands' => 'Eine aktivierbare Staffel benötigt Längenbereiche.',
            ]);
        }

        if ($bands[0]['min_seconds'] !== 1) {
            throw ValidationException::withMessages([
                'bands' => 'Die Staffel muss bei 1 Sekunde beginnen.',
            ]);
        }

        $seen = [];
        $expectedMin = 1;
        $lastIndex = count($bands) - 1;

        foreach ($bands as $index => $band) {
            $key = $band['min_seconds'].':'.($band['max_seconds'] ?? 'open');
            if (isset($seen[$key])) {
                throw ValidationException::withMessages([
                    'bands' => 'Längenbereiche müssen eindeutig sein.',
                ]);
            }
            $seen[$key] = true;

            if ($band['min_seconds'] !== $expectedMin) {
                throw ValidationException::withMessages([
                    'bands' => $band['min_seconds'] < $expectedMin
                        ? 'Längenbereiche dürfen sich nicht überschneiden.'
                        : 'Längenbereiche müssen lückenlos sein.',
                ]);
            }

            $isLast = $index === $lastIndex;
            if ($isLast) {
                if ($band['max_seconds'] !== null) {
                    throw ValidationException::withMessages([
                        'bands' => 'Die Staffel muss mit einem nach oben unbegrenzten Bereich enden.',
                    ]);
                }
            } else {
                if ($band['max_seconds'] === null) {
                    throw ValidationException::withMessages([
                        'bands' => 'Nur der letzte Längenbereich darf nach oben unbegrenzt sein.',
                    ]);
                }
                $expectedMin = $band['max_seconds'] + 1;
            }

            if (! LengthIndexValue::isPositive($band['index_value'])) {
                throw ValidationException::withMessages([
                    'bands' => 'Indexwerte müssen positiv sein.',
                ]);
            }
        }
    }

    private function positiveInt(mixed $value, string $key, string $message): int
    {
        if (is_int($value)) {
            $int = $value;
        } elseif (is_string($value) && preg_match('/^[0-9]+$/', $value) === 1) {
            $int = (int) $value;
        } else {
            throw ValidationException::withMessages([$key => $message]);
        }

        if ($int < 1) {
            throw ValidationException::withMessages([$key => $message]);
        }

        return $int;
    }
}
