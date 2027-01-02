<?php

namespace App\Http\Controllers;

use App\Enums\BudgetProposalStatus;
use App\Enums\BudgetStrategy;
use App\Enums\DayGroup;
use App\Enums\DiscountType;
use App\Enums\FieldType;
use App\Enums\PlanningMode;
use App\Enums\SpotComponentProfile;
use App\Http\Requests\Calculation\BudgetProposalPayloadRequest;
use App\Http\Requests\Calculation\CalculationPayloadRequest;
use App\Models\AdvertisingMedium;
use App\Models\BudgetProposal;
use App\Models\Calculation;
use App\Models\CalculationOrderDiscount;
use App\Models\CalculationPosition;
use App\Models\CalculationPositionDiscount;
use App\Models\CalculationPositionPlannerEntry;
use App\Models\CalculationPositionProductionLine;
use App\Models\CalculationPositionTimeRange;
use App\Models\ConfigurationSnapshot;
use App\Models\DispoOrder;
use App\Models\FieldDefinition;
use App\Models\Inventory;
use App\Models\InventoryMediumRule;
use App\Models\OaPlatform;
use App\Models\OaTargetingDefinition;
use App\Models\PriceList;
use App\Models\SpotClassicPlanRow;
use App\Models\SwfSchedule;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Calculation\BudgetProposalFingerprint;
use App\Services\Calculation\BudgetSpotProposalService;
use App\Services\Calculation\CalculationWriter;
use App\Services\Calculation\Decimal;
use App\Services\Calculation\FreePosition\FreePositionWriterPositionResolver;
use App\Services\Calculation\OaTkp\OaTkpPricingMetadataService;
use App\Services\Calculation\OaTkp\OaTkpWriterPositionResolver;
use App\Services\Calculation\SocialMedia\SocialMediaWriterPositionResolver;
use App\Services\Calculation\SocialMedia\SocialPricingMetadataService;
use App\Services\DispoOrder\DispoOrderRevisionContext;
use App\Services\DynamicField\CalculationDynamicFieldWriter;
use App\Services\DynamicField\ConfigurationSnapshotFreezeService;
use App\Services\Overview\TradeTypeOverviewService;
use App\Support\Advertising\AdvertisingMediumCalculationMethodOptionsResolver;
use App\Support\Advertising\AdvertisingMediumLiveBookability;
use App\Support\Advertising\SpotComponentProfileContract;
use App\Support\Barter\GegengeschaeftContract;
use App\Support\Calculation\FreePositionHttpReleaseGuard;
use App\Support\Calculation\OaTkpHttpReleaseGuard;
use App\Support\Calculation\OaTkpWizardCapability;
use App\Support\DynamicField\ChoiceFieldValueContract;
use App\Support\Inventory\InventoryIdentity;
use App\Support\OnlineAudio\OaTkpCoreMedia;
use App\Support\PriceList\PriceListCalendar;
use App\Support\PriceList\PriceListYearSelection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class CalculationController extends Controller
{
    public function __construct(
        private readonly CalculationWriter $writer,
        private readonly BudgetSpotProposalService $spotProposals,
        private readonly BudgetProposalFingerprint $budgetFingerprints,
        private readonly AuditLogger $audit,
        private readonly DispoOrderRevisionContext $dispoOrderRevisionContext,
        private readonly CalculationDynamicFieldWriter $dynamicFields,
        private readonly ConfigurationSnapshotFreezeService $freeze,
        private readonly AdvertisingMediumLiveBookability $liveBookability = new AdvertisingMediumLiveBookability,
        private readonly AdvertisingMediumCalculationMethodOptionsResolver $methodOptionsResolver = new AdvertisingMediumCalculationMethodOptionsResolver,
        private readonly OaTkpPricingMetadataService $oaTkpPricingMetadata = new OaTkpPricingMetadataService,
        private readonly SocialPricingMetadataService $socialPricingMetadata = new SocialPricingMetadataService,
        private readonly TradeTypeOverviewService $tradeTypeOverview = new TradeTypeOverviewService,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Calculation::class);

        $tradeType = GegengeschaeftContract::normalizeFilter(
            is_string($request->query('trade_type')) ? $request->query('trade_type') : null,
        );
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $perPage = 50;

        $baseQuery = Calculation::query()
            ->with('advisor')
            ->withExists([
                'positions as has_barter_positions' => fn ($query) => $query
                    ->where('booking_code', GegengeschaeftContract::BOOKING_CODE),
            ]);

        if ($search !== '') {
            $like = '%'.$search.'%';
            $baseQuery->where(function ($query) use ($like): void {
                $query->where('number', 'like', $like)
                    ->orWhere('campaign', 'like', $like)
                    ->orWhere('customer_name', 'like', $like);
            });
        }

        $filteredQuery = $this->tradeTypeOverview->scopeCalculationsByTradeType(
            clone $baseQuery,
            $tradeType,
        );

        $filteredTotals = $this->tradeTypeOverview->sumCalculationPositions(
            clone $filteredQuery,
            $tradeType,
        );
        $barterTotals = $this->tradeTypeOverview->sumCalculationPositions(
            clone $filteredQuery,
            GegengeschaeftContract::FILTER_BARTER,
        );

        $paginator = (clone $filteredQuery)
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        $calculations = $paginator->getCollection()->map(fn (Calculation $calculation): array => [
            'id' => $calculation->id,
            'number' => $calculation->number,
            'campaign' => $calculation->campaign,
            'nn_invest' => (string) $calculation->nn_invest,
            'requires_special_approval' => $calculation->requires_special_approval,
            'has_barter_positions' => (bool) $calculation->getAttribute('has_barter_positions'),
        ])->values();

        return Inertia::render('calculations/index', [
            'calculations' => $calculations,
            'filters' => [
                'trade_type' => $tradeType,
                'q' => $search,
            ],
            'filtered_totals' => $filteredTotals,
            'barter_totals' => $barterTotals,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'canCreate' => $request->user()?->can('create', Calculation::class) ?? false,
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Calculation::class);

        return Inertia::render('calculations/wizard', $this->wizardProps($request, null, forCalculationWizard: true));
    }

    public function store(CalculationPayloadRequest $request): RedirectResponse
    {
        $this->authorize('create', Calculation::class);

        /** @var User $user */
        $user = $request->user();
        $payload = $request->payload();
        OaTkpHttpReleaseGuard::assertMutationAllowed($payload);
        FreePositionHttpReleaseGuard::assertMutationAllowed($payload);
        $calculation = $this->writer->create($payload, $user);

        return redirect()
            ->route('calculations.edit', $calculation)
            ->with('success', 'Kalkulation gespeichert.');
    }

    public function edit(Request $request, Calculation $calculation): Response
    {
        $this->authorize('view', $calculation);

        $calculation->load([
            'positions.planRows',
            'positions.timeRanges',
            'positions.discounts',
            'positions.productionLines',
            'positions.inventory',
            'positions.advertisingMedium',
            'positions.priceList',
            'positions.oaPlatformAllocations',
            'positions.oaTargetingSelections',
            'positions.fieldValues.snapshotFieldDefinition',
            'positions.effectiveConfigurationSnapshot.fieldDefinitions',
            'positions.effectiveConfigurationSnapshot.rules',
            'orderDiscounts',
            'configurationSnapshot.fieldDefinitions',
            'configurationSnapshot.rules',
            'fieldValues.snapshotFieldDefinition',
        ]);

        return Inertia::render('calculations/wizard', $this->wizardProps($request, $calculation, forCalculationWizard: true));
    }

    /**
     * Shared Inertia props for Kalkulations- und Standardangebots-Wizard.
     *
     * Standard Offers: kein OA-TKP Soft-Open (Capability beeinflusst SO nicht).
     *
     * @return array<string, mixed>
     */
    public function buildWizardProps(Request $request, ?Calculation $calculation = null): array
    {
        return $this->wizardProps($request, $calculation, forCalculationWizard: false);
    }

    public function update(CalculationPayloadRequest $request, Calculation $calculation): RedirectResponse
    {
        $this->authorize('update', $calculation);

        /** @var User $user */
        $user = $request->user();
        $payload = $request->payload();
        OaTkpHttpReleaseGuard::assertMutationAllowed($payload, $calculation);
        FreePositionHttpReleaseGuard::assertMutationAllowed($payload, $calculation);
        $this->writer->update($calculation, $payload, $user);

        return redirect()
            ->route('calculations.edit', $calculation)
            ->with('success', 'Kalkulation gespeichert.');
    }

    public function preview(CalculationPayloadRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $existing = null;

        if ($request->integer('calculation_id') > 0) {
            $existing = Calculation::query()
                ->with(['positions.planRows', 'positions.timeRanges', 'positions.discounts', 'positions.components', 'positions.priceList', 'positions.productionLines.productionPriceList', 'orderDiscounts'])
                ->findOrFail($request->integer('calculation_id'));
            $this->authorize('view', $existing);
        } else {
            $this->authorize('create', Calculation::class);
        }

        $payload = $request->payload();
        OaTkpHttpReleaseGuard::assertPreviewAllowed($payload, $existing);
        FreePositionHttpReleaseGuard::assertPreviewAllowed($payload, $existing);

        $totals = $this->writer->preview($payload, $user, $existing)->toArray();
        $totals['positions'] = $this->writer->attachSpotLengthIndexMeta(
            $this->attachPreviewPositionIdentities(
                $totals['positions'] ?? [],
                $payload['positions'] ?? [],
            ),
        );

        return response()->json([
            'totals' => $totals,
        ]);
    }

    /**
     * PO-CALC-TKP-1D2a: readonly OA-TKP Pricing Metadata (Expected-Token-Kandidat für Rebind).
     */
    public function oaTkpPricingMetadata(Request $request): JsonResponse
    {
        $this->authorize('create', Calculation::class);

        $validated = $request->validate([
            'advertising_medium_id' => ['required', 'integer', 'min:1'],
            'inventory_id' => ['required', 'integer', 'min:1'],
            'price_year' => ['nullable', 'integer'],
        ]);

        $metadata = $this->oaTkpPricingMetadata->resolve(
            (int) $validated['advertising_medium_id'],
            (int) $validated['inventory_id'],
            isset($validated['price_year']) ? (int) $validated['price_year'] : null,
        );

        return response()->json(['metadata' => $metadata]);
    }

    /**
     * DF-3.3a2β: Feldschema für den Wizard.
     * Bestehende Kalkulationen: eingefrorenes Schema (Gen 1–3).
     * Neue Kalkulationen: Live Gen-3-Basis; mit `advertising_medium_id` das
     * positionsbezogene Live-Schema im Werbemittelkontext.
     */
    public function socialPricingMetadata(Request $request): JsonResponse
    {
        $this->authorize('create', Calculation::class);

        $inventoryId = (int) $request->query('inventory_id');
        $mediumId = (int) $request->query('advertising_medium_id');
        $year = (int) $request->query('year', now()->year);

        return response()->json(
            $this->socialPricingMetadata->resolve($inventoryId, $mediumId, $year),
        );
    }

    public function fieldSchema(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'calculation_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'advertising_medium_id' => ['sometimes', 'nullable', 'integer', 'min:1', 'exists:advertising_media,id'],
        ]);

        $mediumId = isset($validated['advertising_medium_id'])
            ? (int) $validated['advertising_medium_id']
            : null;

        if (array_key_exists('calculation_id', $validated) && $validated['calculation_id'] !== null) {
            /** @var Calculation $calculation */
            $calculation = Calculation::query()
                ->with(['configurationSnapshot.fieldDefinitions', 'configurationSnapshot.rules'])
                ->findOrFail((int) $validated['calculation_id']);
            $this->authorize('view', $calculation);

            $fieldSchema = $this->fieldSchemaProp($calculation, $mediumId);

            return response()->json([
                'fieldSchema' => $fieldSchema,
                'format_version' => $fieldSchema['format_version'],
                'target_format_version' => $fieldSchema['format_version'],
            ]);
        }

        $this->authorize('create', Calculation::class);

        $resolved = $mediumId !== null && $mediumId > 0
            ? $this->freeze->resolveLivePositionSchema($mediumId)
            : $this->freeze->resolveLiveSchemaForCalculationV3();

        if ($resolved['has_blocking_conflicts']) {
            throw ValidationException::withMessages([
                'configuration' => 'Die aktive Feldkonfiguration ist widersprüchlich und kann nicht verwendet werden.',
                'conflicts' => array_map(
                    static fn (array $conflict): string => (string) $conflict['message'],
                    $resolved['conflicts'],
                ),
            ]);
        }

        $fieldSchema = $this->liveFieldSchemaProp($resolved);

        return response()->json([
            'fieldSchema' => $fieldSchema,
            'format_version' => $fieldSchema['format_version'],
            'target_format_version' => ConfigurationSnapshot::FORMAT_VERSION_CONTEXTUAL_FREEZE,
        ]);
    }

    /**
     * Live-Feldschema für Standardangebots-Wizard (AUTH-006, ohne Calc-Recht).
     */
    public function liveFieldSchemaJson(?int $mediumId = null): JsonResponse
    {
        $resolved = $mediumId !== null && $mediumId > 0
            ? $this->freeze->resolveLivePositionSchema($mediumId)
            : $this->freeze->resolveLiveSchemaForCalculationV3();

        if ($resolved['has_blocking_conflicts']) {
            throw ValidationException::withMessages([
                'configuration' => 'Die aktive Feldkonfiguration ist widersprüchlich und kann nicht verwendet werden.',
                'conflicts' => array_map(
                    static fn (array $conflict): string => (string) $conflict['message'],
                    $resolved['conflicts'],
                ),
            ]);
        }

        $fieldSchema = $this->liveFieldSchemaProp($resolved);

        return response()->json([
            'fieldSchema' => $fieldSchema,
            'format_version' => $fieldSchema['format_version'],
            'target_format_version' => ConfigurationSnapshot::FORMAT_VERSION_CONTEXTUAL_FREEZE,
        ]);
    }

    public function proposeBudget(BudgetProposalPayloadRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $payload = $request->payload();
        $existing = null;

        if ($request->integer('calculation_id') > 0) {
            $existing = Calculation::query()
                ->with(['positions.planRows', 'positions.timeRanges', 'positions.discounts', 'positions.components', 'positions.priceList', 'positions.productionLines.productionPriceList', 'orderDiscounts'])
                ->findOrFail($request->integer('calculation_id'));
            $this->authorize('update', $existing);
        } else {
            $this->authorize('create', Calculation::class);
        }

        $proposal = $this->spotProposals->propose($payload, $existing);

        if ($existing !== null) {
            BudgetProposal::query()
                ->where('calculation_id', $existing->id)
                ->whereNull('applied_at')
                ->update(['status' => BudgetProposalStatus::Stale]);

            $stored = BudgetProposal::query()->create([
                'calculation_id' => $existing->id,
                'strategy' => BudgetStrategy::from($proposal['strategy']),
                'status' => BudgetProposalStatus::from($proposal['status'] ?? BudgetProposalStatus::Current->value),
                'algorithm_version' => $proposal['algorithm_version'] ?? null,
                'input_fingerprint' => $proposal['input_fingerprint'] ?? null,
                'target_budget_nn' => $proposal['target_budget_nn'],
                'lock_version' => $existing->lock_version,
                'payload' => $proposal,
                'calculated_at' => now(),
                'created_by' => $user->id,
            ]);
            $proposal['id'] = $stored->id;
            $proposal['lock_version'] = $existing->lock_version;

            $existing->budget_proposal_status = BudgetProposalStatus::Current;
            $existing->budget_strategy = BudgetStrategy::from($proposal['strategy']);
            $existing->save();

            $this->audit->record($existing, 'budget.proposed', $user, null, [
                'proposal_id' => $stored->id,
                'strategy' => $proposal['strategy'],
                'lock_version' => $existing->lock_version,
            ]);
        }

        return response()->json(['proposal' => $proposal]);
    }

    public function applyBudget(Request $request, Calculation $calculation, BudgetProposal $proposal): RedirectResponse
    {
        $this->authorize('update', $calculation);

        /** @var User $user */
        $user = $request->user();

        $proposal->refresh();

        $this->writer->applyBudgetProposal($calculation, $proposal, $user);

        return redirect()
            ->route('calculations.edit', $calculation)
            ->with('success', 'Vorschlag übernommen. Die Mengen bleiben editierbar.');
    }

    /**
     * @param  bool  $forCalculationWizard  true = Soft-Open OA-TKP Options/Props unter Capability; false = Standard Offers (kein Soft-Open)
     * @return array<string, mixed>
     */
    private function wizardProps(Request $request, ?Calculation $calculation, bool $forCalculationWizard = true): array
    {
        $calculation?->loadMissing([
            'positions.planRows',
            'positions.timeRanges',
            'positions.plannerEntries',
            'positions.components',
            'positions.discounts',
            'positions.productionLines',
            'positions.socialGroups',
            'positions.socialLines',
            'positions.socialBooster',
            'positions.inventory',
            'positions.oaPlatformAllocations',
            'positions.oaTargetingSelections',
            'orderDiscounts',
            'budgetProposals',
        ]);

        $includeWizardPlannedTkp = $forCalculationWizard
            && OaTkpWizardCapability::allowsWizardPreviewSurface()
            && ! OaTkpWizardCapability::pairIsReleased();

        $oaReloadByPositionId = [];
        $hasStructuredReloadPositions = $calculation !== null
            && $calculation->positions->contains(
                fn (CalculationPosition $position): bool => OaTkpWriterPositionResolver::isStoredOaTkp($position)
                    || FreePositionWriterPositionResolver::isStored($position)
                    || SocialMediaWriterPositionResolver::isStored($position),
            );
        // OA-/Free-/Social-Positionen: kanonischer Reload aus payloadFromCalculation.
        if ($hasStructuredReloadPositions) {
            foreach ($this->writer->payloadFromCalculation($calculation)['positions'] ?? [] as $reloadPosition) {
                if (! is_array($reloadPosition) || ! isset($reloadPosition['id'])) {
                    continue;
                }
                $storedPosition = $calculation->positions->firstWhere('id', (int) $reloadPosition['id']);
                if (! OaTkpWriterPositionResolver::isStoredOaTkp($storedPosition)
                    && ! FreePositionWriterPositionResolver::isStored($storedPosition)
                    && ! SocialMediaWriterPositionResolver::isStored($storedPosition)) {
                    continue;
                }
                $oaReloadByPositionId[(int) $reloadPosition['id']] = $reloadPosition;
            }
        }

        $latestBudgetProposal = null;
        $appliedBudgetProposal = null;
        if ($calculation !== null && $calculation->planning_mode === PlanningMode::Budget) {
            $applied = $calculation->budgetProposals
                ->whereNotNull('applied_at')
                ->sortByDesc('id')
                ->first();

            if ($applied !== null) {
                $appliedBudgetProposal = [
                    'id' => $applied->id,
                    'input_fingerprint' => $applied->input_fingerprint,
                    'status' => $applied->status->value,
                    'payload' => $applied->payloadArray(),
                    'applied_at' => $applied->applied_at?->toIso8601String(),
                ];
            }

            $latest = $calculation->budgetProposals
                ->whereNull('applied_at')
                ->sortByDesc('id')
                ->first();

            if ($latest !== null) {
                $latestPayload = $latest->payloadArray();
                $latestStatus = $this->budgetFingerprints->statusFromProposal(
                    [
                        'status' => $latest->status->value,
                        'input_fingerprint' => $latest->input_fingerprint,
                    ],
                    [
                        'target_budget_nn' => (string) $latest->target_budget_nn,
                        'budget_elements' => is_array($latestPayload['budget_elements'] ?? null)
                            ? $latestPayload['budget_elements']
                            : [],
                        'order_discounts' => is_array($latestPayload['order_discounts'] ?? null)
                            ? $latestPayload['order_discounts']
                            : [],
                        'ae_enabled' => (bool) ($latestPayload['ae_enabled'] ?? false),
                    ],
                    $calculation,
                );
                $latestBudgetProposal = [
                    'id' => $latest->id,
                    'input_fingerprint' => $latest->input_fingerprint,
                    'status' => $latestStatus->value,
                    'payload' => $latestPayload,
                ];
            }
        }

        $activeInventories = Inventory::query()
            ->where('is_active', true)
            ->orderBy('sort')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'type', 'logo_path', 'is_active']);

        $historicalInventoryIds = $calculation !== null
            ? $calculation->positions->pluck('inventory_id')->unique()->values()
            : collect();

        $historicalInventories = Inventory::query()
            ->whereIn('id', $historicalInventoryIds)
            ->where('is_active', false)
            ->orderBy('sort')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'type', 'logo_path', 'is_active']);

        $inventories = $activeInventories->concat($historicalInventories)->values();

        $activeMedia = AdvertisingMedium::query()
            ->with([
                'category.defaultCalculationMethod',
                'category.calculationMethodAssignments.calculationMethod',
                'defaultCalculationMethod',
                'calculationMethodAssignments.calculationMethod',
            ])
            ->where('is_active', true)
            ->get(['id', 'name', 'code', 'kind', 'category_id', 'default_length_seconds', 'is_discountable', 'is_ae_eligible', 'is_active', 'calculation_method_mode', 'default_calculation_method_id', 'component_profile']);

        $historicalMediumIds = $calculation !== null
            ? $calculation->positions->pluck('advertising_medium_id')->unique()->values()
            : collect();

        $historicalMedia = AdvertisingMedium::query()
            ->with([
                'category.defaultCalculationMethod',
                'category.calculationMethodAssignments.calculationMethod',
                'defaultCalculationMethod',
                'calculationMethodAssignments.calculationMethod',
            ])
            ->whereIn('id', $historicalMediumIds)
            ->where('is_active', false)
            ->get(['id', 'name', 'code', 'kind', 'category_id', 'default_length_seconds', 'is_discountable', 'is_ae_eligible', 'is_active', 'calculation_method_mode', 'default_calculation_method_id', 'component_profile']);

        $media = $activeMedia->concat($historicalMedia)->values()->map(
            function (AdvertisingMedium $medium) use ($includeWizardPlannedTkp, $forCalculationWizard): array {
                $bookability = $this->liveBookability->payloadForMedium($medium);
                $methodOptions = $this->methodOptionsResolver
                    ->resolve($medium, includeWizardPlannedTkp: $includeWizardPlannedTkp)
                    ->toPayload();

                // PO-CALC-TKP-1D4d-WIRE: Standardangebote dürfen OA-TKP nicht über
                // LiveBookability-is_bookable miterhalten (Defense-in-depth).
                if (! $forCalculationWizard && OaTkpCoreMedia::contains((string) $medium->code)) {
                    $bookability = [
                        'is_bookable_for_new_positions' => false,
                        'unbookable_reason' => 'TKP-Positionen sind in Standardangeboten nicht verfügbar.',
                    ];
                    $methods = array_values(array_filter(
                        $methodOptions['methods'],
                        static fn (array $row): bool => $row['key'] !== OaTkpWriterPositionResolver::METHOD_KEY,
                    ));
                    $methodOptions['methods'] = $methods;
                    $defaultKey = $methodOptions['default_calculation_method_key'];
                    $defaultStillPresent = false;
                    foreach ($methods as $row) {
                        if ($row['key'] === $defaultKey) {
                            $defaultStillPresent = true;
                            break;
                        }
                    }
                    if ($defaultKey === OaTkpWriterPositionResolver::METHOD_KEY || ! $defaultStillPresent) {
                        $methodOptions['default_calculation_method_key'] = null;
                    }
                }

                return [
                    'id' => $medium->id,
                    'name' => $medium->name,
                    'code' => $medium->code,
                    'kind' => $medium->kind?->value,
                    'category_id' => $medium->category_id,
                    'default_length_seconds' => $medium->default_length_seconds,
                    'is_discountable' => $medium->is_discountable,
                    'is_ae_eligible' => $medium->is_ae_eligible,
                    'is_active' => $medium->is_active,
                    'is_bookable_for_new_positions' => $bookability['is_bookable_for_new_positions'],
                    'unbookable_reason' => $bookability['unbookable_reason'],
                    'calculation_method_options' => $methodOptions,
                    'component_profile' => $medium->component_profile?->value,
                ];
            },
        )->values();

        $activeRules = InventoryMediumRule::query()
            ->where('is_active', true)
            ->get([
                'id',
                'inventory_id',
                'advertising_medium_id',
                'default_length_seconds',
                'surcharge_percent',
                'is_discountable',
                'is_ae_eligible',
                'is_active',
                'component_calculation_strategy',
                'swf_allonge_confirmed_at',
            ]);

        $historicalRuleIds = $calculation !== null
            ? $calculation->positions->pluck('inventory_medium_rule_id')->filter()->unique()->values()
            : collect();

        $historicalCombos = $calculation !== null
            ? $calculation->positions->map(fn ($position): array => [
                'inventory_id' => $position->inventory_id,
                'advertising_medium_id' => $position->advertising_medium_id,
            ])->unique()->values()
            : collect();

        $historicalRules = collect();

        if ($calculation !== null && ($historicalRuleIds->isNotEmpty() || $historicalCombos->isNotEmpty())) {
            $historicalRules = InventoryMediumRule::query()
                ->where('is_active', false)
                ->where(function ($query) use ($historicalRuleIds, $historicalCombos): void {
                    if ($historicalRuleIds->isNotEmpty()) {
                        $query->whereIn('id', $historicalRuleIds);
                    }

                    foreach ($historicalCombos as $combo) {
                        $query->orWhere(function ($nested) use ($combo): void {
                            $nested->where('inventory_id', $combo['inventory_id'])
                                ->where('advertising_medium_id', $combo['advertising_medium_id']);
                        });
                    }
                })
                ->get([
                    'id',
                    'inventory_id',
                    'advertising_medium_id',
                    'default_length_seconds',
                    'surcharge_percent',
                    'is_discountable',
                    'is_ae_eligible',
                    'is_active',
                    'component_calculation_strategy',
                    'swf_allonge_confirmed_at',
                ]);
        }

        $rules = $activeRules->concat($historicalRules)->unique('id')->values();

        $canEdit = $calculation === null
            ? ($request->user()?->can('create', Calculation::class) ?? false)
            : ($request->user()?->can('update', $calculation) ?? false);

        $savedSummary = null;
        $savedDisplayTotals = null;
        if ($calculation !== null) {
            $savedSummary = [
                'media_gross' => (string) $calculation->media_gross,
                'position_discount_total' => (string) $calculation->position_discount_total,
                'order_discount_total' => (string) $calculation->order_discount_total,
                'ae_total' => (string) $calculation->ae_total,
                'nn_invest' => (string) $calculation->nn_invest,
                'target_budget_nn' => $calculation->target_budget_nn === null ? null : (string) $calculation->target_budget_nn,
                'requires_special_approval' => $calculation->requires_special_approval,
                'production_takeover_review' => $calculation->production_takeover_review,
                'positions' => $calculation->positions->map(fn (CalculationPosition $position): array => [
                    'inventory_name' => InventoryIdentity::displayName($position),
                    'inventory_code' => InventoryIdentity::displayCode($position),
                    'spot_method' => $position->spot_method->value,
                    'price_list_version' => $position->price_list_version,
                    'length_seconds' => $position->length_seconds,
                    'total_spot_count' => $position->total_spot_count,
                    'media_gross' => (string) $position->media_gross,
                    'production_gross' => (string) $position->production_gross,
                    'nn_invest' => (string) $position->nn_invest,
                    'position_discount_percent' => (string) $position->position_discount_percent,
                    'ae_percent' => (string) $position->ae_percent,
                    'plan_rows' => $position->planRows->map(fn (SpotClassicPlanRow $row): array => [
                        'hour' => $row->hour,
                        'day_group' => $row->day_group->value,
                        'second_price' => (string) $row->second_price,
                    ])->all(),
                    'time_ranges' => $position->timeRanges->map(fn (CalculationPositionTimeRange $range): array => [
                        'start_hour' => $range->start_hour,
                        'end_hour_exclusive' => $range->end_hour_exclusive,
                        'day_group' => $range->day_group->value,
                        'spot_count' => $range->spot_count,
                        'average_second_price' => $range->average_second_price === null ? null : (string) $range->average_second_price,
                        'range_gross' => $range->range_gross === null ? null : (string) $range->range_gross,
                    ])->all(),
                    'planner_entries' => $position->plannerEntries->map(fn (CalculationPositionPlannerEntry $entry): array => [
                        'date' => $entry->dateIso(),
                        'hour' => $entry->hour,
                        'end_hour_exclusive' => $entry->end_hour_exclusive,
                        'day_group' => $entry->day_group->value,
                        'spot_count' => $entry->spot_count,
                        'second_price' => (string) $entry->second_price,
                        'line_gross' => (string) $entry->line_gross,
                        'swf_schedule_id' => $entry->swf_schedule_id,
                        'swf_schedule_name' => $entry->swf_schedule_name,
                        'swf_schedule_deviates' => (bool) $entry->swf_schedule_deviates,
                    ])->all(),
                    'position_discounts' => $position->discounts->map(fn (CalculationPositionDiscount $discount): array => [
                        'type' => $discount->type->value,
                        'custom_label' => $discount->custom_label,
                        'percent' => (string) $discount->percent,
                    ])->all(),
                ])->all(),
                'order_discounts' => $calculation->orderDiscounts->map(fn (CalculationOrderDiscount $discount): array => [
                    'type' => $discount->type->value,
                    'custom_label' => $discount->custom_label,
                    'percent' => (string) $discount->percent,
                ])->all(),
                'ae_enabled' => (bool) $calculation->ae_enabled,
            ];

            if (! $canEdit) {
                /** @var User $user */
                $user = $request->user();
                $savedDisplayTotals = $this->writer->preview(
                    $this->writer->payloadFromCalculation($calculation),
                    $user,
                    $calculation,
                )->toArray();
            }
        }

        $inventoryIds = $inventories->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $priceYearsByInventory = PriceListYearSelection::optionsByInventoryIds($inventoryIds);

        $oaCatalog = $forCalculationWizard && OaTkpWizardCapability::allowsWizardPreviewSurface()
            ? [
                'oa_platforms' => OaPlatform::query()
                    ->active()
                    ->get(['id', 'code', 'name', 'sort'])
                    ->map(fn (OaPlatform $platform): array => [
                        'id' => (int) $platform->id,
                        'code' => (string) $platform->code,
                        'name' => (string) $platform->name,
                        'sort' => (int) $platform->sort,
                    ])
                    ->values()
                    ->all(),
                'oa_targetings' => OaTargetingDefinition::query()
                    ->active()
                    ->orderBy('category')
                    ->orderBy('name')
                    ->orderBy('code')
                    ->get(['id', 'code', 'name', 'category', 'tkp_surcharge', 'minimum_tkp_surcharge', 'revision_number'])
                    ->map(fn (OaTargetingDefinition $targeting): array => [
                        'id' => (int) $targeting->id,
                        'code' => (string) $targeting->code,
                        'name' => (string) $targeting->name,
                        'category' => $targeting->category->value,
                        'tkp_surcharge' => Decimal::roundPrice((string) $targeting->tkp_surcharge),
                        'minimum_tkp_surcharge' => Decimal::roundPrice((string) ($targeting->minimum_tkp_surcharge ?? '0.0000')),
                        'revision_number' => (int) $targeting->revision_number,
                    ])
                    ->values()
                    ->all(),
            ]
            : [
                'oa_platforms' => [],
                'oa_targetings' => [],
            ];

        return [
            'catalog' => [
                'inventories' => $inventories,
                'media' => $media,
                'rules' => $rules,
                'price_years_by_inventory' => $priceYearsByInventory,
                'price_list_hours_by_id' => $this->priceListHoursById(
                    $priceYearsByInventory,
                    $calculation,
                ),
                'current_price_year' => PriceListCalendar::currentYear(),
                'next_price_year' => PriceListCalendar::nextYear(),
                'oa_platforms' => $oaCatalog['oa_platforms'],
                'oa_targetings' => $oaCatalog['oa_targetings'],
            ],
            'oa_tkp_wizard_capability' => OaTkpWizardCapability::isEnabled(),
            // PO-CALC-TKP-1D4d-UI-WIRE: Preview/Metadata/Picker-Surface (Soft-Open oder released Pair).
            'oa_tkp_preview_surface_allowed' => OaTkpWizardCapability::allowsWizardPreviewSurface(),
            // PO-CALC-TKP-1D4b-1: Save-UI folgt demselben Registry-Release-Signal wie HTTP Mutation.
            'oa_tkp_http_mutation_allowed' => OaTkpWizardCapability::allowsHttpMutation(),
            'component_profiles' => $this->componentProfilesProp(),
            'dayGroups' => DayGroup::options(),
            'swfSchedules' => $this->swfSchedulesProp($calculation),
            'discountTypes' => DiscountType::options(),
            'fieldSchema' => $this->fieldSchemaProp($calculation),
            'calculation' => $calculation === null ? null : [
                'id' => $calculation->id,
                'lock_version' => $calculation->lock_version,
                'planning_mode' => $calculation->planning_mode->value,
                'customer_name' => $calculation->customer_name,
                'agency_name' => $calculation->agency_name,
                'customer_account_id' => $calculation->customer_account_id,
                'agency_account_id' => $calculation->agency_account_id,
                'invoice_recipient' => $calculation->invoice_recipient?->value,
                'customer_meridian_number' => $calculation->customer_meridian_number,
                'agency_meridian_number' => $calculation->agency_meridian_number,
                'customer_salesforce_account_id' => $calculation->customer_salesforce_account_id,
                'agency_salesforce_account_id' => $calculation->agency_salesforce_account_id,
                'campaign' => $calculation->campaign,
                'product_title' => $calculation->product_title,
                'briefing' => $calculation->briefing,
                'order_discount_percent' => (string) $calculation->order_discount_percent,
                'ae_enabled' => (bool) $calculation->ae_enabled,
                'target_budget_nn' => $calculation->target_budget_nn === null ? null : (string) $calculation->target_budget_nn,
                'production_takeover_review' => $calculation->production_takeover_review,
                'budget_strategy' => $calculation->budget_strategy?->value,
                'budget_proposal_status' => $calculation->budget_proposal_status?->value,
                'dynamic_field_values' => $this->dynamicFields->headerValuesForPayload($calculation),
                'order_discounts' => $calculation->orderDiscounts->map(fn (CalculationOrderDiscount $discount): array => [
                    'type' => $discount->type->value,
                    'custom_label' => $discount->custom_label,
                    'percent' => (string) $discount->percent,
                ])->all(),
                'positions' => $calculation->positions->map(function (CalculationPosition $position) use ($calculation, $oaReloadByPositionId): array {
                    $snapshot = $calculation->configurationSnapshot;
                    $positionFieldSchema = $this->positionFieldSchemaProp($calculation, $position);
                    $position->loadMissing('priceList');
                    $pinnedList = $position->priceList;
                    $isOa = OaTkpWriterPositionResolver::isStoredOaTkp($position);
                    $isFree = FreePositionWriterPositionResolver::isStored($position);
                    $oaReload = $oaReloadByPositionId[(int) $position->id] ?? [];

                    $base = [
                        'id' => $position->id,
                        'client_key' => $position->client_key,
                        'inventory_id' => $position->inventory_id,
                        'inventory_name' => InventoryIdentity::displayName($position),
                        'inventory_code' => InventoryIdentity::displayCode($position),
                        'advertising_medium_id' => $position->advertising_medium_id,
                        'schema_fingerprint' => $positionFieldSchema['schema_fingerprint'] ?? null,
                        'field_schema' => $positionFieldSchema,
                        'spot_method' => $position->spot_method->value,
                        'calculation_method_key' => $position->calculation_method_key,
                        'calculation_method_name' => $position->calculation_method_name,
                        'length_seconds' => $position->length_seconds,
                        'component_calculation_strategy' => $position->component_calculation_strategy,
                        'component_profile' => $position->component_profile?->value,
                        'components' => $position->components->map(fn ($component): array => [
                            'role' => $component->role->value,
                            'label' => $component->label,
                            'length_seconds' => $component->length_seconds,
                            'sort' => $component->sort,
                            'length_index' => $component->length_index,
                            'media_gross' => $component->media_gross === null ? null : (string) $component->media_gross,
                        ])->values()->all(),
                        'total_spot_count' => $position->total_spot_count,
                        'needs_spot_redistribution' => (bool) $position->needs_spot_redistribution,
                        'price_year' => $isOa
                            ? ($oaReload['price_year'] ?? $position->oa_tkp_price_list_year)
                            : ($isFree
                                ? ($position->price_year !== null ? (int) $position->price_year : null)
                                : ($pinnedList !== null ? (int) $pinnedList->year : null)),
                        'price_list_version' => $position->price_list_version,
                        'price_list_status' => $pinnedList?->status?->value,
                        'expected_price_list_id' => $position->price_list_id,
                        'length_index' => $position->length_index,
                        'spot_length_index_schedule_id' => $position->spot_length_index_schedule_id,
                        'spot_length_index_year' => $position->spot_length_index_year,
                        'spot_length_index_scope' => $position->spot_length_index_scope,
                        'spot_length_index_version' => $position->spot_length_index_version,
                        'expected_spot_length_index_schedule_id' => $position->spot_length_index_schedule_id,
                        'position_discount_percent' => (string) $position->position_discount_percent,
                        'ae_percent' => (string) $position->ae_percent,
                        'plan_rows' => $position->planRows->map(fn (SpotClassicPlanRow $row): array => [
                            'hour' => $row->hour,
                            'day_group' => $row->day_group->value,
                            'second_price' => (string) $row->second_price,
                        ])->all(),
                        'time_ranges' => $position->timeRanges->map(fn (CalculationPositionTimeRange $range): array => [
                            'start_hour' => $range->start_hour,
                            'end_hour_exclusive' => $range->end_hour_exclusive,
                            'day_group' => $range->day_group->value,
                            'spot_count' => $range->spot_count,
                            'swf_schedule_id' => $range->swf_schedule_id,
                            'swf_schedule_name' => $range->swf_schedule_name,
                            'swf_schedule_deviates' => (bool) $range->swf_schedule_deviates,
                        ])->all(),
                        'planner_entries' => $position->plannerEntries->map(fn (CalculationPositionPlannerEntry $entry): array => [
                            'date' => $entry->dateIso(),
                            'hour' => $entry->hour,
                            'end_hour_exclusive' => $entry->end_hour_exclusive,
                            'spot_count' => $entry->spot_count,
                            'swf_schedule_id' => $entry->swf_schedule_id,
                            'swf_schedule_name' => $entry->swf_schedule_name,
                            'swf_schedule_deviates' => (bool) $entry->swf_schedule_deviates,
                        ])->all(),
                        'position_discounts' => $position->discounts->map(fn (CalculationPositionDiscount $discount): array => [
                            'type' => $discount->type->value,
                            'custom_label' => $discount->custom_label,
                            'percent' => (string) $discount->percent,
                        ])->all(),
                        'pricing_settlement_mode' => $position->pricing_settlement_mode->value,
                        'fixed_price_nn' => $position->fixed_price_nn === null ? null : (string) $position->fixed_price_nn,
                        'production_lines' => $position->productionLines->map(fn (CalculationPositionProductionLine $line): array => [
                            'client_key' => $line->client_key,
                            'production_type' => $line->production_type,
                            'label' => $line->label,
                            'quantity' => (string) $line->quantity,
                            'remark' => $line->remark,
                            'sort' => (int) $line->sort,
                            'production_price_list_id' => $line->production_price_list_id,
                            // Nur Anzeige (read-only): Preis/Flags kommen nie aus dem Client.
                            'unit_price' => (string) $line->unit_price,
                            'list_unit_price' => $line->list_unit_price === null ? null : (string) $line->list_unit_price,
                            'override_reason' => $line->override_reason,
                            'price_source' => $line->price_source,
                            'requires_adoption_confirmation' => (bool) $line->requires_adoption_confirmation,
                            'line_gross' => (string) $line->line_gross,
                            'nn_invest' => (string) $line->nn_invest,
                            'is_discountable' => (bool) $line->is_discountable,
                            'is_ae_eligible' => (bool) $line->is_ae_eligible,
                        ])->values()->all(),
                        'dynamic_field_values' => $snapshot === null
                            ? ['period_open' => true]
                            : $this->dynamicFields->positionValuesForPayload($position, $snapshot),
                        'period_unknown_exception' => (bool) $position->period_unknown_exception,
                        'period_unknown_reason' => $position->period_unknown_reason,
                    ];

                    if (FreePositionWriterPositionResolver::isStored($position)) {
                        // NATIVE-3: Reload-Preis aus payloadFromCalculation (free_price = media_gross).
                        return array_merge($base, [
                            'engine_profile_key' => $oaReload['engine_profile_key'] ?? $position->engine_profile_key,
                            'free_price' => $oaReload['free_price'] ?? null,
                        ]);
                    }

                    if (SocialMediaWriterPositionResolver::isStored($position)) {
                        return array_merge($base, [
                            'engine_profile_key' => $oaReload['engine_profile_key'] ?? $position->engine_profile_key,
                            'social_groups' => $oaReload['social_groups'] ?? [],
                            'social_lines' => $oaReload['social_lines'] ?? [],
                            'social_booster' => $oaReload['social_booster'] ?? null,
                            'social_booster_amount' => $oaReload['social_booster_amount'] ?? null,
                        ]);
                    }

                    if (! $isOa) {
                        return $base;
                    }

                    // Kanonischer Reload aus payloadFromCalculation (eine Quelle).
                    return array_merge($base, [
                        'engine_profile_key' => $oaReload['engine_profile_key'] ?? $position->engine_profile_key,
                        'expected_oa_tkp_price_list_id' => $oaReload['expected_oa_tkp_price_list_id'] ?? $position->oa_tkp_price_list_id,
                        'impressions' => $oaReload['impressions'] ?? $position->impressions,
                        'basis_tkp' => $oaReload['basis_tkp'] ?? null,
                        'list_tkp_snapshot' => $oaReload['list_tkp_snapshot'] ?? null,
                        'minimum_tkp_snapshot' => $oaReload['minimum_tkp_snapshot'] ?? null,
                        'price_list_minimum_tkp_snapshot' => $oaReload['price_list_minimum_tkp_snapshot'] ?? null,
                        'final_tkp' => $oaReload['final_tkp'] ?? null,
                        'targeting_surcharge_total' => $oaReload['targeting_surcharge_total'] ?? null,
                        'below_minimum_tkp' => $oaReload['below_minimum_tkp'] ?? (bool) $position->below_minimum_tkp,
                        'oa_platform_allocations' => $oaReload['oa_platform_allocations'] ?? [],
                        'oa_targeting_selections' => $oaReload['oa_targeting_selections'] ?? [],
                    ]);
                })->all(),
            ],
            'savedSummary' => $savedSummary,
            'savedDisplayTotals' => $savedDisplayTotals,
            'latestBudgetProposal' => $latestBudgetProposal,
            'appliedBudgetProposal' => $appliedBudgetProposal,
            'canEdit' => $canEdit,
            'canProposeAsStandardOffer' => $calculation !== null
                && ($request->user()?->can('proposeAsStandardOffer', $calculation) ?? false),
            'canCreateDispoOrder' => $calculation !== null
                && ($request->user()?->can('create', [DispoOrder::class, $calculation]) ?? false),
            'dispoOrderRevision' => $calculation === null
                ? null
                : $this->dispoOrderRevisionProp($request, $calculation),
            // PO-CALC-DISPO-HINT-1 Folgeslice: Wizard-Isolationsbanner (DSP-003).
            'linkedDispoOrders' => $calculation === null
                ? null
                : $this->linkedDispoOrdersProp($request, $calculation),
        ];
    }

    /**
     * @return array{
     *     fields: array<int, array<string, mixed>>,
     *     rules: array<int, array<string, mixed>>,
     *     format_version: int,
     *     schema_fingerprint: string|null
     * }
     */
    private function fieldSchemaProp(?Calculation $calculation, ?int $mediumId = null): array
    {
        $snapshot = $calculation?->configurationSnapshot;

        if ($snapshot === null) {
            $resolved = $mediumId !== null && $mediumId > 0
                ? $this->freeze->resolveLivePositionSchema($mediumId)
                : $this->freeze->resolveLiveSchemaForCalculationV3();

            return $this->liveFieldSchemaProp($resolved);
        }

        $rulesIntegrityError = null;
        try {
            $snapshot->assertReadable();
        } catch (Throwable $exception) {
            Log::warning('Calculation field schema snapshot integrity failed', [
                'calculation_id' => $calculation->id,
                'snapshot_id' => $snapshot->id,
                'exception' => $exception->getMessage(),
            ]);
            $rulesIntegrityError = 'Die Feldregeln dieses Vorgangs sind ungültig. Speichern ist nicht möglich.';
        }

        // Gen 3: Positions-Schema aus eingefrorener Basis für gewähltes Medium.
        if ($rulesIntegrityError === null
            && (int) $snapshot->format_version === ConfigurationSnapshot::FORMAT_VERSION_CONTEXTUAL_FREEZE
            && $mediumId !== null
            && $mediumId > 0
        ) {
            $resolved = $this->freeze->resolvePositionSchemaFromBase($snapshot, $mediumId);
            if ($resolved['has_blocking_conflicts']) {
                throw ValidationException::withMessages([
                    'configuration' => 'Die eingefrorene Positionskonfiguration ist widersprüchlich.',
                ]);
            }

            $prop = $this->liveFieldSchemaProp($resolved);
            $prop['format_version'] = ConfigurationSnapshot::FORMAT_VERSION_CONTEXTUAL_FREEZE;

            return $prop;
        }

        $snapshot->loadMissing(['fieldDefinitions', 'rules']);

        $systemByDefinitionId = FieldDefinition::query()
            ->whereIn('id', $snapshot->fieldDefinitions->pluck('field_definition_id')->unique()->all())
            ->pluck('is_system', 'id');

        return [
            'fields' => $snapshot->fieldDefinitions->map(fn ($def): array => [
                'key' => (string) $def->key,
                'field_type' => (string) $def->field_type->value,
                'label' => (string) $def->label,
                'help_text' => $def->help_text,
                'scope' => (string) $def->scope->value,
                'applies_to' => (string) $def->applies_to->value,
                'sort' => (int) $def->sort,
                'is_system' => (bool) ($systemByDefinitionId[$def->field_definition_id] ?? false),
                'required' => (bool) $def->required,
                'visible' => (bool) $def->visible,
                'editable' => true,
                'calc_origin' => false,
                'action_target_readonly' => false,
                'max_length' => $this->maxLengthFromValidation($def->validation_json, (string) $def->field_type->value),
                'validation_json' => $def->validation_json,
                'options_json' => $this->optionsJsonForSchemaProp($def->field_type, $def->options_json),
            ])->values()->all(),
            'rules' => $snapshot->rules->map(fn ($rule): array => [
                'condition' => $rule->condition_json,
                'action' => $rule->action_json,
            ])->values()->all(),
            'format_version' => (int) $snapshot->format_version,
            'schema_fingerprint' => $snapshot->schema_fingerprint,
            'rules_integrity_error' => $rulesIntegrityError,
        ];
    }

    /**
     * Positionsbezogenes Schema für den Wizard (Gen 3: Effektiv-Snapshot).
     *
     * @return array{
     *     fields: array<int, array<string, mixed>>,
     *     rules: array<int, array<string, mixed>>,
     *     format_version: int,
     *     schema_fingerprint: string|null
     * }|null
     */
    private function positionFieldSchemaProp(Calculation $calculation, CalculationPosition $position): ?array
    {
        $base = $calculation->configurationSnapshot;
        if ($base === null) {
            return null;
        }

        if ((int) $base->format_version !== ConfigurationSnapshot::FORMAT_VERSION_CONTEXTUAL_FREEZE) {
            return null;
        }

        $position->loadMissing([
            'effectiveConfigurationSnapshot.fieldDefinitions',
            'effectiveConfigurationSnapshot.rules',
        ]);
        $effective = $position->effectiveConfigurationSnapshot;
        if ($effective === null) {
            return null;
        }

        try {
            $effective->assertReadable();
        } catch (Throwable $exception) {
            Log::warning('Calculation position field schema integrity failed', [
                'calculation_id' => $calculation->id,
                'position_id' => $position->id,
                'snapshot_id' => $effective->id,
                'exception' => $exception->getMessage(),
            ]);

            return [
                'fields' => [],
                'rules' => [],
                'format_version' => ConfigurationSnapshot::FORMAT_VERSION_CONTEXTUAL_FREEZE,
                'schema_fingerprint' => $effective->schema_fingerprint,
                'rules_integrity_error' => 'Die Feldregeln dieses Vorgangs sind ungültig. Speichern ist nicht möglich.',
            ];
        }

        $resolved = $this->freeze->resolvePositionSchemaFromBase(
            $base,
            (int) $position->advertising_medium_id,
        );

        $systemByDefinitionId = FieldDefinition::query()
            ->whereIn('id', $effective->fieldDefinitions->pluck('field_definition_id')->unique()->all())
            ->pluck('is_system', 'id');

        return [
            'fields' => $effective->fieldDefinitions->map(fn ($def): array => [
                'key' => (string) $def->key,
                'field_type' => (string) $def->field_type->value,
                'label' => (string) $def->label,
                'help_text' => $def->help_text,
                'scope' => (string) $def->scope->value,
                'applies_to' => (string) $def->applies_to->value,
                'sort' => (int) $def->sort,
                'is_system' => (bool) ($systemByDefinitionId[$def->field_definition_id] ?? false),
                'required' => (bool) $def->required,
                'visible' => (bool) $def->visible,
                'editable' => true,
                'calc_origin' => false,
                'action_target_readonly' => false,
                'max_length' => $this->maxLengthFromValidation($def->validation_json, (string) $def->field_type->value),
                'validation_json' => $def->validation_json,
                'options_json' => $this->optionsJsonForSchemaProp($def->field_type, $def->options_json),
            ])->values()->all(),
            'rules' => $effective->rules->map(fn ($rule): array => [
                'condition' => $rule->condition_json,
                'action' => $rule->action_json,
            ])->values()->all(),
            'format_version' => ConfigurationSnapshot::FORMAT_VERSION_CONTEXTUAL_FREEZE,
            // Client-Vertrag: Fingerprint der kanonischen Basisauflösung, nicht
            // der materialisierte Effektiv-Fingerprint (kann abweichen).
            'schema_fingerprint' => (string) $resolved['schema_fingerprint'],
        ];
    }

    /**
     * Live aufgelöstes Freeze-Schema (Core + aktive globale Assignments) für
     * neue Kalkulationen – identische Feldform wie das Snapshot-Schema.
     *
     * @param  array<string, mixed>  $resolved
     * @return array{
     *     fields: array<int, array<string, mixed>>,
     *     rules: array<int, array<string, mixed>>,
     *     format_version: int,
     *     schema_fingerprint: string|null
     * }
     */
    private function liveFieldSchemaProp(array $resolved): array
    {
        return [
            'fields' => array_map(function (array $field): array {
                $fieldType = (string) $field['field_type'];

                return [
                    'key' => (string) $field['field_key'],
                    'field_type' => $fieldType,
                    'label' => (string) $field['label'],
                    'help_text' => $field['help_text'] ?? null,
                    'scope' => (string) $field['field_scope'],
                    'applies_to' => (string) $field['applies_to'],
                    'sort' => (int) $field['sort'],
                    'is_system' => (bool) $field['definition_is_system'],
                    'required' => (bool) $field['effective_required'],
                    'visible' => (bool) $field['effective_visible'],
                    'editable' => true,
                    'calc_origin' => false,
                    'action_target_readonly' => false,
                    'max_length' => $this->maxLengthFromValidation(
                        $field['validation_json'] ?? null,
                        $fieldType,
                    ),
                    'validation_json' => $field['validation_json'] ?? null,
                    'options_json' => $this->optionsJsonForSchemaProp(
                        FieldType::tryFrom($fieldType),
                        $field['options_json'] ?? null,
                    ),
                ];
            }, $resolved['fields']),
            'rules' => array_map(fn (array $rule): array => [
                'condition' => $rule['condition_json'],
                'action' => $rule['action_json'],
            ], $resolved['rules']),
            'format_version' => ConfigurationSnapshot::FORMAT_VERSION_CONTEXTUAL_FREEZE,
            'schema_fingerprint' => (string) $resolved['schema_fingerprint'],
        ];
    }

    /**
     * @param  array<string, mixed>|null  $validation
     */
    private function maxLengthFromValidation(?array $validation, string $fieldType): int
    {
        $fromJson = is_array($validation) ? ($validation['max_length'] ?? null) : null;
        if (is_numeric($fromJson)) {
            return (int) $fromJson;
        }

        return $fieldType === 'short_text' ? 255 : 20000;
    }

    /**
     * @return list<array{key: string, label: string, sort: int, is_active: bool}>|null
     */
    private function optionsJsonForSchemaProp(?FieldType $fieldType, mixed $optionsJson): ?array
    {
        if ($fieldType === null || ! $fieldType->isChoice()) {
            return null;
        }

        if (! is_array($optionsJson)) {
            return null;
        }

        return ChoiceFieldValueContract::optionsForSchemaProp($optionsJson, $fieldType);
    }

    /**
     * Basis-Preisstunden je Preisliste für den Kalenderplaner (keine abgeleiteten Tagesgruppen).
     *
     * @param  array<int, list<array{
     *     year: int,
     *     price_list_id: int|null,
     *     version: string|null,
     *     status: string|null,
     *     is_default: bool,
     *     available: bool
     * }>>  $priceYearsByInventory
     * @return array<int, list<array{hour: int, day_group: string, second_price: string}>>
     */
    private function priceListHoursById(array $priceYearsByInventory, ?Calculation $calculation): array
    {
        $ids = [];
        foreach ($priceYearsByInventory as $options) {
            foreach ($options as $option) {
                if ($option['price_list_id'] !== null) {
                    $ids[] = (int) $option['price_list_id'];
                }
            }
        }

        if ($calculation !== null) {
            foreach ($calculation->positions as $position) {
                if ($position->price_list_id !== null) {
                    $ids[] = (int) $position->price_list_id;
                }
            }
        }

        $ids = array_values(array_unique(array_filter(
            $ids,
            static fn (int $id): bool => $id > 0,
        )));

        if ($ids === []) {
            return [];
        }

        $lists = PriceList::query()
            ->with('items')
            ->whereIn('id', $ids)
            ->get();

        $map = [];
        foreach ($lists as $list) {
            $map[(int) $list->id] = $this->basePriceListHourPayload($list);
        }

        return $map;
    }

    /**
     * @return list<array{hour: int, day_group: string, second_price: string}>
     */
    private function basePriceListHourPayload(PriceList $list): array
    {
        $items = [];
        foreach ($list->items as $item) {
            if ($item->day_group->isDerived()) {
                continue;
            }
            $items[] = [
                'hour' => (int) $item->hour,
                'day_group' => $item->day_group->value,
                'second_price' => (string) $item->second_price,
            ];
        }
        usort(
            $items,
            fn (array $left, array $right): int => [$left['hour'], $left['day_group']] <=> [$right['hour'], $right['day_group']],
        );

        return $items;
    }

    /**
     * @return array{
     *     predecessor_id: int,
     *     predecessor_number: string,
     *     rejection_reason: ?string,
     *     return_url: string
     * }|null
     */
    private function dispoOrderRevisionProp(Request $request, Calculation $calculation): ?array
    {
        $context = $this->dispoOrderRevisionContext->currentForCalculation($request, $calculation->id);

        if ($context === null) {
            return null;
        }

        return [
            'predecessor_id' => $context['predecessor_id'],
            'predecessor_number' => $context['predecessor_number'],
            'rejection_reason' => $context['rejection_reason'],
            'return_url' => $context['return_url'],
        ];
    }

    /**
     * Verknüpfte Dispoaufträge für das Calc-Isolationsbanner (PO-CALC-DISPO-HINT-1).
     * Alle Status inkl. completed/cancelled; Nummern/Links nur bei Dispo-Ansichtsrecht.
     *
     * @return array{count: int, orders: list<array{number: string, show_url: string}>}|null
     */
    private function linkedDispoOrdersProp(Request $request, Calculation $calculation): ?array
    {
        $orders = $calculation->dispoOrders()
            ->orderBy('number_calc_seq')
            ->orderBy('id')
            ->get(['id', 'number', 'number_calc_seq', 'calculation_id']);

        $count = $orders->count();
        if ($count < 1) {
            return null;
        }

        $user = $request->user();
        $canView = $user !== null && $user->can('viewAny', DispoOrder::class);

        /** @var list<array{number: string, show_url: string}> $visible */
        $visible = [];
        if ($canView) {
            foreach ($orders as $order) {
                if (! $user->can('view', $order)) {
                    continue;
                }

                $visible[] = [
                    'number' => $order->number,
                    'show_url' => route('dispo-orders.show', $order),
                ];
            }
        }

        return [
            'count' => $count,
            'orders' => $visible,
        ];
    }

    /**
     * SWF-SCHEDULE-01: aktive feste Zeitschienen für den Wizard (Vorlage für Average-Preiszeiträume).
     * Inaktive Zeitschienen erscheinen nur, wenn die geladene Kalkulation sie bereits referenziert.
     *
     * @return array<int, array{id: int, name: string, advertising_medium_id: int, inventory_id: int|null, start_hour: int, end_hour_exclusive: int, day_group: string}>
     */
    private function swfSchedulesProp(?Calculation $calculation): array
    {
        $referencedIds = $calculation === null
            ? []
            : $calculation->positions
                ->flatMap(fn (CalculationPosition $position) => $position->timeRanges->pluck('swf_schedule_id'))
                ->filter()
                ->unique()
                ->values()
                ->all();

        return SwfSchedule::query()
            ->where(fn ($query) => $query
                ->where('is_active', true)
                ->when($referencedIds !== [], fn ($inner) => $inner->orWhereIn('id', $referencedIds)))
            ->orderBy('advertising_medium_id')
            ->orderBy('sort')
            ->orderBy('name')
            ->get()
            ->map(fn (SwfSchedule $schedule): array => [
                'id' => $schedule->id,
                'name' => $schedule->name,
                'advertising_medium_id' => $schedule->advertising_medium_id,
                'inventory_id' => $schedule->inventory_id,
                'start_hour' => $schedule->start_hour,
                'end_hour_exclusive' => $schedule->end_hour_exclusive,
                'day_group' => $schedule->day_group->value,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, array{
     *     label: string,
     *     unit_label: string,
     *     unit_count: int,
     *     required_strategy: string,
     *     slots: list<array{role: string, label: string, sort: int}>
     * }>
     */
    private function componentProfilesProp(): array
    {
        $profiles = [];

        foreach (SpotComponentProfile::cases() as $profile) {
            $slots = [];
            foreach (SpotComponentProfileContract::slots($profile) as $slot) {
                $slots[] = [
                    'role' => $slot['role']->value,
                    'label' => $slot['label'],
                    'display_label' => SpotComponentProfileContract::displayLabel($profile, $slot['role'], $slot['sort']),
                    'sort' => $slot['sort'],
                ];
            }

            $profiles[$profile->value] = [
                'label' => $profile->label(),
                'unit_label' => $profile->unitLabel(),
                'unit_count' => $profile->unitCount(),
                'required_strategy' => $profile->requiredStrategy()->value,
                'slots' => $slots,
            ];
        }

        return $profiles;
    }

    /**
     * @param  list<array<string, mixed>>|array<int, mixed>  $totalsPositions
     * @param  list<array<string, mixed>>|array<int|string, mixed>  $payloadPositions
     * @return list<array<string, mixed>>
     */
    private function attachPreviewPositionIdentities(array $totalsPositions, array $payloadPositions): array
    {
        $payloadList = array_values(array_filter(
            $payloadPositions,
            fn (mixed $position): bool => is_array($position),
        ));
        $attached = [];

        foreach (array_values($totalsPositions) as $index => $total) {
            if (! is_array($total)) {
                continue;
            }

            $payloadPosition = $payloadList[$index] ?? [];
            $total['client_key'] = $payloadPosition['client_key'] ?? null;
            $total['id'] = $payloadPosition['id'] ?? null;
            $attached[] = $total;
        }

        return $attached;
    }
}
