<?php

namespace App\Models;

use App\Casts\LengthIndexCast;
use App\Enums\CalculationKind;
use App\Enums\PricingSettlementMode;
use App\Enums\SpotCalculationMethod;
use App\Enums\SpotComponentProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $dispo_order_id
 * @property int|null $calculation_position_id
 * @property string $inventory_name
 * @property string $advertising_medium_name
 * @property string|null $advertising_medium_code
 * @property int|null $advertising_category_id
 * @property string|null $advertising_category_key
 * @property string|null $advertising_category_name
 * @property int|null $effective_configuration_snapshot_id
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
 * @property string|null $component_calculation_strategy
 * @property SpotComponentProfile|null $component_profile
 * @property int|null $derived_component_airings
 * @property int $total_spot_count
 * @property int $length_seconds
 * @property int|string|null $length_index
 * @property int|null $spot_length_index_schedule_id
 * @property int|null $spot_length_index_year
 * @property string|null $spot_length_index_scope
 * @property int|null $spot_length_index_version
 * @property int|null $impressions
 * @property string|null $basis_tkp
 * @property string|null $list_tkp_snapshot
 * @property string|null $minimum_tkp_snapshot
 * @property string|null $final_tkp
 * @property string|null $targeting_surcharge_total
 * @property bool|null $below_minimum_tkp
 * @property int|null $oa_tkp_price_list_id
 * @property string|null $oa_tkp_price_list_version
 * @property int|null $oa_tkp_price_list_year
 * @property int|null $oa_tkp_price_list_revision
 * @property array<int, array<string, mixed>>|null $plan_rows_snapshot
 * @property array<int, array<string, mixed>>|null $time_ranges_snapshot
 * @property array<int, mixed>|null $planner_entries_snapshot
 * @property array<int, array<string, mixed>>|null $components_snapshot
 * @property array<int, array<string, mixed>>|null $position_discounts_snapshot
 * @property array<int, array<string, mixed>>|null $oa_platform_allocations_snapshot
 * @property array<int, array<string, mixed>>|null $oa_targeting_selections_snapshot
 * @property list<int|string>|null $invoice_end_months
 * @property list<string>|null $invoice_end_months_suggested
 * @property string|null $invoice_end_selection_source
 * @property string|null $operational_flight_start
 * @property string|null $operational_flight_end
 * @property string|null $line_role
 * @property string|null $production_type
 * @property string|null $production_label
 * @property string|null $production_quantity
 * @property string|null $production_unit_price
 * @property string|null $production_list_unit_price
 * @property string|null $production_override_reason
 * @property string|null $production_price_source
 * @property int|null $price_year
 * @property string|null $production_remark
 * @property int|null $production_price_list_id
 * @property string|null $production_price_list_version
 * @property string|null $production_line_gross
 */
class DispoOrderPosition extends Model
{
    public const LINE_ROLE_MEDIA = 'media';

    /** BL-P5-02a: Spotproduktion/Sonstiges, Kennzeichen S. */
    public const LINE_ROLE_PRODUCTION = 'production';

    protected $fillable = [
        'dispo_order_id',
        'calculation_position_id',
        'sort',
        'inventory_id',
        'inventory_name',
        'inventory_code',
        'advertising_medium_id',
        'advertising_medium_name',
        'advertising_medium_code',
        'booking_code',
        'planning_responsibility_key',
        'planning_responsibility_label',
        'combination_hint_text',
        'advertising_category_id',
        'advertising_category_key',
        'advertising_category_name',
        'effective_configuration_snapshot_id',
        'kind',
        'spot_method',
        'engine_profile_key',
        'calculation_method_key',
        'calculation_method_name',
        'algorithm_version',
        'length_seconds',
        'component_calculation_strategy',
        'component_profile',
        'derived_component_airings',
        'total_spot_count',
        'impressions',
        'basis_tkp',
        'list_tkp_snapshot',
        'minimum_tkp_snapshot',
        'final_tkp',
        'targeting_surcharge_total',
        'below_minimum_tkp',
        'needs_spot_redistribution',
        'price_list_id',
        'oa_tkp_price_list_id',
        'oa_tkp_price_list_version',
        'oa_tkp_price_list_year',
        'oa_tkp_price_list_revision',
        'price_list_version',
        'price_list_name',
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
        'media_gross',
        'position_discount_amount',
        'order_discount_amount',
        'ae_amount',
        'nn_invest',
        'social_booster_model',
        'pricing_settlement_mode',
        'fixed_price_nn',
        'effective_pay_factor_percent',
        'effective_total_discount_percent',
        'plan_rows_snapshot',
        'time_ranges_snapshot',
        'planner_entries_snapshot',
        'components_snapshot',
        'position_discounts_snapshot',
        'oa_platform_allocations_snapshot',
        'oa_targeting_selections_snapshot',
        'line_role',
        'period_unknown_exception',
        'period_unknown_reason',
        'production_type',
        'production_label',
        'production_quantity',
        'production_unit_price',
        'production_list_unit_price',
        'production_override_reason',
        'production_price_source',
        'price_year',
        'production_remark',
        'production_price_list_id',
        'production_price_list_version',
        'production_line_gross',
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
            'length_index' => LengthIndexCast::class,
            'spot_length_index_schedule_id' => 'integer',
            'spot_length_index_year' => 'integer',
            'spot_length_index_version' => 'integer',
            'average_second_price' => 'decimal:4',
            'surcharge_percent' => 'decimal:4',
            'position_discount_percent' => 'decimal:4',
            'ae_percent' => 'decimal:4',
            'is_discountable' => 'boolean',
            'is_ae_eligible' => 'boolean',
            'needs_spot_redistribution' => 'boolean',
            'impressions' => 'integer',
            'basis_tkp' => 'decimal:4',
            'list_tkp_snapshot' => 'decimal:4',
            'minimum_tkp_snapshot' => 'decimal:4',
            'final_tkp' => 'decimal:4',
            'targeting_surcharge_total' => 'decimal:4',
            'below_minimum_tkp' => 'boolean',
            'oa_tkp_price_list_year' => 'integer',
            'oa_tkp_price_list_revision' => 'integer',
            'media_gross' => 'decimal:2',
            'position_discount_amount' => 'decimal:2',
            'order_discount_amount' => 'decimal:2',
            'ae_amount' => 'decimal:2',
            'nn_invest' => 'decimal:2',
            'pricing_settlement_mode' => PricingSettlementMode::class,
            'fixed_price_nn' => 'decimal:2',
            'effective_pay_factor_percent' => 'decimal:4',
            'effective_total_discount_percent' => 'decimal:4',
            'plan_rows_snapshot' => 'array',
            'time_ranges_snapshot' => 'array',
            'planner_entries_snapshot' => 'array',
            'components_snapshot' => 'array',
            'position_discounts_snapshot' => 'array',
            'oa_platform_allocations_snapshot' => 'array',
            'oa_targeting_selections_snapshot' => 'array',
            'invoice_end_months' => 'array',
            'invoice_end_months_suggested' => 'array',
            // PO-CALC-TKP-1D3d-2b-1: nicht fillable – nur OperationalFlightService.
            'operational_flight_start' => 'date:Y-m-d',
            'operational_flight_end' => 'date:Y-m-d',
            'period_unknown_exception' => 'boolean',
            'production_quantity' => 'decimal:4',
            'production_unit_price' => 'decimal:2',
            'production_list_unit_price' => 'decimal:2',
            'price_year' => 'integer',
            'production_line_gross' => 'decimal:2',
        ];
    }

    public function isProductionLine(): bool
    {
        return $this->line_role === self::LINE_ROLE_PRODUCTION;
    }

    /**
     * @return BelongsTo<DispoOrder, $this>
     */
    public function dispoOrder(): BelongsTo
    {
        return $this->belongsTo(DispoOrder::class);
    }

    /**
     * @return BelongsTo<CalculationPosition, $this>
     */
    public function calculationPosition(): BelongsTo
    {
        return $this->belongsTo(CalculationPosition::class);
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
     * @return HasMany<DispoOrderPositionFieldValue, $this>
     */
    public function fieldValues(): HasMany
    {
        return $this->hasMany(DispoOrderPositionFieldValue::class);
    }

    /**
     * @return HasMany<DispoOrderPositionSocialGroup, $this>
     */
    public function socialGroups(): HasMany
    {
        return $this->hasMany(DispoOrderPositionSocialGroup::class)->orderBy('sort');
    }

    /**
     * @return HasMany<DispoOrderPositionSocialLine, $this>
     */
    public function socialLines(): HasMany
    {
        return $this->hasMany(DispoOrderPositionSocialLine::class)->orderBy('sort');
    }

    /**
     * @return HasOne<DispoOrderPositionSocialBooster, $this>
     */
    public function socialBooster(): HasOne
    {
        return $this->hasOne(DispoOrderPositionSocialBooster::class);
    }
}
