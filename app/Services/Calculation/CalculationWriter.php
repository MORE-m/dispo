<?php

namespace App\Services\Calculation;

use App\Enums\BudgetProposalStatus;
use App\Enums\BudgetStrategy;
use App\Enums\CalculationStatus;
use App\Enums\ComponentCalculationStrategy;
use App\Enums\DiscountType;
use App\Enums\PlanningMode;
use App\Enums\PricingSettlementMode;
use App\Enums\SpecialApprovalReasonCode;
use App\Enums\SpotCalculationMethod;
use App\Enums\SpotComponentProfile;
use App\Enums\SpotComponentRole;
use App\Exceptions\FieldSetAssignmentConflictException;
use App\Models\BudgetProposal;
use App\Models\Calculation;
use App\Models\CalculationOrderDiscount;
use App\Models\CalculationPosition;
use App\Models\CalculationPositionComponent;
use App\Models\CalculationPositionDiscount;
use App\Models\CalculationPositionOaPlatformAllocation;
use App\Models\CalculationPositionOaTargetingSelection;
use App\Models\CalculationPositionPlannerEntry;
use App\Models\CalculationPositionProductionLine;
use App\Models\CalculationPositionSocialBooster;
use App\Models\CalculationPositionSocialGroup;
use App\Models\CalculationPositionSocialLine;
use App\Models\CalculationPositionTimeRange;
use App\Models\ConfigurationSnapshot;
use App\Models\Inventory;
use App\Models\SpotClassicPlanRow;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Calculation\FreePosition\FreePositionEngine;
use App\Services\Calculation\FreePosition\FreePositionInput;
use App\Services\Calculation\FreePosition\FreePositionResult;
use App\Services\Calculation\FreePosition\FreePositionWriterPositionResolver;
use App\Services\Calculation\OaTkp\OaTkpFixedPriceSettlement;
use App\Services\Calculation\OaTkp\OaTkpFixedPriceSettlementInput;
use App\Services\Calculation\OaTkp\OaTkpFixedPriceSettlementResult;
use App\Services\Calculation\OaTkp\OaTkpNormalEngine;
use App\Services\Calculation\OaTkp\OaTkpPlatformAllocationInput;
use App\Services\Calculation\OaTkp\OaTkpPositionInput;
use App\Services\Calculation\OaTkp\OaTkpPositionResult;
use App\Services\Calculation\OaTkp\OaTkpTargetingSelectionInput;
use App\Services\Calculation\OaTkp\OaTkpWriterPositionResolver;
use App\Services\Calculation\SocialMedia\SocialMediaEngine;
use App\Services\Calculation\SocialMedia\SocialMediaInput;
use App\Services\Calculation\SocialMedia\SocialMediaResult;
use App\Services\Calculation\SocialMedia\SocialMediaWriterPositionResolver;
use App\Services\Crm\CrmOrderHeaderBinder;
use App\Services\DynamicField\CalculationDynamicFieldWriter;
use App\Services\DynamicField\ConfigurationSnapshotFreezeService;
use App\Services\DynamicField\ConfigurationSnapshotIntegrity;
use App\Services\ProductionPrice\ProductionPriceResolver;
use App\Support\Calculation\EngineProfileRegistry;
use App\Support\PriceList\PriceListCalendar;
use App\Support\PriceList\PriceListYearSelection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CalculationWriter
{
    private const MAX_DEADLOCK_RETRIES = 5;

    public function __construct(
        private readonly CatalogResolver $catalog,
        private readonly CalculationEngine $engine,
        private readonly AuditLogger $audit,
        private readonly CalculationNumberSequencer $numbers,
        private readonly ConfigurationSnapshotFreezeService $snapshots,
        private readonly CalculationDynamicFieldWriter $dynamicFields,
        private readonly ConfigurationSnapshotIntegrity $integrity,
        private readonly BudgetProposalFingerprint $budgetFingerprints,
        private readonly ComponentValidator $componentValidator,
        private readonly ProductionPriceResolver $productionPrices,
        private readonly CrmOrderHeaderBinder $crmHeaders,
        private readonly OaTkpWriterPositionResolver $oaTkpPositions = new OaTkpWriterPositionResolver,
        private readonly OaTkpNormalEngine $oaTkpEngine = new OaTkpNormalEngine,
        private readonly OaTkpFixedPriceSettlement $oaTkpFixedPrice = new OaTkpFixedPriceSettlement,
        private readonly SpecialApprovalAssessor $specialApproval = new SpecialApprovalAssessor,
        private readonly FreePositionWriterPositionResolver $freePositions = new FreePositionWriterPositionResolver,
        private readonly FreePositionEngine $freeEngine = new FreePositionEngine,
        private readonly SocialMediaWriterPositionResolver $socialPositions = new SocialMediaWriterPositionResolver,
        private readonly SocialMediaEngine $socialEngine = new SocialMediaEngine,
        private readonly SwfScheduleSelectionResolver $swfSchedules = new SwfScheduleSelectionResolver,
        private readonly SpotLengthIndexBinding $spotLengthIndexes = new SpotLengthIndexBinding(new SpotLengthIndexResolver),
        private readonly SpotLengthIndexResolver $spotLengthIndexResolver = new SpotLengthIndexResolver,
    ) {}

    /** @var array<int, SpotLengthIndexResolution|null> */
    private array $spotLengthIndexBindings = [];

    /**
     * @param  array<string, mixed>  $payload
     */
    public function preview(array $payload, User $user, ?Calculation $existing = null): CalculationTotals
    {
        return $this->totalsFromPayload($payload, $user, $existing);
    }

    /**
     * @param  array<int, mixed>  $positions
     * @return list<array<string, mixed>>
     */
    public function attachSpotLengthIndexMeta(array $positions): array
    {
        $attached = [];
        foreach (array_values($positions) as $index => $position) {
            if (! is_array($position)) {
                continue;
            }
            $resolution = $this->spotLengthIndexBindings[$index] ?? null;
            if ($resolution !== null) {
                $position['length_index_meta'] = $resolution->snapshotMeta();
                $position['expected_spot_length_index_schedule_id'] = $resolution->scheduleId;
            }
            $attached[] = $position;
        }

        return $attached;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(array $payload, User $user): Calculation
    {
        $fingerprint = $payload['schema_fingerprint'] ?? null;
        if (! ConfigurationSnapshotIntegrity::isValidFingerprint($fingerprint)) {
            throw ValidationException::withMessages([
                'schema_fingerprint' => 'Schema-Fingerprint fehlt oder ist ungültig.',
            ]);
        }

        return DB::transaction(function () use ($payload, $user, $fingerprint): Calculation {
            $this->lockInventoriesForPayloadLiveBinding($payload);

            [$year, $seq, $number] = $this->numbers->next();

            $calculation = new Calculation;
            $calculation->number = $number;
            $calculation->number_year = $year;
            $calculation->number_seq = $seq;
            $calculation->status = CalculationStatus::Draft;
            $calculation->advisor_id = $user->id;
            $calculation->lock_version = 1;

            // DF-3.3a2β / VER-003: Basis (Header) plus je Position ein
            // Effektiv-Snapshot im eingefrorenen Werbemittelkontext.
            $frozen = $this->snapshots->freezeCalculationV3(
                $fingerprint,
                $this->positionFreezeInputs($payload),
            );
            $calculation->configuration_snapshot_id = $frozen['base']->id;

            $this->fillAndPersist(
                $calculation,
                $payload,
                $user,
                isCreate: true,
                positionEffectives: $frozen['effectives_by_client_key'],
            );

            $fresh = $this->reloadCalculation($calculation);
            $this->audit->record($fresh, 'calculation.created', $user, null, $this->calculationSnapshot($fresh));

            return $fresh;
        }, self::MAX_DEADLOCK_RETRIES);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(Calculation $calculation, array $payload, User $user): Calculation
    {
        return DB::transaction(function () use ($calculation, $payload, $user): Calculation {
            $locked = Calculation::query()->whereKey($calculation->id)->lockForUpdate()->firstOrFail();

            if ((int) ($payload['lock_version'] ?? 0) !== $locked->lock_version) {
                throw ValidationException::withMessages([
                    'lock_version' => 'Die Kalkulation wurde parallel geändert. Bitte neu laden.',
                ]);
            }

            // Inventare/Jahre sperren, bevor nicht-lockende Reads den RR-Snapshot setzen.
            // Sonst kann activePriceList eine vor Aktivierung sichtbare Active lesen.
            $this->lockInventoriesForPayloadLiveBinding($payload, $locked);

            $locked->load(['positions.planRows', 'positions.timeRanges', 'positions.discounts', 'orderDiscounts']);
            $this->assertClientFingerprintsForGen3Update($locked, $payload);
            $before = $this->calculationSnapshot($locked);

            if ($this->isHeaderOnlyChange($payload, $locked) && ! $this->hasPositionsWithMissingClientKey($locked)) {
                $this->applyHeaderFields($locked, $payload, $user);
                $totals = $this->totalsFromExisting($locked, $payload, $user);
                $this->applyTotals($locked, $totals, $user);
                $locked->lock_version = $locked->lock_version + 1;
                $locked->save();
                $dynamicPayload = $this->payloadFromCalculation($locked);
                $dynamicPayload['dynamic_field_values'] = $payload['dynamic_field_values']
                    ?? $dynamicPayload['dynamic_field_values'];
                if (isset($payload['positions']) && is_array($payload['positions'])) {
                    /** @var array<int, array<string, mixed>> $basePositions */
                    $basePositions = $dynamicPayload['positions'];
                    /** @var array<int|string, mixed> $incomingPositions */
                    $incomingPositions = $payload['positions'];
                    $dynamicPayload['positions'] = $this->mergePositionDynamicValuesByIdentity(
                        $basePositions,
                        $incomingPositions,
                    );
                }
                $this->dynamicFields->syncFromPayload($locked, $dynamicPayload);
                $this->dynamicFields->persistDerivedCampaignPeriod($locked);
            } else {
                $this->fillAndPersist($locked, $payload, $user, isCreate: false);
                $locked->lock_version = $locked->lock_version + 1;
                $locked->save();
            }

            $fresh = $this->reloadCalculation($locked);
            $this->audit->record($fresh, 'calculation.updated', $user, $before, $this->calculationSnapshot($fresh));

            return $fresh;
        });
    }

    public function applyBudgetProposal(Calculation $calculation, BudgetProposal $proposal, User $user): Calculation
    {
        try {
            return DB::transaction(function () use ($calculation, $proposal, $user): Calculation {
                $lockedCalculation = Calculation::query()->whereKey($calculation->id)->lockForUpdate()->firstOrFail();
                $lockedProposal = BudgetProposal::query()->whereKey($proposal->id)->lockForUpdate()->firstOrFail();

                abort_unless($lockedProposal->calculation_id === $lockedCalculation->id, 404);
                abort_if($lockedProposal->applied_at !== null, 422, 'Der Vorschlag wurde bereits übernommen.');

                // PO-CALC-TKP-1D1: Budgetvorschlag ist Spot-only; TKP-Positionen fail-closed.
                $lockedCalculation->loadMissing('positions');
                if ($lockedCalculation->positions->contains(
                    fn (CalculationPosition $position): bool => $this->isOaTkpStoredPosition($position),
                )) {
                    throw ValidationException::withMessages([
                        'positions' => 'Budgetvorschläge sind für Kalkulationen mit TKP-Positionen nicht verfügbar.',
                    ]);
                }

                // NATIVE-2: Budgetvorschlag ist Spot-only; Freie Preispositionen fail-closed.
                if ($lockedCalculation->positions->contains(
                    fn (CalculationPosition $position): bool => FreePositionWriterPositionResolver::isStored($position),
                )) {
                    throw ValidationException::withMessages([
                        'positions' => 'Budgetvorschläge sind für Kalkulationen mit Freien Preispositionen nicht verfügbar.',
                    ]);
                }

                if ($lockedProposal->lock_version !== null && $lockedProposal->lock_version !== $lockedCalculation->lock_version) {
                    throw ValidationException::withMessages([
                        'lock_version' => 'Der Vorschlag basiert auf einer älteren Version der Kalkulation. Bitte neuen Vorschlag erzeugen.',
                    ]);
                }

                if ($lockedProposal->status === BudgetProposalStatus::Stale) {
                    throw ValidationException::withMessages([
                        'proposal' => 'Der Vorschlag ist veraltet. Bitte neu berechnen, bevor Sie übernehmen.',
                    ]);
                }

                $this->lockBudgetElementInventories($lockedProposal);
                $this->assertBudgetProposalFingerprintCurrent($lockedProposal);

                $before = $this->calculationSnapshot($this->reloadCalculation($lockedCalculation));

                $payload = $this->payloadFromCalculation($lockedCalculation);
                $payload['planning_mode'] = $lockedCalculation->planning_mode->value;
                $payload['order_discount_percent'] = (string) $lockedCalculation->order_discount_percent;
                $payload['target_budget_nn'] = (string) $lockedProposal->target_budget_nn;
                $payload['budget_strategy'] = $lockedProposal->strategy->value;
                $payload['lock_version'] = $lockedCalculation->lock_version;

                if ($lockedProposal->strategy === BudgetStrategy::EqualSpotCount) {
                    $payload['positions'] = $this->mergeProposalHourlyDistribution(
                        $payload['positions'],
                        $lockedProposal->payloadArray(),
                    );
                } else {
                    $proposalPayload = $lockedProposal->payloadArray();
                    $payload['positions'] = $this->mergeProposalTotals(
                        $payload['positions'],
                        $proposalPayload['positions'] ?? [],
                    );
                }

                $this->fillAndPersist($lockedCalculation, $payload, $user, isCreate: false, derivePositionFingerprints: true);
                $this->assertBudgetProposalFingerprintCurrent($lockedProposal);
                $this->assertPersistedPriceListsMatchCurrentCatalog($lockedCalculation, $lockedProposal);
                $lockedCalculation->lock_version = $lockedCalculation->lock_version + 1;
                $lockedCalculation->budget_proposal_status = BudgetProposalStatus::Applied;
                $lockedCalculation->save();

                $lockedProposal->applied_at = now();
                $lockedProposal->applied_by = $user->id;
                $lockedProposal->status = BudgetProposalStatus::Applied;
                $lockedProposal->save();

                $fresh = $this->reloadCalculation($lockedCalculation);
                $this->audit->record($fresh, 'budget.applied', $user, $before, $this->calculationSnapshot($fresh));

                return $fresh;
            });
        } catch (ValidationException $exception) {
            if (array_key_exists('proposal', $exception->errors())) {
                $this->markBudgetProposalStale($proposal, $calculation);
            }

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, ConfigurationSnapshot>  $positionEffectives  Payload-Index → Effektiv-Snapshot (nur beim Anlegen)
     */
    private function fillAndPersist(
        Calculation $calculation,
        array $payload,
        User $user,
        bool $isCreate,
        array $positionEffectives = [],
        bool $derivePositionFingerprints = false,
    ): void {
        $calculation->loadMissing([
            ...$this->calculationPositionRelationsForLoad(),
            'orderDiscounts',
        ]);
        $existingById = $calculation->positions->keyBy('id');
        $existingByClient = $calculation->positions->keyBy('client_key');

        $resolved = $this->resolvedPositions($payload, $isCreate ? null : $calculation);
        /** @var array<int, OaTkpPositionResult> $oaResults */
        $oaResults = [];
        /** @var array<int, FreePositionResult> $freeResults */
        $freeResults = [];
        /** @var array<int, SocialMediaResult> $socialResults */
        $socialResults = [];
        $totals = $this->totalsFromResolved($resolved, $payload, $user, $isCreate ? null : $calculation, $oaResults, $freeResults, $socialResults);

        foreach ($resolved as $index => $item) {
            if (($item['is_oa_tkp'] ?? false) !== true
                && ($item['is_free_position'] ?? false) !== true
                && ($item['is_social_media'] ?? false) !== true
                && $item['needs_spot_redistribution']
                && $item['time_ranges'] !== []
            ) {
                throw ValidationException::withMessages([
                    "positions.{$index}.time_ranges" => 'Bitte verteile die bisherige Gesamtspotzahl auf die Preiszeiträume.',
                ]);
            }
        }

        $this->applyHeaderFields($calculation, $payload, $user);
        $this->applyTotals($calculation, $totals, $user);
        $calculation->save();

        $this->assertPositionIdentitiesBelongToCalculation($payload, $existingById, $existingByClient);

        $base = $this->contextualBaseSnapshot($calculation);
        $seenIds = [];

        foreach ($resolved as $index => $item) {
            $result = $totals->positions[$index];
            $payloadPosition = $this->payloadPositionForResolved($payload, (int) $index, $item);
            $existing = null;

            if (isset($payloadPosition['id'])) {
                $existing = $existingById->get((int) $payloadPosition['id']);
            } elseif (isset($payloadPosition['client_key'])) {
                $existing = $existingByClient->get((string) $payloadPosition['client_key']);
            }

            $clientKey = $this->resolveClientKey($existing);
            $previousMediumId = $existing === null ? null : (int) $existing->advertising_medium_id;
            $previousInventoryId = $existing === null ? null : (int) $existing->inventory_id;
            $previousInventoryName = $existing === null ? '' : trim((string) ($existing->inventory_name ?? ''));
            $previousInventoryCode = $existing === null ? '' : trim((string) ($existing->inventory_code ?? ''));

            $isOa = ($item['is_oa_tkp'] ?? false) === true;
            $isFree = ($item['is_free_position'] ?? false) === true;
            $isSocial = ($item['is_social_media'] ?? false) === true;
            $position = $existing ?? new CalculationPosition;
            if ($isOa) {
                $this->fillOaTkpPosition($position, $item, $oaResults[$index], $clientKey, $index);
                $position->forceFill([
                    'production_gross' => $result->productionGross,
                    'production_nn_invest' => $result->productionNnInvest,
                    'nn_invest' => $result->nnInvest,
                ]);
            } elseif ($isSocial) {
                $this->fillSocialMediaPosition($position, $item, $socialResults[$index], $clientKey, $index);
            } elseif ($isFree) {
                $this->fillFreePositionPosition($position, $item, $freeResults[$index], $clientKey, $index);
                $position->forceFill([
                    'production_gross' => $result->productionGross,
                    'production_nn_invest' => $result->productionNnInvest,
                    'nn_invest' => $result->nnInvest,
                ]);
            } else {
                $position->fill([
                    'client_key' => $clientKey,
                    'inventory_id' => $item['inventory']->id,
                    'advertising_medium_id' => $item['medium']->id,
                    'inventory_medium_rule_id' => $item['inventory_medium_rule_id'],
                    // MAT-CORE-1: serverseitiger Kombinations-Freeze (nie aus Client-Payload).
                    'booking_code' => $item['booking_code'] ?? null,
                    'planning_responsibility_key' => $item['planning_responsibility_key'] ?? null,
                    'planning_responsibility_label' => $item['planning_responsibility_label'] ?? null,
                    'combination_hint_text' => $item['combination_hint_text'] ?? null,
                    'price_list_id' => $item['priceList']->id,
                    'kind' => $item['freeze']->legacyKind(),
                    'spot_method' => $item['freeze']->legacySpotMethod(),
                    'length_seconds' => (int) $item['length_seconds'],
                    'component_calculation_strategy' => $item['component_calculation_strategy']?->value,
                    'component_profile' => $item['component_profile'],
                    'total_spot_count' => (int) $item['total_spot_count'],
                    'needs_spot_redistribution' => $item['needs_spot_redistribution'] && $item['time_ranges'] === [],
                    'average_second_price' => $result->averageSecondPrice,
                    'length_index' => $result->lengthIndex,
                    'spot_length_index_schedule_id' => $this->spotLengthIndexBindings[$index]?->scheduleId,
                    'spot_length_index_year' => $this->spotLengthIndexBindings[$index]?->priceYear,
                    'spot_length_index_scope' => $this->spotLengthIndexBindings[$index]?->scope->value,
                    'spot_length_index_version' => $this->spotLengthIndexBindings[$index]?->versionNumber,
                    'surcharge_percent' => $item['surcharge_percent'],
                    'position_discount_percent' => $item['is_discountable']
                        ? $this->effectivePercentFromDiscounts($item['position_discounts'])
                        : 0,
                    'ae_percent' => $item['is_ae_eligible'] ? $item['ae_percent'] : 0,
                    'is_discountable' => $item['is_discountable'],
                    'is_ae_eligible' => $item['is_ae_eligible'],
                    'price_list_version' => $item['priceList']->version,
                    'media_gross' => $result->mediaGross,
                    'production_gross' => $result->productionGross,
                    'production_nn_invest' => $result->productionNnInvest,
                    'position_discount_amount' => $result->positionDiscountAmount,
                    'order_discount_amount' => $result->orderDiscountAmount,
                    'ae_amount' => $result->aeAmount,
                    'nn_invest' => $result->nnInvest,
                    'pricing_settlement_mode' => $result->pricingSettlementMode->value,
                    'fixed_price_nn' => $result->fixedPriceNn,
                    'effective_pay_factor_percent' => $result->effectivePayFactorPercent,
                    'effective_total_discount_percent' => $result->effectiveDiscountPercent,
                    'sort' => $index,
                ]);
            }
            $this->stampInventoryIdentity(
                $position,
                $item['inventory'],
                $previousInventoryId,
                $previousInventoryName,
                $previousInventoryCode,
            );
            // ADV-001c2 Dual-Write: Freeze serverseitig, nicht aus Client-Payload.
            $position->engine_profile_key = $item['freeze']->engineProfileKey;
            $position->calculation_method_key = $item['freeze']->calculationMethodKey;
            $position->calculation_method_name = $item['freeze']->calculationMethodName;
            $position->algorithm_version = $item['freeze']->algorithmVersion;
            $position->calculation()->associate($calculation);
            $position->save();
            $this->syncPeriodUnknownException($position, $payloadPosition);
            $seenIds[] = $position->id;

            if ($base !== null) {
                $effectiveKey = $this->freezeKeyForResolved($item, (int) $index, $payloadPosition);
                $frozenEffective = null;
                if ($isCreate && array_key_exists($effectiveKey, $positionEffectives)) {
                    $frozenEffective = $positionEffectives[$effectiveKey];
                } elseif ($isCreate && array_key_exists((string) $index, $positionEffectives)) {
                    $frozenEffective = $positionEffectives[(string) $index];
                }
                $this->syncPositionEffective(
                    $position,
                    $base,
                    $frozenEffective,
                    $payloadPosition,
                    $previousMediumId,
                    $derivePositionFingerprints,
                );
            }

            // Identität direkt am Persistenz-Mapping stempeln (kein Index-Matching danach).
            $this->stampPersistedIdentityOntoPayload($payload, $payloadPosition, $position, (int) $index);

            if ($isOa) {
                // PO-CALC-TKP-1D1: kein Plan-/Komponentenpfad; Produktionszeilen danach synchronisieren.
                $this->deleteSpotChildren($position);
                $this->syncOaPlatformAllocations($position, $oaResults[$index]->platformAllocations);
                $this->syncOaTargetingSelections($position, $oaResults[$index]->targetings);
                // OA003-2: Fixed normalisiert position_discounts auf [] (keine stale Kinder).
                $this->syncPositionDiscounts($position, $item['position_discounts']);
                $this->syncProductionLines($position, $result);

                continue;
            }

            if ($isFree) {
                // NATIVE-2: kein Plan-/Komponentenpfad; Produktionszeilen bleiben optional zulässig.
                $this->deleteSpotChildren($position);
                $this->deleteSocialChildren($position);
                $position->oaPlatformAllocations()->delete();
                $position->oaTargetingSelections()->delete();
                $position->unsetRelation('oaPlatformAllocations');
                $position->unsetRelation('oaTargetingSelections');
                $this->syncPositionDiscounts($position, $item['position_discounts']);
                $this->syncProductionLines($position, $result);

                continue;
            }

            if ($isSocial) {
                // Timing/OA-Reste entfernen – Produktionszeilen nicht vor dem Sync löschen
                // (deleteSpotChildren würde production_lines mitlöschen).
                $position->planRows()->delete();
                $position->timeRanges()->delete();
                $this->deletePlannerEntries($position);
                $position->components()->delete();
                $position->oaPlatformAllocations()->delete();
                $position->oaTargetingSelections()->delete();
                $position->unsetRelation('oaPlatformAllocations');
                $position->unsetRelation('oaTargetingSelections');
                $this->syncSocialStructure($position, $socialResults[$index]);
                $this->syncProductionLines($position, $totals->positions[$index]);
                $this->syncPositionDiscounts($position, []);

                continue;
            }

            if ($item['spot_method'] === SpotCalculationMethod::Calendar) {
                $position->timeRanges()->delete();
                $this->syncPlannerEntries($position, $result);
                $this->syncPlanRows($position, $result);
            } else {
                $this->deletePlannerEntries($position);
                $this->syncPlanRows($position, $result);
                $this->syncTimeRanges($position, $result);
            }
            $this->syncComponents(
                $position,
                $result,
                $item['components'],
                $item['component_calculation_strategy'],
                $item['component_profile'],
            );
            $this->syncPositionDiscounts($position, $item['position_discounts']);
            $this->syncProductionLines($position, $result);
        }

        $this->assertProductionAdoptionConfirmed($totals);
        $this->clearResolvedProductionTakeoverReview($calculation);

        $this->syncOrderDiscounts($calculation, $this->orderDiscountInputs($payload));

        if (! $isCreate) {
            CalculationPosition::query()
                ->where('calculation_id', $calculation->id)
                ->whereNotIn('id', $seenIds)
                ->each(function (CalculationPosition $orphan): void {
                    $orphan->planRows()->delete();
                    $orphan->timeRanges()->delete();
                    $this->deletePlannerEntries($orphan);
                    $orphan->components()->delete();
                    $orphan->productionLines()->delete();
                    $orphan->socialLines()->delete();
                    $orphan->socialGroups()->delete();
                    $orphan->socialBooster()->delete();
                    $orphan->oaPlatformAllocations()->delete();
                    $orphan->oaTargetingSelections()->delete();
                    $orphan->discounts()->delete();
                    $orphan->fieldValues()->delete();
                    $orphan->delete();
                    // Der Effektiv-Snapshot verliert mit der Position seinen Eigentümer.
                    $this->snapshots->deletePositionEffective($orphan);
                });
        }

        $calculation->load('positions');
        $this->dynamicFields->syncFromPayload($calculation, $payload);

        if ($calculation->positions->contains(
            fn (CalculationPosition $position): bool => $this->isOaTkpStoredPosition($position)
                || FreePositionWriterPositionResolver::isStored($position)
                || SocialMediaWriterPositionResolver::isStored($position),
        )) {
            $this->reassessSpecialApprovalFromStoredPositions($calculation);
        }
    }

    private function isOaTkpStoredPosition(CalculationPosition $position): bool
    {
        return OaTkpWriterPositionResolver::isStoredOaTkp($position);
    }

    /**
     * PO-CALC-TKP-1D1: Sonderfreigabe bei OA-TKP-Kalkulationen kanonisch aus den persistierten
     * Positionen (Rabattgrenzen + Under-Min, COM-002 / OA-001/002) neu bewerten.
     */
    private function reassessSpecialApprovalFromStoredPositions(Calculation $calculation): void
    {
        $calculation->requires_special_approval = false;
        $calculation->special_approval_reasons = null;

        $positions = $calculation->positions()->get();
        $calculation->setRelation('positions', $positions);

        $assessment = $this->specialApproval->assessFromCalculation($calculation, $positions);
        $calculation->requires_special_approval = $assessment->requiresSpecialApproval;
        $calculation->special_approval_reasons = $assessment->reasons === [] ? null : $assessment->reasons;
        $calculation->save();
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function fillOaTkpPosition(
        CalculationPosition $position,
        array $item,
        OaTkpPositionResult $oa,
        string $clientKey,
        int $index,
    ): void {
        $position->forceFill([
            'client_key' => $clientKey,
            'inventory_id' => $item['inventory']->id,
            'advertising_medium_id' => $item['medium']->id,
            'inventory_medium_rule_id' => $item['inventory_medium_rule_id'],
            'booking_code' => $item['booking_code'] ?? null,
            'planning_responsibility_key' => $item['planning_responsibility_key'] ?? null,
            'planning_responsibility_label' => $item['planning_responsibility_label'] ?? null,
            'combination_hint_text' => $item['combination_hint_text'] ?? null,
            'price_list_id' => null,
            'price_list_version' => null,
            'kind' => $item['freeze']->legacyKind(),
            'spot_method' => $item['freeze']->legacySpotMethod(),
            'length_seconds' => 0,
            'total_spot_count' => 0,
            'needs_spot_redistribution' => false,
            'component_calculation_strategy' => null,
            'component_profile' => null,
            'average_second_price' => null,
            'length_index' => null,
            'surcharge_percent' => '0',
            'position_discount_percent' => $oa->effectivePositionDiscountPercent,
            'ae_percent' => $oa->aePercent,
            'is_discountable' => $oa->isDiscountable,
            'is_ae_eligible' => $oa->isAeEligible,
            'impressions' => $oa->impressions,
            'basis_tkp' => $oa->basisTkp,
            'list_tkp_snapshot' => $oa->listTkp,
            'minimum_tkp_snapshot' => $oa->minimumTkp,
            'price_list_minimum_tkp_snapshot' => $oa->priceListMinimumTkp,
            'final_tkp' => $oa->finalTkp,
            'targeting_surcharge_total' => $oa->targetingSurchargeTotal,
            'below_minimum_tkp' => $oa->belowMinimumTkp,
            'oa_tkp_price_list_id' => $oa->oaTkpPriceListId,
            'oa_tkp_price_list_version' => $oa->oaTkpPriceListVersion,
            'oa_tkp_price_list_year' => $oa->oaTkpPriceListYear,
            'oa_tkp_price_list_revision' => $oa->oaTkpPriceListRevision,
            'media_gross' => $oa->mediaGross,
            'production_gross' => '0.00',
            'production_nn_invest' => '0.00',
            'position_discount_amount' => $oa->positionDiscountAmount,
            'order_discount_amount' => $oa->orderDiscountAmount,
            'ae_amount' => $oa->aeAmount,
            'nn_invest' => $oa->nnInvest,
            'pricing_settlement_mode' => $oa->pricingSettlementMode->value,
            'fixed_price_nn' => $oa->fixedPriceNn,
            'effective_pay_factor_percent' => $oa->effectivePayFactorPercent,
            'effective_total_discount_percent' => $oa->effectiveDiscountPercent,
            'sort' => $index,
        ]);
    }

    /**
     * NATIVE-2: Free-Position-Felder; media_gross = free_price (keine neue Spalte).
     * Kein Spot-/OA-/Settlement-Feld; Freeze/kind/Methoden-Keys serverseitig aus dem Resolver.
     *
     * @param  array<string, mixed>  $item
     */
    private function fillFreePositionPosition(
        CalculationPosition $position,
        array $item,
        FreePositionResult $free,
        string $clientKey,
        int $index,
    ): void {
        $position->forceFill([
            'client_key' => $clientKey,
            'inventory_id' => $item['inventory']->id,
            'advertising_medium_id' => $item['medium']->id,
            'inventory_medium_rule_id' => $item['inventory_medium_rule_id'],
            'booking_code' => $item['booking_code'] ?? null,
            'planning_responsibility_key' => $item['planning_responsibility_key'] ?? null,
            'planning_responsibility_label' => $item['planning_responsibility_label'] ?? null,
            'combination_hint_text' => $item['combination_hint_text'] ?? null,
            'price_list_id' => null,
            'price_list_version' => null,
            'price_year' => $item['price_year'] ?? null,
            'kind' => $item['freeze']->legacyKind(),
            'spot_method' => $item['freeze']->legacySpotMethod(),
            'length_seconds' => 0,
            'total_spot_count' => 0,
            'needs_spot_redistribution' => false,
            'component_calculation_strategy' => null,
            'component_profile' => null,
            'average_second_price' => null,
            'length_index' => null,
            'surcharge_percent' => '0',
            'position_discount_percent' => $free->effectivePositionDiscountPercent,
            'ae_percent' => $free->aePercent,
            'is_discountable' => $free->isDiscountable,
            'is_ae_eligible' => $free->isAeEligible,
            'media_gross' => $free->mediaGross,
            'production_gross' => '0.00',
            'production_nn_invest' => '0.00',
            'position_discount_amount' => $free->positionDiscountAmount,
            'order_discount_amount' => $free->orderDiscountAmount,
            'ae_amount' => $free->aeAmount,
            'nn_invest' => $free->nnInvest,
            'pricing_settlement_mode' => PricingSettlementMode::Normal->value,
            'fixed_price_nn' => null,
            'effective_pay_factor_percent' => $free->effectivePayFactorPercent,
            'effective_total_discount_percent' => $free->effectiveDiscountPercent,
            'sort' => $index,
        ]);
    }

    /**
     * DISPO-UX-02 / PERIOD-04: Ausnahme-Felder an der Kalkulationsposition (nicht Dynamic Field).
     *
     * @param  array<string, mixed>  $payloadPosition
     */
    private function syncPeriodUnknownException(CalculationPosition $position, array $payloadPosition): void
    {
        $hasExceptionKey = array_key_exists('period_unknown_exception', $payloadPosition);
        $hasReasonKey = array_key_exists('period_unknown_reason', $payloadPosition);

        if (! $hasExceptionKey && ! $hasReasonKey) {
            return;
        }

        $exception = $hasExceptionKey
            ? (bool) $payloadPosition['period_unknown_exception']
            : (bool) $position->period_unknown_exception;

        $reasonRaw = $hasReasonKey
            ? $payloadPosition['period_unknown_reason']
            : $position->period_unknown_reason;
        $reason = is_string($reasonRaw) ? trim($reasonRaw) : '';

        $position->period_unknown_exception = $exception;
        $position->period_unknown_reason = $exception && $reason !== '' ? $reason : null;
        $position->save();
    }

    private function deleteSpotChildren(CalculationPosition $position): void
    {
        $position->planRows()->delete();
        $position->timeRanges()->delete();
        $this->deletePlannerEntries($position);
        $position->components()->delete();
        $position->productionLines()->delete();
    }

    /**
     * @param  list<OaTkpPlatformAllocationInput>  $allocations
     */
    private function syncOaPlatformAllocations(CalculationPosition $position, array $allocations): void
    {
        $position->oaPlatformAllocations()->delete();

        foreach ($allocations as $index => $allocation) {
            CalculationPositionOaPlatformAllocation::query()->create([
                'calculation_position_id' => $position->id,
                'oa_platform_id' => $allocation->oaPlatformId,
                'platform_code' => $allocation->platformCode,
                'platform_name' => $allocation->platformName,
                'impressions' => $allocation->impressions,
                'sort' => $allocation->sort > 0 ? $allocation->sort : (($index + 1) * 10),
            ]);
        }

        $position->unsetRelation('oaPlatformAllocations');
    }

    /**
     * @param  list<OaTkpTargetingSelectionInput>  $targetings
     */
    private function syncOaTargetingSelections(CalculationPosition $position, array $targetings): void
    {
        $position->oaTargetingSelections()->delete();

        foreach ($targetings as $index => $targeting) {
            CalculationPositionOaTargetingSelection::query()->create([
                'calculation_position_id' => $position->id,
                'oa_targeting_definition_id' => $targeting->oaTargetingDefinitionId,
                'targeting_code' => $targeting->code,
                'targeting_name' => $targeting->name,
                'targeting_category' => $targeting->category,
                'tkp_surcharge_snapshot' => $targeting->tkpSurcharge,
                'minimum_tkp_surcharge_snapshot' => $targeting->minimumTkpSurcharge,
                'targeting_revision_number' => $targeting->revisionNumber,
                'sort' => $targeting->sort > 0 ? $targeting->sort : (($index + 1) * 10),
            ]);
        }

        $position->unsetRelation('oaTargetingSelections');
    }

    /**
     * DF-3.3a2β: Freeze-Eingaben je Position über den stabilen Positionsschlüssel.
     *
     * @param  array<string, mixed>  $payload
     * @return list<array<string, mixed>>
     */
    private function positionFreezeInputs(array $payload): array
    {
        $inputs = [];

        foreach ($this->resolvedPositions($payload) as $index => $item) {
            $positionPayload = $this->payloadPositionForResolved($payload, (int) $index, $item);

            $inputs[] = [
                'client_key' => $this->freezeKeyForResolved($item, (int) $index, $positionPayload),
                'advertising_medium_id' => (int) $item['medium']->id,
                'schema_fingerprint' => $positionPayload['schema_fingerprint'] ?? null,
            ];
        }

        return $inputs;
    }

    /**
     * @param  array<string, mixed>  $resolved
     * @param  array<string, mixed>  $position
     * @return array<string, mixed>
     */
    private function withPayloadIdentity(array $resolved, array $position): array
    {
        $clientKey = isset($position['client_key']) && is_string($position['client_key'])
            ? trim($position['client_key'])
            : '';
        $resolved['payload_client_key'] = $clientKey === '' ? null : $clientKey;
        $resolved['payload_id'] = isset($position['id']) && is_numeric($position['id']) && (int) $position['id'] > 0
            ? (int) $position['id']
            : null;

        return $resolved;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function payloadPositionForResolved(array $payload, int $index, array $item): array
    {
        $positions = $payload['positions'] ?? [];
        if (! is_array($positions)) {
            return [];
        }

        $clientKey = isset($item['payload_client_key']) && is_string($item['payload_client_key'])
            ? $item['payload_client_key']
            : '';
        $id = isset($item['payload_id']) && is_numeric($item['payload_id']) ? (int) $item['payload_id'] : null;

        if ($clientKey !== '') {
            foreach ($positions as $position) {
                if (is_array($position)
                    && isset($position['client_key'])
                    && (string) $position['client_key'] === $clientKey
                ) {
                    return $position;
                }
            }
        }

        if ($id !== null && $id > 0) {
            foreach ($positions as $position) {
                if (is_array($position) && isset($position['id']) && (int) $position['id'] === $id) {
                    return $position;
                }
            }
        }

        $fallback = $positions[$index] ?? [];

        return is_array($fallback) ? $fallback : [];
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $payloadPosition
     */
    private function freezeKeyForResolved(array $item, int $index, array $payloadPosition): string
    {
        $clientKey = isset($item['payload_client_key']) && is_string($item['payload_client_key'])
            ? trim($item['payload_client_key'])
            : '';
        if ($clientKey === '' && isset($payloadPosition['client_key']) && is_string($payloadPosition['client_key'])) {
            $clientKey = trim($payloadPosition['client_key']);
        }

        return $clientKey !== '' ? $clientKey : (string) $index;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $originalPayloadPosition
     */
    private function stampPersistedIdentityOntoPayload(
        array &$payload,
        array $originalPayloadPosition,
        CalculationPosition $position,
        int $index,
    ): void {
        if (! isset($payload['positions']) || ! is_array($payload['positions'])) {
            return;
        }

        $originalClientKey = isset($originalPayloadPosition['client_key'])
            ? (string) $originalPayloadPosition['client_key']
            : '';
        $originalId = isset($originalPayloadPosition['id']) && is_numeric($originalPayloadPosition['id'])
            ? (int) $originalPayloadPosition['id']
            : null;

        foreach ($payload['positions'] as $payloadIndex => $candidate) {
            if (! is_array($candidate)) {
                continue;
            }

            $candidateClientKey = isset($candidate['client_key']) ? (string) $candidate['client_key'] : '';
            $candidateId = isset($candidate['id']) && is_numeric($candidate['id']) ? (int) $candidate['id'] : null;
            $matched = ($originalClientKey !== '' && $candidateClientKey === $originalClientKey)
                || ($originalId !== null && $originalId > 0 && $candidateId === $originalId);

            if (! $matched) {
                continue;
            }

            $payload['positions'][$payloadIndex]['id'] = $position->id;
            $payload['positions'][$payloadIndex]['client_key'] = $position->client_key;

            return;
        }

        if (isset($payload['positions'][$index]) && is_array($payload['positions'][$index])) {
            $payload['positions'][$index]['id'] = $position->id;
            $payload['positions'][$index]['client_key'] = $position->client_key;
        }
    }

    /**
     * Normale Gen-3-Updates: Client-Basis- und Positions-Fingerprints gegen den
     * eingefrorenen Basissnapshot prüfen (kein Live-Graph). Budget-/Re-Optimize
     * umgeht diesen Pfad und darf Fingerprints serverseitig ableiten.
     *
     * @param  array<string, mixed>  $payload
     */
    private function assertClientFingerprintsForGen3Update(Calculation $calculation, array $payload): void
    {
        $base = $this->contextualBaseSnapshot($calculation);
        if ($base === null) {
            return;
        }

        $expectedBase = $payload['schema_fingerprint'] ?? null;
        if (! ConfigurationSnapshotIntegrity::isValidFingerprint($expectedBase)) {
            throw ValidationException::withMessages([
                'schema_fingerprint' => 'Schema-Fingerprint fehlt oder ist ungültig.',
            ]);
        }

        if (! hash_equals((string) $base->schema_fingerprint, (string) $expectedBase)) {
            throw new FieldSetAssignmentConflictException(
                'Die Feldkonfiguration hat sich geändert. Bitte neu laden und erneut speichern.',
            );
        }

        if (! isset($payload['positions']) || ! is_array($payload['positions'])) {
            return;
        }

        foreach ($payload['positions'] as $index => $position) {
            if (! is_array($position)) {
                continue;
            }

            $mediumId = (int) ($position['advertising_medium_id'] ?? 0);
            if ($mediumId < 1) {
                continue;
            }

            $expectedPosition = $position['schema_fingerprint'] ?? null;
            if (! ConfigurationSnapshotIntegrity::isValidFingerprint($expectedPosition)) {
                throw ValidationException::withMessages([
                    "positions.{$index}.schema_fingerprint" => 'Schema-Fingerprint fehlt oder ist ungültig.',
                ]);
            }

            $actual = (string) $this->snapshots
                ->resolvePositionSchemaFromBase($base, $mediumId)['schema_fingerprint'];
            if (! hash_equals((string) $expectedPosition, $actual)) {
                throw new FieldSetAssignmentConflictException(
                    'Die Feldkonfiguration hat sich geändert. Bitte neu laden und erneut speichern.',
                );
            }
        }
    }

    /**
     * Basissnapshot der Generation 3; Generation 1/2 kennt keine Effektiv-Snapshots.
     */
    private function contextualBaseSnapshot(Calculation $calculation): ?ConfigurationSnapshot
    {
        $calculation->loadMissing('configurationSnapshot');
        $snapshot = $calculation->configurationSnapshot;

        if ($snapshot === null
            || (int) $snapshot->format_version !== ConfigurationSnapshot::FORMAT_VERSION_CONTEXTUAL_FREEZE
        ) {
            return null;
        }

        return $snapshot;
    }

    /**
     * Bindet den Effektiv-Snapshot an die Position: beim Anlegen aus dem
     * Gesamt-Freeze, sonst neu aus der Basis bzw. per Werbemittelwechsel.
     *
     * @param  array<string, mixed>  $payloadPosition
     */
    private function syncPositionEffective(
        CalculationPosition $position,
        ConfigurationSnapshot $base,
        ?ConfigurationSnapshot $frozen,
        array $payloadPosition,
        ?int $previousMediumId,
        bool $derivePositionFingerprints = false,
    ): void {
        $mediumId = (int) $position->advertising_medium_id;

        if ($frozen !== null) {
            $this->attachPositionEffective($position, $frozen);

            return;
        }

        if ($previousMediumId === null || $position->effective_configuration_snapshot_id === null) {
            $this->attachPositionEffective($position, $this->snapshots->freezePositionEffectiveFromBase(
                $base,
                $mediumId,
                $this->positionFingerprint($base, $mediumId, $payloadPosition, $derivePositionFingerprints),
            ));

            return;
        }

        if ($previousMediumId === $mediumId) {
            return;
        }

        // Werbemittelwechsel: neuer Effektiv-Snapshot inklusive Werteübernahme.
        $this->snapshots->replacePositionEffective(
            $position,
            $base,
            $mediumId,
            $this->positionFingerprint($base, $mediumId, $payloadPosition, $derivePositionFingerprints),
        );
    }

    private function attachPositionEffective(CalculationPosition $position, ConfigurationSnapshot $effective): void
    {
        $position->forceFill([
            'advertising_medium_code' => $effective->context_advertising_medium_code,
            'advertising_medium_name' => $effective->context_advertising_medium_name,
            'advertising_category_id' => (int) $effective->context_advertising_category_id,
            'advertising_category_key' => $effective->context_advertising_category_key,
            'advertising_category_name' => $effective->context_advertising_category_name,
            'effective_configuration_snapshot_id' => (int) $effective->id,
        ]);
        $position->save();
        $position->setRelation('effectiveConfigurationSnapshot', $effective);

        $this->integrity->assertOwnership($effective);
    }

    /**
     * Client-Fingerprint ist bei normalen Create-/Update-Pfaden verbindlich.
     * Interne Budget-/Re-Optimize-Abläufe dürfen aus der eingefrorenen Basis ableiten.
     *
     * @param  array<string, mixed>  $payloadPosition
     */
    private function positionFingerprint(
        ConfigurationSnapshot $base,
        int $mediumId,
        array $payloadPosition,
        bool $allowDerived = false,
    ): string {
        $expected = $payloadPosition['schema_fingerprint'] ?? null;

        if (ConfigurationSnapshotIntegrity::isValidFingerprint($expected)) {
            return (string) $expected;
        }

        if ($allowDerived) {
            return (string) $this->snapshots->resolvePositionSchemaFromBase($base, $mediumId)['schema_fingerprint'];
        }

        throw ValidationException::withMessages([
            'schema_fingerprint' => 'Schema-Fingerprint fehlt oder ist ungültig.',
        ]);
    }

    /**
     * Übernimmt Positions-Dyn-Werte per id/client_key (nie per Array-Index).
     *
     * @param  array<int, array<string, mixed>>  $basePositions
     * @param  array<int|string, mixed>  $incomingPositions
     * @return array<int, array<string, mixed>>
     */
    private function mergePositionDynamicValuesByIdentity(array $basePositions, array $incomingPositions): array
    {
        $byId = [];
        $byClient = [];
        foreach ($incomingPositions as $incoming) {
            if (! is_array($incoming) || ! isset($incoming['dynamic_field_values'])) {
                continue;
            }
            if (isset($incoming['id'])) {
                $byId[(int) $incoming['id']] = $incoming['dynamic_field_values'];
            }
            $clientKey = isset($incoming['client_key']) ? (string) $incoming['client_key'] : '';
            if ($clientKey !== '') {
                $byClient[$clientKey] = $incoming['dynamic_field_values'];
            }
        }

        foreach ($basePositions as $index => $base) {
            $values = null;
            if (isset($base['id']) && array_key_exists((int) $base['id'], $byId)) {
                $values = $byId[(int) $base['id']];
            } elseif (isset($base['client_key']) && array_key_exists((string) $base['client_key'], $byClient)) {
                $values = $byClient[(string) $base['client_key']];
            }
            if ($values !== null) {
                $basePositions[$index]['dynamic_field_values'] = $values;
            }
        }

        return $basePositions;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  Collection<int, CalculationPosition>  $existingById
     * @param  Collection<string, CalculationPosition>  $existingByClient
     */
    private function assertPositionIdentitiesBelongToCalculation(
        array $payload,
        $existingById,
        $existingByClient,
    ): void {
        if (! isset($payload['positions']) || ! is_array($payload['positions'])) {
            return;
        }

        $seenIds = [];
        $seenClientKeys = [];

        foreach ($payload['positions'] as $index => $positionPayload) {
            if (! is_array($positionPayload)) {
                continue;
            }

            if (isset($positionPayload['id'])) {
                $id = (int) $positionPayload['id'];
                if ($existingById->get($id) === null) {
                    throw ValidationException::withMessages([
                        "positions.{$index}.id" => 'Unbekannte Position.',
                    ]);
                }
                if (isset($seenIds[$id])) {
                    throw ValidationException::withMessages([
                        "positions.{$index}.id" => 'Doppelte Positions-ID im Payload.',
                    ]);
                }
                $seenIds[$id] = true;
            }

            $clientKey = isset($positionPayload['client_key']) ? (string) $positionPayload['client_key'] : '';
            if ($clientKey === '') {
                continue;
            }

            if (isset($seenClientKeys[$clientKey])) {
                throw ValidationException::withMessages([
                    "positions.{$index}.client_key" => 'Doppelter client_key im Payload.',
                ]);
            }
            $seenClientKeys[$clientKey] = true;

            if ($existingByClient->get($clientKey) !== null) {
                continue;
            }

            $belongsElsewhere = CalculationPosition::query()
                ->where('client_key', $clientKey)
                ->exists();
            if ($belongsElsewhere) {
                throw ValidationException::withMessages([
                    "positions.{$index}.client_key" => 'Unbekannte Position.',
                ]);
            }
        }
    }

    private function syncPlanRows(CalculationPosition $position, PositionResult $result): void
    {
        $existing = $position->planRows()->get()->keyBy(fn ($row) => $row->hour.'|'.$row->day_group->value);
        $seen = [];

        foreach ($result->rows as $row) {
            $key = $row['hour'].'|'.$row['day_group'];
            $planRow = $existing->get($key) ?? new SpotClassicPlanRow;
            $planRow->fill([
                'hour' => $row['hour'],
                'day_group' => $row['day_group'],
                'spot_count' => 0,
                'second_price' => $row['second_price'],
                'line_gross' => '0.00',
            ]);
            $planRow->position()->associate($position);
            $planRow->save();
            $seen[] = $planRow->id;
        }

        SpotClassicPlanRow::query()
            ->where('calculation_position_id', $position->id)
            ->when($seen !== [], fn ($query) => $query->whereNotIn('id', $seen))
            ->delete();
    }

    /**
     * Nur Spot-/SWF-Positionen (PO-CALC-TKP-1D1: OA-TKP-Positionen gehen nie in die Spot-Engine).
     *
     * @param  array<string, mixed>  $payload
     * @return list<PositionInput>
     */
    public function positionInputsFromPayload(array $payload, ?Calculation $existing = null): array
    {
        $resolved = $this->resolvedPositions($payload, $existing);
        $inputs = [];

        foreach ($resolved as $index => $item) {
            if (($item['is_oa_tkp'] ?? false) === true
                || ($item['is_free_position'] ?? false) === true
                || ($item['is_social_media'] ?? false) === true
            ) {
                continue;
            }
            $inputs[] = $this->positionInputFromResolved($payload, (int) $index, $item, $existing);
        }

        return $inputs;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $item
     */
    private function positionInputFromResolved(array $payload, int $index, array $item, ?Calculation $existing): PositionInput
    {
        $payloadPosition = $this->payloadPositionForResolved($payload, $index, $item);
        $positionKey = isset($payloadPosition['id'])
            ? 'id:'.((int) $payloadPosition['id'])
            : ($payloadPosition['client_key'] ?? 'new:'.$index);

        $existingPosition = null;
        if (isset($payloadPosition['id'])) {
            $existingPosition = $existing?->positions->firstWhere('id', (int) $payloadPosition['id']);
        } elseif (isset($payloadPosition['client_key'])) {
            $existingPosition = $existing?->positions->firstWhere('client_key', (string) $payloadPosition['client_key']);
        }

        $lengthSeconds = (int) $item['length_seconds'];
        $binding = $this->spotLengthIndexes->bind($item, $payloadPosition, $existingPosition, $index);
        $this->spotLengthIndexBindings[$index] = $binding['resolution'];
        $lengthIndex = $binding['length_index'];
        $componentInputs = $this->componentInputsFromResolved($item['components'], $binding['component_indexes']);

        // BL-P5-02a Review: validierte Positionsrabatte ungefiltert an die Engine übergeben.
        // Medien wendet sie nur bei Träger-is_discountable an; Produktion je Zeilenflag.
        return new PositionInput(
            inventoryId: $item['inventory']->id,
            inventoryName: $item['inventory']->name,
            positionKey: (string) $positionKey,
            lengthSeconds: $lengthSeconds,
            surchargePercent: (string) $item['surcharge_percent'],
            positionDiscountPercent: $this->effectivePercentFromDiscounts($item['position_discounts']),
            aePercent: $item['is_ae_eligible'] ? (string) $item['ae_percent'] : '0',
            isDiscountable: $item['is_discountable'],
            isAeEligible: $item['is_ae_eligible'],
            totalSpotCount: (int) $item['total_spot_count'],
            spotMethod: $item['spot_method'],
            rows: $item['rows'],
            lengthIndex: EngineProfileRegistry::usesAverageLengthWithoutIndex($item['freeze']->engineProfileKey) ? 100 : $lengthIndex,
            timeRanges: $item['time_ranges'],
            plannerEntries: $item['planner_entries'],
            positionDiscounts: $item['position_discounts'],
            needsSpotRedistribution: $item['needs_spot_redistribution'],
            components: $componentInputs,
            componentCalculationStrategy: $item['component_calculation_strategy'],
            pricingSettlementMode: $item['pricing_settlement_mode'],
            fixedPriceNn: $item['fixed_price_nn'],
            engineProfileKey: $item['freeze']->engineProfileKey,
            productionLines: $item['production_lines'],
            productionAePercent: $item['production_ae_percent'],
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function totalsFromPayload(array $payload, User $user, ?Calculation $existing = null): CalculationTotals
    {
        $resolved = $this->resolvedPositions($payload, $existing);
        $oaResults = [];
        $freeResults = [];
        $socialResults = [];

        return $this->totalsFromResolved($resolved, $payload, $user, $existing, $oaResults, $freeResults, $socialResults);
    }

    /**
     * Spot-/SWF über CalculationEngine, Normal-TKP über OaTkpNormalEngine (Dispatch per Freeze, nicht Medium-Code).
     *
     * @param  list<array<string, mixed>>  $resolved
     * @param  array<string, mixed>  $payload
     * @param  array<int, OaTkpPositionResult>  $oaResults  Index → OA-Ergebnis (Out-Parameter für fillAndPersist)
     * @param  array<int, FreePositionResult>  $freeResults  Index → Free-Ergebnis (Out-Parameter für fillAndPersist)
     * @param  array<int, SocialMediaResult>  $socialResults  Index → Social-Ergebnis (Out-Parameter für fillAndPersist)
     */
    private function totalsFromResolved(
        array $resolved,
        array $payload,
        User $user,
        ?Calculation $existing,
        array &$oaResults,
        array &$freeResults = [],
        array &$socialResults = [],
    ): CalculationTotals {
        $oaResults = [];
        $freeResults = [];
        $socialResults = [];
        $this->spotLengthIndexBindings = [];
        $target = $payload['target_budget_nn'] ?? null;
        $targetString = $target === null || $target === '' ? null : (string) $target;
        $limit = $user->discount_limit_percent === null ? null : (string) $user->discount_limit_percent;
        $orderDiscounts = $this->orderDiscountInputs($payload);
        $orderPercent = $this->effectivePercentFromDiscounts($orderDiscounts);
        $aeEnabled = (bool) ($payload['ae_enabled'] ?? false);

        $spotInputs = [];
        $hasOa = false;
        $hasFree = false;
        $hasSocial = false;
        foreach ($resolved as $index => $item) {
            if (($item['is_oa_tkp'] ?? false) === true) {
                $hasOa = true;

                continue;
            }
            if (($item['is_social_media'] ?? false) === true) {
                $hasSocial = true;

                continue;
            }
            if (($item['is_free_position'] ?? false) === true) {
                $hasFree = true;

                continue;
            }
            $spotInputs[] = $this->positionInputFromResolved($payload, (int) $index, $item, $existing);
        }

        if (! $hasOa && ! $hasFree && ! $hasSocial) {
            return $this->engine->calculate($spotInputs, $orderPercent, $targetString, $limit, $orderDiscounts, $aeEnabled);
        }

        // Zielbudget wird erst über alle Positionen (Spot + OA + Free) gebildet.
        $spotTotals = $this->engine->calculate($spotInputs, $orderPercent, null, $limit, $orderDiscounts, $aeEnabled);

        $positions = [];
        $reasons = $spotTotals->specialApprovalReasons;
        $mediaGross = $spotTotals->mediaGross;
        $positionDiscountTotal = $spotTotals->positionDiscountTotal;
        $orderDiscountTotal = $spotTotals->orderDiscountTotal;
        $aeTotal = $spotTotals->aeTotal;
        $nnInvest = $spotTotals->nnInvest;
        $afterPositionTotal = $spotTotals->afterPositionDiscountTotal;
        $afterOrderTotal = $spotTotals->afterOrderDiscountTotal;
        $aeEligibleBase = $spotTotals->aeEligibleBase;

        // OA Fixed trägt kein Forward-Order-Discount – Breakdown-Basis ohne Fixed-Referenzbrutto.
        $orderDiscountBreakdownBase = $spotTotals->afterPositionDiscountTotal;

        $spotCursor = 0;
        foreach ($resolved as $index => $item) {
            if (($item['is_social_media'] ?? false) === true) {
                /** @var SocialMediaInput $socialInput */
                $socialInput = $item['social_input'];
                $social = $this->socialEngine->calculatePosition(
                    $socialInput,
                    $item['production_line_payloads'] ?? [],
                );
                $socialResults[(int) $index] = $social;
                $positions[] = $this->positionResultFromSocial($social);

                $mediaGross = Decimal::roundMoney(Decimal::add($mediaGross, $social->mediaGross));
                $positionDiscountTotal = Decimal::roundMoney(Decimal::add($positionDiscountTotal, $social->positionDiscountAmount));
                $orderDiscountTotal = Decimal::roundMoney(Decimal::add($orderDiscountTotal, $social->orderDiscountAmount));
                $aeTotal = Decimal::roundMoney(Decimal::add($aeTotal, $social->aeAmount));
                $nnInvest = Decimal::roundMoney(Decimal::add($nnInvest, $social->nnInvest));
                $afterPositionTotal = Decimal::roundMoney(Decimal::add($afterPositionTotal, $social->afterPositionDiscount));
                $afterOrderTotal = Decimal::roundMoney(Decimal::add($afterOrderTotal, $social->afterOrderDiscount));
                $orderDiscountBreakdownBase = Decimal::roundMoney(
                    Decimal::add($orderDiscountBreakdownBase, $social->afterPositionDiscount),
                );

                continue;
            }
            if (($item['is_free_position'] ?? false) === true) {
                // NATIVE-2: Free nutzt FreePositionEngine mit denselben Auftragsrabatten (je Position einmal).
                /** @var FreePositionInput $freeInput */
                $freeInput = $item['free_input'];
                $free = $this->freeEngine->calculatePosition($freeInput, $orderDiscounts, $orderPercent, $aeEnabled);
                $freeResults[(int) $index] = $free;
                $freeResult = $this->withResolvedProduction(
                    $this->positionResultFromFree($free),
                    $item,
                    $orderDiscounts,
                );
                $positions[] = $freeResult;

                $mediaGross = Decimal::roundMoney(Decimal::add($mediaGross, $free->mediaGross));
                $positionDiscountTotal = Decimal::roundMoney(Decimal::add($positionDiscountTotal, $free->positionDiscountAmount));
                $orderDiscountTotal = Decimal::roundMoney(Decimal::add($orderDiscountTotal, $free->orderDiscountAmount));
                $aeTotal = Decimal::roundMoney(Decimal::add($aeTotal, $free->aeAmount));
                $nnInvest = Decimal::roundMoney(Decimal::add($nnInvest, $freeResult->nnInvest));
                $afterPositionTotal = Decimal::roundMoney(Decimal::add($afterPositionTotal, $free->afterPositionDiscount));
                $afterOrderTotal = Decimal::roundMoney(Decimal::add($afterOrderTotal, $free->afterOrderDiscount));
                $positionDiscountTotal = Decimal::roundMoney(Decimal::add($positionDiscountTotal, $freeResult->productionPositionDiscountAmount));
                $orderDiscountTotal = Decimal::roundMoney(Decimal::add($orderDiscountTotal, $freeResult->productionOrderDiscountAmount));
                $aeTotal = Decimal::roundMoney(Decimal::add($aeTotal, $freeResult->productionAeAmount));
                $aeEligibleBase = Decimal::add($aeEligibleBase, $freeResult->productionAeEligibleBase);
                $orderDiscountBreakdownBase = Decimal::roundMoney(
                    Decimal::add($orderDiscountBreakdownBase, $free->afterPositionDiscount),
                );
                if ($free->isAeEligible) {
                    $aeEligibleBase = Decimal::roundMoney(Decimal::add($aeEligibleBase, $free->afterOrderDiscount));
                }

                $freePayloadPosition = $this->payloadPositionForResolved($payload, (int) $index, $item);
                $freePositionKey = isset($freePayloadPosition['id'])
                    ? 'id:'.((int) $freePayloadPosition['id'])
                    : (string) ($freePayloadPosition['client_key'] ?? 'new:'.$index);

                $reasons = array_merge($reasons, $this->specialApproval->reasonsForRates(
                    $free->effectivePositionDiscountPercent,
                    $free->effectiveOrderDiscountPercent,
                    $free->effectiveDiscountPercent,
                    $limit,
                    null,
                    $freePositionKey,
                    $freeInput->inventoryName,
                ));
                $reasons = array_merge($reasons, $this->specialApproval->productionOverrideReasonsFromResults(
                    $freeResult->productionLines,
                    $freePositionKey,
                    $freeInput->inventoryName,
                ));

                continue;
            }

            if (($item['is_oa_tkp'] ?? false) !== true) {
                $positions[] = $spotTotals->positions[$spotCursor];
                $spotCursor++;

                continue;
            }

            $oa = $this->calculateOaPositionResult($item, $orderDiscounts, $orderPercent, $aeEnabled);
            $oaResults[(int) $index] = $oa;
            $oaResult = $this->withResolvedProduction(
                $this->positionResultFromOa($oa),
                $item,
                $orderDiscounts,
            );
            $positions[] = $oaResult;

            $mediaGross = Decimal::roundMoney(Decimal::add($mediaGross, $oa->mediaGross));
            $positionDiscountTotal = Decimal::roundMoney(Decimal::add($positionDiscountTotal, $oa->positionDiscountAmount));
            $orderDiscountTotal = Decimal::roundMoney(Decimal::add($orderDiscountTotal, $oa->orderDiscountAmount));
            $aeTotal = Decimal::roundMoney(Decimal::add($aeTotal, $oa->aeAmount));
            $nnInvest = Decimal::roundMoney(Decimal::add($nnInvest, $oaResult->nnInvest));
            $afterPositionTotal = Decimal::roundMoney(Decimal::add($afterPositionTotal, $oa->afterPositionDiscount));
            $afterOrderTotal = Decimal::roundMoney(Decimal::add($afterOrderTotal, $oa->afterOrderDiscount));
            $positionDiscountTotal = Decimal::roundMoney(Decimal::add($positionDiscountTotal, $oaResult->productionPositionDiscountAmount));
            $orderDiscountTotal = Decimal::roundMoney(Decimal::add($orderDiscountTotal, $oaResult->productionOrderDiscountAmount));
            $aeTotal = Decimal::roundMoney(Decimal::add($aeTotal, $oaResult->productionAeAmount));
            $aeEligibleBase = Decimal::add($aeEligibleBase, $oaResult->productionAeEligibleBase);
            if ($oa->pricingSettlementMode !== PricingSettlementMode::FixedPrice) {
                $orderDiscountBreakdownBase = Decimal::roundMoney(
                    Decimal::add($orderDiscountBreakdownBase, $oa->afterPositionDiscount),
                );
            }
            if ($oa->isAeEligible) {
                $aeEligibleBase = Decimal::roundMoney(Decimal::add($aeEligibleBase, $oa->afterOrderDiscount));
            }

            $payloadPosition = $this->payloadPositionForResolved($payload, (int) $index, $item);
            $positionKey = isset($payloadPosition['id'])
                ? 'id:'.((int) $payloadPosition['id'])
                : (string) ($payloadPosition['client_key'] ?? 'new:'.$index);

            $reasons = array_merge(
                $reasons,
                $this->oaPreviewSpecialApprovalReasons($oa, $limit, $positionKey, $payloadPosition),
                $this->specialApproval->productionOverrideReasonsFromResults(
                    $oaResult->productionLines,
                    $positionKey,
                    $oa->inventoryName,
                ),
            );
        }

        $assessment = SpecialApprovalAssessment::fromReasons($reasons);
        $roundedTarget = $targetString === null ? null : Decimal::roundMoney($targetString);
        $budgetDelta = $roundedTarget === null ? null : Decimal::roundMoney(Decimal::sub($roundedTarget, $nnInvest));

        return new CalculationTotals(
            mediaGross: $mediaGross,
            positionDiscountTotal: $positionDiscountTotal,
            orderDiscountTotal: $orderDiscountTotal,
            aeTotal: $aeTotal,
            nnInvest: $nnInvest,
            targetBudgetNn: $roundedTarget,
            budgetDelta: $budgetDelta,
            requiresSpecialApproval: $assessment->requiresSpecialApproval,
            positions: $positions,
            aeEnabled: $aeEnabled,
            orderDiscounts: $this->orderDiscountBreakdown($orderDiscountBreakdownBase, $orderDiscounts),
            afterPositionDiscountTotal: $afterPositionTotal,
            afterOrderDiscountTotal: $afterOrderTotal,
            aeEligibleBase: $aeEligibleBase,
            specialApprovalReasons: $assessment->reasons,
        );
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  list<DiscountInput>  $orderDiscounts
     */
    private function calculateOaPositionResult(
        array $item,
        array $orderDiscounts,
        string $orderPercent,
        bool $aeEnabled,
    ): OaTkpPositionResult {
        /** @var OaTkpPositionInput $oaInput */
        $oaInput = $item['oa_input'];
        $mode = $item['pricing_settlement_mode'] ?? PricingSettlementMode::Normal;

        if ($mode === PricingSettlementMode::FixedPrice) {
            // Resolver liefert Decimal::of() (interne Skala); Settlement erwartet Geldformat (max. 2 NK).
            $fixedNn = Decimal::roundMoney((string) ($item['fixed_price_nn'] ?? '0'));
            $settled = $this->oaTkpFixedPrice->calculate(new OaTkpFixedPriceSettlementInput(
                impressions: $oaInput->impressions,
                fixedPriceNn: $fixedNn,
                listTkp: $oaInput->listTkp,
                priceListMinimumTkp: $oaInput->minimumTkp,
                targetings: $oaInput->targetings,
                aePercent: $oaInput->aePercent,
                aeEnabled: $aeEnabled,
                isAeEligible: $oaInput->isAeEligible,
            ));

            return $this->oaResultFromFixedSettlement($oaInput, $settled);
        }

        return $this->oaTkpEngine->calculatePosition($oaInput, $orderDiscounts, $orderPercent, $aeEnabled);
    }

    private function oaResultFromFixedSettlement(
        OaTkpPositionInput $oaInput,
        OaTkpFixedPriceSettlementResult $settled,
    ): OaTkpPositionResult {
        return new OaTkpPositionResult(
            impressions: $settled->impressions,
            basisTkp: $settled->basisTkp,
            listTkp: $settled->listTkp,
            minimumTkp: $settled->effectiveMinimumTkp,
            targetingSurchargeTotal: $settled->targetingSurchargeTotal,
            finalTkp: $settled->finalTkp,
            belowMinimumTkp: $settled->belowMinimumTkp,
            mediaGross: $settled->mediaGross,
            positionDiscountAmount: $settled->positionDiscountAmount,
            afterPositionDiscount: $settled->afterPositionDiscount,
            orderDiscountAmount: $settled->orderDiscountAmount,
            afterOrderDiscount: $settled->afterOrderDiscount,
            aeAmount: $settled->aeAmount,
            nnInvest: $settled->nnInvest,
            effectiveDiscountPercent: $settled->effectiveTotalDiscountPercent,
            effectivePayFactorPercent: $settled->effectivePayFactorPercent,
            oaTkpPriceListId: $oaInput->oaTkpPriceListId,
            oaTkpPriceListVersion: $oaInput->oaTkpPriceListVersion,
            oaTkpPriceListYear: $oaInput->oaTkpPriceListYear,
            oaTkpPriceListRevision: $oaInput->oaTkpPriceListRevision,
            platformAllocations: $oaInput->platformAllocations,
            targetings: $oaInput->targetings,
            inventoryId: $oaInput->inventoryId,
            inventoryCode: $oaInput->inventoryCode,
            inventoryName: $oaInput->inventoryName,
            advertisingMediumId: $oaInput->advertisingMediumId,
            advertisingMediumCode: $oaInput->advertisingMediumCode,
            advertisingMediumName: $oaInput->advertisingMediumName,
            aePercent: $settled->aePercent,
            isDiscountable: $oaInput->isDiscountable,
            isAeEligible: $oaInput->isAeEligible,
            appliedPositionDiscounts: [],
            appliedOrderDiscounts: [],
            effectivePositionDiscountPercent: '0',
            effectiveOrderDiscountPercent: '0',
            advertisingCategoryId: $oaInput->advertisingCategoryId,
            advertisingCategoryKey: $oaInput->advertisingCategoryKey,
            advertisingCategoryName: $oaInput->advertisingCategoryName,
            positionKey: $oaInput->positionKey,
            priceListMinimumTkp: $settled->priceListMinimumTkp,
            targetingMinimumSurchargeTotal: $settled->targetingMinimumSurchargeTotal,
            pricingSettlementMode: PricingSettlementMode::FixedPrice,
            fixedPriceNn: $settled->fixedPriceNn,
            effectiveDiscountBeforeAePercent: $settled->effectiveDiscountBeforeAePercent,
            referenceTkp: $settled->referenceTkp,
        );
    }

    /**
     * @param  array<string, mixed>  $payloadPosition
     * @return list<array<string, mixed>>
     */
    private function oaPreviewSpecialApprovalReasons(
        OaTkpPositionResult $oa,
        ?string $limit,
        string $positionKey,
        array $payloadPosition,
    ): array {
        $reasons = [];
        $positionId = isset($payloadPosition['id']) ? (int) $payloadPosition['id'] : null;

        if ($oa->pricingSettlementMode === PricingSettlementMode::FixedPrice) {
            $reasons[] = [
                'code' => SpecialApprovalReasonCode::OaTkpFixedPrice->value,
                'label' => SpecialApprovalReasonCode::OaTkpFixedPrice->label(),
                'position_id' => $positionId,
                'position_key' => $positionKey,
                'position_label' => $oa->inventoryName,
                'fixed_price_nn' => $oa->fixedPriceNn,
            ];
        } else {
            $reasons = array_merge(
                $reasons,
                $this->specialApproval->reasonsForRates(
                    $oa->effectivePositionDiscountPercent,
                    $oa->effectiveOrderDiscountPercent,
                    $oa->effectiveDiscountPercent,
                    $limit,
                    null,
                    $positionKey,
                    $oa->inventoryName,
                ),
            );
        }

        // PO-CALC-TKP-1D4c-4b: Under-Min = final_tkp < effektives Mindest-TKP (Gleichheit ok).
        if (Decimal::cmp($oa->finalTkp, $oa->minimumTkp, Decimal::PRICE_SCALE) < 0) {
            $reasons[] = [
                'code' => SpecialApprovalReasonCode::OaTkpBasisBelowMinimum->value,
                'label' => SpecialApprovalReasonCode::OaTkpBasisBelowMinimum->label(),
                'position_id' => $positionId,
                'position_key' => $positionKey,
                'position_label' => $oa->inventoryName,
                'basis_tkp' => Decimal::roundPrice($oa->basisTkp),
                'final_tkp' => Decimal::roundPrice($oa->finalTkp),
                'price_list_minimum_tkp' => Decimal::roundPrice($oa->priceListMinimumTkp),
                'minimum_tkp' => Decimal::roundPrice($oa->minimumTkp),
            ];
        }

        return $reasons;
    }

    /**
     * Adapter: OA-Ergebnis → PositionResult (Commercial generisch + additive method_result).
     */
    private function positionResultFromOa(OaTkpPositionResult $oa): PositionResult
    {
        $tkp = [
            'basis_tkp' => Decimal::roundPrice($oa->basisTkp),
            'list_tkp' => Decimal::roundPrice($oa->listTkp),
            'minimum_tkp' => Decimal::roundPrice($oa->minimumTkp),
            'price_list_minimum_tkp' => Decimal::roundPrice($oa->priceListMinimumTkp),
            'targeting_surcharge_total' => Decimal::roundPrice($oa->targetingSurchargeTotal),
            'targeting_minimum_surcharge_total' => Decimal::roundPrice($oa->targetingMinimumSurchargeTotal),
            'final_tkp' => Decimal::roundPrice($oa->finalTkp),
            'below_minimum_tkp' => $oa->belowMinimumTkp,
            'impressions' => $oa->impressions,
            'price_year' => $oa->oaTkpPriceListYear,
            'pricing_settlement_mode' => $oa->pricingSettlementMode->value,
            'fixed_price_nn' => $oa->fixedPriceNn,
        ];
        if ($oa->referenceTkp !== null) {
            $tkp['reference_tkp'] = Decimal::roundPrice($oa->referenceTkp);
        }

        return new PositionResult(
            mediaGross: $oa->mediaGross,
            positionDiscountAmount: $oa->positionDiscountAmount,
            afterPositionDiscount: $oa->afterPositionDiscount,
            orderDiscountAmount: $oa->orderDiscountAmount,
            afterOrderDiscount: $oa->afterOrderDiscount,
            aeAmount: $oa->aeAmount,
            nnInvest: $oa->nnInvest,
            effectiveDiscountPercent: $oa->effectiveDiscountPercent,
            spotCount: 0,
            lengthIndex: 100,
            rows: [],
            pricingSettlementMode: $oa->pricingSettlementMode,
            fixedPriceNn: $oa->fixedPriceNn,
            effectivePayFactorPercent: $oa->effectivePayFactorPercent,
            methodResult: [
                'method' => OaTkpWriterPositionResolver::METHOD_KEY,
                'tkp' => $tkp,
            ],
        );
    }

    /**
     * Adapter: Free-Ergebnis → PositionResult (Commercial generisch + additive method_result).
     */
    private function positionResultFromFree(FreePositionResult $free): PositionResult
    {
        return new PositionResult(
            mediaGross: $free->mediaGross,
            positionDiscountAmount: $free->positionDiscountAmount,
            afterPositionDiscount: $free->afterPositionDiscount,
            orderDiscountAmount: $free->orderDiscountAmount,
            afterOrderDiscount: $free->afterOrderDiscount,
            aeAmount: $free->aeAmount,
            nnInvest: $free->nnInvest,
            effectiveDiscountPercent: $free->effectiveDiscountPercent,
            spotCount: 0,
            lengthIndex: 100,
            rows: [],
            positionDiscounts: $free->appliedPositionDiscountSteps,
            orderDiscounts: $free->appliedOrderDiscountSteps,
            pricingSettlementMode: PricingSettlementMode::Normal,
            fixedPriceNn: null,
            effectivePayFactorPercent: $free->effectivePayFactorPercent,
            methodResult: [
                'method' => FreePositionWriterPositionResolver::METHOD_KEY,
                'free_position' => [
                    'free_price' => Decimal::roundMoney($free->freePrice),
                    'is_discountable' => $free->isDiscountable,
                    'is_ae_eligible' => $free->isAeEligible,
                ],
            ],
        );
    }

    /**
     * @param  list<DiscountInput>  $discounts
     * @return list<array{type: string, label: string, percent: string, amount: string, remaining: string}>
     */
    private function orderDiscountBreakdown(string $startAmount, array $discounts): array
    {
        $remaining = $startAmount;
        $rows = [];

        foreach ($discounts as $discount) {
            $next = Decimal::mul($remaining, Decimal::oneMinusPercent($discount->percent));
            $rows[] = [
                'type' => $discount->type->value,
                'label' => $discount->displayName(),
                'percent' => Decimal::roundPrice($discount->percent),
                'amount' => Decimal::roundMoney(Decimal::sub($remaining, $next)),
                'remaining' => Decimal::roundMoney($next),
            ];
            $remaining = $next;
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<array<string, mixed>>
     */
    public function resolvedPositions(array $payload, ?Calculation $existing = null): array
    {
        $existingById = $existing?->positions->keyBy('id') ?? collect();
        $existingByClient = $existing?->positions->keyBy('client_key') ?? collect();
        $resolved = [];

        foreach ($payload['positions'] ?? [] as $index => $position) {
            $existingPosition = null;

            if (isset($position['id'])) {
                $existingPosition = $existingById->get((int) $position['id']);
            } elseif (isset($position['client_key'])) {
                $existingPosition = $existingByClient->get((string) $position['client_key']);
            }

            // PO-CALC-TKP-1D1: Dispatch über Methode/Freeze (kein Medium-Code-Branching).
            if (OaTkpWriterPositionResolver::isOaTkpRequest($position, $existingPosition)) {
                $resolved[] = $this->withPayloadIdentity(
                    $this->attachProductionToResolved(
                        $this->oaTkpPositions->resolve($position, $existingPosition, (int) $index, $payload),
                        $position,
                        $existingPosition,
                        (int) $index,
                        $payload,
                    ),
                    $position,
                );

                continue;
            }

            // WP-P2-03: Social Media (nach OA, vor Free/Spot).
            if (SocialMediaWriterPositionResolver::isSocialMediaRequest($position, $existingPosition)) {
                $resolved[] = $this->withPayloadIdentity(
                    $this->socialPositions->resolve($position, $existingPosition, (int) $index, $payload),
                    $position,
                );

                continue;
            }

            // NATIVE-2: Freie Preisposition (nach OA, vor Spot); kein Medium-Code-Branching.
            if (FreePositionWriterPositionResolver::isFreePositionRequest($position, $existingPosition)) {
                $resolved[] = $this->withPayloadIdentity(
                    $this->attachProductionToResolved(
                        $this->freePositions->resolve($position, $existingPosition, (int) $index, $payload),
                        $position,
                        $existingPosition,
                        (int) $index,
                        $payload,
                    ),
                    $position,
                );

                continue;
            }

            if (OaTkpWriterPositionResolver::isStoredOaTkp($existingPosition)) {
                throw ValidationException::withMessages([
                    "positions.{$index}" => 'Eine TKP-Position kann nicht auf eine andere Berechnungsmethode umgestellt werden.',
                ]);
            }

            if (FreePositionWriterPositionResolver::isStored($existingPosition)) {
                throw ValidationException::withMessages([
                    "positions.{$index}" => 'Eine Freie Preisposition kann nicht auf eine andere Berechnungsmethode umgestellt werden.',
                ]);
            }

            if (SocialMediaWriterPositionResolver::isStored($existingPosition)) {
                throw ValidationException::withMessages([
                    "positions.{$index}" => 'Eine Social-Media-Position kann nicht auf eine andere Berechnungsmethode umgestellt werden.',
                ]);
            }

            $catalog = $this->catalog->resolvePosition($position, $existingPosition, (int) $index);
            // SWF-SCHEDULE-01: optionale feste Zeitschiene je Preiszeitraum prüfen/markieren (kein Preiseinfluss).
            $catalog['time_ranges'] = $this->swfSchedules->annotate(
                $catalog['time_ranges'],
                $catalog['medium'],
                $catalog['inventory'],
                $catalog['freeze']->engineProfileKey,
                $existingPosition,
                (int) $index,
            );
            $componentProfile = $this->resolveComponentProfile($catalog, $existingPosition);
            $normalizedComponents = $this->componentValidator->validateAndNormalize(
                $position,
                (int) $index,
                $catalog['spot_method'],
                $existingPosition,
                $componentProfile,
            );
            $componentStrategy = $this->resolveComponentStrategy(
                $normalizedComponents,
                $catalog,
                $existingPosition,
                (int) $index,
                $position,
                $componentProfile,
            );

            $isSwfLength = EngineProfileRegistry::usesAverageLengthWithoutIndex($catalog['freeze']->engineProfileKey);
            $swfLengthLabel = match ($catalog['freeze']->engineProfileKey) {
                EngineProfileRegistry::PROFILE_SWF_ALLONGE => 'Allonge',
                EngineProfileRegistry::PROFILE_SWF_PROMO => 'Promo/Moderation',
                EngineProfileRegistry::PROFILE_SWF_CONTEST => 'Gewinnspiel/Pay-Off',
                default => 'Trailer',
            };
            if ($isSwfLength && $normalizedComponents !== []) {
                throw ValidationException::withMessages([
                    "positions.{$index}.components" => $swfLengthLabel.' unterstützt keine Spot-Komponenten (Hauptspot/Allonge/Tandem/Tridem).',
                ]);
            }

            if ($normalizedComponents !== []) {
                $length = array_sum(array_column($normalizedComponents, 'length_seconds'));
            } elseif ($isSwfLength) {
                $length = $this->resolveTrailerLengthSeconds($position, $existingPosition, $catalog, (int) $index, $swfLengthLabel);
            } else {
                $length = (int) ($position['length_seconds']
                    ?? ($existingPosition !== null ? $existingPosition->length_seconds : null)
                    ?? ($catalog['rule'] !== null ? $catalog['rule']->default_length_seconds : null)
                    ?? $catalog['medium']->default_length_seconds
                    ?? 30);
            }

            // PO-SWF-SETTLEMENT-1: Festpreis-Abschluss für Spot Classic + operative SWF.
            // Method-Key fixed_price bleibt OUT; nicht freigegebene Medien fail-closed.
            $settlement = $this->parseSettlementFromPayloadPosition($position, (int) $index);
            if ($settlement['mode'] === PricingSettlementMode::FixedPrice) {
                $profileKey = $catalog['freeze']->engineProfileKey;
                $settlementAllowed = $profileKey === EngineProfileRegistry::PROFILE_SPOT_CLASSIC
                    || EngineProfileRegistry::supportsFixedPriceSettlement($profileKey);
                if (! $settlementAllowed) {
                    throw ValidationException::withMessages([
                        "positions.{$index}.pricing_settlement_mode" => 'Festpreis-Abschluss ist für dieses Medium nicht freigegeben.',
                    ]);
                }
            }

            $productionLines = $this->productionPrices->resolveLinesForPosition(
                $this->payloadProductionLines($position, $existingPosition),
                $existingPosition,
                $catalog['inventory'],
                (int) $catalog['priceList']->year,
                $catalog['spot_method'],
                $catalog['freeze']->legacyKind(),
                $settlement['mode'],
                (int) $index,
                (string) $catalog['medium']->code,
            );

            $resolved[] = $this->withPayloadIdentity([
                ...$catalog,
                'production_lines' => $productionLines,
                'production_ae_percent' => $productionLines === []
                    ? '0'
                    : $this->resolveAePercent($payload, $position, true, $existingPosition),
                'length_seconds' => $length,
                'components' => $normalizedComponents,
                'component_calculation_strategy' => $componentStrategy,
                'component_profile' => $componentProfile,
                'pricing_settlement_mode' => $settlement['mode'],
                'fixed_price_nn' => $settlement['fixed_price_nn'],
                'position_discount_percent' => $position['position_discount_percent'] ?? 0,
                'position_discounts' => $this->positionDiscountInputs($position),
                'ae_percent' => $this->resolveAePercent($payload, $position, $catalog['is_ae_eligible'], $existingPosition),
            ], $position);
        }

        return $resolved;
    }

    /**
     * @param  list<array{role: string, label: string, length_seconds: int, sort: int}>  $components
     * @param  array<string, mixed>  $catalog
     * @param  array<string, mixed>  $positionPayload
     */
    /**
     * @param  array<string, mixed>  $catalog
     */
    private function resolveComponentProfile(array $catalog, ?CalculationPosition $existing): ?SpotComponentProfile
    {
        $medium = $catalog['medium'];
        $mediumChanged = (bool) ($catalog['medium_changed'] ?? false);

        if ($mediumChanged) {
            return $medium->component_profile;
        }

        if ($existing !== null && $existing->component_profile !== null) {
            return $existing->component_profile;
        }

        return $medium->component_profile;
    }

    /**
     * @param  list<array{role: string, label: string, length_seconds: int, sort: int}>  $components
     * @param  array<string, mixed>  $catalog
     * @param  array<string, mixed>  $positionPayload
     */
    private function resolveComponentStrategy(
        array $components,
        array $catalog,
        ?CalculationPosition $existing,
        int $index,
        array $positionPayload,
        ?SpotComponentProfile $profile,
    ): ?ComponentCalculationStrategy {
        if ($components === []) {
            return null;
        }

        if ($profile !== null && $profile->isForced()) {
            $required = $profile->requiredStrategy();
            $clientProvided = array_key_exists('component_calculation_strategy', $positionPayload)
                && $positionPayload['component_calculation_strategy'] !== null
                && $positionPayload['component_calculation_strategy'] !== '';
            if ($clientProvided) {
                $clientStrategy = $this->componentValidator->parseStrategy(
                    $positionPayload['component_calculation_strategy'],
                    $index,
                );
                if ($clientStrategy === ComponentCalculationStrategy::Individual) {
                    throw ValidationException::withMessages([
                        "positions.{$index}.component_calculation_strategy" => 'Einzelberechnung (individual) ist für dieses Komponentenprofil nicht zulässig.',
                    ]);
                }
                if ($clientStrategy !== $required) {
                    throw ValidationException::withMessages([
                        "positions.{$index}.component_calculation_strategy" => 'Die Komponentenstrategie muss der Vorgabe des Komponentenprofils entsprechen.',
                    ]);
                }
            }

            return $required;
        }

        $clientProvided = array_key_exists('component_calculation_strategy', $positionPayload)
            && $positionPayload['component_calculation_strategy'] !== null
            && $positionPayload['component_calculation_strategy'] !== '';
        $clientStrategy = $clientProvided
            ? $this->componentValidator->parseStrategy($positionPayload['component_calculation_strategy'], $index)
            : null;

        $inventoryChanged = (bool) ($catalog['inventory_changed'] ?? false);
        $mediumChanged = (bool) ($catalog['medium_changed'] ?? false);
        $comboUnchanged = $existing !== null && ! $inventoryChanged && ! $mediumChanged;

        if ($comboUnchanged && $existing->component_calculation_strategy !== null && $existing->component_calculation_strategy !== '') {
            $frozen = ComponentCalculationStrategy::tryFrom((string) $existing->component_calculation_strategy);
            if ($frozen === null) {
                throw ValidationException::withMessages([
                    "positions.{$index}.component_calculation_strategy" => 'Gespeicherte Komponentenstrategie ist ungültig.',
                ]);
            }

            if ($clientStrategy !== null && $clientStrategy !== $frozen) {
                throw ValidationException::withMessages([
                    "positions.{$index}.component_calculation_strategy" => 'Die Komponentenstrategie ist historisch eingefroren und darf nicht manipuliert werden.',
                ]);
            }

            return $frozen;
        }

        $rule = $catalog['rule'] ?? null;
        $fromRule = $rule?->component_calculation_strategy;
        if (! $fromRule instanceof ComponentCalculationStrategy) {
            $fromRule = ComponentCalculationStrategy::SharedTotalLength;
        }

        if ($clientStrategy !== null && $clientStrategy !== $fromRule) {
            throw ValidationException::withMessages([
                "positions.{$index}.component_calculation_strategy" => 'Die Komponentenstrategie muss der Inventar-/Werbemedium-Regel entsprechen.',
            ]);
        }

        return $fromRule;
    }

    /**
     * @param  list<array{role: string, label: string, length_seconds: int, sort: int}>  $components
     * @param  array<int, string|null>  $componentIndexes
     * @return list<ComponentInput>
     */
    private function componentInputsFromResolved(array $components, array $componentIndexes = []): array
    {
        $inputs = [];
        foreach ($components as $offset => $component) {
            $role = SpotComponentRole::from($component['role']);
            $inputs[] = new ComponentInput(
                role: $role,
                label: $component['label'],
                lengthSeconds: $component['length_seconds'],
                sort: $component['sort'],
                lengthIndex: $componentIndexes[$offset] ?? null,
            );
        }

        return $inputs;
    }

    /**
     * @param  list<array{role: string, label: string, length_seconds: int, sort: int}>  $components
     */
    private function syncComponents(
        CalculationPosition $position,
        PositionResult $result,
        array $components,
        ?ComponentCalculationStrategy $strategy,
        ?SpotComponentProfile $profile,
    ): void {
        if ($components === []) {
            $position->components()->delete();
            $position->component_calculation_strategy = null;
            $position->component_profile = null;
            $position->save();

            return;
        }

        $existing = $position->components()->get()->values();
        $seen = [];

        foreach ($components as $index => $component) {
            $model = $existing->get($index) ?? new CalculationPositionComponent;
            $resultRow = $result->components[$index] ?? null;
            $model->fill([
                'role' => $component['role'],
                'label' => $component['label'],
                'length_seconds' => $component['length_seconds'],
                'sort' => $component['sort'],
                'length_index' => is_array($resultRow) ? $resultRow['length_index'] : null,
                'media_gross' => is_array($resultRow) && $resultRow['media_gross'] !== ''
                    ? $resultRow['media_gross']
                    : null,
            ]);
            $model->position()->associate($position);
            $model->save();
            $seen[] = $model->id;
        }

        CalculationPositionComponent::query()
            ->where('calculation_position_id', $position->id)
            ->whereNotIn('id', $seen)
            ->delete();

        $position->component_calculation_strategy = $strategy?->value;
        $position->component_profile = $profile;
        $position->save();
    }

    /**
     * @param  array<string, mixed>  $position
     */
    private function payloadPositionHasComponents(array $position): bool
    {
        return isset($position['components'])
            && is_array($position['components'])
            && $position['components'] !== [];
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $position
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function attachProductionToResolved(
        array $item,
        array $position,
        ?CalculationPosition $existing,
        int $index,
        array $payload,
    ): array {
        $rawPriceYear = $item['price_year'] ?? null;
        $priceYear = $rawPriceYear !== null && $rawPriceYear !== ''
            ? (int) $rawPriceYear
            : null;

        $productionLines = $this->productionPrices->resolveLinesForPosition(
            $this->payloadProductionLines($position, $existing),
            $existing,
            $item['inventory'],
            $priceYear,
            $item['spot_method'],
            $item['freeze']->legacyKind(),
            $item['pricing_settlement_mode'] ?? PricingSettlementMode::Normal,
            $index,
            (string) $item['medium']->code,
        );

        $item['production_lines'] = $productionLines;
        $item['production_ae_percent'] = $productionLines === []
            ? '0'
            : $this->resolveAePercent($payload, $position, true, $existing);

        return $item;
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  list<DiscountInput>  $orderDiscounts
     */
    private function withResolvedProduction(PositionResult $media, array $item, array $orderDiscounts): PositionResult
    {
        $production = $this->engine->calculateProductionTotals(
            $item['production_lines'] ?? [],
            $item['position_discounts'] ?? [],
            '0',
            $orderDiscounts,
            (string) ($item['production_ae_percent'] ?? '0'),
        );

        if ($production['lines'] === []) {
            return $media;
        }

        return $media->withAddedProduction(
            $production['gross'],
            $production['nn'],
            $production['lines'],
            $production['position_discount'],
            $production['order_discount'],
            $production['ae'],
            $production['ae_base'],
        );
    }

    /**
     * BL-P5-02a: Produktionszeilen aus dem Payload; ohne `production_lines`-Schlüssel bleiben gespeicherte Zeilen erhalten.
     *
     * @param  array<string, mixed>  $position
     * @return list<array<string, mixed>>
     */
    private function payloadProductionLines(array $position, ?CalculationPosition $existing): array
    {
        if (! array_key_exists('production_lines', $position)) {
            return $existing === null ? [] : $this->productionPrices->payloadLinesFromExisting($existing);
        }

        $lines = $position['production_lines'];
        if (! is_array($lines)) {
            return [];
        }

        return array_values(array_filter($lines, 'is_array'));
    }

    /**
     * BL-P5-02a: eingefrorene Produktionszeilen synchronisieren (Pin: Preis/Flags/Version aus dem Engine-Input).
     */
    private function assertProductionAdoptionConfirmed(CalculationTotals $totals): void
    {
        foreach ($totals->positions as $positionIndex => $positionResult) {
            foreach ($positionResult->productionLines as $lineIndex => $line) {
                if ($line->requiresAdoptionConfirmation) {
                    throw ValidationException::withMessages([
                        "positions.{$positionIndex}.production_lines.{$lineIndex}.adoption_confirmed" => 'Individuell vereinbarte Produktionspreise aus der Übernahme müssen bestätigt oder bearbeitet werden.',
                    ]);
                }
            }
        }
    }

    /**
     * Nach bestätigter oder bearbeiteter Übernahme bleiben keine offenen Produktionshinweise.
     */
    private function clearResolvedProductionTakeoverReview(Calculation $calculation): void
    {
        if ($calculation->production_takeover_review === null) {
            return;
        }

        $calculation->load('positions.productionLines');
        $stillRequired = $calculation->positions->contains(
            fn (CalculationPosition $position): bool => $position->productionLines->contains(
                fn (CalculationPositionProductionLine $line): bool => (bool) $line->requires_adoption_confirmation,
            ),
        );

        if (! $stillRequired) {
            $calculation->production_takeover_review = null;
        }
    }

    private function syncProductionLines(CalculationPosition $position, PositionResult $result): void
    {
        $existing = $position->productionLines()->get()->keyBy('client_key');
        $seen = [];

        foreach ($result->productionLines as $line) {
            /** @var CalculationPositionProductionLine $model */
            $model = ($line->clientKey !== null ? $existing->get($line->clientKey) : null)
                ?? new CalculationPositionProductionLine;
            $model->fill([
                'client_key' => $line->clientKey,
                'production_type' => $line->productionType,
                'label' => $line->label,
                'quantity' => $line->quantity,
                'unit_price' => $line->unitPrice,
                'list_unit_price' => $line->listUnitPrice,
                'override_reason' => $line->overrideReason,
                'price_source' => $line->priceSource,
                'requires_adoption_confirmation' => $line->requiresAdoptionConfirmation,
                'line_gross' => $line->lineGross,
                'remark' => $line->remark,
                'production_price_list_id' => $line->productionPriceListId,
                'production_price_list_version' => $line->productionPriceListVersion,
                'is_discountable' => $line->isDiscountable,
                'is_ae_eligible' => $line->isAeEligible,
                'ae_percent' => $line->aePercent,
                'position_discount_percent' => $line->positionDiscountPercent,
                'position_discounts_snapshot' => $line->positionDiscountsSnapshot,
                'position_discount_amount' => $line->positionDiscountAmount,
                'order_discount_amount' => $line->orderDiscountAmount,
                'ae_amount' => $line->aeAmount,
                'nn_invest' => $line->nnInvest,
                'sort' => $line->sort,
            ]);
            $model->calculationPosition()->associate($position);
            $model->save();
            $seen[] = $model->id;
        }

        CalculationPositionProductionLine::query()
            ->where('calculation_position_id', $position->id)
            ->when($seen !== [], fn ($query) => $query->whereNotIn('id', $seen))
            ->delete();

        $position->unsetRelation('productionLines');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyHeaderFields(Calculation $calculation, array $payload, User $user): void
    {
        $calculation->planning_mode = PlanningMode::from((string) ($payload['planning_mode'] ?? 'manual'));
        $touchesCrm = array_key_exists('customer_account_id', $payload)
            || array_key_exists('agency_account_id', $payload)
            || array_key_exists('customer_name', $payload)
            || array_key_exists('agency_name', $payload)
            || array_key_exists('invoice_recipient', $payload)
            || ! empty($payload['ensure_provisional_customer'])
            || ! empty($payload['ensure_provisional_agency'])
            || ! empty($payload['customer_create_provisional'])
            || ! empty($payload['agency_create_provisional']);

        if ($touchesCrm) {
            // PO-PR4-02: Neue Calcs ohne RE-Eingabe → null (kein stilles customer-Default).
            // Historische RE bleiben über existing + fehlenden invoice_recipient-Key erhalten.
            $crm = $this->crmHeaders->resolveForCalculation(
                $payload,
                $user,
                allowFreitextProvisional: true,
                existing: $calculation->exists ? $calculation : null,
                allowUnsetInvoiceRecipient: true,
            );
            $calculation->customer_name = $crm['customer_name'];
            $calculation->agency_name = $crm['agency_name'];
            $calculation->customer_account_id = $crm['customer_account_id'];
            $calculation->agency_account_id = $crm['agency_account_id'];
            $calculation->customer_version_id = $crm['customer_version_id'];
            $calculation->agency_version_id = $crm['agency_version_id'];
            $calculation->invoice_recipient = $crm['invoice_recipient'];
            $calculation->customer_meridian_number = $crm['customer_meridian_number'];
            $calculation->agency_meridian_number = $crm['agency_meridian_number'];
            $calculation->customer_salesforce_account_id = $crm['customer_salesforce_account_id'];
            $calculation->agency_salesforce_account_id = $crm['agency_salesforce_account_id'];
        }
        // Ohne CRM-Schlüssel: bestehende Snapshots/Verknüpfungen unverändert lassen.
        $calculation->campaign = $payload['campaign'] ?? null;
        $calculation->product_title = $payload['product_title'] ?? null;
        // PO-PR4-03: Briefing preserve-on-absent (fehlender Key ≠ Löschen).
        if (array_key_exists('briefing', $payload)) {
            $raw = $payload['briefing'];
            if ($raw === null) {
                $calculation->briefing = null;
            } else {
                $text = is_string($raw) ? $raw : (string) $raw;
                $calculation->briefing = trim($text) === '' ? null : $text;
            }
        }
        $orderDiscounts = $this->orderDiscountInputs($payload);
        $calculation->order_discount_percent = $this->effectivePercentFromDiscounts($orderDiscounts);
        if (array_key_exists('ae_enabled', $payload)) {
            $calculation->ae_enabled = (bool) $payload['ae_enabled'];
        }
        $calculation->target_budget_nn = $payload['target_budget_nn'] ?? null;
        $calculation->budget_strategy = isset($payload['budget_strategy'])
            ? BudgetStrategy::from((string) $payload['budget_strategy'])
            : null;
        if (array_key_exists('budget_proposal_status', $payload) && $payload['budget_proposal_status'] !== null) {
            $calculation->budget_proposal_status = BudgetProposalStatus::from((string) $payload['budget_proposal_status']);
        } elseif (($payload['budget_proposal_manual'] ?? false) === true) {
            $calculation->budget_proposal_status = BudgetProposalStatus::Manual;
        }
    }

    private function applyTotals(Calculation $calculation, CalculationTotals $totals, User $user): void
    {
        $calculation->media_gross = $totals->mediaGross;
        $calculation->position_discount_total = $totals->positionDiscountTotal;
        $calculation->order_discount_total = $totals->orderDiscountTotal;
        $calculation->ae_total = $totals->aeTotal;
        $calculation->nn_invest = $totals->nnInvest;
        $calculation->requires_special_approval = $totals->requiresSpecialApproval;
        $calculation->special_approval_reasons = $totals->specialApprovalReasons;
        $calculation->personal_discount_limit_percent = $user->discount_limit_percent;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function totalsFromExisting(Calculation $calculation, array $payload, User $user): CalculationTotals
    {
        $payloadFromDb = $this->payloadFromCalculation($calculation);
        $payloadFromDb['order_discount_percent'] = $payload['order_discount_percent'] ?? $payloadFromDb['order_discount_percent'];
        $payloadFromDb['order_discounts'] = $payload['order_discounts'] ?? $payloadFromDb['order_discounts'];
        $payloadFromDb['ae_enabled'] = $payload['ae_enabled'] ?? $payloadFromDb['ae_enabled'];
        $payloadFromDb['target_budget_nn'] = $payload['target_budget_nn'] ?? $payloadFromDb['target_budget_nn'];
        $payloadFromDb['budget_strategy'] = $payload['budget_strategy'] ?? $payloadFromDb['budget_strategy'];

        return $this->totalsFromPayload($payloadFromDb, $user, $calculation);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function isHeaderOnlyChange(array $payload, Calculation $calculation): bool
    {
        if (array_key_exists('ae_enabled', $payload)
            && (bool) $payload['ae_enabled'] !== (bool) $calculation->ae_enabled
        ) {
            // AE ändert Positions-AE/N/N (inkl. Festpreis-Rückrechnung) → voller Persistenzpfad.
            return false;
        }

        if (! isset($payload['positions'])) {
            return true;
        }

        if ($this->hasExplicitPriceYearChange($payload, $calculation)) {
            return false;
        }

        if ($calculation->production_takeover_review !== null) {
            return false;
        }

        $calculation->loadMissing('positions.productionLines');
        foreach ($calculation->positions as $position) {
            foreach ($position->productionLines as $line) {
                if ((bool) $line->requires_adoption_confirmation) {
                    return false;
                }
            }
        }

        return $this->normalizePositionsForCompare($payload['positions'])
            === $this->normalizePositionsForCompare($this->payloadFromCalculation($calculation)['positions']);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function hasExplicitPriceYearChange(array $payload, Calculation $calculation): bool
    {
        $calculation->loadMissing(['positions.priceList']);

        foreach (is_array($payload['positions'] ?? null) ? $payload['positions'] : [] as $position) {
            if (! is_array($position) || ! PriceListYearSelection::hasExplicitPriceYear($position)) {
                continue;
            }

            $existing = null;
            if (isset($position['id'])) {
                $existing = $calculation->positions->firstWhere('id', (int) $position['id']);
            } elseif (isset($position['client_key'])) {
                $existing = $calculation->positions->firstWhere('client_key', (string) $position['client_key']);
            }

            if ($existing === null) {
                continue;
            }

            $pinnedYear = $existing->priceList?->year;
            if ($pinnedYear === null || (int) $position['price_year'] !== (int) $pinnedYear) {
                return true;
            }
        }

        return false;
    }

    /**
     * PO-CALC-TKP-1D1: OA-TKP-Felder gehören zum Header-only-Vergleich (sonst würden
     * Basis-/Impressions-/Plattform-/Targeting-Änderungen still verworfen).
     *
     * @param  array<string, mixed>  $position
     * @return array<string, mixed>|null
     */
    private function normalizeOaTkpForCompare(array $position): ?array
    {
        $isOa = (string) ($position['calculation_method_key'] ?? $position['spot_method'] ?? '') === 'tkp';
        if (! $isOa) {
            return null;
        }

        $platforms = [];
        foreach (is_array($position['oa_platform_allocations'] ?? null) ? $position['oa_platform_allocations'] : [] as $row) {
            $row = is_array($row) ? $row : [];
            $platforms[] = [
                'oa_platform_id' => isset($row['oa_platform_id']) ? (int) $row['oa_platform_id'] : null,
                'platform_code' => (string) ($row['platform_code'] ?? ''),
                'impressions' => is_scalar($row['impressions'] ?? null) ? (string) $row['impressions'] : '',
            ];
        }

        $targetings = [];
        foreach (is_array($position['oa_targeting_selections'] ?? null) ? $position['oa_targeting_selections'] : [] as $row) {
            $row = is_array($row) ? $row : [];
            $targetings[] = [
                'oa_targeting_definition_id' => isset($row['oa_targeting_definition_id']) ? (int) $row['oa_targeting_definition_id'] : null,
                'targeting_code' => (string) ($row['targeting_code'] ?? ''),
            ];
        }

        return [
            'price_year' => isset($position['price_year']) ? (int) $position['price_year'] : null,
            'impressions' => is_scalar($position['impressions'] ?? null) ? (string) $position['impressions'] : '',
            'basis_tkp' => $this->normalizeQuantityForCompare($position['basis_tkp'] ?? null),
            'expected_oa_tkp_price_list_id' => isset($position['expected_oa_tkp_price_list_id'])
                ? (int) $position['expected_oa_tkp_price_list_id']
                : null,
            'oa_platform_allocations' => $platforms,
            'oa_targeting_selections' => $targetings,
        ];
    }

    /**
     * NATIVE-2: free_price gehört zum Header-only-Vergleich (sonst würde eine Preisänderung
     * still verworfen). Nur für Methode free_position; sonst null.
     *
     * @param  array<string, mixed>  $position
     */
    private function normalizeFreePriceForCompare(array $position): ?string
    {
        $isFree = (string) ($position['calculation_method_key'] ?? $position['spot_method'] ?? '')
            === FreePositionWriterPositionResolver::METHOD_KEY;
        if (! $isFree) {
            return null;
        }

        if (! array_key_exists('free_price', $position)) {
            return '__absent__';
        }

        $raw = $position['free_price'];
        if ($raw === null || $raw === '') {
            return '__blank__';
        }
        if (! is_scalar($raw)) {
            return '__invalid__';
        }

        $normalized = str_replace(',', '.', trim((string) $raw));
        try {
            return Decimal::roundMoney($normalized);
        } catch (\InvalidArgumentException) {
            return '__invalid__'.$normalized;
        }
    }

    private function normalizeQuantityForCompare(mixed $quantity): string
    {
        if ($quantity === null || $quantity === '') {
            return '0.0000';
        }

        try {
            return Decimal::roundPrice(is_scalar($quantity) ? (string) $quantity : '0');
        } catch (\InvalidArgumentException) {
            return '__invalid__'.(is_scalar($quantity) ? (string) $quantity : '');
        }
    }

    /**
     * @param  list<array<string, mixed>>  $positions
     * @return list<array<string, mixed>>
     */
    private function normalizePositionsForCompare(array $positions): array
    {
        $normalized = [];

        foreach ($positions as $position) {
            $rows = [];
            foreach ($position['plan_rows'] ?? [] as $row) {
                $rows[] = [
                    'hour' => (int) $row['hour'],
                    'day_group' => (string) $row['day_group'],
                ];
            }
            usort($rows, fn (array $a, array $b): int => $a['hour'] <=> $b['hour'] ?: strcmp($a['day_group'], $b['day_group']));

            $ranges = [];
            foreach ($position['time_ranges'] ?? [] as $range) {
                $ranges[] = [
                    'start_hour' => (int) ($range['start_hour'] ?? 0),
                    'end_hour_exclusive' => (int) ($range['end_hour_exclusive'] ?? 0),
                    'day_group' => (string) ($range['day_group'] ?? ''),
                    'spot_count' => (int) ($range['spot_count'] ?? 0),
                ];
            }

            $plannerEntries = [];
            foreach ($position['planner_entries'] ?? [] as $entry) {
                $plannerEntries[] = [
                    'date' => (string) ($entry['date'] ?? ''),
                    'hour' => (int) ($entry['hour'] ?? 0),
                    'spot_count' => (int) ($entry['spot_count'] ?? 0),
                ];
            }
            usort(
                $plannerEntries,
                fn (array $a, array $b): int => strcmp($a['date'], $b['date']) ?: $a['hour'] <=> $b['hour'],
            );

            $discounts = [];
            foreach ($position['position_discounts'] ?? [] as $discount) {
                $discounts[] = [
                    'type' => (string) ($discount['type'] ?? ''),
                    'custom_label' => $discount['custom_label'] ?? null,
                    'percent' => (string) ($discount['percent'] ?? '0'),
                ];
            }

            $components = null;
            if (array_key_exists('components', $position)) {
                if ($position['components'] === null) {
                    $components = null;
                } elseif (! is_array($position['components'])) {
                    $components = ['__invalid__'];
                } else {
                    $components = [];
                    foreach ($position['components'] as $component) {
                        if (! is_array($component)) {
                            $components[] = ['__invalid__' => true];

                            continue;
                        }
                        $components[] = [
                            'role' => (string) ($component['role'] ?? ''),
                            'label' => (string) ($component['label'] ?? ''),
                            'length_seconds' => (int) ($component['length_seconds'] ?? 0),
                            'sort' => (int) ($component['sort'] ?? 0),
                        ];
                    }
                    usort(
                        $components,
                        fn (array $a, array $b): int => ($a['sort'] ?? 0) <=> ($b['sort'] ?? 0)
                            ?: strcmp((string) ($a['role'] ?? ''), (string) ($b['role'] ?? '')),
                    );
                }
            }

            // BL-P5-02a: fehlender Schlüssel = Zeilen unverändert; für den Vergleich wie "keine Zeilen" behandeln.
            $productionLines = [];
            foreach (is_array($position['production_lines'] ?? null) ? $position['production_lines'] : [] as $line) {
                if (! is_array($line)) {
                    $productionLines[] = ['__invalid__' => true];

                    continue;
                }
                $productionLines[] = [
                    'client_key' => (string) ($line['client_key'] ?? ''),
                    'production_type' => (string) ($line['production_type'] ?? 'spot_production'),
                    'label' => trim((string) ($line['label'] ?? '')),
                    'quantity' => $this->normalizeQuantityForCompare($line['quantity'] ?? null),
                    'remark' => trim((string) ($line['remark'] ?? '')),
                    'sort' => (int) ($line['sort'] ?? 0),
                ];
            }

            $normalized[] = [
                'oa_tkp' => $this->normalizeOaTkpForCompare($position),
                'free_price' => $this->normalizeFreePriceForCompare($position),
                'id' => isset($position['id']) ? (int) $position['id'] : null,
                'production_lines' => $productionLines,
                'client_key' => $position['client_key'] ?? null,
                'inventory_id' => (int) ($position['inventory_id'] ?? 0),
                'advertising_medium_id' => (int) ($position['advertising_medium_id'] ?? 0),
                'spot_method' => (string) ($position['spot_method'] ?? 'average'),
                'length_seconds' => (int) ($position['length_seconds'] ?? 0),
                'component_calculation_strategy' => array_key_exists('component_calculation_strategy', $position)
                    ? ($position['component_calculation_strategy'] === null || $position['component_calculation_strategy'] === ''
                        ? null
                        : (string) $position['component_calculation_strategy'])
                    : '__absent__',
                'component_profile' => array_key_exists('component_profile', $position)
                    ? ($position['component_profile'] === null || $position['component_profile'] === ''
                        ? null
                        : (string) $position['component_profile'])
                    : '__absent__',
                'components_presence' => array_key_exists('components', $position)
                    ? ($position['components'] === null ? 'null' : (is_array($position['components']) && $position['components'] === [] ? 'empty' : 'filled'))
                    : 'absent',
                'components' => $components,
                'total_spot_count' => (int) ($position['total_spot_count'] ?? 0),
                'position_discount_percent' => (string) ($position['position_discount_percent'] ?? '0'),
                'ae_percent' => (string) ($position['ae_percent'] ?? '0'),
                'plan_rows' => $rows,
                'time_ranges' => $ranges,
                'planner_entries' => $plannerEntries,
                'position_discounts' => $discounts,
                'dynamic_field_values' => $position['dynamic_field_values'] ?? null,
                'pricing_settlement_mode' => (string) ($position['pricing_settlement_mode'] ?? 'normal'),
                'fixed_price_nn' => array_key_exists('fixed_price_nn', $position)
                    && $position['fixed_price_nn'] !== null
                    && $position['fixed_price_nn'] !== ''
                    ? (string) $position['fixed_price_nn']
                    : null,
            ];
        }

        // Reihenfolge bleibt erhalten: Umordnen ist keine Header-only-Änderung.
        return $normalized;
    }

    /**
     * @return array<string, mixed>
     */
    public function payloadFromCalculation(Calculation $calculation): array
    {
        $calculation->loadMissing([
            ...$this->calculationPositionRelationsForLoad(),
            'positions.fieldValues.snapshotFieldDefinition',
            'orderDiscounts',
            'configurationSnapshot.fieldDefinitions',
            'fieldValues.snapshotFieldDefinition',
        ]);

        $snapshot = $calculation->configurationSnapshot;
        $positions = [];

        foreach ($calculation->positions as $position) {
            $rows = [];
            foreach ($position->planRows as $row) {
                $rows[] = [
                    'hour' => $row->hour,
                    'day_group' => $row->day_group->value,
                ];
            }

            $positions[] = [
                ...$this->oaTkpPayloadFields($position),
                ...$this->freePositionPayloadFields($position),
                ...$this->socialMediaPayloadFields($position),
                'id' => $position->id,
                'client_key' => $position->client_key,
                'inventory_id' => $position->inventory_id,
                'advertising_medium_id' => $position->advertising_medium_id,
                'schema_fingerprint' => $snapshot !== null
                    && (int) $snapshot->format_version === ConfigurationSnapshot::FORMAT_VERSION_CONTEXTUAL_FREEZE
                    ? (string) $this->snapshots->resolvePositionSchemaFromBase(
                        $snapshot,
                        (int) $position->advertising_medium_id,
                    )['schema_fingerprint']
                    : null,
                'spot_method' => $position->spot_method->value,
                'length_seconds' => $position->length_seconds,
                'component_calculation_strategy' => $position->component_calculation_strategy,
                'component_profile' => $position->component_profile?->value,
                'total_spot_count' => $position->total_spot_count,
                'needs_spot_redistribution' => (bool) $position->needs_spot_redistribution,
                'position_discount_percent' => (string) $position->position_discount_percent,
                'ae_percent' => (string) $position->ae_percent,
                'plan_rows' => $rows,
                'time_ranges' => $position->timeRanges->map(fn (CalculationPositionTimeRange $range): array => [
                    'start_hour' => $range->start_hour,
                    'end_hour_exclusive' => $range->end_hour_exclusive,
                    'day_group' => $range->day_group->value,
                    'spot_count' => $range->spot_count,
                ] + ($range->swf_schedule_id === null ? [] : ['swf_schedule_id' => $range->swf_schedule_id]))->all(),
                'planner_entries' => $this->plannerEntriesForPayload($position),
                'components' => $position->components->map(fn (CalculationPositionComponent $component): array => [
                    'role' => $component->role->value,
                    'label' => $component->label,
                    'length_seconds' => $component->length_seconds,
                    'sort' => $component->sort,
                ])->values()->all(),
                'position_discounts' => $position->discounts->map(fn (CalculationPositionDiscount $discount): array => [
                    'type' => $discount->type->value,
                    'custom_label' => $discount->custom_label,
                    'percent' => (string) $discount->percent,
                ])->all(),
                'production_lines' => $this->productionPrices->payloadLinesFromExisting($position),
                'pricing_settlement_mode' => $position->pricing_settlement_mode->value,
                'fixed_price_nn' => $position->fixed_price_nn === null ? null : (string) $position->fixed_price_nn,
                'effective_pay_factor_percent' => $position->effective_pay_factor_percent === null
                    ? null
                    : (string) $position->effective_pay_factor_percent,
                'effective_total_discount_percent' => $position->effective_total_discount_percent === null
                    ? null
                    : (string) $position->effective_total_discount_percent,
                'dynamic_field_values' => $snapshot === null
                    ? ['period_open' => true]
                    : $this->dynamicFields->positionValuesForPayload($position, $snapshot),
                'period_unknown_exception' => (bool) $position->period_unknown_exception,
                'period_unknown_reason' => $position->period_unknown_reason,
            ];
        }

        return [
            'planning_mode' => $calculation->planning_mode->value,
            'customer_name' => $calculation->customer_name,
            'agency_name' => $calculation->agency_name,
            'customer_account_id' => $calculation->customer_account_id,
            'agency_account_id' => $calculation->agency_account_id,
            'invoice_recipient' => $calculation->invoice_recipient?->value,
            'campaign' => $calculation->campaign,
            'product_title' => $calculation->product_title,
            'briefing' => $calculation->briefing,
            'schema_fingerprint' => $snapshot?->schema_fingerprint,
            'order_discount_percent' => (string) $calculation->order_discount_percent,
            'order_discounts' => $calculation->orderDiscounts->map(fn (CalculationOrderDiscount $discount): array => [
                'type' => $discount->type->value,
                'custom_label' => $discount->custom_label,
                'percent' => (string) $discount->percent,
            ])->all(),
            'ae_enabled' => (bool) $calculation->ae_enabled,
            'target_budget_nn' => $calculation->target_budget_nn === null ? null : (string) $calculation->target_budget_nn,
            'budget_strategy' => $calculation->budget_strategy?->value,
            'dynamic_field_values' => $this->dynamicFields->headerValuesForPayload($calculation),
            'positions' => $positions,
        ];
    }

    /**
     * PO-CALC-TKP-1D1: Reload-Felder für OA-TKP-Positionen (editierbare IDs + serverseitige Anzeige).
     *
     * @return array<string, mixed>
     */
    private function oaTkpPayloadFields(CalculationPosition $position): array
    {
        if (! $this->isOaTkpStoredPosition($position)) {
            return [];
        }

        return [
            'calculation_method_key' => $position->calculation_method_key,
            'engine_profile_key' => $position->engine_profile_key,
            'price_year' => $position->oa_tkp_price_list_year,
            'expected_oa_tkp_price_list_id' => $position->oa_tkp_price_list_id,
            'impressions' => $position->impressions,
            'basis_tkp' => $this->tkpDisplay($position->basis_tkp),
            'list_tkp_snapshot' => $this->tkpDisplay($position->list_tkp_snapshot),
            'minimum_tkp_snapshot' => $this->tkpDisplay($position->minimum_tkp_snapshot),
            'price_list_minimum_tkp_snapshot' => $this->tkpDisplay($position->price_list_minimum_tkp_snapshot),
            'final_tkp' => $this->tkpDisplay($position->final_tkp),
            'targeting_surcharge_total' => $this->tkpDisplay($position->targeting_surcharge_total),
            'below_minimum_tkp' => (bool) $position->below_minimum_tkp,
            // Historical Snapshots für Edit-Anzeige (auch wenn Stammdatum inactive).
            'oa_platform_allocations' => $position->oaPlatformAllocations->map(
                fn (CalculationPositionOaPlatformAllocation $allocation): array => [
                    'oa_platform_id' => $allocation->oa_platform_id,
                    'platform_code' => $allocation->platform_code,
                    'platform_name' => $allocation->platform_name,
                    'impressions' => $allocation->impressions,
                    'sort' => (int) $allocation->sort,
                ],
            )->values()->all(),
            'oa_targeting_selections' => $position->oaTargetingSelections->map(
                fn (CalculationPositionOaTargetingSelection $selection): array => [
                    'oa_targeting_definition_id' => $selection->oa_targeting_definition_id,
                    'targeting_code' => $selection->targeting_code,
                    'targeting_name' => $selection->targeting_name,
                    'targeting_category' => $selection->targeting_category,
                    'tkp_surcharge_snapshot' => $this->tkpDisplay($selection->tkp_surcharge_snapshot),
                    'minimum_tkp_surcharge_snapshot' => $this->tkpDisplay($selection->minimum_tkp_surcharge_snapshot),
                    'targeting_revision_number' => (int) $selection->targeting_revision_number,
                    'sort' => (int) $selection->sort,
                ],
            )->values()->all(),
        ];
    }

    /**
     * NATIVE-2: Reload-Felder für Freie Preisposition (`free_price` = gespeichertes `media_gross`).
     *
     * @return array<string, mixed>
     */
    private function freePositionPayloadFields(CalculationPosition $position): array
    {
        if (! FreePositionWriterPositionResolver::isStored($position)) {
            return [];
        }

        return [
            'calculation_method_key' => $position->calculation_method_key,
            'engine_profile_key' => $position->engine_profile_key,
            'free_price' => Decimal::roundMoney((string) $position->media_gross),
            'price_year' => $position->price_year,
        ];
    }

    /**
     * WP-P2-03: Reload-Felder für Social Media (Leistungen, Gruppen, Booster).
     *
     * @return array<string, mixed>
     */
    private function socialMediaPayloadFields(CalculationPosition $position): array
    {
        if (! SocialMediaWriterPositionResolver::isStored($position)) {
            return [];
        }

        $position->loadMissing(['socialGroups', 'socialLines', 'socialBooster']);

        return [
            'calculation_method_key' => $position->calculation_method_key,
            'engine_profile_key' => $position->engine_profile_key,
            'social_booster_amount' => Decimal::roundMoney((string) ($position->social_booster_amount ?? '0')),
            'social_booster_model' => (string) ($position->social_booster_model ?? 'legacy'),
            'social_groups' => $position->socialGroups->map(static fn ($group): array => [
                'id' => $group->id,
                'client_key' => $group->client_key,
                'label' => $group->label,
                'influencer_id' => $group->influencer_id,
                'influencer_display_name' => $group->influencer_display_name,
                'sort' => (int) $group->sort,
            ])->values()->all(),
            'social_lines' => $position->socialLines->map(static fn ($line): array => [
                'id' => $line->id,
                'client_key' => $line->client_key,
                'social_group_id' => $line->social_group_id,
                'social_service_type_id' => $line->social_service_type_id,
                'service_type_code' => $line->service_type_code,
                'service_type_name' => $line->service_type_name,
                'description' => $line->description,
                'quantity' => (string) $line->quantity,
                'unit' => $line->unit,
                'unit_price' => Decimal::roundMoney((string) $line->unit_price),
                'list_unit_price' => $line->list_unit_price === null
                    ? null
                    : Decimal::roundMoney((string) $line->list_unit_price),
                'price_source' => $line->price_source->value,
                'social_price_list_id' => $line->social_price_list_id,
                'social_price_list_version' => $line->social_price_list_version,
                'social_price_list_year' => $line->social_price_list_year,
                'social_price_list_revision' => $line->social_price_list_revision,
                'line_total' => Decimal::roundMoney((string) $line->line_total),
                'planning_notes' => $line->planning_notes,
                'booster_amount' => Decimal::roundMoney((string) ($line->booster_amount ?? '0')),
                'booster_starts_on' => optional($line->booster_starts_on)?->toDateString(),
                'booster_ends_on' => optional($line->booster_ends_on)?->toDateString(),
                'booster_planning_notes' => $line->booster_planning_notes,
                'booster_price_source' => $line->booster_price_source,
                'booster_list_amount' => $line->booster_list_amount === null
                    ? null
                    : Decimal::roundMoney((string) $line->booster_list_amount),
                'social_booster_price_list_id' => $line->social_booster_price_list_id,
                'booster_price_list_version' => $line->booster_price_list_version,
                'booster_price_list_year' => $line->booster_price_list_year,
                'booster_price_list_revision' => $line->booster_price_list_revision,
                'booster_price_list_scope' => $line->booster_price_list_scope,
                'sort' => (int) $line->sort,
            ])->values()->all(),
            'social_booster' => $position->socialBooster === null ? [
                'amount' => '0.00',
                'starts_on' => null,
                'ends_on' => null,
                'planning_notes' => null,
                'price_source' => null,
                'list_amount' => null,
            ] : [
                'amount' => Decimal::roundMoney((string) $position->socialBooster->amount),
                'starts_on' => optional($position->socialBooster->starts_on)?->toDateString(),
                'ends_on' => optional($position->socialBooster->ends_on)?->toDateString(),
                'planning_notes' => $position->socialBooster->planning_notes,
                'price_source' => $position->socialBooster->price_source,
                'list_amount' => $position->socialBooster->list_amount === null
                    ? null
                    : Decimal::roundMoney((string) $position->socialBooster->list_amount),
                'price_list_version' => $position->socialBooster->price_list_version,
                'price_list_year' => $position->socialBooster->price_list_year,
                'price_list_revision' => $position->socialBooster->price_list_revision,
                'price_list_scope' => $position->socialBooster->price_list_scope,
            ],
        ];
    }

    private function tkpDisplay(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Decimal::roundPrice((string) $value);
    }

    /**
     * @return array<string, mixed>
     */
    public function calculationSnapshot(Calculation $calculation): array
    {
        $calculation->loadMissing([
            ...$this->calculationPositionRelationsForLoad(),
            'positions.priceList',
            'positions.fieldValues.snapshotFieldDefinition',
            'orderDiscounts',
            'configurationSnapshot.fieldDefinitions',
            'fieldValues.snapshotFieldDefinition',
        ]);

        $snapshot = $calculation->configurationSnapshot;

        return [
            'number' => $calculation->number,
            'planning_mode' => $calculation->planning_mode->value,
            'customer_name' => $calculation->customer_name,
            'agency_name' => $calculation->agency_name,
            'campaign' => $calculation->campaign,
            'product_title' => $calculation->product_title,
            'briefing' => $calculation->briefing,
            'configuration_snapshot_id' => $calculation->configuration_snapshot_id,
            'dynamic_field_values' => $this->dynamicFields->headerValuesForPayload($calculation),
            'order_discount_percent' => (string) $calculation->order_discount_percent,
            'ae_enabled' => (bool) $calculation->ae_enabled,
            'target_budget_nn' => $calculation->target_budget_nn === null ? null : (string) $calculation->target_budget_nn,
            'budget_strategy' => $calculation->budget_strategy?->value,
            'media_gross' => (string) $calculation->media_gross,
            'nn_invest' => (string) $calculation->nn_invest,
            'order_discounts' => $calculation->orderDiscounts->map(
                fn (CalculationOrderDiscount $discount): array => [
                    'type' => $discount->type->value,
                    'custom_label' => $discount->custom_label,
                    'percent' => (string) $discount->percent,
                ]
            )->all(),
            'positions' => $calculation->positions->map(function (CalculationPosition $position) use ($snapshot): array {
                return [
                    'id' => $position->id,
                    'client_key' => $position->client_key,
                    'inventory_id' => $position->inventory_id,
                    'advertising_medium_id' => $position->advertising_medium_id,
                    'spot_method' => $position->spot_method->value,
                    'length_seconds' => $position->length_seconds,
                    'component_calculation_strategy' => $position->component_calculation_strategy,
                    'component_profile' => $position->component_profile?->value,
                    'total_spot_count' => $position->total_spot_count,
                    'needs_spot_redistribution' => (bool) $position->needs_spot_redistribution,
                    'average_second_price' => $position->average_second_price === null ? null : (string) $position->average_second_price,
                    'length_index' => $position->length_index,
                    'expected_spot_length_index_schedule_id' => $position->spot_length_index_schedule_id,
                    'spot_length_index_schedule_id' => $position->spot_length_index_schedule_id,
                    'spot_length_index_year' => $position->spot_length_index_year,
                    'spot_length_index_scope' => $position->spot_length_index_scope,
                    'spot_length_index_version' => $position->spot_length_index_version,
                    'price_list_id' => $position->price_list_id,
                    'price_list_version' => $position->price_list_version,
                    'inventory_medium_rule_id' => $position->inventory_medium_rule_id,
                    'surcharge_percent' => (string) $position->surcharge_percent,
                    'position_discount_percent' => (string) $position->position_discount_percent,
                    'ae_percent' => (string) $position->ae_percent,
                    'is_discountable' => $position->is_discountable,
                    'is_ae_eligible' => $position->is_ae_eligible,
                    'plan_rows' => array_values($position->planRows->map(
                        fn (SpotClassicPlanRow $row): array => [
                            'hour' => $row->hour,
                            'day_group' => $row->day_group->value,
                            'second_price' => (string) $row->second_price,
                        ]
                    )->all()),
                    'time_ranges' => $position->timeRanges->map(
                        fn (CalculationPositionTimeRange $range): array => [
                            'start_hour' => $range->start_hour,
                            'end_hour_exclusive' => $range->end_hour_exclusive,
                            'day_group' => $range->day_group->value,
                            'spot_count' => $range->spot_count,
                            'average_second_price' => $range->average_second_price === null ? null : (string) $range->average_second_price,
                            'range_gross' => $range->range_gross === null ? null : (string) $range->range_gross,
                        ]
                    )->all(),
                    'planner_entries' => $this->plannerEntriesSnapshotForPosition($position),
                    'components' => $position->components->map(
                        fn (CalculationPositionComponent $component): array => [
                            'role' => $component->role->value,
                            'label' => $component->label,
                            'length_seconds' => $component->length_seconds,
                            'sort' => $component->sort,
                            'length_index' => $component->length_index,
                            'media_gross' => $component->media_gross === null ? null : (string) $component->media_gross,
                        ]
                    )->values()->all(),
                    'position_discounts' => $position->discounts->map(
                        fn (CalculationPositionDiscount $discount): array => [
                            'type' => $discount->type->value,
                            'custom_label' => $discount->custom_label,
                            'percent' => (string) $discount->percent,
                        ]
                    )->all(),
                    'production_gross' => (string) $position->production_gross,
                    'production_nn_invest' => (string) $position->production_nn_invest,
                    'production_lines' => $position->productionLines->map(
                        fn (CalculationPositionProductionLine $line): array => [
                            'client_key' => $line->client_key,
                            'production_type' => $line->production_type,
                            'label' => $line->label,
                            'quantity' => (string) $line->quantity,
                            'unit_price' => (string) $line->unit_price,
                            'list_unit_price' => $line->list_unit_price === null ? null : (string) $line->list_unit_price,
                            'override_reason' => $line->override_reason,
                            'line_gross' => (string) $line->line_gross,
                            'is_discountable' => (bool) $line->is_discountable,
                            'is_ae_eligible' => (bool) $line->is_ae_eligible,
                            'ae_percent' => (string) $line->ae_percent,
                            'position_discount_percent' => (string) $line->position_discount_percent,
                            'position_discounts' => is_array($line->position_discounts_snapshot)
                                ? $line->position_discounts_snapshot
                                : [],
                            'production_price_list_id' => $line->production_price_list_id,
                            'production_price_list_version' => $line->production_price_list_version,
                            'nn_invest' => (string) $line->nn_invest,
                        ]
                    )->values()->all(),
                    'pricing_settlement_mode' => $position->pricing_settlement_mode->value,
                    'fixed_price_nn' => $position->fixed_price_nn === null ? null : (string) $position->fixed_price_nn,
                    'effective_pay_factor_percent' => $position->effective_pay_factor_percent === null
                        ? null
                        : (string) $position->effective_pay_factor_percent,
                    'effective_total_discount_percent' => $position->effective_total_discount_percent === null
                        ? null
                        : (string) $position->effective_total_discount_percent,
                    'dynamic_field_values' => $snapshot === null
                        ? ['period_open' => true]
                        : $this->dynamicFields->positionValuesForPayload($position, $snapshot),
                    'period_unknown_exception' => (bool) $position->period_unknown_exception,
                    'period_unknown_reason' => $position->period_unknown_reason,
                ];
            })->values()->all(),
        ];
    }

    private function reloadCalculation(Calculation $calculation): Calculation
    {
        $calculation->refresh();
        $calculation->load([
            ...$this->calculationPositionRelationsForLoad(),
            'positions.inventory',
            'positions.priceList',
            'positions.fieldValues.snapshotFieldDefinition',
            'orderDiscounts',
            'configurationSnapshot.fieldDefinitions',
            'configurationSnapshot.rules',
            'fieldValues.snapshotFieldDefinition',
        ]);

        return $calculation;
    }

    /**
     * @param  list<array<string, mixed>>  $positions
     * @param  list<array<string, mixed>>  $proposed
     * @return list<array<string, mixed>>
     */
    public function mergeProposalTotals(array $positions, array $proposed): array
    {
        $proposedByKey = collect($proposed)->keyBy(
            fn (array $item): string => (string) ($item['position_key'] ?? 'inventory:'.($item['inventory_id'] ?? 0)),
        );

        $merged = [];

        foreach ($positions as $index => $position) {
            $positionKey = isset($position['id'])
                ? 'id:'.$position['id']
                : ((string) ($position['client_key'] ?? 'new:'.$index));

            $item = $proposedByKey->get($positionKey)
                ?? $proposedByKey->get('inventory:'.($position['inventory_id'] ?? 0));

            if ($item === null) {
                $position['total_spot_count'] = 0;
                $position['time_ranges'] = $this->scaleTimeRangeSpots($position['time_ranges'] ?? [], 0);
            } else {
                $position['total_spot_count'] = (int) ($item['total_spot_count'] ?? 0);
                // Komponentenpositionen behalten ihre Komponentenlängen; Budget setzt nur Spotzahlen.
                if (! $this->payloadPositionHasComponents($position)) {
                    $position['length_seconds'] = $item['length_seconds'] ?? $position['length_seconds'];
                } else {
                    $position['length_seconds'] = array_sum(array_map(
                        static fn (array $component): int => (int) ($component['length_seconds'] ?? 0),
                        is_array($position['components'] ?? null) ? $position['components'] : [],
                    ));
                }
                $position['time_ranges'] = $this->scaleTimeRangeSpots(
                    $position['time_ranges'] ?? [],
                    (int) $position['total_spot_count'],
                );
            }

            $merged[] = $position;
        }

        return $merged;
    }

    /**
     * @param  list<array<string, mixed>>  $positions
     * @param  array<string, mixed>  $proposalPayload
     * @return list<array<string, mixed>>
     */
    public function mergeProposalHourlyDistribution(array $positions, array $proposalPayload): array
    {
        $proposedPositions = $proposalPayload['positions'] ?? [];
        $priceYear = PriceListYearSelection::resolveYearFromPayload($proposalPayload);
        /** @var array<int, int> $expectedByInventory */
        $expectedByInventory = [];
        $identity = $proposalPayload['price_list_identity'] ?? null;
        if (is_array($identity)) {
            foreach ($identity as $inventoryId => $row) {
                if (is_array($row) && isset($row['price_list_id'])) {
                    $expectedByInventory[(int) $inventoryId] = (int) $row['price_list_id'];
                }
            }
        }
        /** @var array<int, array<string, mixed>> $proposedByInventory */
        $proposedByInventory = [];
        foreach ($proposedPositions as $proposedPosition) {
            if (! is_array($proposedPosition)) {
                continue;
            }
            $proposedByInventory[(int) ($proposedPosition['inventory_id'] ?? 0)] = $proposedPosition;
        }
        $merged = [];
        $seenInventoryIds = [];

        foreach ($positions as $position) {
            $inventoryId = (int) ($position['inventory_id'] ?? 0);
            $proposed = $proposedByInventory[$inventoryId] ?? null;

            if ($proposed === null) {
                $position['total_spot_count'] = 0;
                $position['time_ranges'] = [];
                $position['needs_spot_redistribution'] = false;
                $merged[] = $position;

                continue;
            }

            $seenInventoryIds[] = $inventoryId;
            $merged[] = $this->positionFromHourlyProposal(
                $position,
                $proposed,
                $priceYear,
                $expectedByInventory[$inventoryId] ?? null,
            );
        }

        foreach ($proposedPositions as $proposed) {
            $inventoryId = (int) ($proposed['inventory_id'] ?? 0);
            if ($inventoryId < 1 || in_array($inventoryId, $seenInventoryIds, true)) {
                continue;
            }

            $merged[] = $this->positionFromHourlyProposal([
                'client_key' => (string) Str::uuid(),
            ], $proposed, $priceYear, $expectedByInventory[$inventoryId] ?? null);
        }

        return $merged;
    }

    /**
     * @param  array<string, mixed>  $position
     * @param  array<string, mixed>  $proposed
     * @return array<string, mixed>
     */
    private function positionFromHourlyProposal(
        array $position,
        array $proposed,
        int $priceYear,
        ?int $expectedPriceListId = null,
    ): array {
        $timeRanges = [];
        $planRows = [];

        foreach ($proposed['time_ranges'] ?? [] as $range) {
            if ((int) ($range['spot_count'] ?? 0) < 1) {
                continue;
            }

            $timeRanges[] = [
                'start_hour' => (int) $range['start_hour'],
                'end_hour_exclusive' => (int) $range['end_hour_exclusive'],
                'day_group' => (string) $range['day_group'],
                'spot_count' => (int) $range['spot_count'],
            ];

            $planRows[] = [
                'hour' => (int) $range['start_hour'],
                'day_group' => (string) $range['day_group'],
            ];
        }

        $position['inventory_id'] = (int) $proposed['inventory_id'];
        $position['advertising_medium_id'] = (int) ($proposed['advertising_medium_id'] ?? $position['advertising_medium_id'] ?? 0);
        if ($this->payloadPositionHasComponents($position)) {
            $position['length_seconds'] = array_sum(array_map(
                static fn (array $component): int => (int) ($component['length_seconds'] ?? 0),
                is_array($position['components'] ?? null) ? $position['components'] : [],
            ));
        } else {
            $position['length_seconds'] = (int) $proposed['length_seconds'];
        }
        $position['total_spot_count'] = (int) $proposed['total_spot_count'];
        $position['spot_method'] = 'average';
        $position['pricing_settlement_mode'] = 'normal';
        $position['fixed_price_nn'] = null;
        $position['needs_spot_redistribution'] = false;
        $position['time_ranges'] = $timeRanges;
        $position['plan_rows'] = $planRows;
        $position['price_year'] = $priceYear;
        if ($expectedPriceListId !== null) {
            $position['expected_price_list_id'] = $expectedPriceListId;
        }

        if (isset($proposed['position_discounts']) && is_array($proposed['position_discounts'])) {
            $position['position_discounts'] = $proposed['position_discounts'];
        }

        return $position;
    }

    private function hasPositionsWithMissingClientKey(Calculation $calculation): bool
    {
        return $calculation->positions->contains(
            fn (CalculationPosition $position): bool => $position->client_key === null || $position->client_key === '',
        );
    }

    /**
     * BL-P5-01a / SWF-004: Trailer-Länge. Vertrieb darf pro Position ändern (Payload);
     * sonst gespeicherte Länge (unverändertes Inventar/Medium) bzw. Regel-Länge des Inventars.
     * Kein Fallback auf Medium-Default (30) oder ein anderes Inventar – fail-closed.
     *
     * @param  array<string, mixed>  $position
     * @param  array<string, mixed>  $catalog
     */
    private function resolveTrailerLengthSeconds(
        array $position,
        ?CalculationPosition $existing,
        array $catalog,
        int $index,
        string $label = 'Trailer',
    ): int {
        $payloadLength = $position['length_seconds'] ?? null;
        $inventoryChanged = (bool) ($catalog['inventory_changed'] ?? false);
        $mediumChanged = (bool) ($catalog['medium_changed'] ?? false);
        $rebound = $inventoryChanged || $mediumChanged;
        $rule = $catalog['rule'] ?? null;

        // Mitgesendete Länge gewinnt (Nutzerlänge nach Ziel-Default).
        // Ohne Länge bei Inventar-/Mediumwechsel: Ziel-Default, nie Medium-Default 30.
        // Preisjahr-Wechsel setzt rebound nicht und behält die gespeicherte Länge.
        if ($payloadLength !== null && $payloadLength !== '') {
            $length = (int) $payloadLength;
        } elseif ($existing !== null && ! $rebound) {
            $length = (int) $existing->length_seconds;
        } elseif ($rule !== null && $rule->default_length_seconds !== null) {
            $length = (int) $rule->default_length_seconds;
        } else {
            throw ValidationException::withMessages([
                "positions.{$index}.length_seconds" => "Für diese {$label} ist keine Länge konfiguriert. Bitte eine Länge angeben oder in der Kombinationstabelle hinterlegen.",
            ]);
        }

        if ($length < 1 || $length > 3600) {
            throw ValidationException::withMessages([
                "positions.{$index}.length_seconds" => "Die {$label}-Länge muss zwischen 1 und 3600 Sekunden liegen.",
            ]);
        }

        return $length;
    }

    /**
     * @param  array<string, mixed>  $position
     * @return array{mode: PricingSettlementMode, fixed_price_nn: ?string}
     */
    private function parseSettlementFromPayloadPosition(array $position, int $index): array
    {
        $modeRaw = $position['pricing_settlement_mode'] ?? 'normal';
        $mode = PricingSettlementMode::tryFrom(is_scalar($modeRaw) ? (string) $modeRaw : 'normal');
        if ($mode === null) {
            throw ValidationException::withMessages([
                "positions.{$index}.pricing_settlement_mode" => 'Der Preisabschluss ist ungültig.',
            ]);
        }

        $fixedNn = null;
        if (array_key_exists('fixed_price_nn', $position)
            && $position['fixed_price_nn'] !== null
            && $position['fixed_price_nn'] !== ''
        ) {
            $fixedNn = $this->parseFixedPriceNnFromPayload((string) $position['fixed_price_nn'], $index);
        }

        if ($mode === PricingSettlementMode::FixedPrice) {
            if ($fixedNn === null || Decimal::cmp($fixedNn, '0') <= 0) {
                throw ValidationException::withMessages([
                    "positions.{$index}.fixed_price_nn" => 'Festpreis erfordert einen N/N-Endbetrag größer 0.',
                ]);
            }

            return ['mode' => $mode, 'fixed_price_nn' => $fixedNn];
        }

        return ['mode' => PricingSettlementMode::Normal, 'fixed_price_nn' => null];
    }

    private function parseFixedPriceNnFromPayload(string $raw, int $index): string
    {
        $normalized = str_replace(',', '.', trim($raw));

        if (preg_match('/^(-?)(\d+)(?:\.(\d+))?$/', $normalized, $matches) !== 1) {
            throw ValidationException::withMessages([
                "positions.{$index}.fixed_price_nn" => 'Festpreis-N/N ist ungültig.',
            ]);
        }

        $fraction = $matches[3] ?? '';
        if (strlen($fraction) > 2) {
            throw ValidationException::withMessages([
                "positions.{$index}.fixed_price_nn" => 'Festpreis-N/N darf höchstens zwei Nachkommastellen haben.',
            ]);
        }

        try {
            return Decimal::of($normalized);
        } catch (\InvalidArgumentException) {
            throw ValidationException::withMessages([
                "positions.{$index}.fixed_price_nn" => 'Festpreis-N/N ist ungültig.',
            ]);
        }
    }

    private function resolveClientKey(?CalculationPosition $existing): string
    {
        if ($existing !== null) {
            $stored = $existing->client_key;

            if ($stored !== null && $stored !== '') {
                return $stored;
            }

            return (string) Str::uuid();
        }

        return (string) Str::uuid();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $position
     */
    private function resolveAePercent(array $payload, array $position, bool $isAeEligible, ?CalculationPosition $existing): string
    {
        if (! $isAeEligible) {
            return '0';
        }

        if (array_key_exists('ae_enabled', $payload)) {
            if (! (bool) $payload['ae_enabled']) {
                return '0';
            }

            if ($existing !== null && Decimal::cmp((string) $existing->ae_percent, '0') > 0) {
                return (string) $existing->ae_percent;
            }

            return '15';
        }

        return (string) ($position['ae_percent'] ?? '15');
    }

    /**
     * @param  array<string, mixed>  $position
     * @return list<DiscountInput>
     */
    private function positionDiscountInputs(array $position): array
    {
        $raw = $position['position_discounts'] ?? [];
        if (! is_array($raw) || $raw === []) {
            $legacy = (string) ($position['position_discount_percent'] ?? '0');
            if (Decimal::cmp($legacy, '0') <= 0) {
                return [];
            }

            return [new DiscountInput(DiscountType::Quantity, $legacy)];
        }

        return $this->discountInputsFromRows($raw);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<DiscountInput>
     */
    private function orderDiscountInputs(array $payload): array
    {
        $raw = $payload['order_discounts'] ?? [];
        if (! is_array($raw) || $raw === []) {
            $legacy = (string) ($payload['order_discount_percent'] ?? '0');
            if (Decimal::cmp($legacy, '0') <= 0) {
                return [];
            }

            return [new DiscountInput(DiscountType::Quantity, $legacy)];
        }

        return $this->discountInputsFromRows($raw);
    }

    /**
     * @param  array<int|string, mixed>  $rows
     * @return list<DiscountInput>
     */
    private function discountInputsFromRows(array $rows): array
    {
        $validated = (new DiscountValidator)->validated($rows, 'discounts');
        $inputs = [];

        foreach ($validated as $row) {
            $inputs[] = new DiscountInput(
                type: DiscountType::from($row['type']),
                percent: $row['percent'],
                customLabel: $row['custom_label'],
                sort: $row['sort'],
            );
        }

        return $inputs;
    }

    /**
     * @param  list<DiscountInput>  $discounts
     */
    private function effectivePercentFromDiscounts(array $discounts): string
    {
        if ($discounts === []) {
            return '0';
        }

        $factor = '1';
        foreach ($discounts as $discount) {
            $factor = Decimal::mul($factor, Decimal::oneMinusPercent($discount->percent));
        }

        return Decimal::roundPrice(Decimal::mul(Decimal::sub('1', $factor), '100'));
    }

    /**
     * @return list<string>
     */
    private function calculationPositionRelationsForLoad(): array
    {
        return [
            'positions.planRows',
            'positions.timeRanges',
            'positions.discounts',
            'positions.plannerEntries',
            'positions.components',
            'positions.priceList',
            'positions.productionLines',
            'positions.socialGroups',
            'positions.socialLines',
            'positions.socialBooster',
            'positions.oaPlatformAllocations',
            'positions.oaTargetingSelections',
        ];
    }

    /**
     * @return list<array{date: string, hour: int, spot_count: int}>
     */
    private function plannerEntriesForPayload(CalculationPosition $position): array
    {
        return array_values($position->plannerEntries->map(fn (CalculationPositionPlannerEntry $entry): array => [
            'date' => $entry->dateIso(),
            'hour' => $entry->hour,
            'end_hour_exclusive' => $entry->end_hour_exclusive,
            'spot_count' => $entry->spot_count,
            'swf_schedule_id' => $entry->swf_schedule_id,
            'swf_schedule_name' => $entry->swf_schedule_name,
            'swf_schedule_deviates' => (bool) $entry->swf_schedule_deviates,
        ])->all());
    }

    /**
     * @return list<array{date: string, hour: int, end_hour_exclusive: int|null, day_group: string, spot_count: int, second_price: string, line_gross: string, swf_schedule_id: int|null, swf_schedule_name: string|null, swf_schedule_deviates: bool}>
     */
    private function plannerEntriesSnapshotForPosition(CalculationPosition $position): array
    {
        return array_values($position->plannerEntries->map(
            fn (CalculationPositionPlannerEntry $entry): array => [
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
            ]
        )->all());
    }

    private function deletePlannerEntries(CalculationPosition $position): void
    {
        $position->plannerEntries()->delete();
    }

    private function syncPlannerEntries(CalculationPosition $position, PositionResult $result): void
    {
        $existing = $position->plannerEntries()->get()->values();
        $seen = [];

        foreach ($result->plannerEntries as $index => $entry) {
            $model = $existing->get($index) ?? new CalculationPositionPlannerEntry;
            $model->fill([
                'date' => $entry['date'],
                'hour' => $entry['hour'],
                'end_hour_exclusive' => $entry['end_hour_exclusive'] ?? null,
                'day_group' => $entry['day_group'],
                'spot_count' => $entry['spot_count'],
                'second_price' => $entry['second_price'],
                'line_gross' => $entry['line_gross'],
                'swf_schedule_id' => $entry['swf_schedule_id'] ?? null,
                'swf_schedule_name' => $entry['swf_schedule_name'] ?? null,
                'swf_schedule_deviates' => (bool) ($entry['swf_schedule_deviates'] ?? false),
            ]);
            $model->position()->associate($position);
            $model->save();
            $seen[] = $model->id;
        }

        CalculationPositionPlannerEntry::query()
            ->where('calculation_position_id', $position->id)
            ->when($seen !== [], fn ($query) => $query->whereNotIn('id', $seen))
            ->delete();
    }

    private function syncTimeRanges(CalculationPosition $position, PositionResult $result): void
    {
        $existing = $position->timeRanges()->get()->values();
        $seen = [];

        foreach ($result->timeRanges as $index => $range) {
            $model = $existing->get($index) ?? new CalculationPositionTimeRange;
            $model->fill([
                'start_hour' => $range['start_hour'],
                'end_hour_exclusive' => $range['end_hour_exclusive'],
                'day_group' => $range['day_group'],
                'spot_count' => $range['spot_count'],
                'sort' => $index,
                'average_second_price' => $range['average_second_price'],
                'range_gross' => $range['range_gross'],
                // SWF-SCHEDULE-01: ohne Auswahl immer NULL/false (auch beim Wechsel zurück auf manuell).
                'swf_schedule_id' => $range['swf_schedule_id'] ?? null,
                'swf_schedule_name' => $range['swf_schedule_name'] ?? null,
                'swf_schedule_deviates' => (bool) ($range['swf_schedule_deviates'] ?? false),
            ]);
            $model->position()->associate($position);
            $model->save();
            $seen[] = $model->id;
        }

        CalculationPositionTimeRange::query()
            ->where('calculation_position_id', $position->id)
            ->when($seen !== [], fn ($query) => $query->whereNotIn('id', $seen))
            ->delete();
    }

    /**
     * @param  list<DiscountInput>  $discounts
     */
    private function syncPositionDiscounts(CalculationPosition $position, array $discounts): void
    {
        $existing = $position->discounts()->get()->values();
        $seen = [];

        foreach ($discounts as $index => $discount) {
            $model = $existing->get($index) ?? new CalculationPositionDiscount;
            $model->fill([
                'type' => $discount->type,
                'custom_label' => $discount->customLabel,
                'percent' => $discount->percent,
                'sort' => $index,
            ]);
            $model->position()->associate($position);
            $model->save();
            $seen[] = $model->id;
        }

        CalculationPositionDiscount::query()
            ->where('calculation_position_id', $position->id)
            ->when($seen !== [], fn ($query) => $query->whereNotIn('id', $seen))
            ->delete();
    }

    /**
     * @param  list<DiscountInput>  $discounts
     */
    private function syncOrderDiscounts(Calculation $calculation, array $discounts): void
    {
        $existing = $calculation->orderDiscounts()->get()->values();
        $seen = [];

        foreach ($discounts as $index => $discount) {
            $model = $existing->get($index) ?? new CalculationOrderDiscount;
            $model->fill([
                'type' => $discount->type,
                'custom_label' => $discount->customLabel,
                'percent' => $discount->percent,
                'sort' => $index,
            ]);
            $model->calculation()->associate($calculation);
            $model->save();
            $seen[] = $model->id;
        }

        CalculationOrderDiscount::query()
            ->where('calculation_id', $calculation->id)
            ->when($seen !== [], fn ($query) => $query->whereNotIn('id', $seen))
            ->delete();
    }

    /**
     * @param  list<array<string, mixed>>  $ranges
     * @return list<array<string, mixed>>
     */
    private function scaleTimeRangeSpots(array $ranges, int $targetTotal): array
    {
        if ($ranges === []) {
            return $ranges;
        }

        $current = 0;
        foreach ($ranges as $range) {
            $current += max(0, (int) ($range['spot_count'] ?? 0));
        }

        if ($targetTotal < 1) {
            foreach ($ranges as $index => $range) {
                $ranges[$index]['spot_count'] = $index === 0 ? 0 : 0;
            }

            return $ranges;
        }

        if ($current < 1) {
            $ranges[0]['spot_count'] = $targetTotal;
            for ($index = 1, $count = count($ranges); $index < $count; $index++) {
                $ranges[$index]['spot_count'] = 0;
            }

            return $ranges;
        }

        $assigned = 0;
        $last = count($ranges) - 1;
        foreach ($ranges as $index => $range) {
            if ($index === $last) {
                $ranges[$index]['spot_count'] = max(0, $targetTotal - $assigned);
                break;
            }

            $share = (int) floor(((int) ($range['spot_count'] ?? 0) / $current) * $targetTotal);
            $ranges[$index]['spot_count'] = $share;
            $assigned += $share;
        }

        $kept = array_values(array_filter(
            $ranges,
            fn (array $range): bool => (int) $range['spot_count'] >= 1,
        ));

        if ($kept === []) {
            $ranges[0]['spot_count'] = $targetTotal;

            return [$ranges[0]];
        }

        return $kept;
    }

    /**
     * BL-P2-01a: Inventarname/-code historisch einfrieren.
     * Gleicher inventory_id: gespeicherten Freeze behalten.
     * Neuanlage, Inventarwechsel oder fehlender Freeze: aktuellen Katalogstand stempeln.
     */
    private function stampInventoryIdentity(
        CalculationPosition $position,
        Inventory $inventory,
        ?int $previousInventoryId,
        string $previousInventoryName,
        string $previousInventoryCode,
    ): void {
        $inventoryChanged = $previousInventoryId === null
            || $previousInventoryId !== (int) $inventory->id;
        $missing = $previousInventoryName === '' || $previousInventoryCode === '';

        if ($inventoryChanged || $missing) {
            $position->inventory_name = $inventory->name;
            $position->inventory_code = $inventory->code;

            return;
        }

        $position->inventory_name = $previousInventoryName;
        $position->inventory_code = $previousInventoryCode;
    }

    private function assertBudgetProposalFingerprintCurrent(BudgetProposal $proposal): void
    {
        $payload = $proposal->payloadArray();
        $input = [
            'target_budget_nn' => (string) $proposal->target_budget_nn,
            'price_year' => PriceListYearSelection::resolveYearFromPayload($payload),
            'budget_elements' => is_array($payload['budget_elements'] ?? null) ? $payload['budget_elements'] : [],
            'order_discounts' => is_array($payload['order_discounts'] ?? null) ? $payload['order_discounts'] : [],
            'ae_enabled' => (bool) ($payload['ae_enabled'] ?? false),
        ];

        if ($this->budgetFingerprints->isStale(
            ['input_fingerprint' => (string) ($proposal->input_fingerprint ?? '')],
            $input,
        )) {
            throw ValidationException::withMessages([
                'proposal' => 'Der Vorschlag ist veraltet. Bitte neu berechnen, bevor Sie übernehmen.',
            ]);
        }
    }

    private function lockBudgetElementInventories(BudgetProposal $proposal): void
    {
        $payload = $proposal->payloadArray();
        $elements = is_array($payload['budget_elements'] ?? null) ? $payload['budget_elements'] : [];
        $inventoryIds = [];
        foreach ($elements as $element) {
            if (! is_array($element)) {
                continue;
            }
            $inventoryId = (int) ($element['inventory_id'] ?? 0);
            if ($inventoryId > 0) {
                $inventoryIds[$inventoryId] = $inventoryId;
            }
        }
        sort($inventoryIds);
        $years = [PriceListYearSelection::resolveYearFromPayload($proposal->payloadArray())];
        PriceListYearSelection::lockInventoriesForLiveBinding($inventoryIds, $years);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function lockInventoriesForPayloadLiveBinding(array $payload, ?Calculation $existing = null): void
    {
        $inventoryIds = [];
        $years = [];
        $hasOaTkp = false;

        // Spot-Lock-Pfad: keine Positionen vor den Inventory-/PriceList-Locks laden
        // (sonst kann MySQL-RR den Concurrent-Activate/Rebind-Vertrag stören).
        foreach (is_array($payload['positions'] ?? null) ? $payload['positions'] : [] as $position) {
            if (! is_array($position)) {
                continue;
            }
            if (OaTkpWriterPositionResolver::payloadSignalsOaTkp($position)) {
                $hasOaTkp = true;
            }
            $inventoryId = (int) ($position['inventory_id'] ?? 0);
            if ($inventoryId > 0) {
                $inventoryIds[$inventoryId] = $inventoryId;
            }
            if (PriceListYearSelection::hasExplicitPriceYear($position)) {
                $years[] = (int) $position['price_year'];
            }
        }

        if ($years === []) {
            $years[] = PriceListCalendar::currentYear();
        }
        $ids = array_values($inventoryIds);
        sort($ids);
        PriceListYearSelection::lockInventoriesForLiveBinding($ids, $years);
        $this->spotLengthIndexResolver->lockYears($years);

        // PO-CALC-TKP-1D1: OA-TKP-Preislisten inkl. gepinnter Nicht-Current-Jahre sperren.
        if (! $hasOaTkp && $existing !== null) {
            $hasOaTkp = CalculationPosition::query()
                ->where('calculation_id', $existing->id)
                ->where('engine_profile_key', EngineProfileRegistry::PROFILE_OA_TKP)
                ->lockForUpdate()
                ->exists();
        }
        if ($hasOaTkp) {
            if ($existing !== null && ! $existing->relationLoaded('positions')) {
                $existing->load('positions');
            }
            OaTkpWriterPositionResolver::lockOaPriceListsForYears(
                OaTkpWriterPositionResolver::yearsToLockForPayload($payload, $existing),
            );
        }
    }

    private function assertPersistedPriceListsMatchCurrentCatalog(Calculation $calculation, BudgetProposal $proposal): void
    {
        $payload = $proposal->payloadArray();
        $elements = is_array($payload['budget_elements'] ?? null) ? $payload['budget_elements'] : [];
        $priceYear = PriceListYearSelection::resolveYearFromPayload($payload);
        $calculation->loadMissing('positions');
        $firstPosition = $calculation->positions->first();
        $mediumId = $firstPosition === null ? 0 : (int) $firstPosition->advertising_medium_id;

        foreach ($elements as $element) {
            if (! is_array($element)) {
                continue;
            }
            $inventoryId = (int) ($element['inventory_id'] ?? 0);
            if ($inventoryId < 1 || $mediumId < 1) {
                continue;
            }
            $catalog = $this->catalog->resolveInventoryForBudget($inventoryId, $mediumId, $priceYear);
            $expectedId = (int) $catalog['priceList']->id;
            $position = $calculation->positions->firstWhere('inventory_id', $inventoryId);
            if ($position !== null && (int) $position->price_list_id !== $expectedId) {
                throw ValidationException::withMessages([
                    'proposal' => 'Der Vorschlag ist veraltet. Bitte neu berechnen, bevor Sie übernehmen.',
                ]);
            }
        }
    }

    private function markBudgetProposalStale(BudgetProposal $proposal, Calculation $calculation): void
    {
        DB::transaction(function () use ($proposal, $calculation): void {
            $lockedCalculation = Calculation::query()->whereKey($calculation->id)->lockForUpdate()->first();
            $lockedProposal = BudgetProposal::query()->whereKey($proposal->id)->lockForUpdate()->first();
            if ($lockedCalculation === null || $lockedProposal === null) {
                return;
            }
            if ((int) $lockedProposal->calculation_id !== (int) $lockedCalculation->id) {
                return;
            }
            if ($lockedProposal->applied_at !== null
                || $lockedProposal->status === BudgetProposalStatus::Applied
            ) {
                return;
            }

            $lockedProposal->status = BudgetProposalStatus::Stale;
            $lockedProposal->save();

            if ($lockedCalculation->budget_proposal_status !== BudgetProposalStatus::Current) {
                return;
            }

            $newerCurrent = BudgetProposal::query()
                ->where('calculation_id', $lockedCalculation->id)
                ->where('id', '>', $lockedProposal->id)
                ->where('status', BudgetProposalStatus::Current)
                ->whereNull('applied_at')
                ->exists();
            if ($newerCurrent) {
                return;
            }

            $lockedCalculation->budget_proposal_status = BudgetProposalStatus::Stale;
            $lockedCalculation->save();
        });
    }

    /**
     * WP-P2-03: Social-Media-Felder; media_gross = Summe Leistungen; Booster separat.
     *
     * @param  array<string, mixed>  $item
     */
    private function fillSocialMediaPosition(
        CalculationPosition $position,
        array $item,
        SocialMediaResult $social,
        string $clientKey,
        int $index,
    ): void {
        $position->forceFill([
            'client_key' => $clientKey,
            'inventory_id' => $item['inventory']->id,
            'advertising_medium_id' => $item['medium']->id,
            'inventory_medium_rule_id' => $item['inventory_medium_rule_id'],
            'booking_code' => $item['booking_code'] ?? null,
            'planning_responsibility_key' => $item['planning_responsibility_key'] ?? null,
            'planning_responsibility_label' => $item['planning_responsibility_label'] ?? null,
            'combination_hint_text' => $item['combination_hint_text'] ?? null,
            'price_list_id' => null,
            'price_list_version' => null,
            'kind' => $item['freeze']->legacyKind(),
            'spot_method' => $item['freeze']->legacySpotMethod(),
            'length_seconds' => 0,
            'total_spot_count' => 0,
            'needs_spot_redistribution' => false,
            'component_calculation_strategy' => null,
            'component_profile' => null,
            'average_second_price' => null,
            'length_index' => null,
            'surcharge_percent' => '0',
            'position_discount_percent' => '0',
            'ae_percent' => '0',
            'is_discountable' => false,
            'is_ae_eligible' => false,
            'media_gross' => $social->mediaGross,
            'production_gross' => $social->productionGross,
            'production_nn_invest' => $social->productionNnInvest,
            'social_booster_amount' => $social->boosterAmount,
            'social_booster_model' => $social->boosterModel,
            'position_discount_amount' => $social->positionDiscountAmount,
            'order_discount_amount' => $social->orderDiscountAmount,
            'ae_amount' => $social->aeAmount,
            'nn_invest' => $social->nnInvest,
            'pricing_settlement_mode' => PricingSettlementMode::Normal->value,
            'fixed_price_nn' => null,
            'effective_pay_factor_percent' => $social->effectivePayFactorPercent,
            'effective_total_discount_percent' => $social->effectiveDiscountPercent,
            'sort' => $index,
        ]);
    }

    private function deleteSocialChildren(CalculationPosition $position): void
    {
        $position->socialLines()->delete();
        $position->socialGroups()->delete();
        $position->socialBooster()->delete();
        $position->unsetRelation('socialLines');
        $position->unsetRelation('socialGroups');
        $position->unsetRelation('socialBooster');
    }

    private function syncSocialStructure(CalculationPosition $position, SocialMediaResult $social): void
    {
        $this->deleteSocialChildren($position);

        $groupIdBySortKey = [];
        foreach ($social->groups as $group) {
            $created = CalculationPositionSocialGroup::query()->create([
                'calculation_position_id' => $position->id,
                'client_key' => $group->clientKey,
                'label' => $group->label,
                'influencer_id' => $group->influencerId,
                'influencer_display_name' => $group->influencerDisplayName,
                'sort' => $group->sort,
            ]);
            $groupIdBySortKey[$group->sortKey] = (int) $created->id;
        }

        foreach ($social->lines as $line) {
            $groupId = $line->socialGroupSortKey !== null
                ? ($groupIdBySortKey[$line->socialGroupSortKey] ?? null)
                : null;

            CalculationPositionSocialLine::query()->create([
                'calculation_position_id' => $position->id,
                'social_group_id' => $groupId,
                'client_key' => $line->clientKey,
                'social_service_type_id' => $line->serviceTypeId,
                'service_type_code' => $line->serviceTypeCode,
                'service_type_name' => $line->serviceTypeName,
                'description' => $line->description,
                'quantity' => $line->quantity,
                'unit' => $line->unit,
                'unit_price' => $line->unitPrice,
                'list_unit_price' => $line->listUnitPrice,
                'price_source' => $line->priceSource->value,
                'social_price_list_id' => $line->socialPriceListId,
                'social_price_list_version' => $line->socialPriceListVersion,
                'social_price_list_year' => $line->socialPriceListYear,
                'social_price_list_revision' => $line->socialPriceListRevision,
                'line_total' => $line->lineTotal,
                'planning_notes' => $line->planningNotes,
                'booster_amount' => $line->boosterAmount,
                'booster_starts_on' => $line->boosterStartsOn,
                'booster_ends_on' => $line->boosterEndsOn,
                'booster_planning_notes' => $line->boosterPlanningNotes,
                'booster_price_source' => $line->boosterPriceSource,
                'booster_list_amount' => $line->boosterListAmount,
                'social_booster_price_list_id' => $line->socialBoosterPriceListId,
                'booster_price_list_version' => $line->boosterPriceListVersion,
                'booster_price_list_year' => $line->boosterPriceListYear,
                'booster_price_list_revision' => $line->boosterPriceListRevision,
                'booster_price_list_scope' => $line->boosterPriceListScope,
                'sort' => $line->sort,
            ]);
        }

        CalculationPositionSocialBooster::query()->create([
            'calculation_position_id' => $position->id,
            'amount' => $social->booster->amount,
            'starts_on' => $social->booster->startsOn,
            'ends_on' => $social->booster->endsOn,
            'planning_notes' => $social->booster->planningNotes,
            'price_source' => $social->booster->priceSource,
            'list_amount' => $social->booster->listAmount,
            'social_booster_price_list_id' => $social->booster->priceListId,
            'price_list_version' => $social->booster->priceListVersion,
            'price_list_year' => $social->booster->priceListYear,
            'price_list_revision' => $social->booster->priceListRevision,
            'price_list_scope' => $social->booster->priceListScope,
        ]);
    }

    private function positionResultFromSocial(SocialMediaResult $social): PositionResult
    {
        return new PositionResult(
            mediaGross: $social->mediaGross,
            positionDiscountAmount: $social->positionDiscountAmount,
            afterPositionDiscount: $social->afterPositionDiscount,
            orderDiscountAmount: $social->orderDiscountAmount,
            afterOrderDiscount: $social->afterOrderDiscount,
            aeAmount: $social->aeAmount,
            nnInvest: $social->nnInvest,
            effectiveDiscountPercent: $social->effectiveDiscountPercent,
            spotCount: 0,
            lengthIndex: 100,
            rows: [],
            positionDiscounts: [],
            orderDiscounts: [],
            pricingSettlementMode: PricingSettlementMode::Normal,
            fixedPriceNn: null,
            effectivePayFactorPercent: $social->effectivePayFactorPercent,
            productionGross: $social->productionGross,
            productionNnInvest: $social->productionNnInvest,
            productionLines: $social->productionLines,
            methodResult: [
                'method' => SocialMediaWriterPositionResolver::METHOD_KEY,
                'social_media' => [
                    'booster_amount' => $social->boosterAmount,
                    'line_count' => count($social->lines),
                    'is_discountable' => false,
                    'is_ae_eligible' => false,
                ],
            ],
        );
    }
}
