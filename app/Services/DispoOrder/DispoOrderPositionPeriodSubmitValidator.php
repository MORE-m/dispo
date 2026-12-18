<?php

namespace App\Services\DispoOrder;

use App\Models\DispoOrder;
use App\Models\DispoOrderPosition;
use App\Support\DispoOrder\DerivedCampaignPeriodContract;
use Illuminate\Validation\ValidationException;

/**
 * DISPO-UX-02 / PERIOD-04: Einreichung nur mit konkretem Positionszeitraum oder dokumentierter Ausnahme.
 */
final class DispoOrderPositionPeriodSubmitValidator
{
    public function __construct(
        private readonly DispoOrderCampaignPeriodDeriver $deriver,
    ) {}

    public function assertReadyForSubmit(DispoOrder $order): void
    {
        if (! $order->relationLoaded('positions')) {
            $order->load([
                'positions' => fn ($q) => $q->orderBy('sort')->orderBy('id'),
                'positions.fieldValues.snapshotFieldDefinition',
            ]);
        }

        $positions = $order->positions
            ->sortBy([
                ['sort', 'asc'],
                ['id', 'asc'],
            ])
            ->values();

        $errors = [];

        foreach ($positions as $position) {
            if ($position->isProductionLine()) {
                continue;
            }

            $resolved = $this->resolveEntry($position);
            if ($resolved['result'] === DerivedCampaignPeriodContract::RESULT_CONTRIBUTING) {
                continue;
            }

            $explicitException = (bool) $position->period_unknown_exception;
            $legacyPeriodOpen = $this->isLegacyPeriodOpen($position);
            $exception = $explicitException || $legacyPeriodOpen;
            $reason = trim((string) ($position->period_unknown_reason ?? ''));
            $label = $this->label($position);

            if (! $exception) {
                $errors["positions.{$position->id}.period"] =
                    "Für „{$label}“ fehlt ein konkreter Zeitraum. Bitte Zeitraum setzen oder eine begründete Ausnahme wählen.";

                continue;
            }

            // Neue Ausnahme-Checkbox erfordert Begründung; legacy period_open bleibt übergangsweise zulässig.
            if ($explicitException && $reason === '') {
                $errors["positions.{$position->id}.period_unknown_reason"] =
                    "Für „{$label}“ ist die Ausnahme „Zeitraum noch nicht fest“ gewählt, aber die Begründung fehlt.";
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @return array{result: string}
     */
    private function resolveEntry(DispoOrderPosition $position): array
    {
        $result = $this->deriver->deriveFromPositions(collect([$position]));
        $entry = $result->provenance['positions'][0] ?? null;

        return [
            'result' => is_array($entry)
                ? (string) ($entry['result'] ?? DerivedCampaignPeriodContract::RESULT_UNRESOLVED)
                : DerivedCampaignPeriodContract::RESULT_UNRESOLVED,
        ];
    }

    private function isLegacyPeriodOpen(DispoOrderPosition $position): bool
    {
        $position->loadMissing(['fieldValues.snapshotFieldDefinition']);

        foreach ($position->fieldValues as $value) {
            if ($value->snapshotFieldDefinition?->key === 'period_open') {
                return $value->value_boolean === true;
            }
        }

        return false;
    }

    private function label(DispoOrderPosition $position): string
    {
        $inventory = trim((string) $position->inventory_name);
        $medium = trim((string) $position->advertising_medium_name);

        if ($inventory !== '' && $medium !== '') {
            return $inventory.' · '.$medium;
        }

        return $inventory !== '' ? $inventory : ($medium !== '' ? $medium : 'Position #'.$position->id);
    }
}
