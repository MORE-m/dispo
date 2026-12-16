<?php

namespace App\Models;

use App\Enums\PriceListStatus;
use App\Enums\SocialServiceUnit;
use Database\Factories\SocialPriceListFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * WP-P2-03: Social-Standardpreisliste (Familie social).
 *
 * Natürlicher Schlüssel (Transfer): inventory_code × medium_code × service_type_code × year × revision_number.
 *
 * @property int $id
 * @property int $inventory_id
 * @property int $advertising_medium_id
 * @property int $social_service_type_id
 * @property int|null $influencer_id
 * @property int $influencer_scope_id
 * @property int $year
 * @property string $name
 * @property string $version
 * @property int $revision_number
 * @property int $lock_version
 * @property PriceListStatus $status
 * @property SocialServiceUnit $unit
 * @property string $unit_price
 * @property Carbon|null $published_at
 * @property Carbon|null $archived_at
 */
class SocialPriceList extends Model
{
    /** @use HasFactory<SocialPriceListFactory> */
    use HasFactory;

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
        'unit',
        'unit_price',
        'published_at',
        'archived_at',
    ];

    public static function influencerScopeId(?int $influencerId): int
    {
        return $influencerId ?? 0;
    }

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
            'unit' => SocialServiceUnit::class,
            'unit_price' => 'decimal:2',
            'published_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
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
