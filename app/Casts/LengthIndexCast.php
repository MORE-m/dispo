<?php

namespace App\Casts;

use App\Services\Calculation\LengthIndexValue;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * @implements CastsAttributes<int|string|null, int|string|null>
 */
final class LengthIndexCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): int|string|null
    {
        if ($value === null || $value === '') {
            return null;
        }

        return LengthIndexValue::expose(is_numeric($value) ? (string) $value : (string) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return LengthIndexValue::normalize(is_int($value) ? $value : (string) $value);
    }
}
