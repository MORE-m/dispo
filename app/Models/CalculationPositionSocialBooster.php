<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * WP-P2-03 / S03 / SOC-004/006: Boosterbudget getrennt vom Medienpreis.
 *
 * @property int $id
 * @property int $calculation_position_id
 * @property string $amount
 * @property Carbon|null $starts_on
 * @property Carbon|null $ends_on
 * @property string|null $planning_notes
 * @property string|null $price_source
 * @property string|null $list_amount
 * @property int|null $social_booster_price_list_id
 * @property string|null $price_list_version
 * @property int|null $price_list_year
 * @property int|null $price_list_revision
 * @property string|null $price_list_scope service_type|general|null
 */
class CalculationPositionSocialBooster extends Model
{
    protected $fillable = [
        'calculation_position_id',
        'amount',
        'starts_on',
        'ends_on',
        'planning_notes',
        'price_source',
        'list_amount',
        'social_booster_price_list_id',
        'price_list_version',
        'price_list_year',
        'price_list_revision',
        'price_list_scope',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'list_amount' => 'decimal:2',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<CalculationPosition, $this>
     */
    public function calculationPosition(): BelongsTo
    {
        return $this->belongsTo(CalculationPosition::class);
    }
}
