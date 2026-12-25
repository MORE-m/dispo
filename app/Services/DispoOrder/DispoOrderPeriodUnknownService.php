<?php

namespace App\Services\DispoOrder;

use App\Exceptions\DispoOrderConflictException;
use App\Models\DispoOrder;
use App\Models\DispoOrderPosition;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * DISPO-UX-02 / PERIOD-04: bewusste Ausnahme „Zeitraum noch nicht fest“ je Dispo-Position.
 */
final class DispoOrderPeriodUnknownService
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
        bool $exception,
        ?string $reason,
    ): DispoOrder {
        if (! Gate::forUser($user)->allows('update', $order)) {
            abort(403);
        }

        return DB::transaction(function () use (
            $order,
            $position,
            $user,
            $expectedLockVersion,
            $exception,
            $reason,
        ): DispoOrder {
            $locked = DispoOrder::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $locked->lock_version !== $expectedLockVersion) {
                throw new DispoOrderConflictException;
            }

            if (! Gate::forUser($user)->allows('update', $locked)) {
                abort(403);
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

            if ($lockedPosition->isProductionLine()) {
                throw ValidationException::withMessages([
                    'position' => 'Zeitraum-Ausnahmen gelten nicht für Produktionszeilen.',
                ]);
            }

            $trimmedReason = trim((string) $reason);
            if ($exception && $trimmedReason === '') {
                throw ValidationException::withMessages([
                    'period_unknown_reason' => 'Bitte eine kurze Begründung für die Ausnahme angeben.',
                ]);
            }

            $before = [
                'period_unknown_exception' => (bool) $lockedPosition->period_unknown_exception,
                'period_unknown_reason' => $lockedPosition->period_unknown_reason,
            ];

            $lockedPosition->period_unknown_exception = $exception;
            $lockedPosition->period_unknown_reason = $exception
                ? $trimmedReason
                : null;
            $lockedPosition->save();

            $derived = $this->campaignPeriodDeriver->deriveAndPersist($locked);
            // REV-03: Kopfzeitraum immer an Ableitung angleichen (auch leeren/verkürzen).
            $locked->operational_campaign_starts_on = $derived->start;
            $locked->operational_campaign_ends_on = $derived->end;
            $this->invoiceEndSuggester->applyForPosition(
                $lockedPosition->fresh(['fieldValues.snapshotFieldDefinition']) ?? $lockedPosition,
            );

            $locked->lock_version = $locked->lock_version + 1;
            $locked->save();

            $fresh = $locked->fresh([
                'positions' => fn ($q) => $q->orderBy('sort')->orderBy('id'),
                'positions.fieldValues.snapshotFieldDefinition',
                'creator',
                'latestApprovalRequest',
            ]) ?? $locked;

            $this->audit->record(
                $fresh,
                'dispo_order.period_unknown_updated',
                $user,
                array_merge($before, [
                    'position_id' => $lockedPosition->id,
                    'lock_version' => $expectedLockVersion,
                ]),
                [
                    'position_id' => $lockedPosition->id,
                    'period_unknown_exception' => (bool) $lockedPosition->period_unknown_exception,
                    'period_unknown_reason' => $lockedPosition->period_unknown_reason,
                    'lock_version' => $fresh->lock_version,
                ],
            );

            return $fresh;
        });
    }
}
