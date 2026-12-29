<?php

namespace App\Models;

use App\Enums\SpotLengthIndexScheduleStatus;
use App\Enums\SpotLengthIndexScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $price_year
 * @property SpotLengthIndexScope $scope
 * @property int|null $inventory_id
 * @property string $scope_key
 * @property int $version_number
 * @property SpotLengthIndexScheduleStatus $status
 * @property int $lock_version
 * @property string|null $active_scope_key
 * @property int|null $created_by_user_id
 * @property int|null $activated_by_user_id
 * @property Carbon|null $activated_at
 * @property Carbon|null $archived_at
 * @property int|null $superseded_schedule_id
 * @property string|null $notes
 */
class SpotLengthIndexSchedule extends Model
{
    protected $fillable = [
        'price_year',
        'scope',
        'inventory_id',
        'scope_key',
        'version_number',
        'status',
        'lock_version',
        'active_scope_key',
        'created_by_user_id',
        'activated_by_user_id',
        'activated_at',
        'archived_at',
        'superseded_schedule_id',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_year' => 'integer',
            'scope' => SpotLengthIndexScope::class,
            'inventory_id' => 'integer',
            'version_number' => 'integer',
            'status' => SpotLengthIndexScheduleStatus::class,
            'lock_version' => 'integer',
            'created_by_user_id' => 'integer',
            'activated_by_user_id' => 'integer',
            'activated_at' => 'datetime',
            'archived_at' => 'datetime',
            'superseded_schedule_id' => 'integer',
        ];
    }

    public static function scopeKeyFor(?int $inventoryId): string
    {
        return $inventoryId === null ? 'standard' : 'inv:'.$inventoryId;
    }

    public static function activeScopeKey(int $priceYear, ?int $inventoryId): string
    {
        return $priceYear.':'.self::scopeKeyFor($inventoryId);
    }

    /**
     * @return HasMany<SpotLengthIndexBand, $this>
     */
    public function bands(): HasMany
    {
        return $this->hasMany(SpotLengthIndexBand::class)->orderBy('sort')->orderBy('min_seconds');
    }

    /**
     * @return BelongsTo<Inventory, $this>
     */
    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function activatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'activated_by_user_id');
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function supersededSchedule(): BelongsTo
    {
        return $this->belongsTo(self::class, 'superseded_schedule_id');
    }
}
