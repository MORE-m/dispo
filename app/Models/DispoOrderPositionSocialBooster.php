<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
