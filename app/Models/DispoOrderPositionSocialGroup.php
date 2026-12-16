<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DispoOrderPositionSocialGroup extends Model
{
    protected $fillable = [
        'dispo_order_position_id',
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
        return ['sort' => 'integer'];
    }

    /**
     * @return BelongsTo<DispoOrderPosition, $this>
     */
    public function dispoOrderPosition(): BelongsTo
    {
        return $this->belongsTo(DispoOrderPosition::class);
    }

    /**
     * @return HasMany<DispoOrderPositionSocialLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(DispoOrderPositionSocialLine::class, 'social_group_id')->orderBy('sort');
    }
}
