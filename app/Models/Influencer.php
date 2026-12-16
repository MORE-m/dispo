<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * SOCIAL-V2: zentraler Influencer-Stamm (Anzeigename, Aktiv-Status, Zuordnungen).
 *
 * Keine physische Löschung referenzierter Influencer – Deaktivierung statt Delete.
 *
 * @property int $id
 * @property string $display_name
 * @property bool $is_active
 * @property int $lock_version
 */
class Influencer extends Model
{
    protected $fillable = [
        'display_name',
        'is_active',
        'lock_version',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'lock_version' => 'integer',
        ];
    }

    /**
     * @return BelongsToMany<Inventory, $this>
     */
    public function inventories(): BelongsToMany
    {
        return $this->belongsToMany(Inventory::class, 'influencer_inventory')
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<AdvertisingMedium, $this>
     */
    public function advertisingMedia(): BelongsToMany
    {
        return $this->belongsToMany(AdvertisingMedium::class, 'influencer_advertising_medium')
            ->withTimestamps();
    }
}
