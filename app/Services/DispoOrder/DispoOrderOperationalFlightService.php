<?php

namespace App\Services\DispoOrder;

use App\Exceptions\DispoOrderConflictException;
use App\Models\DispoOrder;
use App\Models\DispoOrderPosition;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\DispoOrder\OperationalFlightContract;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Pflege des operativen Positionszeitraums (DISPO-UX-02 / REV-02).
 *
 * Gilt für alle Medienpositionen; eingefrorene Calc-Snapshots bleiben unangetastet.
 * Nach Speichern: Ableitung + Kopfzeitraum synchronisieren; offene Ausnahme schließen.
 */
final class DispoOrderOperationalFlightService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly DispoOrderCampaignPeriodDeriver $campaignPeriodDeriver,
        private readonly DispoOrderInvoiceEndSuggester $invoiceEndSuggester,
    ) {}

    public function update(
        DispoOrder $order,
        DispoOrderPosition $position,
        User $user,
        int $expectedLockVersion,
        mixed $startRaw,
        mixed $endRaw,
    ): DispoOrder {
        if (! Gate::forUser($user)->allows('updateOperationalFlight', $order)) {
            abort(403);
        }

        return DB::transaction(function () use ($order, $position, $user, $expectedLockVersion, $startRaw, $endRaw): DispoOrder {
            $locked = $this->lockOrder($order);
            $this->assertLockVersion($locked, $expectedLockVersion);

            if (! Gate::forUser($user)->allows('updateOperationalFlight', $locked)) {
                abort(403);
            }

            if (! DispoOrderStatusTransition::isOperationalFlightEditable($locked->status)) {
                throw ValidationException::withMessages([
                    'order' => sprintf(
                        '%s kann im Status „%s“ nicht bearbeitet werden.',
                        OperationalFlightContract::LABEL,
                        $locked->status->label(),
                    ),
                ]);
            }

            $lockedPosition = DispoOrderPosition::query()
                ->whereKey($position->id)
                ->where('dispo_order_id', $locked->id)
                ->lockForUpdate()
                ->first();

            if ($lockedPosition === null) {
                throw ValidationException::withMessages([
                    'position' => 'Die Position gehört nicht zu diesem Dispoauftrag.',
                ]);
            }

            if (! OperationalFlightContract::isEditableMediaPosition($lockedPosition)) {
                throw ValidationException::withMessages([
                    'position' => OperationalFlightContract::LABEL.' ist nur für Medienpositionen vorgesehen.',
                ]);
            }

            $lockedPosition->loadMissing(['fieldValues.snapshotFieldDefinition']);
            if ($this->campaignPeriodDeriver->positionHasBindingPlannerPeriod($lockedPosition)) {
                throw ValidationException::withMessages([
                    'operational_flight' => 'Bei verbindlichen Einsatzplandaten kann kein abweichender manueller Positionszeitraum gesetzt werden.',
                ]);
            }

            $canonical = OperationalFlightContract::canonicalizeForPersist($startRaw, $endRaw);
            $beforeStart = OperationalFlightContract::dateToIso($lockedPosition->operational_flight_start);
            $beforeEnd = OperationalFlightContract::dateToIso($lockedPosition->operational_flight_end);
            $beforeException = (bool) $lockedPosition->period_unknown_exception;
            $beforeReason = $lockedPosition->period_unknown_reason;

            $lockedPosition->operational_flight_start = $canonical['start'];
            $lockedPosition->operational_flight_end = $canonical['end'];

            // Konkretisierung: Ausnahme nicht länger als offen darstellen; Begründung bleibt
            // für Historie/Audit erhalten, solange sie gesetzt war.
            if (OperationalFlightContract::isValidPair($canonical['start'], $canonical['end'])) {
                $lockedPosition->period_unknown_exception = false;
            }

            $lockedPosition->save();

            $derived = $this->campaignPeriodDeriver->deriveAndPersist($locked);
            $locked->operational_campaign_starts_on = $derived->start;
            $locked->operational_campaign_ends_on = $derived->end;
            $this->invoiceEndSuggester->applyForPosition(
                $lockedPosition->fresh(['fieldValues.snapshotFieldDefinition']) ?? $lockedPosition,
            );

            $locked->lock_version = $locked->lock_version + 1;
            $locked->save();

            $fresh = $this->reload($locked);

            $this->audit->record(
                $fresh,
                'dispo_order.operational_flight_updated',
                $user,
                [
                    'position_id' => $lockedPosition->id,
                    'operational_flight_start' => $beforeStart,
                    'operational_flight_end' => $beforeEnd,
                    'period_unknown_exception' => $beforeException,
                    'period_unknown_reason' => $beforeReason,
                    'lock_version' => $expectedLockVersion,
                ],
                [
                    'position_id' => $lockedPosition->id,
                    'operational_flight_start' => $canonical['start'],
                    'operational_flight_end' => $canonical['end'],
                    'period_unknown_exception' => (bool) $lockedPosition->period_unknown_exception,
                    'period_unknown_reason' => $lockedPosition->period_unknown_reason,
                    'lock_version' => $fresh->lock_version,
                ],
            );

            return $fresh;
        });
    }

    private function lockOrder(DispoOrder $order): DispoOrder
    {
        return DispoOrder::query()
            ->whereKey($order->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function assertLockVersion(DispoOrder $order, int $expectedLockVersion): void
    {
        if ($order->lock_version !== $expectedLockVersion) {
            throw new DispoOrderConflictException(
                'Der Dispoauftrag wurde parallel geändert. Bitte die Seite neu laden.',
            );
        }
    }

    private function reload(DispoOrder $order): DispoOrder
    {
        $order->refresh();
        $order->load([
            'positions',
            'positions.fieldValues.snapshotFieldDefinition',
            'creator',
            'approvalRequests',
            'pendingApprovalRequest',
            'latestApprovalRequest',
            'statusEvents',
        ]);

        return $order;
    }
}
