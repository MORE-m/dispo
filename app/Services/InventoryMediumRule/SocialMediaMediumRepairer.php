<?php

namespace App\Services\InventoryMediumRule;

use App\Enums\CalculationKind;
use App\Enums\CalculationMethodMode;
use App\Models\AdvertisingMedium;
use App\Models\AdvertisingMediumCalculationMethod;
use App\Models\CalculationMethod;
use App\Support\Calculation\EngineProfileRegistry;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

/**
 * WP-P2-03: Dry-Run-/Apply-fähiger Repairer für Social-Medien.
 *
 * Setzt kind=social_media, Override-Mode, Default-Methode und Assignment
 * social_media×social_media. Fail-closed bei fehlenden Medien oder Konflikten.
 * Alle Writes inkl. Methodenanlage laufen in einer Transaktion.
 */
final class SocialMediaMediumRepairer
{
    public const TARGET_CODES = [
        'online_facebook',
        'online_instagram',
        'online_instagram_influencer',
        'online_tiktok',
    ];

    public const METHOD_KEY = 'social_media';

    public const PROFILE_KEY = EngineProfileRegistry::PROFILE_SOCIAL_MEDIA;

    public const OUTCOME_UNCHANGED = 'unchanged';

    public const OUTCOME_WOULD_CHANGE = 'would_change';

    public const OUTCOME_CHANGED = 'changed';

    /**
     * @return array{
     *     status: 'PASS'|'STOP',
     *     mode: 'dry-run'|'apply',
     *     dry_run: bool,
     *     targets: list<array<string, mixed>>,
     *     media: list<array<string, mixed>>,
     *     unchanged: list<string>,
     *     changed: list<string>,
     *     conflicts: list<string>,
     *     would_change: int,
     *     applied: int,
     *     message: string
     * }
     */
    public function repair(bool $dryRun = true): array
    {
        $mode = $dryRun ? 'dry-run' : 'apply';
        $targets = [];
        $unchanged = [];
        $changed = [];
        $wouldChange = 0;
        $applied = 0;

        try {
            if (! Schema::hasTable('calculation_methods')) {
                throw new RuntimeException('Tabelle „calculation_methods“ fehlt. Reparatur abgebrochen.');
            }
            if (! Schema::hasTable('advertising_media')) {
                throw new RuntimeException('Tabelle „advertising_media“ fehlt. Reparatur abgebrochen.');
            }

            DB::transaction(function () use (
                $dryRun,
                &$targets,
                &$unchanged,
                &$changed,
                &$wouldChange,
                &$applied,
            ): void {
                $plans = $this->preflightPlans();
                $method = $this->resolveOrCreateMethod($dryRun);

                foreach ($plans as $plan) {
                    $code = $plan['code'];
                    $changes = $plan['changes'];
                    $medium = $plan['medium'];

                    if ($changes === []) {
                        $targets[] = [
                            'code' => $code,
                            'medium_id' => (int) $medium->id,
                            'status' => self::OUTCOME_UNCHANGED,
                            'outcome' => self::OUTCOME_UNCHANGED,
                            'changes' => [],
                            'before' => $plan['before'],
                            'after' => $plan['before'],
                        ];
                        $unchanged[] = $code;

                        continue;
                    }

                    $wouldChange++;
                    $outcome = $dryRun ? self::OUTCOME_WOULD_CHANGE : self::OUTCOME_CHANGED;
                    $after = $plan['after'];

                    if (! $dryRun) {
                        $this->applyPlan($medium, $method, $changes);
                        $medium->refresh();
                        $assignments = AdvertisingMediumCalculationMethod::query()
                            ->where('advertising_medium_id', $medium->id)
                            ->get();
                        $after = $this->snapshot($medium, $assignments);
                        $applied++;
                        $changed[] = $code;
                    } else {
                        $changed[] = $code;
                    }

                    $targets[] = [
                        'code' => $code,
                        'medium_id' => (int) $medium->id,
                        'status' => $outcome,
                        'outcome' => $outcome,
                        'changes' => $changes,
                        'before' => $plan['before'],
                        'after' => $after,
                    ];
                }
            });
        } catch (Throwable $e) {
            return [
                'status' => 'STOP',
                'mode' => $mode,
                'dry_run' => $dryRun,
                'targets' => $targets,
                'media' => $targets,
                'unchanged' => $unchanged,
                'changed' => $changed,
                'conflicts' => [$e->getMessage()],
                'would_change' => 0,
                'applied' => 0,
                'message' => 'STOP: '.$e->getMessage(),
            ];
        }

        return [
            'status' => 'PASS',
            'mode' => $mode,
            'dry_run' => $dryRun,
            'targets' => $targets,
            'media' => $targets,
            'unchanged' => $unchanged,
            'changed' => $changed,
            'conflicts' => [],
            'would_change' => $wouldChange,
            'applied' => $applied,
            'message' => $dryRun
                ? 'PASS: Dry-Run ohne Datenänderung.'
                : 'PASS: Reparatur angewendet.',
        ];
    }

    /**
     * @return list<array{
     *     code: string,
     *     medium: AdvertisingMedium,
     *     changes: list<string>,
     *     before: array<string, mixed>,
     *     after: array<string, mixed>
     * }>
     */
    private function preflightPlans(): array
    {
        $plans = [];
        $missing = [];

        foreach (self::TARGET_CODES as $code) {
            /** @var AdvertisingMedium|null $medium */
            $medium = AdvertisingMedium::query()->where('code', $code)->lockForUpdate()->first();
            if ($medium === null) {
                $missing[] = $code;

                continue;
            }

            $assignments = AdvertisingMediumCalculationMethod::query()
                ->where('advertising_medium_id', $medium->id)
                ->get();
            $before = $this->snapshot($medium, $assignments);
            $this->assertCompatiblePreState($code, $medium, $assignments);

            $existingMethod = CalculationMethod::query()->where('key', self::METHOD_KEY)->first();
            $changes = $this->planChanges($medium, $existingMethod, $assignments);
            $plans[] = [
                'code' => $code,
                'medium' => $medium,
                'changes' => $changes,
                'before' => $before,
                'after' => $this->plannedAfter($before, $changes, $existingMethod),
            ];
        }

        if ($missing !== []) {
            throw new RuntimeException(
                'Fehlende Social-Zielmedien: '.implode(', ', $missing).'. Keine Writes.',
            );
        }

        return $plans;
    }

    /**
     * @param  Collection<int, AdvertisingMediumCalculationMethod>  $assignments
     */
    private function assertCompatiblePreState(
        string $code,
        AdvertisingMedium $medium,
        Collection $assignments,
    ): void {
        $kind = $medium->kind;
        $kindOk = $kind === null
            || $kind === CalculationKind::SocialMedia
            || $kind === CalculationKind::SpotClassic;
        if (! $kindOk) {
            throw new RuntimeException(
                "Social-Medium „{$code}“ hat unerwartete Berechnungsart „{$kind->value}“ und wird nicht überschrieben.",
            );
        }

        foreach ($assignments as $row) {
            $methodKey = CalculationMethod::query()
                ->whereKey($row->calculation_method_id)
                ->value('key');
            $profile = (string) $row->engine_profile_key;
            if ($methodKey !== self::METHOD_KEY || $profile !== self::PROFILE_KEY) {
                throw new RuntimeException(
                    "Social-Medium „{$code}“ hat unerwartete Methodenzuordnung"
                    .' (method='.($methodKey ?? 'n/a').", profile={$profile}).",
                );
            }
        }

        if ($medium->default_calculation_method_id !== null) {
            $defaultKey = CalculationMethod::query()
                ->whereKey($medium->default_calculation_method_id)
                ->value('key');
            if ($defaultKey !== self::METHOD_KEY) {
                throw new RuntimeException(
                    "Social-Medium „{$code}“ hat unerwartete Standardmethode „"
                    .($defaultKey ?? 'n/a').'“ und wird nicht überschrieben.',
                );
            }
        }

        $isFreshInherit = $medium->calculation_method_mode === CalculationMethodMode::Inherit
            && $medium->default_calculation_method_id === null
            && $assignments->isEmpty();

        // Historischer Katalog: Social-Codes oft noch spot_classic + inherit/leer → Fresh-Realign erlaubt.
        if ($kind === CalculationKind::SpotClassic && ! $isFreshInherit) {
            throw new RuntimeException(
                "Social-Medium „{$code}“ hat kind=spot_classic außerhalb Fresh-Inherit und wird nicht überschrieben.",
            );
        }

        if ($medium->calculation_method_mode === CalculationMethodMode::Override
            && $medium->default_calculation_method_id === null
            && $assignments->isEmpty()
            && $kind !== CalculationKind::SocialMedia
        ) {
            throw new RuntimeException(
                "Social-Medium „{$code}“ hat Override ohne Methode/Zuordnung und wird nicht überschrieben.",
            );
        }
    }

    /**
     * @param  Collection<int, AdvertisingMediumCalculationMethod>  $assignments
     * @return list<string>
     */
    private function planChanges(
        AdvertisingMedium $medium,
        ?CalculationMethod $method,
        Collection $assignments,
    ): array {
        $changes = [];

        if ($medium->kind !== CalculationKind::SocialMedia) {
            $changes[] = 'set_kind_social_media';
        }
        if ($medium->calculation_method_mode !== CalculationMethodMode::Override) {
            $changes[] = 'set_method_mode_override';
        }
        if ($medium->is_discountable) {
            $changes[] = 'disable_discount';
        }
        if ($medium->is_ae_eligible) {
            $changes[] = 'disable_ae';
        }

        if ($method === null) {
            $changes[] = 'ensure_calculation_method';
            $changes[] = 'set_default_calculation_method';
            $changes[] = 'ensure_method_assignment';
        } else {
            if ((int) $medium->default_calculation_method_id !== (int) $method->id) {
                $changes[] = 'set_default_calculation_method';
            }

            $hasExact = $assignments->contains(
                fn (AdvertisingMediumCalculationMethod $row): bool => (int) $row->calculation_method_id === (int) $method->id
                    && $row->engine_profile_key === self::PROFILE_KEY
                    && (bool) $row->is_active
                    && (int) $row->sort === 10,
            );
            if (! $hasExact) {
                $changes[] = 'ensure_method_assignment';
            }
        }

        return $changes;
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  list<string>  $changes
     * @return array<string, mixed>
     */
    private function plannedAfter(array $before, array $changes, ?CalculationMethod $method): array
    {
        $after = $before;
        if (in_array('set_kind_social_media', $changes, true)) {
            $after['kind'] = CalculationKind::SocialMedia->value;
        }
        if (in_array('set_method_mode_override', $changes, true)) {
            $after['calculation_method_mode'] = CalculationMethodMode::Override->value;
        }
        if (in_array('disable_discount', $changes, true)) {
            $after['is_discountable'] = false;
        }
        if (in_array('disable_ae', $changes, true)) {
            $after['is_ae_eligible'] = false;
        }
        if (
            in_array('set_default_calculation_method', $changes, true)
            || in_array('ensure_calculation_method', $changes, true)
        ) {
            $after['default_calculation_method_id'] = self::METHOD_KEY;
        }
        if (
            in_array('ensure_method_assignment', $changes, true)
            || in_array('ensure_calculation_method', $changes, true)
        ) {
            $after['methods'] = [[
                'method_id' => $method?->id,
                'method_key' => self::METHOD_KEY,
                'engine_profile_key' => self::PROFILE_KEY,
                'is_active' => true,
                'sort' => 10,
            ]];
        }

        return $after;
    }

    /**
     * @param  list<string>  $changes
     */
    private function applyPlan(AdvertisingMedium $medium, CalculationMethod $method, array $changes): void
    {
        if (in_array('set_kind_social_media', $changes, true)) {
            $medium->kind = CalculationKind::SocialMedia;
        }
        if (in_array('set_method_mode_override', $changes, true)) {
            $medium->calculation_method_mode = CalculationMethodMode::Override;
        }
        if (in_array('disable_discount', $changes, true)) {
            $medium->is_discountable = false;
        }
        if (in_array('disable_ae', $changes, true)) {
            $medium->is_ae_eligible = false;
        }
        if (in_array('set_default_calculation_method', $changes, true)
            || in_array('ensure_calculation_method', $changes, true)
        ) {
            $medium->default_calculation_method_id = $method->id;
        }
        $medium->save();

        if (
            in_array('ensure_method_assignment', $changes, true)
            || in_array('ensure_calculation_method', $changes, true)
        ) {
            $existing = AdvertisingMediumCalculationMethod::query()
                ->where('advertising_medium_id', $medium->id)
                ->where('calculation_method_id', $method->id)
                ->where('engine_profile_key', self::PROFILE_KEY)
                ->first();

            if ($existing === null) {
                $assignment = new AdvertisingMediumCalculationMethod;
                $assignment->advertising_medium_id = $medium->id;
                $assignment->calculation_method_id = $method->id;
                $assignment->engine_profile_key = self::PROFILE_KEY;
                $assignment->is_active = true;
                $assignment->sort = 10;
                $assignment->lock_version = 1;
                $assignment->save();
            } else {
                $existing->is_active = true;
                $existing->sort = 10;
                $existing->save();
            }
        }
    }

    private function resolveOrCreateMethod(bool $dryRun): CalculationMethod
    {
        $existing = CalculationMethod::query()->where('key', self::METHOD_KEY)->lockForUpdate()->first();
        if ($existing !== null) {
            return $existing;
        }

        if ($dryRun) {
            // Dry-Run: synthetische Instanz ohne Persistenz; Preflight hat bereits geplant.
            $placeholder = new CalculationMethod;
            $placeholder->id = 0;
            $placeholder->key = self::METHOD_KEY;
            $placeholder->name = 'Social Media';
            $placeholder->is_active = true;

            return $placeholder;
        }

        $id = DB::table('calculation_methods')->insertGetId([
            'key' => self::METHOD_KEY,
            'name' => 'Social Media',
            'help_text' => 'Social Media mit strukturierten Leistungspositionen (WP-P2-03).',
            'is_active' => true,
            'sort' => 90,
            'lock_version' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $created = CalculationMethod::query()->find($id);
        if ($created === null) {
            throw new RuntimeException('CalculationMethod „social_media“ konnte nicht angelegt werden.');
        }

        return $created;
    }

    /**
     * @param  Collection<int, AdvertisingMediumCalculationMethod>  $assignments
     * @return array<string, mixed>
     */
    private function snapshot(AdvertisingMedium $medium, Collection $assignments): array
    {
        $defaultKey = null;
        if ($medium->default_calculation_method_id !== null) {
            $defaultKey = CalculationMethod::query()
                ->whereKey($medium->default_calculation_method_id)
                ->value('key');
        }

        return [
            'kind' => $medium->kind?->value,
            'calculation_method_mode' => $medium->calculation_method_mode->value,
            'default_calculation_method_id' => $defaultKey,
            'is_discountable' => (bool) $medium->is_discountable,
            'is_ae_eligible' => (bool) $medium->is_ae_eligible,
            'methods' => $assignments
                ->sortBy('sort')
                ->values()
                ->map(function (AdvertisingMediumCalculationMethod $row): array {
                    $key = CalculationMethod::query()
                        ->whereKey($row->calculation_method_id)
                        ->value('key');

                    return [
                        'method_id' => (int) $row->calculation_method_id,
                        'method_key' => $key,
                        'engine_profile_key' => $row->engine_profile_key,
                        'is_active' => (bool) $row->is_active,
                        'sort' => (int) $row->sort,
                    ];
                })
                ->all(),
        ];
    }
}
