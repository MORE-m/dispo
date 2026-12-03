<?php

namespace App\Models;

use App\Enums\SocialServiceUnit;
use Database\Factories\SocialServiceTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * WP-P2-03 / S02: admin-pflegbare Social-Leistungsart (natürlicher Schlüssel: code).
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property int $advertising_medium_id
 * @property SocialServiceUnit $unit
 * @property int $sort
 * @property bool $is_active
 * @property int $lock_version
 */
class SocialServiceType extends Model
{
    /** @use HasFactory<SocialServiceTypeFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'description',
        'advertising_medium_id',
        'unit',
        'sort',
        'is_active',
        'lock_version',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit' => SocialServiceUnit::class,
            'sort' => 'integer',
            'is_active' => 'boolean',
            'lock_version' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<AdvertisingMedium, $this>
     */
    public function advertisingMedium(): BelongsTo
    {
        return $this->belongsTo(AdvertisingMedium::class);
    }

    /**
     * @return HasMany<SocialPriceList, $this>
     */
    public function priceLists(): HasMany
    {
        return $this->hasMany(SocialPriceList::class);
    }
}
