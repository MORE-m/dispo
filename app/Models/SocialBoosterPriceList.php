<?php

namespace App\Models;

use App\Enums\PriceListStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * SOCIAL-CONFIG-02: versionierter Booster-Standardbetrag (einmaliger Gesamtbetrag je Position).
 *
 * Scope: inventory × medium × optional Leistungsart × Jahr; Revisionen je Scope.
 * Lebenszyklus analog SocialPriceList (draft → active → archived).
 *
 * @property int $id
 * @property int $inventory_id
 * @property int $advertising_medium_id
 * @property int|null $social_service_type_id
 * @property int|null $influencer_id
 * @property int $influencer_scope_id
 * @property int $year
 * @property string $name
 * @property string $version
 * @property int $revision_number
 * @property int $lock_version
 * @property PriceListStatus $status
 * @property string $amount
 * @property string $scope_key
 * @property Carbon|null $published_at
 * @property Carbon|null $archived_at
 */
class SocialBoosterPriceList extends Model
{
    protected $fillable = [
        'inventory_id',
        'advertising_medium_id',
        'social_service_type_id',
        'influencer_id',
        'influencer_scope_id',
        'year',
        'name',
        'version',
        'revision_number',
        'lock_version',
        'status',
        'amount',
        'scope_key',
        'published_at',
        'archived_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'revision_number' => 'integer',
            'lock_version' => 'integer',
            'status' => PriceListStatus::class,
            'amount' => 'decimal:2',
            'published_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public static function scopeKeyFor(
        int $inventoryId,
        int $mediumId,
        ?int $serviceTypeId,
        int $year,
        ?int $influencerId = null,
    ): string {
        return sprintf(
            'i%d:m%d:t%d:inf%d:y%d',
            $inventoryId,
            $mediumId,
            $serviceTypeId ?? 0,
            $influencerId ?? 0,
            $year,
        );
    }

    public static function influencerScopeId(?int $influencerId): int
    {
        return $influencerId ?? 0;
    }

    /**
     * @return BelongsTo<Inventory, $this>
     */
    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class);
    }

    /**
     * @return BelongsTo<AdvertisingMedium, $this>
     */
    public function advertisingMedium(): BelongsTo
    {
        return $this->belongsTo(AdvertisingMedium::class);
    }

    /**
     * @return BelongsTo<SocialServiceType, $this>
     */
    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(SocialServiceType::class, 'social_service_type_id');
    }

    /**
     * @return BelongsTo<Influencer, $this>
     */
    public function influencer(): BelongsTo
    {
        return $this->belongsTo(Influencer::class);
    }
}
