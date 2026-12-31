<?php

namespace App\Models;

use App\Casts\LengthIndexCast;
use App\Enums\CalculationKind;
use App\Enums\PricingSettlementMode;
use App\Enums\SpotCalculationMethod;
use App\Enums\SpotComponentProfile;
use Database\Factories\CalculationPositionFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property string|null $client_key
 * @property CalculationKind $kind
 * @property SpotCalculationMethod $spot_method
 * @property PricingSettlementMode $pricing_settlement_mode
 * @property string|null $fixed_price_nn
 * @property string|null $effective_pay_factor_percent
 * @property string|null $effective_total_discount_percent
 * @property string|null $engine_profile_key
 * @property string|null $calculation_method_key
 * @property string|null $calculation_method_name
 * @property string|null $algorithm_version
 * @property int $total_spot_count
 * @property int|null $impressions
 * @property string|null $basis_tkp
 * @property string|null $list_tkp_snapshot
 * @property string|null $minimum_tkp_snapshot
 * @property string|null $price_list_minimum_tkp_snapshot
 * @property string|null $final_tkp
 * @property string|null $targeting_surcharge_total
 * @property bool|null $below_minimum_tkp
 * @property int|null $oa_tkp_price_list_id
 * @property string|null $oa_tkp_price_list_version
 * @property int|null $price_year
 * @property int|null $oa_tkp_price_list_year
 * @property int|null $oa_tkp_price_list_revision
 * @property bool $needs_spot_redistribution
 * @property int $inventory_id
 * @property string|null $inventory_name
 * @property string|null $inventory_code
 * @property int $advertising_medium_id
 * @property string|null $advertising_medium_name
 * @property string|null $advertising_medium_code
 * @property int|null $advertising_category_id
 * @property string|null $advertising_category_key
 * @property string|null $advertising_category_name
 * @property int|null $effective_configuration_snapshot_id
 * @property-read Collection<int, CalculationPositionTimeRange> $timeRanges
 * @property-read Collection<int, CalculationPositionPlannerEntry> $plannerEntries
 * @property-read Collection<int, CalculationPositionComponent> $components
 * @property-read Collection<int, CalculationPositionDiscount> $discounts
 * @property-read Collection<int, CalculationPositionOaPlatformAllocation> $oaPlatformAllocations
 * @property-read Collection<int, CalculationPositionOaTargetingSelection> $oaTargetingSelections
 * @property int $length_seconds
 * @property int|string|null $length_index
 * @property int|null $spot_length_index_schedule_id
 * @property int|null $spot_length_index_year
 * @property string|null $spot_length_index_scope
 * @property int|null $spot_length_index_version
 * @property string|null $component_calculation_strategy
 * @property SpotComponentProfile|null $component_profile
 * @property string $position_discount_percent
 * @property string $ae_percent
 * @property string $surcharge_percent
 * @property string $media_gross
 * @property string $position_discount_amount
 * @property string $order_discount_amount
 * @property string $ae_amount
 * @property string $nn_invest
 */
class CalculationPosition extends Model
{
    /** @use HasFactory<CalculationPositionFactory> */
    use HasFactory;

    protected $fillable = [
        'calculation_id',
        'client_key',
        'period_unknown_exception',
        'period_unknown_reason',
        'inventory_id',
        'inventory_name',
        'inventory_code',
        'advertising_medium_id',
        'advertising_medium_name',
        'advertising_medium_code',
        'advertising_category_id',
        'advertising_category_key',
        'advertising_category_name',
        'effective_configuration_snapshot_id',
        'inventory_medium_rule_id',
        'booking_code',
        'planning_responsibility_key',
        'planning_responsibility_label',
        'combination_hint_text',
        'price_list_id',
        'price_year',
        'oa_tkp_price_list_id',
        'oa_tkp_price_list_version',
        'oa_tkp_price_list_year',
        'oa_tkp_price_list_revision',
        'kind',
        'spot_method',
        'length_seconds',
        'component_calculation_strategy',
        'component_profile',
        'total_spot_count',
        'impressions',
        'basis_tkp',
        'list_tkp_snapshot',
        'minimum_tkp_snapshot',
        'price_list_minimum_tkp_snapshot',
        'final_tkp',
        'targeting_surcharge_total',
        'below_minimum_tkp',
        'needs_spot_redistribution',
        'average_second_price',
        'length_index',
        'spot_length_index_schedule_id',
        'spot_length_index_year',
        'spot_length_index_scope',
        'spot_length_index_version',
        'surcharge_percent',
        'position_discount_percent',
        'ae_percent',
        'is_discountable',
        'is_ae_eligible',
        'price_list_version',
        'media_gross',
        'production_gross',
        'production_nn_invest',
        'social_booster_amount',
        'social_booster_model',
        'position_discount_amount',
        'order_discount_amount',
        'ae_amount',
        'nn_invest',
        'pricing_settlement_mode',
        'fixed_price_nn',
        'effective_pay_factor_percent',
        'effective_total_discount_percent',
        'sort',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => CalculationKind::class,
            'spot_method' => SpotCalculationMethod::class,
            'component_profile' => SpotComponentProfile::class,
            'average_second_price' => 'decimal:4',
            'length_index' => LengthIndexCast::class,
            'spot_length_index_schedule_id' => 'integer',
            'spot_length_index_year' => 'integer',
            'spot_length_index_version' => 'integer',
            'surcharge_percent' => 'decimal:4',
            'position_discount_percent' => 'decimal:4',
            'ae_percent' => 'decimal:4',
            'is_discountable' => 'boolean',
            'is_ae_eligible' => 'boolean',
            'period_unknown_exception' => 'boolean',
            'needs_spot_redistribution' => 'boolean',
            'impressions' => 'integer',
            'below_minimum_tkp' => 'boolean',
            'price_year' => 'integer',
            'oa_tkp_price_list_year' => 'integer',
            'oa_tkp_price_list_revision' => 'integer',
            'media_gross' => 'decimal:2',
            'production_gross' => 'decimal:2',
            'production_nn_invest' => 'decimal:2',
            'social_booster_amount' => 'decimal:2',
            'position_discount_amount' => 'decimal:2',
            'order_discount_amount' => 'decimal:2',
            'ae_amount' => 'decimal:2',
            'nn_invest' => 'decimal:2',
            'pricing_settlement_mode' => PricingSettlementMode::class,
            'fixed_price_nn' => 'decimal:2',
            'effective_pay_factor_percent' => 'decimal:4',
            'effective_total_discount_percent' => 'decimal:4',
        ];
    }

    /**
     * @return BelongsTo<Calculation, $this>
     */
    public function calculation(): BelongsTo
    {
        return $this->belongsTo(Calculation::class);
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
     * DF-3.3a2β: historisch eingefrorene Oberkategorie der Position.
     *
     * @return BelongsTo<AdvertisingCategory, $this>
     */
    public function advertisingCategory(): BelongsTo
    {
        return $this->belongsTo(AdvertisingCategory::class, 'advertising_category_id');
    }

    /**
     * DF-3.3a2β / VER-003: positionsscharfer Effektiv-Snapshot.
     *
     * @return BelongsTo<ConfigurationSnapshot, $this>
     */
    public function effectiveConfigurationSnapshot(): BelongsTo
    {
        return $this->belongsTo(ConfigurationSnapshot::class, 'effective_configuration_snapshot_id');
    }

    /**
     * @return BelongsTo<PriceList, $this>
     */
    public function priceList(): BelongsTo
    {
        return $this->belongsTo(PriceList::class);
    }

    /**
     * @return HasMany<SpotClassicPlanRow, $this>
     */
    public function planRows(): HasMany
    {
        return $this->hasMany(SpotClassicPlanRow::class);
    }

    /**
     * @return HasMany<CalculationPositionTimeRange, $this>
     */
    public function timeRanges(): HasMany
    {
        return $this->hasMany(CalculationPositionTimeRange::class)->orderBy('sort')->orderBy('id');
    }

    /**
     * @return HasMany<CalculationPositionPlannerEntry, $this>
     */
    public function plannerEntries(): HasMany
    {
        return $this->hasMany(CalculationPositionPlannerEntry::class)
            ->orderBy('date')
            ->orderBy('hour')
            ->orderBy('id');
    }

    /**
     * @return HasMany<CalculationPositionComponent, $this>
     */
    public function components(): HasMany
    {
        return $this->hasMany(CalculationPositionComponent::class)
            ->orderBy('sort')
            ->orderBy('id');
    }

    /**
     * BL-P5-02a: eingefrorene Produktionszeilen (Spotproduktion).
     *
     * @return HasMany<CalculationPositionProductionLine, $this>
     */
    public function productionLines(): HasMany
    {
        return $this->hasMany(CalculationPositionProductionLine::class)
            ->orderBy('sort')
            ->orderBy('id');
    }

    /**
     * @return HasMany<CalculationPositionSocialGroup, $this>
     */
    public function socialGroups(): HasMany
    {
        return $this->hasMany(CalculationPositionSocialGroup::class)
            ->orderBy('sort')
            ->orderBy('id');
    }

    /**
     * @return HasMany<CalculationPositionSocialLine, $this>
     */
    public function socialLines(): HasMany
    {
        return $this->hasMany(CalculationPositionSocialLine::class)
            ->orderBy('sort')
            ->orderBy('id');
    }

    /**
     * @return HasOne<CalculationPositionSocialBooster, $this>
     */
    public function socialBooster(): HasOne
    {
        return $this->hasOne(CalculationPositionSocialBooster::class);
    }

    /**
     * @return HasMany<CalculationPositionDiscount, $this>
     */
    public function discounts(): HasMany
    {
        return $this->hasMany(CalculationPositionDiscount::class)->orderBy('sort')->orderBy('id');
    }

    /**
     * PO-CALC-TKP-1B: eingefrorene Plattform-Impressions.
     *
     * @return HasMany<CalculationPositionOaPlatformAllocation, $this>
     */
    public function oaPlatformAllocations(): HasMany
    {
        return $this->hasMany(CalculationPositionOaPlatformAllocation::class)
            ->orderBy('sort')
            ->orderBy('id');
    }

    /**
     * PO-CALC-TKP-1B: eingefrorene Targeting-Auswahlen.
     *
     * @return HasMany<CalculationPositionOaTargetingSelection, $this>
     */
    public function oaTargetingSelections(): HasMany
    {
        return $this->hasMany(CalculationPositionOaTargetingSelection::class)
            ->orderBy('sort')
            ->orderBy('id');
    }

    /**
     * @return HasMany<CalculationPositionFieldValue, $this>
     */
    public function fieldValues(): HasMany
    {
        return $this->hasMany(CalculationPositionFieldValue::class);
    }
}
