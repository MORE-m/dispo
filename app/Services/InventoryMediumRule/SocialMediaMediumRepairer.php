<?php

namespace App\Services\InventoryMediumRule;

use App\Enums\CalculationKind;
use App\Enums\CalculationMethodMode;
use App\Models\AdvertisingMedium;
use App\Models\CalculationMethod;
use App\Support\Calculation\EngineProfileRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * WP-P2-03: Dry-Run-/Apply-fähiger Repairer für Social-Medien.
 *
 * Setzt kind=social_media, Override-Mode und Assignment social_media×social_media.
 * Kein Apply auf dispo_mat_core in diesem Auftrag – nur isolierte Tests / späteres PO-GO.
 * CI-Trigger: WP-P2-03 finaler HEAD.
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

    /**
     * @return array{
     *     dry_run: bool,
     *     targets: list<array<string, mixed>>,
     *     would_change: int,
     *     applied: int
     * }
     */
    public function repair(bool $dryRun = true): array
    {
        $method = $this->ensureMethodRow($dryRun);
        $targets = [];
        $wouldChange = 0;
        $applied = 0;

        foreach (self::TARGET_CODES as $code) {
            /** @var AdvertisingMedium|null $medium */
            $medium = AdvertisingMedium::query()->where('code', $code)->first();
            if ($medium === null) {
                $targets[] = [
                    'code' => $code,
                    'status' => 'missing_medium',
                    'changes' => [],
                ];

                continue;
            }

            $changes = $this->planChanges($medium, $method);
            $targets[] = [
                'code' => $code,
                'medium_id' => $medium->id,
                'status' => $changes === [] ? 'unchanged' : ($dryRun ? 'would_change' : 'changed'),
                'changes' => $changes,
            ];

            if ($changes === []) {
                continue;
            }

            $wouldChange++;
            if ($dryRun) {
                continue;
            }

            $this->applyChanges($medium, $method, $changes);
            $applied++;
        }

        return [
            'dry_run' => $dryRun,
            'targets' => $targets,
            'would_change' => $wouldChange,
            'applied' => $applied,
        ];
    }

    /**
     * @return list<string>
     */
    private function planChanges(AdvertisingMedium $medium, ?CalculationMethod $method): array
    {
        $changes = [];
        $kind = trim((string) ($medium->getAttributes()['kind'] ?? ''));
        if ($kind !== CalculationKind::SocialMedia->value) {
            $changes[] = 'set_kind_social_media';
        }
        if ($medium->calculation_method_mode !== CalculationMethodMode::Override) {
            $changes[] = 'set_method_mode_override';
        }
        if ($method === null) {
            $changes[] = 'ensure_calculation_method';
        } else {
            $hasAssignment = DB::table('advertising_medium_calculation_methods')
                ->where('advertising_medium_id', $medium->id)
                ->where('calculation_method_id', $method->id)
                ->where('engine_profile_key', self::PROFILE_KEY)
                ->where('is_active', true)
                ->exists();
            if (! $hasAssignment) {
                $changes[] = 'ensure_method_assignment';
            }
        }

        return $changes;
    }

    /**
     * @param  list<string>  $changes
     */
    private function applyChanges(AdvertisingMedium $medium, ?CalculationMethod $method, array $changes): void
    {
        if (in_array('set_kind_social_media', $changes, true)) {
            $medium->kind = CalculationKind::SocialMedia;
        }
        if (in_array('set_method_mode_override', $changes, true)) {
            $medium->calculation_method_mode = CalculationMethodMode::Override;
        }
        $medium->save();

        $method = $method ?? $this->ensureMethodRow(false);
        if ($method === null) {
            return;
        }

        if (in_array('ensure_method_assignment', $changes, true)
            || in_array('ensure_calculation_method', $changes, true)
        ) {
            $existing = DB::table('advertising_medium_calculation_methods')
                ->where('advertising_medium_id', $medium->id)
                ->where('calculation_method_id', $method->id)
                ->where('engine_profile_key', self::PROFILE_KEY)
                ->first();

            if ($existing === null) {
                DB::table('advertising_medium_calculation_methods')->insert([
                    'advertising_medium_id' => $medium->id,
                    'calculation_method_id' => $method->id,
                    'engine_profile_key' => self::PROFILE_KEY,
                    'is_active' => true,
                    'sort' => 10,
                    'lock_version' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('advertising_medium_calculation_methods')
                    ->where('id', $existing->id)
                    ->update([
                        'is_active' => true,
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    private function ensureMethodRow(bool $dryRun): ?CalculationMethod
    {
        if (! Schema::hasTable('calculation_methods')) {
            return null;
        }

        $existing = CalculationMethod::query()->where('key', self::METHOD_KEY)->first();
        if ($existing !== null) {
            return $existing;
        }

        if ($dryRun) {
            return null;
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

        return CalculationMethod::query()->find($id);
    }
}
