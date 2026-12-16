<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * WP-P2-03 / SOC-003: Influencer-Unterposition (Gruppe) innerhalb einer Social-Position.
 *
 * @property int $id
 * @property int $calculation_position_id
 * @property string|null $client_key
 * @property string $label
 * @property int|null $influencer_id
 * @property string|null $influencer_display_name
 * @property int $sort
 */
class CalculationPositionSocialGroup extends Model
{
    protected $fillable = [
        'calculation_position_id',
        'client_key',
        'label',
        'influencer_id',
        'influencer_display_name',
        'sort',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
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
     * @return HasMany<CalculationPositionSocialLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(CalculationPositionSocialLine::class, 'social_group_id')->orderBy('sort');
    }

    /**
     * @return BelongsTo<Influencer, $this>
     */
    public function influencer(): BelongsTo
    {
        return $this->belongsTo(Influencer::class);
    }
}
