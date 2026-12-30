<?php

namespace App\Models;

use App\Enums\BudgetProposalStatus;
use App\Enums\BudgetStrategy;
use App\Enums\CalculationStatus;
use App\Enums\InvoiceRecipient;
use App\Enums\PlanningMode;
use Database\Factories\CalculationFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $number
 * @property int $number_year
 * @property int $number_seq
 * @property CalculationStatus $status
 * @property PlanningMode $planning_mode
 * @property int $advisor_id
 * @property string|null $customer_name
 * @property string|null $agency_name
 * @property int<1, max>|null $customer_account_id
 * @property int<1, max>|null $agency_account_id
 * @property int<1, max>|null $customer_version_id
 * @property int<1, max>|null $agency_version_id
 * @property InvoiceRecipient|null $invoice_recipient
 * @property string|null $customer_meridian_number
 * @property string|null $agency_meridian_number
 * @property string|null $customer_salesforce_account_id
 * @property string|null $agency_salesforce_account_id
 * @property string|null $campaign
 * @property string|null $product_title
 * @property string|null $briefing
 * @property string $order_discount_percent
 * @property bool $ae_enabled
 * @property-read Collection<int, CalculationOrderDiscount> $orderDiscounts
 * @property string|null $target_budget_nn
 * @property BudgetStrategy|null $budget_strategy
 * @property BudgetProposalStatus|null $budget_proposal_status
 * @property string $media_gross
 * @property string $position_discount_total
 * @property string $order_discount_total
 * @property string $ae_total
 * @property string $nn_invest
 * @property bool $requires_special_approval
 * @property array<int, array<string, mixed>>|null $special_approval_reasons
 * @property array<string, mixed>|null $production_takeover_review
 * @property string|null $personal_discount_limit_percent
 * @property int $lock_version
 * @property int|null $configuration_snapshot_id
 * @property int|null $origin_standard_offer_version_id
 */
class Calculation extends Model
{
    /** @use HasFactory<CalculationFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'number',
        'number_year',
        'number_seq',
        'status',
        'planning_mode',
        'advisor_id',
        'customer_name',
        'agency_name',
        'customer_account_id',
        'agency_account_id',
        'customer_version_id',
        'agency_version_id',
        'invoice_recipient',
        'customer_meridian_number',
        'agency_meridian_number',
        'customer_salesforce_account_id',
        'agency_salesforce_account_id',
        'campaign',
        'product_title',
        'briefing',
        'order_discount_percent',
        'ae_enabled',
        'target_budget_nn',
        'budget_strategy',
        'budget_proposal_status',
        'media_gross',
        'position_discount_total',
        'order_discount_total',
        'ae_total',
        'nn_invest',
        'requires_special_approval',
        'special_approval_reasons',
        'production_takeover_review',
        'personal_discount_limit_percent',
        'lock_version',
        'configuration_snapshot_id',
        'origin_standard_offer_version_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CalculationStatus::class,
            'planning_mode' => PlanningMode::class,
            'invoice_recipient' => InvoiceRecipient::class,
            'budget_strategy' => BudgetStrategy::class,
            'budget_proposal_status' => BudgetProposalStatus::class,
            'order_discount_percent' => 'decimal:4',
            'ae_enabled' => 'boolean',
            'target_budget_nn' => 'decimal:2',
            'media_gross' => 'decimal:2',
            'position_discount_total' => 'decimal:2',
            'order_discount_total' => 'decimal:2',
            'ae_total' => 'decimal:2',
            'nn_invest' => 'decimal:2',
            'requires_special_approval' => 'boolean',
            'special_approval_reasons' => 'array',
            'production_takeover_review' => 'array',
            'personal_discount_limit_percent' => 'decimal:4',
            'lock_version' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function advisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'advisor_id');
    }

    /**
     * @return HasMany<CalculationPosition, $this>
     */
    public function positions(): HasMany
    {
        return $this->hasMany(CalculationPosition::class)->orderBy('sort');
    }

    /**
     * @return HasMany<BudgetProposal, $this>
     */
    public function budgetProposals(): HasMany
    {
        return $this->hasMany(BudgetProposal::class);
    }

    /**
     * @return HasMany<CalculationOrderDiscount, $this>
     */
    public function orderDiscounts(): HasMany
    {
        return $this->hasMany(CalculationOrderDiscount::class)->orderBy('sort')->orderBy('id');
    }

    /**
     * @return HasMany<DispoOrder, $this>
     */
    public function dispoOrders(): HasMany
    {
        return $this->hasMany(DispoOrder::class);
    }

    /**
     * @return BelongsTo<ConfigurationSnapshot, $this>
     */
    public function configurationSnapshot(): BelongsTo
    {
        return $this->belongsTo(ConfigurationSnapshot::class);
    }

    /**
     * Herkunft aus Standardangebotsversion (STD-005 / VER-004) – nur Nachvollziehbarkeit.
     *
     * @return BelongsTo<StandardOfferVersion, $this>
     */
    public function originStandardOfferVersion(): BelongsTo
    {
        return $this->belongsTo(StandardOfferVersion::class, 'origin_standard_offer_version_id');
    }

    /**
     * @return HasMany<CalculationFieldValue, $this>
     */
    public function fieldValues(): HasMany
    {
        return $this->hasMany(CalculationFieldValue::class);
    }
}
