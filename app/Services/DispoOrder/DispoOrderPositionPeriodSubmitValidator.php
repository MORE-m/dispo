<?php

namespace App\Services\DispoOrder;

use App\Models\DispoOrder;
use App\Models\DispoOrderPosition;
use App\Support\DispoOrder\DerivedCampaignPeriodContract;
use Illuminate\Validation\ValidationException;

/**
 * DISPO-UX-02 / PERIOD-04 / REV-01: Einreichung nur mit konkretem Positionszeitraum
 * oder ausdrücklich gewählter Ausnahme inkl. Begründung.
 *
 * Internes {@see period_open} allein ist keine Ausnahme.
 * Ungültige/unvollständige Datumsangaben werden nicht durch Ausnahme legitimiert.
 */
final class DispoOrderPositionPeriodSubmitValidator
{
    /**
     * Unresolved-Gründe, die eine Ausnahme nicht heilen darf.
     *
     * @var list<string>
     */
    private const NON_WAIVABLE_REASONS = [
        DerivedCampaignPeriodContract::REASON_FLIGHT_INVALID,
        DerivedCampaignPeriodContract::REASON_FLIGHT_INCOMPLETE,
        DerivedCampaignPeriodContract::REASON_CORRUPT_SNAPSHOT,
    ];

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

            $label = $this->label($position);
            $unresolvedReason = $resolved['unresolved_reason'];

            if (
                $unresolvedReason !== null
                && in_array($unresolvedReason, self::NON_WAIVABLE_REASONS, true)
            ) {
                $errors["positions.{$position->id}.period"] =
                    "Für „{$label}“ ist der Positionszeitraum ungültig oder unvollständig und kann nicht per Ausnahme übergangen werden.";

                continue;
            }

            $explicitException = (bool) $position->period_unknown_exception;
            $reason = trim((string) ($position->period_unknown_reason ?? ''));

            if (! $explicitException) {
                $errors["positions.{$position->id}.period"] =
                    "Für „{$label}“ fehlt ein konkreter Zeitraum. Bitte Zeitraum setzen oder eine begründete Ausnahme wählen.";

                continue;
            }

            if ($reason === '') {
                $errors["positions.{$position->id}.period_unknown_reason"] =
                    "Für „{$label}“ ist die Ausnahme „Zeitraum noch nicht fest“ gewählt, aber die Begründung fehlt.";
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @return array{result: string, unresolved_reason: string|null}
     */
    private function resolveEntry(DispoOrderPosition $position): array
    {
        $result = $this->deriver->deriveFromPositions(collect([$position]));
        $entry = $result->provenance['positions'][0] ?? null;

        if (! is_array($entry)) {
            return [
                'result' => DerivedCampaignPeriodContract::RESULT_UNRESOLVED,
                'unresolved_reason' => DerivedCampaignPeriodContract::REASON_FLIGHT_MISSING,
            ];
        }

        $unresolvedReason = $entry['unresolved_reason'];

        return [
            'result' => (string) $entry['result'],
            'unresolved_reason' => $unresolvedReason,
        ];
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
