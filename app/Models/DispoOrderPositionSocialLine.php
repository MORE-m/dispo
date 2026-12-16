<?php

namespace App\Models;

use App\Enums\SocialPriceSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DispoOrderPositionSocialLine extends Model
{
    protected $fillable = [
        'dispo_order_position_id',
        'social_group_id',
        'client_key',
        'service_type_code',
        'service_type_name',
        'description',
        'quantity',
        'unit',
        'unit_price',
        'list_unit_price',
        'price_source',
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
     * @return BelongsTo<DispoOrderPosition, $this>
     */
    public function dispoOrderPosition(): BelongsTo
    {
        return $this->belongsTo(DispoOrderPosition::class);
    }

    /**
     * @return BelongsTo<DispoOrderPositionSocialGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(DispoOrderPositionSocialGroup::class, 'social_group_id');
    }
}
