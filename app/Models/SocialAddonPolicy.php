<?php

namespace App\Models;

use App\Enums\SocialAddonKey;
use App\Enums\SocialAddonState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * SOCIAL-CONFIG-01: Zustand eines Social-Zusatzbereichs je Medium / optional Inventar / optional Leistungsart.
 *
 * Fehlt ein Satz, wird nächstallgemeiner Satz bzw. der kompatible Default (optional) verwendet.
 *
 * @property int $id
 * @property int $advertising_medium_id
 * @property int|null $inventory_id
 * @property int|null $social_service_type_id
 * @property SocialAddonKey $addon_key
 * @property SocialAddonState $state
 * @property string $scope_key
 * @property int $lock_version
 */
class SocialAddonPolicy extends Model
{
    protected $fillable = [
        'advertising_medium_id',
        'inventory_id',
        'social_service_type_id',
        'addon_key',
        'state',
        'scope_key',
        'lock_version',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'addon_key' => SocialAddonKey::class,
            'state' => SocialAddonState::class,
            'lock_version' => 'integer',
        ];
    }

    public static function scopeKeyFor(int $mediumId, ?int $inventoryId, ?int $serviceTypeId, SocialAddonKey $addon): string
    {
        return sprintf('m%d:i%d:t%d:%s', $mediumId, $inventoryId ?? 0, $serviceTypeId ?? 0, $addon->value);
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

    /**
     * @return BelongsTo<SocialServiceType, $this>
     */
    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(SocialServiceType::class, 'social_service_type_id');
    }
}
