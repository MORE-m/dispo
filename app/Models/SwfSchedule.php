<?php

namespace App\Models;

use App\Enums\DayGroup;
use Database\Factories\SwfScheduleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * SWF-SCHEDULE-01 / SWF-008: admin-pflegbare feste Zeitschiene (Stunden + Tagesgruppe) für ein SWF-Medium.
 *
 * Ende ist exklusiv (08:00–10:00 = Preisstunden 8 und 9), wie bei Preiszeiträumen (`TimeRangeHours`).
 *
 * @property int $id
 * @property string $name
 * @property int $advertising_medium_id
 * @property int|null $inventory_id
 * @property int $start_hour
 * @property int $end_hour_exclusive
 * @property DayGroup $day_group
 * @property int $sort
 * @property bool $is_active
 * @property int $lock_version
 */
class SwfSchedule extends Model
{
    /** @use HasFactory<SwfScheduleFactory> */
    use HasFactory;

    /**
     * Verbindlich zuerst angebundene Medien (tatsächliche Medium-Codes). Andere SWF-Medien dürfen
     * Zeitschienen ebenfalls erhalten, werden dadurch aber NICHT automatisch auf SWF-Berechnung umgestellt.
     *
     * @var list<string>
     */
    public const BINDING_MEDIUM_CODES = ['trailer_station_voice', 'promo_moderation', 'contest_payoff'];

    protected $fillable = [
        'name',
        'advertising_medium_id',
        'inventory_id',
        'start_hour',
        'end_hour_exclusive',
        'day_group',
        'sort',
        'is_active',
        'lock_version',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_hour' => 'integer',
            'end_hour_exclusive' => 'integer',
            'day_group' => DayGroup::class,
            'sort' => 'integer',
            'is_active' => 'boolean',
            'lock_version' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<AdvertisingMedium, $this>
     */
    public function advertisingMedium(): BelongsTo
    {
        return $this->belongsTo(AdvertisingMedium::class);
    }

    /**
     * @return BelongsTo<Inventory, $this>
     */
    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class);
    }
}
