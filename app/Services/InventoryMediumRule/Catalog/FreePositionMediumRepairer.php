<?php

namespace App\Services\InventoryMediumRule\Catalog;

use App\Enums\CalculationKind;
use App\Enums\CalculationMethodMode;
use App\Models\AdvertisingMedium;
use App\Models\AdvertisingMediumCalculationMethod;
use App\Models\CalculationMethod;
use App\Support\Calculation\EngineProfileRegistry;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * P2-PO-03 / WP-P2-06: Free-Position-Medien (Off-Air, Online-Sonderwerbeformen, Sondersendung).
 * Idempotent, Dry-Run-fähig. Keine Event-/Online-Sonderformen-/Sondersendungs-Engine. Native-Ad unberührt.
 * Social-Medien bleiben außerhalb.
 *
 * PO-GO-WP-P2-06 (04.12.2026): special_broadcast = Variante C (free_position, individueller Gesamtpreis).
 */
final class FreePositionMediumRepairer
{
    public const OUTCOME_MISSING = 'missing';

    public const OUTCOME_UNCHANGED = 'unchanged';

    public const OUTCOME_INSTALLED_FRESH = 'installed_fresh';

    /**
     * @var array<string, string>
     */
    public const TARGETS = [
        'off_air' => 'Off-Air',
        'online_ad_container' => 'Online Anzeigencontainer',
        'online_gws' => 'Online GWS',
        'online_special_broadcast' => 'Online Sondersendung',
        'special_broadcast' => 'Sondersendung (4x90Sek)',
    ];

    /** @var list<string> */
    public const TARGET_CODES = [
        'off_air',
        'online_ad_container',
        'online_gws',
        'online_special_broadcast',
        'special_broadcast',
    ];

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
                foreach (self::TARGETS as $code => $label) {
                    $result = $this->ensureFreePosition($code, $label, $dryRun);
                    $media[] = [
                        'code' => $code,
                        'label' => $label,
                        'medium_id' => $result['medium_id'],
                        'outcome' => $result['outcome'],
                        'before' => $result['before'],
                        'after' => $result['after'],
                        'changes' => $result['changes'],
                    ];

                    if ($result['outcome'] === self::OUTCOME_UNCHANGED) {
                        $unchanged[] = $code;
                    } elseif ($result['outcome'] !== self::OUTCOME_MISSING) {
                        $changed[] = $code;
                    }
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

    /**
     * @return array{
     *     outcome: string,
     *     medium_id: int|null,
     *     before: array<string, mixed>|null,
     *     after: array<string, mixed>|null,
     *     changes: list<string>
     * }
     */
    private function ensureFreePosition(string $mediumCode, string $label, bool $dryRun): array
    {
        $method = CalculationMethod::query()->where('key', 'free_position')->first();
        if ($method === null) {
            throw new RuntimeException('Berechnungsmethode „free_position“ fehlt. Reparatur abgebrochen.');
        }
        $methodId = (int) $method->id;

        $medium = AdvertisingMedium::query()->where('code', $mediumCode)->lockForUpdate()->first();
        if ($medium === null) {
            throw new RuntimeException("Medium „{$mediumCode}“ ({$label}) fehlt. Reparatur abgebrochen.");
        }

        $assignments = AdvertisingMediumCalculationMethod::query()
            ->where('advertising_medium_id', $medium->id)
            ->get();

        $before = $this->snapshot($medium, $assignments);

        $hasExact = $assignments->contains(
            fn (AdvertisingMediumCalculationMethod $row): bool => (int) $row->calculation_method_id === $methodId
                && $row->engine_profile_key === EngineProfileRegistry::PROFILE_FREE_POSITION
                && (bool) $row->is_active
                && (int) $row->sort === 10,
        );

        $matches = $medium->kind === CalculationKind::FreePosition
            && $medium->calculation_method_mode === CalculationMethodMode::Override
            && (int) $medium->default_calculation_method_id === $methodId
            && $hasExact
            && $assignments->count() === 1;

        if ($matches) {
            return [
                'outcome' => self::OUTCOME_UNCHANGED,
                'medium_id' => (int) $medium->id,
                'before' => $before,
                'after' => $before,
                'changes' => [],
            ];
        }

        $kindRaw = $medium->kind;
        $kindOkForFresh = $kindRaw === CalculationKind::SpotClassic
            || $kindRaw === CalculationKind::FreePosition
            || $kindRaw === null;

        $canInstallFresh = $kindOkForFresh
            && $medium->calculation_method_mode === CalculationMethodMode::Inherit
            && $medium->default_calculation_method_id === null
            && $assignments->isEmpty();

        if (! $canInstallFresh) {
            throw new RuntimeException(
                "Free-Position-Medium „{$mediumCode}“ ({$label}) weicht vom erwarteten Pre-State ab und wird nicht überschrieben.",
            );
        }

        $changes = [
            'kind: '.($kindRaw === null ? 'null' : $kindRaw->value).' → free_position',
            'calculation_method_mode: inherit → override',
            'default_calculation_method_id: null → free_position',
            'medium_method: free_position @ free_position (sort 10)',
        ];

        if ($dryRun) {
            $after = [
                'calculation_method_mode' => CalculationMethodMode::Override->value,
                'default_calculation_method_id' => 'free_position',
                'kind' => CalculationKind::FreePosition->value,
                'methods' => [[
                    'method_id' => $methodId,
                    'engine_profile_key' => EngineProfileRegistry::PROFILE_FREE_POSITION,
                    'is_active' => true,
                    'sort' => 10,
                ]],
            ];

            return [
                'outcome' => self::OUTCOME_INSTALLED_FRESH,
                'medium_id' => (int) $medium->id,
                'before' => $before,
                'after' => $after,
                'changes' => $changes,
            ];
        }

        $medium->kind = CalculationKind::FreePosition;
        $medium->calculation_method_mode = CalculationMethodMode::Override;
        $medium->default_calculation_method_id = $methodId;
        $medium->save();

        $assignment = new AdvertisingMediumCalculationMethod;
        $assignment->advertising_medium_id = $medium->id;
        $assignment->calculation_method_id = $methodId;
        $assignment->engine_profile_key = EngineProfileRegistry::PROFILE_FREE_POSITION;
        $assignment->is_active = true;
        $assignment->sort = 10;
        $assignment->lock_version = 1;
        $assignment->save();

        $afterAssignments = AdvertisingMediumCalculationMethod::query()
            ->where('advertising_medium_id', $medium->id)
            ->get();
        $medium->refresh();

        return [
            'outcome' => self::OUTCOME_INSTALLED_FRESH,
            'medium_id' => (int) $medium->id,
            'before' => $before,
            'after' => $this->snapshot($medium, $afterAssignments),
            'changes' => $changes,
        ];
    }

    /**
     * @param  Collection<int, AdvertisingMediumCalculationMethod>  $assignments
     * @return array<string, mixed>
     */
    private function snapshot(AdvertisingMedium $medium, $assignments): array
    {
        $defaultKey = null;
        if ($medium->default_calculation_method_id !== null) {
            $defaultKey = CalculationMethod::query()
                ->whereKey($medium->default_calculation_method_id)
                ->value('key');
        }

        return [
            'calculation_method_mode' => $medium->calculation_method_mode->value,
            'default_calculation_method_id' => $defaultKey,
            'kind' => $medium->kind?->value,
            'methods' => $assignments
                ->sortBy('sort')
                ->values()
                ->map(fn (AdvertisingMediumCalculationMethod $row): array => [
                    'method_id' => (int) $row->calculation_method_id,
                    'engine_profile_key' => $row->engine_profile_key,
                    'is_active' => (bool) $row->is_active,
                    'sort' => (int) $row->sort,
                ])
                ->all(),
        ];
    }
}
