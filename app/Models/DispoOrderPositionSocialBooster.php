<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $dispo_order_position_id
 * @property string $amount
 * @property Carbon|null $starts_on
 * @property Carbon|null $ends_on
 * @property string|null $planning_notes
 * @property string|null $price_source
 * @property string|null $list_amount
 * @property string|null $price_list_version
 * @property int|null $price_list_year
 * @property int|null $price_list_revision
 * @property string|null $price_list_scope service_type|general|null
 */
class DispoOrderPositionSocialBooster extends Model
{
    protected $fillable = [
        'dispo_order_position_id',
        'amount',
        'starts_on',
        'ends_on',
        'planning_notes',
        'price_source',
        'list_amount',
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
     * @return BelongsTo<DispoOrderPosition, $this>
     */
    public function dispoOrderPosition(): BelongsTo
    {
        return $this->belongsTo(DispoOrderPosition::class);
    }
}
