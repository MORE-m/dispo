<?php

namespace App\Support\Barter;

/**
 * BAR-01/BAR-07: operatives Buchungskennzeichen Gegengeschäft (B).
 */
final class GegengeschaeftContract
{
    public const BOOKING_CODE = 'Gegengeschäft (B)';

    public const FILTER_ALL = 'all';

    public const FILTER_BARTER = 'barter';

    public const FILTER_REGULAR = 'regular';

    /**
     * @return list<string>
     */
    public static function filterValues(): array
    {
        return [
            self::FILTER_ALL,
            self::FILTER_BARTER,
            self::FILTER_REGULAR,
        ];
    }

    public static function normalizeFilter(?string $value): string
    {
        $normalized = is_string($value) ? trim($value) : self::FILTER_ALL;

        return in_array($normalized, self::filterValues(), true)
            ? $normalized
            : self::FILTER_ALL;
    }

    public static function isBarterBookingCode(?string $bookingCode): bool
    {
        return $bookingCode === self::BOOKING_CODE;
    }
}
