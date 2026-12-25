<?php

namespace App\Services\DispoOrder;

use App\Enums\DispoOrderStatus;
use App\Exceptions\DispoOrderConflictException;
use App\Models\Calculation;
use App\Models\CalculationPosition;
use App\Models\DispoOrder;
use App\Models\DispoOrderPosition;
use App\Models\DispoOrderPositionSocialBooster;
use App\Models\DispoOrderPositionSocialGroup;
use App\Models\DispoOrderPositionSocialLine;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\DynamicField\DispoOrderDynamicFieldWriter;
use App\Support\DispoOrder\DispoPositionMethodClassifier;
use App\Support\DispoOrder\InvoiceEndMonthsContract;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DispoOrderWriter
{
    private const MAX_DEADLOCK_RETRIES = 5;

    public function __construct(
        private readonly DispoOrderNumberSequencer $numbers,
        private readonly DispoOrderSnapshotMapper $mapper,
        private readonly AuditLogger $audit,
        private readonly DispoOrderDynamicFieldWriter $dynamicFields,
        private readonly DispoOrderCampaignPeriodDeriver $campaignPeriodDeriver,
        private readonly DispoOrderInvoiceEndSuggester $invoiceEndSuggester,
    ) {}

    /**
     * @param  list<int>  $positionIds
     */
    public function createFromCalculation(
        Calculation $calculation,
        array $positionIds,
        User $user,
        ?DispoOrder $revises = null,
    ): DispoOrderWriterResult {
        if ($revises !== null) {
            return $this->createRevision($revises, $calculation, $positionIds, $user);
        }

        $attempt = 0;

        while (true) {
            try {
                return DB::transaction(function () use ($calculation, $positionIds, $user): DispoOrderWriterResult {
                    return $this->createWithinTransaction($calculation, $positionIds, $user);
                }, self::MAX_DEADLOCK_RETRIES);
            } catch (QueryException $exception) {
                $attempt++;

                if (! $this->numbers->isRetryable($exception) || $attempt >= self::MAX_DEADLOCK_RETRIES) {
                    throw $exception;
                }
            }
        }
    }

    /**
     * @param  list<int>  $positionIds
     */
    public function createRevision(
        DispoOrder $predecessor,
        Calculation $calculation,
        array $positionIds,
        User $user,
    ): DispoOrderWriterResult {
        $attempt = 0;

        while (true) {
            try {
                return DB::transaction(function () use ($predecessor, $calculation, $positionIds, $user): DispoOrderWriterResult {
                    $locked = DispoOrder::query()
                        ->whereKey($predecessor->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $this->assertRevisionPreconditions($locked, $calculation, $user);

                    $result = $this->createWithinTransaction($calculation, $positionIds, $user, $locked);

                    $this->auditRevisionCreated($result, $locked, $user);

                    return $result;
                }, self::MAX_DEADLOCK_RETRIES);
            } catch (UniqueConstraintViolationException) {
                throw new DispoOrderConflictException(
                    'Für diesen abgelehnten Dispoauftrag wurde bereits eine Nachbesserung angelegt.',
                );
            } catch (QueryException $exception) {
                if ($this->isUniqueRevisesViolation($exception)) {
                    throw new DispoOrderConflictException(
                        'Für diesen abgelehnten Dispoauftrag wurde bereits eine Nachbesserung angelegt.',
                    );
                }

                $attempt++;

                if (! $this->numbers->isRetryable($exception) || $attempt >= self::MAX_DEADLOCK_RETRIES) {
                    throw $exception;
                }
            }
        }
    }

    private function assertRevisionPreconditions(
        DispoOrder $predecessor,
        Calculation $calculation,
        User $user,
    ): void {
        if (! DispoOrderRevisionRules::predecessorStatusAllowed($predecessor)) {
            throw ValidationException::withMessages([
                'revises_dispo_order_id' => 'Nur abgelehnte Dispoaufträge können nachgebessert werden.',
            ]);
        }

        if (! DispoOrderRevisionRules::sameCalculation($predecessor, $calculation)) {
            throw ValidationException::withMessages([
                'revises_dispo_order_id' => 'Vorgänger und Kalkulation müssen übereinstimmen.',
            ]);
        }

        if ($predecessor->hasRevision()) {
            throw new DispoOrderConflictException(
                'Für diesen abgelehnten Dispoauftrag wurde bereits eine Nachbesserung angelegt.',
            );
        }

        if ((int) $user->id !== (int) $predecessor->created_by_id
            || ! $user->can('update', $calculation)
        ) {
            throw ValidationException::withMessages([
                'revises_dispo_order_id' => 'Keine Berechtigung zur Nachbesserung dieses Dispoauftrags.',
            ]);
        }
    }

    /**
     * @param  list<int>  $positionIds
     */
    private function createWithinTransaction(
        Calculation $calculation,
        array $positionIds,
        User $user,
        ?DispoOrder $revises = null,
    ): DispoOrderWriterResult {
        // DF-3-REST-C1: Calc-Zeile zuerst sperren, damit Dispo-Create und
        // CalculationWriter::update sich serialisieren (kein gemischter Zustand).
        $calculation = Calculation::query()
            ->whereKey($calculation->id)
            ->lockForUpdate()
            ->firstOrFail();

        $calculation->loadMissing([
            'advisor',
            'orderDiscounts',
            'positions.inventory',
            'positions.advertisingMedium',
            'positions.priceList',
            'positions.planRows',
            'positions.timeRanges',
            'positions.discounts',
            'positions.productionLines',
            'positions.socialGroups.lines',
            'positions.socialLines',
            'positions.socialBooster',
        ]);

        if ($calculation->positions->isEmpty()) {
            throw ValidationException::withMessages([
                'position_ids' => 'Die Kalkulation enthält keine Positionen.',
            ]);
        }

        $uniqueIds = array_values(array_unique($positionIds));

        if ($uniqueIds === []) {
            throw ValidationException::withMessages([
                'position_ids' => 'Mindestens eine Position muss ausgewählt werden.',
            ]);
        }

        /** @var Collection<int, CalculationPosition> $selected */
        $selected = $calculation->positions
            ->whereIn('id', $uniqueIds)
            ->values();

        if ($selected->count() !== count($uniqueIds)) {
            throw ValidationException::withMessages([
                'position_ids' => 'Eine oder mehrere Positionen gehören nicht zu dieser Kalkulation.',
            ]);
        }

        // PO-CALC-TKP-1D3d-1: vor Persistenz fail-closed – kein Teil-Dispo bei Mixed mit Corrupt-Paar.
        foreach ($selected as $position) {
            DispoPositionMethodClassifier::assertAdoptable($position);
        }

        [$year, $orgSeq, $calcSeq, $number] = $this->numbers->next($calculation);

        $calculation->loadMissing([
            'configurationSnapshot.fieldDefinitions',
            'configurationSnapshot.rules',
        ]);
        if ($calculation->configurationSnapshot === null) {
            throw ValidationException::withMessages([
                'calculation' => 'Die Kalkulation besitzt keinen Konfigurationssnapshot.',
            ]);
        }

        $order = new DispoOrder;
        $order->calculation_id = $calculation->id;
        $order->number = $number;
        $order->number_year = $year;
        $order->number_org_seq = $orgSeq;
        $order->number_calc_seq = $calcSeq;
        $order->status = DispoOrderStatus::Draft;
        $order->created_by_id = $user->id;
        $order->lock_version = 1;
        if ($revises !== null) {
            $order->revises_dispo_order_id = $revises->id;
        }
        $order->fill($this->mapper->headerFromCalculation($calculation, $selected));
        if ($revises !== null) {
            // PO-UX-02 / PR3+PR5: operative Kopfdaten vom Vorgänger-Dispo, nicht erneut aus der Calc.
            $this->applyOperativeHeaderFromPredecessor($order, $revises);
            // Nachbesserung erbt die eingefrorene Konfiguration des Vorgängers.
            $this->dynamicFields->assignClonedSnapshot($order, $revises);
        } else {
            // DISPO-02: Standard-Mediaberater = tatsächlicher Dispo-Ersteller (nicht Calc-Ersteller).
            $order->advisor_id = $user->id;
            $order->advisor_name = $user->name;
            $this->dynamicFields->assignComposedSnapshot($order, $calculation, $uniqueIds);
            // DISPO-UX-02: operativer Zeitraum wird nach Positions-Freeze aus Ableitung gesetzt.
        }
        $order->save();

        $sort = 0;
        foreach ($selected as $position) {
            $snapshot = $this->mapper->positionFromCalculationPosition($position, $sort);
            $orderPosition = new DispoOrderPosition;
            $orderPosition->dispo_order_id = $order->id;
            $orderPosition->fill($snapshot);
            $orderPosition->save();
            $sort++;

            if (DispoPositionMethodClassifier::isSocialMedia(
                $position->engine_profile_key,
                $position->calculation_method_key,
            )) {
                $this->syncSocialChildren($orderPosition, $position);
            }

            // BL-P5-02a: Produktionszeilen des gewählten Trägers folgen automatisch (nicht separat wählbar).
            // Relation bewusst neu laden (Collection-Subset kann stale/leere Eager-Loads tragen).
            foreach ($position->productionLines()->orderBy('sort')->get() as $line) {
                $productionPosition = new DispoOrderPosition;
                $productionPosition->dispo_order_id = $order->id;
                $productionPosition->fill($this->mapper->productionFromLine($position, $line, $sort));
                $productionPosition->save();
                $sort++;
            }
        }

        // DF-3.3a2β: Effektiv-Snapshots binden, bevor Positionswerte entstehen.
        $this->dynamicFields->attachPositionEffectives($order, $calculation, $revises);

        $this->dynamicFields->persistCopiedValues(
            $order,
            $calculation,
            $uniqueIds,
            $revises,
        );

        if ($revises !== null) {
            $this->copyRevisionOperationalPositionState($order, $revises);
        }

        // DSP-DCP-001 + DISPO-UX-02 PERIOD-02/05/FINAL-03: Ableitung nach Freeze;
        // Kopfzeitraum immer an die Ableitung angleichen, auch beim Leeren.
        $derived = $this->campaignPeriodDeriver->deriveAndPersist($order);
        $order->operational_campaign_starts_on = $derived->start;
        $order->operational_campaign_ends_on = $derived->end;
        $order->save();

        $this->invoiceEndSuggester->applyForOrder($order);

        $fresh = $this->reloadOrder($order);
        $result = new DispoOrderWriterResult($fresh, $uniqueIds);

        if ($revises === null) {
            $this->audit->record(
                $fresh,
                'dispo_order.created',
                $user,
                null,
                array_merge(
                    $this->mapper->orderSnapshot($result),
                    $this->dynamicFields->dynamicSnapshotForAudit($fresh),
                ),
            );
        }

        return $result;
    }

    private function auditRevisionCreated(
        DispoOrderWriterResult $result,
        DispoOrder $predecessor,
        User $user,
    ): void {
        $snapshot = array_merge(
            $this->mapper->orderSnapshot($result),
            $this->dynamicFields->dynamicSnapshotForAudit($result->order),
        );
        $meta = [
            'predecessor_dispo_order_id' => $predecessor->id,
            'predecessor_number' => $predecessor->number,
            'successor_dispo_order_id' => $result->order->id,
            'successor_number' => $result->order->number,
            'calculation_id' => $result->order->calculation_id,
            'position_ids' => $result->positionIds,
            'approval_kind' => $result->order->approval_kind->value,
            'requires_special_approval' => (bool) $result->order->requires_special_approval,
        ];

        $this->audit->record(
            $result->order,
            'dispo_order.revision_created',
            $user,
            [
                'revises_dispo_order_id' => $predecessor->id,
            ],
            array_merge($snapshot, $meta),
        );

        $this->audit->record(
            $predecessor,
            'dispo_order.revision_created',
            $user,
            [
                'status' => $predecessor->status->value,
                'has_revision' => false,
            ],
            [
                'revision_dispo_order_id' => $result->order->id,
                'revision_number' => $result->order->number,
                'calculation_id' => $result->order->calculation_id,
                'position_ids' => $result->positionIds,
                'has_revision' => true,
            ],
        );
    }

    /**
     * Übernimmt Agentur, RE und Briefing vom Vorgänger.
     * Kunde bleibt aus dem Calc-Freeze ({@see DispoOrderSnapshotMapper::headerFromCalculation});
     * nur ein im Dispo nachträglich gesetzter Kunde (DISPO-CUSTOMER-01, Calc ohne Kunde) wird
     * vom Vorgänger übernommen. Mediaberater (DISPO-ADVISOR-01) kommt ebenfalls vom Vorgänger.
     * Kein erneutes Legacy-Prefill aus der Kalkulation (PO-PR5-07).
     */
    private function applyOperativeHeaderFromPredecessor(DispoOrder $order, DispoOrder $predecessor): void
    {
        $calcHasCustomer = $order->customer_account_id !== null
            || ($order->customer_name !== null && trim($order->customer_name) !== '');
        $predecessorHasCustomer = $predecessor->customer_account_id !== null
            || ($predecessor->customer_name !== null && trim($predecessor->customer_name) !== '');
        if (! $calcHasCustomer && $predecessorHasCustomer) {
            $order->customer_name = $predecessor->customer_name;
            $order->customer_account_id = $predecessor->customer_account_id;
            $order->customer_version_id = $predecessor->customer_version_id;
            $order->customer_meridian_number = $predecessor->customer_meridian_number;
            $order->customer_salesforce_account_id = $predecessor->customer_salesforce_account_id;
        }
        $order->advisor_id = $predecessor->advisor_id;
        $order->advisor_name = $predecessor->advisor_name;
        $order->agency_name = $predecessor->agency_name;
        $order->agency_account_id = $predecessor->agency_account_id;
        $order->agency_version_id = $predecessor->agency_version_id;
        $order->agency_meridian_number = $predecessor->agency_meridian_number;
        $order->agency_salesforce_account_id = $predecessor->agency_salesforce_account_id;
        $order->invoice_recipient = $predecessor->invoice_recipient;
        $order->briefing = $predecessor->briefing;
        // FINAL-03: Kopfzeitraum folgt nach dem Positions-Freeze der Ableitung,
        // nicht einem unabhängig gesetzten Vorgänger-Header.
    }

    /**
     * FINAL-03: Nachgetragene operative Positionszeiträume und Ausnahmehistorie
     * vom Vorgänger-Dispo übernehmen. Keine Rückschreibung in die Kalkulation.
     */
    private function copyRevisionOperationalPositionState(DispoOrder $order, DispoOrder $predecessor): void
    {
        $predecessorMediaByCalcId = [];
        $predecessorRows = DispoOrderPosition::query()
            ->where('dispo_order_id', $predecessor->id)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        foreach ($predecessorRows as $predecessorPosition) {
            if ($predecessorPosition->isProductionLine()) {
                continue;
            }

            $calcId = (int) $predecessorPosition->calculation_position_id;
            if ($calcId > 0 && ! isset($predecessorMediaByCalcId[$calcId])) {
                $predecessorMediaByCalcId[$calcId] = $predecessorPosition;
            }
        }

        $orderRows = DispoOrderPosition::query()
            ->where('dispo_order_id', $order->id)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        foreach ($orderRows as $position) {
            if ($position->isProductionLine()) {
                continue;
            }

            $calcId = (int) $position->calculation_position_id;
            $source = $predecessorMediaByCalcId[$calcId] ?? null;
            if ($source === null) {
                continue;
            }

            $position->operational_flight_start = $source->operational_flight_start;
            $position->operational_flight_end = $source->operational_flight_end;
            $position->period_unknown_exception = (bool) $source->period_unknown_exception;
            $position->period_unknown_reason = $source->period_unknown_reason;
            $position->invoice_end_months = $source->invoice_end_months;
            $position->invoice_end_months_suggested = $source->invoice_end_months_suggested;
            $position->invoice_end_selection_source = $source->invoice_end_selection_source
                ?? InvoiceEndMonthsContract::inferSource(
                    is_array($source->invoice_end_months) ? $source->invoice_end_months : [],
                    null,
                );
            $position->save();
        }

        $order->unsetRelation('positions');
        $order->unsetRelation('productionLines');
    }

    private function isUniqueRevisesViolation(QueryException $exception): bool
    {
        $message = $exception->getMessage();

        return str_contains($message, 'revises_dispo_order_id')
            && (
                str_contains($message, 'UNIQUE')
                || str_contains($message, 'unique')
                || (string) $exception->getCode() === '23000'
            );
    }

    private function reloadOrder(DispoOrder $order): DispoOrder
    {
        $order->refresh();
        $order->load([
            'positions.fieldValues',
            'positions.socialGroups.lines',
            'positions.socialLines',
            'positions.socialBooster',
            'fieldValues',
            'configurationSnapshot.fieldDefinitions',
            'creator',
            'advisor',
            'calculation',
            'revises',
            'revision',
        ]);

        return $order;
    }

    /**
     * WP-P2-03: Social-Struktur in Dispo-Spiegel kinder kopieren.
     */
    private function syncSocialChildren(DispoOrderPosition $orderPosition, CalculationPosition $position): void
    {
        $position->loadMissing(['socialGroups.lines', 'socialLines', 'socialBooster']);

        $groupIdMap = [];
        foreach ($position->socialGroups as $group) {
            $created = DispoOrderPositionSocialGroup::query()->create([
                'dispo_order_position_id' => $orderPosition->id,
                'client_key' => $group->client_key,
                'label' => $group->label,
                'influencer_id' => $group->influencer_id,
                'influencer_display_name' => $group->influencer_display_name,
                'sort' => $group->sort,
            ]);
            $groupIdMap[(int) $group->id] = (int) $created->id;
        }

        foreach ($position->socialLines as $line) {
            $groupId = $line->social_group_id !== null
                ? ($groupIdMap[(int) $line->social_group_id] ?? null)
                : null;

            DispoOrderPositionSocialLine::query()->create([
                'dispo_order_position_id' => $orderPosition->id,
                'social_group_id' => $groupId,
                'client_key' => $line->client_key,
                'service_type_code' => $line->service_type_code,
                'service_type_name' => $line->service_type_name,
                'description' => $line->description,
                'quantity' => $line->quantity,
                'unit' => $line->unit,
                'unit_price' => $line->unit_price,
                'list_unit_price' => $line->list_unit_price,
                'price_source' => $line->price_source->value,
                'social_price_list_version' => $line->social_price_list_version,
                'social_price_list_year' => $line->social_price_list_year,
                'social_price_list_revision' => $line->social_price_list_revision,
                'line_total' => $line->line_total,
                'planning_notes' => $line->planning_notes,
                'booster_amount' => $line->booster_amount ?? '0',
                'booster_starts_on' => $line->booster_starts_on,
                'booster_ends_on' => $line->booster_ends_on,
                'booster_planning_notes' => $line->booster_planning_notes,
                'booster_price_source' => $line->booster_price_source,
                'booster_list_amount' => $line->booster_list_amount,
                'booster_price_list_version' => $line->booster_price_list_version,
                'booster_price_list_year' => $line->booster_price_list_year,
                'booster_price_list_revision' => $line->booster_price_list_revision,
                'booster_price_list_scope' => $line->booster_price_list_scope,
                'sort' => $line->sort,
            ]);
        }

        if ($position->socialBooster !== null) {
            DispoOrderPositionSocialBooster::query()->create([
                'dispo_order_position_id' => $orderPosition->id,
                'amount' => $position->socialBooster->amount,
                'starts_on' => $position->socialBooster->starts_on,
                'ends_on' => $position->socialBooster->ends_on,
                'planning_notes' => $position->socialBooster->planning_notes,
                'price_source' => $position->socialBooster->price_source,
                'list_amount' => $position->socialBooster->list_amount,
                'price_list_version' => $position->socialBooster->price_list_version,
                'price_list_year' => $position->socialBooster->price_list_year,
                'price_list_revision' => $position->socialBooster->price_list_revision,
                'price_list_scope' => $position->socialBooster->price_list_scope,
            ]);
        }
    }
}
