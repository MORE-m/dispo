<?php

namespace Tests\Concerns;

use App\Models\DispoOrder;
use App\Services\DispoOrder\DispoOrderCampaignPeriodDeriver;
use App\Support\DispoOrder\DerivedCampaignPeriodContract;

/**
 * Test-Fixture für DISPO-UX-02 / REV-01 Submit-Gate.
 *
 * Setzt eine ausdrückliche Ausnahme inkl. Begründung, wenn eine Medienposition
 * noch keinen konkreten Zeitraum hat. Kein Production-Default und keine
 * Abschwächung des Validators.
 */
trait EnsuresPeriodSubmitReady
{
    protected function seedPeriodSubmitReady(
        DispoOrder $order,
        string $reason = 'Testdaten: konkreter Zeitraum wird nach der Einreichung konkretisiert.',
    ): DispoOrder {
        $order->loadMissing([
            'positions' => fn ($q) => $q->orderBy('sort')->orderBy('id'),
            'positions.fieldValues.snapshotFieldDefinition',
        ]);

        $deriver = app(DispoOrderCampaignPeriodDeriver::class);

        foreach ($order->positions as $position) {
            if ($position->isProductionLine()) {
                continue;
            }

            $resolved = $deriver->deriveFromPositions(collect([$position]));
            $entry = $resolved->provenance['positions'][0] ?? null;
            if (is_array($entry) && ($entry['result'] ?? null) === DerivedCampaignPeriodContract::RESULT_CONTRIBUTING) {
                continue;
            }

            if ((bool) $position->period_unknown_exception && trim((string) $position->period_unknown_reason) !== '') {
                continue;
            }

            $position->period_unknown_exception = true;
            $position->period_unknown_reason = $reason;
            $position->save();
        }

        return $order->fresh([
            'positions' => fn ($q) => $q->orderBy('sort')->orderBy('id'),
            'positions.fieldValues.snapshotFieldDefinition',
        ]) ?? $order;
    }
}
