<?php

namespace App\Models;

use App\Casts\LengthIndexCast;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $spot_length_index_schedule_id
 * @property int $min_seconds
 * @property int|null $max_seconds
 * @property int|string $index_value
 * @property int $sort
 */
class SpotLengthIndexBand extends Model
{
    protected $fillable = [
        'spot_length_index_schedule_id',
        'min_seconds',
        'max_seconds',
        'index_value',
        'sort',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'spot_length_index_schedule_id' => 'integer',
            'min_seconds' => 'integer',
            'max_seconds' => 'integer',
            'index_value' => LengthIndexCast::class,
            'sort' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<SpotLengthIndexSchedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(SpotLengthIndexSchedule::class, 'spot_length_index_schedule_id');
    }

    public function covers(int $seconds): bool
    {
        if ($seconds < $this->min_seconds) {
            return false;
        }

        return $this->max_seconds === null || $seconds <= $this->max_seconds;
    }
}
