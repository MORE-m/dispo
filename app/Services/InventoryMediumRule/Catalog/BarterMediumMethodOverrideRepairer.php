<?php

namespace App\Services\InventoryMediumRule\Catalog;

use App\Enums\CalculationKind;
use App\Support\Calculation\EngineProfileRegistry;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * P2-PO-04: Gegengeschäft (`barter`) regulär über Spot Average/Calendar kalkulieren.
 * Kennzeichnung über Medium + Buchungskennzeichen B; keine Barter-Engine.
 * Kategorie `barter` bleibt ohne Methoden; Medium-Override liefert die Buchbarkeit.
 */
final class BarterMediumMethodOverrideRepairer
{
    /** @var list<string> */
    public const TARGET_CODES = ['barter'];

    public function __construct(
        private readonly SwfLengthMediumOverrideEnsurer $ensurer,
    ) {}

    /**
     * @return array{
     *     status: 'PASS'|'STOP',
     *     mode: 'dry-run'|'apply',
     *     media: list<array<string, mixed>>,
     *     unchanged: list<string>,
     *     changed: list<string>,
     *     conflicts: list<string>,
     *     message: string
     * }
     */
    public function repair(bool $dryRun): array
    {
        $mode = $dryRun ? 'dry-run' : 'apply';
        $media = [];
        $unchanged = [];
        $changed = [];

        try {
            DB::transaction(function () use ($dryRun, &$media, &$unchanged, &$changed): void {
                $result = $this->ensurer->ensure(
                    mediumCode: 'barter',
                    expectedKind: CalculationKind::SpotClassic,
                    engineProfile: EngineProfileRegistry::PROFILE_SPOT_CLASSIC,
                    label: 'Barter',
                    dryRun: $dryRun,
                    requireMedium: true,
                );

                $media[] = [
                    'code' => 'barter',
                    'label' => 'Gegengeschäft',
                    'medium_id' => $result['medium_id'],
                    'outcome' => $result['outcome'],
                    'before' => $result['before'],
                    'after' => $result['after'],
                    'changes' => $result['changes'],
                ];

                if ($result['outcome'] === SwfLengthMediumOverrideEnsurer::OUTCOME_UNCHANGED) {
                    $unchanged[] = 'barter';
                } else {
                    $changed[] = 'barter';
                }
            });
        } catch (Throwable $e) {
            return [
                'status' => 'STOP',
                'mode' => $mode,
                'media' => $media,
                'unchanged' => $unchanged,
                'changed' => $changed,
                'conflicts' => [$e->getMessage()],
                'message' => 'STOP: '.$e->getMessage(),
            ];
        }

        return [
            'status' => 'PASS',
            'mode' => $mode,
            'media' => $media,
            'unchanged' => $unchanged,
            'changed' => $changed,
            'conflicts' => [],
            'message' => $dryRun
                ? 'PASS: Dry-Run ohne Datenänderung.'
                : 'PASS: Reparatur angewendet.',
        ];
    }
}
