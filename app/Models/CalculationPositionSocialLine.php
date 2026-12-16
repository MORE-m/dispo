<?php

namespace App\Models;

use App\Enums\SocialPriceSource;
use App\Enums\SocialServiceUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * WP-P2-03 / SOC-001/002: eingefrorene Social-Leistungszeile.
 *
 * @property int $id
 * @property int $calculation_position_id
 * @property int|null $social_group_id
 * @property string|null $client_key
 * @property int|null $social_service_type_id
 * @property string $service_type_code
 * @property string $service_type_name
 * @property string|null $description
 * @property string $quantity
 * @property SocialServiceUnit|string $unit
 * @property string $unit_price
 * @property string|null $list_unit_price
 * @property SocialPriceSource $price_source
 * @property int|null $social_price_list_id
 * @property string|null $social_price_list_version
 * @property int|null $social_price_list_year
 * @property int|null $social_price_list_revision
 * @property string $line_total
 * @property string|null $planning_notes
 * @property string $booster_amount
 * @property \Illuminate\Support\Carbon|null $booster_starts_on
 * @property \Illuminate\Support\Carbon|null $booster_ends_on
 * @property string|null $booster_planning_notes
 * @property string|null $booster_price_source
 * @property string|null $booster_list_amount
 * @property int|null $social_booster_price_list_id
 * @property string|null $booster_price_list_version
 * @property int|null $booster_price_list_year
 * @property int|null $booster_price_list_revision
 * @property string|null $booster_price_list_scope
 * @property int $sort
 */
class CalculationPositionSocialLine extends Model
{
    protected $fillable = [
        'calculation_position_id',
        'social_group_id',
        'client_key',
        'social_service_type_id',
        'service_type_code',
        'service_type_name',
        'description',
        'quantity',
        'unit',
        'unit_price',
        'list_unit_price',
        'price_source',
        'social_price_list_id',
        'social_price_list_version',
        'social_price_list_year',
        'social_price_list_revision',
        'line_total',
        'planning_notes',
        'booster_amount',
        'booster_starts_on',
        'booster_ends_on',
        'booster_planning_notes',
        'booster_price_source',
        'booster_list_amount',
        'social_booster_price_list_id',
        'booster_price_list_version',
        'booster_price_list_year',
        'booster_price_list_revision',
        'booster_price_list_scope',
        'sort',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:4',
            'unit_price' => 'decimal:2',
            'list_unit_price' => 'decimal:2',
            'price_source' => SocialPriceSource::class,
            'social_price_list_year' => 'integer',
            'social_price_list_revision' => 'integer',
            'line_total' => 'decimal:2',
            'booster_amount' => 'decimal:2',
            'booster_starts_on' => 'date',
            'booster_ends_on' => 'date',
            'booster_list_amount' => 'decimal:2',
            'booster_price_list_year' => 'integer',
            'booster_price_list_revision' => 'integer',
            'sort' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<CalculationPosition, $this>
     */
    public function calculationPosition(): BelongsTo
    {
        return $this->belongsTo(CalculationPosition::class);
    }

    /**
     * @return BelongsTo<CalculationPositionSocialGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(CalculationPositionSocialGroup::class, 'social_group_id');
    }

    /**
     * @return BelongsTo<SocialServiceType, $this>
     */
    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(SocialServiceType::class, 'social_service_type_id');
    }

    /**
     * @return BelongsTo<SocialPriceList, $this>
     */
    public function priceList(): BelongsTo
    {
        return $this->belongsTo(SocialPriceList::class, 'social_price_list_id');
    }
}
