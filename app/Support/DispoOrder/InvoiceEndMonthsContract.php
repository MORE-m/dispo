<?php

namespace App\Support\DispoOrder;

use Illuminate\Validation\ValidationException;

/**
 * Vertrag „Rechnung per Ende“.
 *
 * Neu: eindeutige Jahr-Monate `YYYY-MM`.
 * Historisch: Kalendermonate 1–12 ohne erfundenes Jahr.
 */
final class InvoiceEndMonthsContract
{
    public const int MIN_MONTH = 1;

    public const int MAX_MONTH = 12;

    public const string SOURCE_AUTO = 'auto';

    public const string SOURCE_MANUAL = 'manual';

    public const string SOURCE_LEGACY = 'legacy';

    public const string YEAR_MONTH_PATTERN = '/^\d{4}-(0[1-9]|1[0-2])$/';

    /**
     * @return array<int, string>
     */
    public static function monthLabels(): array
    {
        return [
            1 => 'Januar',
            2 => 'Februar',
            3 => 'März',
            4 => 'April',
            5 => 'Mai',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'August',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Dezember',
        ];
    }

    public static function monthLabel(int $month): string
    {
        return self::monthLabels()[$month] ?? (string) $month;
    }

    public static function isYearMonth(mixed $value): bool
    {
        return is_string($value) && preg_match(self::YEAR_MONTH_PATTERN, $value) === 1;
    }

    public static function isLegacyMonth(mixed $value): bool
    {
        if (is_int($value)) {
            return $value >= self::MIN_MONTH && $value <= self::MAX_MONTH;
        }

        if (is_string($value) && ctype_digit($value)) {
            $month = (int) $value;

            return $month >= self::MIN_MONTH && $month <= self::MAX_MONTH;
        }

        return false;
    }

    /**
     * @param  list<mixed>|null  $months
     * @return list<string>
     */
    public static function labelsFor(?array $months): array
    {
        $canonical = self::canonicalize($months ?? []);
        if ($canonical === null) {
            return [];
        }

        $labels = [];
        foreach ($canonical as $month) {
            $labels[] = self::labelFor($month);
        }

        return $labels;
    }

    public static function labelFor(int|string $month): string
    {
        if (self::isYearMonth($month)) {
            [$year, $monthNumber] = explode('-', (string) $month);

            return self::monthLabel((int) $monthNumber).' '.$year;
        }

        return self::monthLabel((int) $month);
    }

    /**
     * Kanonisiert auf eindeutige Werte, aufsteigend sortiert.
     * Historische Integers 1–12 und Jahr-Monate `YYYY-MM` bleiben getrennt.
     * Gemischte Listen und ungültige Werte sind auf Schreibpfaden unzulässig.
     * Leere Auswahl → null.
     *
     * @param  list<mixed>  $months
     * @return list<int|string>|null
     */
    public static function canonicalize(array $months): ?array
    {
        if ($months === []) {
            return null;
        }

        $legacy = [];
        $yearMonths = [];
        $invalid = false;

        foreach ($months as $month) {
            if (self::isYearMonth($month)) {
                $yearMonths[(string) $month] = (string) $month;

                continue;
            }

            if (self::isLegacyMonth($month)) {
                $value = (int) $month;
                $legacy[$value] = $value;

                continue;
            }

            $invalid = true;
        }

        if ($invalid || ($legacy !== [] && $yearMonths !== [])) {
            return null;
        }

        if ($yearMonths !== []) {
            ksort($yearMonths);

            return array_values($yearMonths);
        }

        if ($legacy === []) {
            return null;
        }

        ksort($legacy);

        return array_values($legacy);
    }

    /**
     * @param  list<mixed>  $months
     * @return list<string>|null
     */
    public static function canonicalizeOrFail(array $months, string $field = 'months'): ?array
    {
        return self::canonicalizeYearMonthsOrFail($months, $field);
    }

    /**
     * Schreibpfad: nur eindeutige Jahr-Monate `YYYY-MM`.
     * Historische Monatsnummern bleiben lesbar, dürfen aber nicht neu gespeichert werden.
     *
     * @param  list<mixed>  $months
     * @return list<string>|null
     */
    public static function canonicalizeYearMonthsOrFail(array $months, string $field = 'months'): ?array
    {
        if ($months === []) {
            return null;
        }

        foreach ($months as $month) {
            if (self::isLegacyMonth($month)) {
                throw ValidationException::withMessages([
                    $field => 'Neue Rechnungsmonate müssen als Jahr-Monat YYYY-MM angegeben werden.',
                ]);
            }

            if (! self::isYearMonth($month)) {
                throw ValidationException::withMessages([
                    $field => 'Rechnungsmonate müssen als Jahr-Monat YYYY-MM angegeben werden.',
                ]);
            }
        }

        $canonical = self::canonicalize($months);
        if ($canonical === null) {
            throw ValidationException::withMessages([
                $field => 'Die Monatsauswahl ist ungültig.',
            ]);
        }

        /** @var list<string> $canonical */
        return $canonical;
    }

    /**
     * @param  list<int|string>|null  $months
     */
    public static function isFilled(?array $months): bool
    {
        $canonical = self::canonicalize($months ?? []);

        return $canonical !== null && $canonical !== [];
    }

    /**
     * @param  list<int|string>|null  $left
     * @param  list<int|string>|null  $right
     */
    public static function equals(?array $left, ?array $right): bool
    {
        return self::canonicalize($left ?? []) === self::canonicalize($right ?? []);
    }

    /**
     * @param  list<mixed>|null  $months
     */
    public static function inferSource(?array $months, ?string $storedSource): ?string
    {
        if (is_string($storedSource) && in_array($storedSource, [
            self::SOURCE_AUTO,
            self::SOURCE_MANUAL,
            self::SOURCE_LEGACY,
        ], true)) {
            return $storedSource;
        }

        $canonical = self::canonicalize($months ?? []);
        if ($canonical === null) {
            return null;
        }

        foreach ($canonical as $month) {
            if (is_int($month)) {
                return self::SOURCE_LEGACY;
            }
        }

        return self::SOURCE_MANUAL;
    }
}
