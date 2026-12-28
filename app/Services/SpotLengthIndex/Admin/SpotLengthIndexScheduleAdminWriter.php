<?php

namespace App\Services\SpotLengthIndex\Admin;

use App\Enums\SpotLengthIndexScheduleStatus;
use App\Enums\SpotLengthIndexScope;
use App\Exceptions\PriceListAdminConflictException;
use App\Models\Inventory;
use App\Models\SpotLengthIndexBand;
use App\Models\SpotLengthIndexSchedule;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\SpotLengthIndex\SpotLengthIndexScheduleValidator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SpotLengthIndexScheduleAdminWriter
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly SpotLengthIndexScheduleValidator $validator,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function createDraft(array $payload, User $actor): SpotLengthIndexSchedule
    {
        return DB::transaction(function () use ($payload, $actor): SpotLengthIndexSchedule {
            $year = $this->assertYear($payload['price_year'] ?? null);
            $inventoryId = $this->nullableInventoryId($payload['inventory_id'] ?? null);
            $scope = $inventoryId === null ? SpotLengthIndexScope::Standard : SpotLengthIndexScope::Inventory;
            $bands = $this->validator->normalize(
                is_array($payload['bands'] ?? null) ? array_values($payload['bands']) : [],
                forActivation: false,
            );

            $this->lockScope($year, $inventoryId);
            $schedule = $this->insertDraft($year, $scope, $inventoryId, $actor, $payload['notes'] ?? null);
            $this->replaceBands($schedule, $bands);

            $fresh = $schedule->fresh(['bands', 'inventory']) ?? $schedule;
            $this->audit->record($fresh, 'spot_length_index.created', $actor, null, $this->auditPayload($fresh));

            return $fresh;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function updateDraft(SpotLengthIndexSchedule $schedule, array $payload, User $actor): SpotLengthIndexSchedule
    {
        return DB::transaction(function () use ($schedule, $payload, $actor): SpotLengthIndexSchedule {
            $this->lockScope((int) $schedule->price_year, $schedule->inventory_id);
            /** @var SpotLengthIndexSchedule $locked */
            $locked = SpotLengthIndexSchedule::query()->whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            $this->assertEditable($locked);
            $this->assertLock($locked, (int) ($payload['lock_version'] ?? 0));

            $bands = $this->validator->normalize(
                is_array($payload['bands'] ?? null) ? array_values($payload['bands']) : [],
                forActivation: false,
            );

            $before = $this->auditPayload($locked->load('bands'));
            $locked->notes = isset($payload['notes']) ? (string) $payload['notes'] : $locked->notes;
            $locked->lock_version = $locked->lock_version + 1;
            $locked->save();
            $this->replaceBands($locked, $bands);

            $fresh = $locked->fresh(['bands', 'inventory']) ?? $locked;
            $this->audit->record($fresh, 'spot_length_index.updated', $actor, $before, $this->auditPayload($fresh));

            return $fresh;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function copyAsDraft(SpotLengthIndexSchedule $source, array $payload, User $actor): SpotLengthIndexSchedule
    {
        return DB::transaction(function () use ($source, $payload, $actor): SpotLengthIndexSchedule {
            $source->loadMissing('bands');
            $year = array_key_exists('price_year', $payload)
                ? $this->assertYear($payload['price_year'])
                : (int) $source->price_year;
            $inventoryId = array_key_exists('inventory_id', $payload)
                ? $this->nullableInventoryId($payload['inventory_id'])
                : $source->inventory_id;
            $scope = $inventoryId === null ? SpotLengthIndexScope::Standard : SpotLengthIndexScope::Inventory;

            $this->lockScope($year, $inventoryId);
            $schedule = $this->insertDraft($year, $scope, $inventoryId, $actor, $payload['notes'] ?? $source->notes);
            $bands = [];
            foreach ($source->bands as $band) {
                $bands[] = [
                    'min_seconds' => $band->min_seconds,
                    'max_seconds' => $band->max_seconds,
                    'index_value' => $band->index_value,
                ];
            }
            $this->replaceBands($schedule, $this->validator->normalize($bands, forActivation: false));

            $fresh = $schedule->fresh(['bands', 'inventory']) ?? $schedule;
            $this->audit->record(
                $fresh,
                'spot_length_index.copied',
                $actor,
                ['source_id' => $source->id],
                $this->auditPayload($fresh),
            );

            return $fresh;
        });
    }

    /**
     * @return array{ok: bool, errors: list<string>}
     */
    public function validateForActivation(SpotLengthIndexSchedule $schedule): array
    {
        $schedule->loadMissing('bands');
        $bands = [];
        foreach ($schedule->bands as $band) {
            $bands[] = [
                'min_seconds' => $band->min_seconds,
                'max_seconds' => $band->max_seconds,
                'index_value' => $band->index_value,
            ];
        }

        try {
            $this->validator->normalize($bands, forActivation: true);

            return ['ok' => true, 'errors' => []];
        } catch (ValidationException $exception) {
            $errors = [];
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $errors[] = $message;
                }
            }

            return ['ok' => false, 'errors' => $errors];
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function activate(SpotLengthIndexSchedule $schedule, array $payload, User $actor): SpotLengthIndexSchedule
    {
        return DB::transaction(function () use ($schedule, $payload, $actor): SpotLengthIndexSchedule {
            $this->lockScope((int) $schedule->price_year, $schedule->inventory_id);
            /** @var SpotLengthIndexSchedule $locked */
            $locked = SpotLengthIndexSchedule::query()->whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            $this->assertLock($locked, (int) ($payload['lock_version'] ?? 0));

            if ($locked->status !== SpotLengthIndexScheduleStatus::Draft) {
                throw ValidationException::withMessages([
                    'status' => 'Nur Entwürfe können aktiviert werden.',
                ]);
            }

            $locked->load('bands');
            $bands = [];
            foreach ($locked->bands as $band) {
                $bands[] = [
                    'min_seconds' => $band->min_seconds,
                    'max_seconds' => $band->max_seconds,
                    'index_value' => $band->index_value,
                ];
            }
            $this->validator->normalize($bands, forActivation: true);

            $predecessor = SpotLengthIndexSchedule::query()
                ->where('price_year', $locked->price_year)
                ->where('scope_key', $locked->scope_key)
                ->where('status', SpotLengthIndexScheduleStatus::Active)
                ->where('id', '!=', $locked->id)
                ->lockForUpdate()
                ->first();

            $archived = null;
            if ($predecessor !== null) {
                $archivedBefore = $this->auditPayload($predecessor);
                $predecessor->status = SpotLengthIndexScheduleStatus::Archived;
                $predecessor->archived_at = Carbon::now();
                $predecessor->active_scope_key = null;
                $predecessor->lock_version = $predecessor->lock_version + 1;
                $predecessor->save();
                $archived = [
                    'before' => $archivedBefore,
                    'after' => $this->auditPayload($predecessor->fresh() ?? $predecessor),
                ];
                $locked->superseded_schedule_id = $predecessor->id;
            }

            $before = $this->auditPayload($locked);
            $locked->status = SpotLengthIndexScheduleStatus::Active;
            $locked->activated_at = Carbon::now();
            $locked->activated_by_user_id = $actor->id;
            $locked->archived_at = null;
            $locked->active_scope_key = SpotLengthIndexSchedule::activeScopeKey((int) $locked->price_year, $locked->inventory_id);
            $locked->lock_version = $locked->lock_version + 1;
            $locked->save();

            $fresh = $locked->fresh(['bands', 'inventory']) ?? $locked;
            $this->audit->record(
                $fresh,
                'spot_length_index.activated',
                $actor,
                $before,
                array_merge($this->auditPayload($fresh), ['archived_predecessor' => $archived]),
            );

            return $fresh;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function deactivateIndividual(SpotLengthIndexSchedule $schedule, array $payload, User $actor): SpotLengthIndexSchedule
    {
        return DB::transaction(function () use ($schedule, $payload, $actor): SpotLengthIndexSchedule {
            $this->lockScope((int) $schedule->price_year, $schedule->inventory_id);
            /** @var SpotLengthIndexSchedule $locked */
            $locked = SpotLengthIndexSchedule::query()->whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            $this->assertLock($locked, (int) ($payload['lock_version'] ?? 0));

            if ($locked->scope !== SpotLengthIndexScope::Inventory || $locked->status !== SpotLengthIndexScheduleStatus::Active) {
                throw ValidationException::withMessages([
                    'status' => 'Nur eine aktive individuelle Staffel kann deaktiviert werden.',
                ]);
            }

            $standard = SpotLengthIndexSchedule::query()
                ->where('price_year', $locked->price_year)
                ->where('scope', SpotLengthIndexScope::Standard)
                ->where('status', SpotLengthIndexScheduleStatus::Active)
                ->first();
            if ($standard === null) {
                throw ValidationException::withMessages([
                    'status' => 'Die individuelle Staffel kann nicht deaktiviert werden, solange keine aktive Standardstaffel für dieses Preisjahr existiert.',
                ]);
            }

            $before = $this->auditPayload($locked);
            $locked->status = SpotLengthIndexScheduleStatus::Archived;
            $locked->archived_at = Carbon::now();
            $locked->active_scope_key = null;
            $locked->lock_version = $locked->lock_version + 1;
            $locked->save();

            $fresh = $locked->fresh(['bands', 'inventory']) ?? $locked;
            $this->audit->record($fresh, 'spot_length_index.deactivated', $actor, $before, $this->auditPayload($fresh));

            return $fresh;
        });
    }

    public function deleteDraft(SpotLengthIndexSchedule $schedule, User $actor): void
    {
        DB::transaction(function () use ($schedule, $actor): void {
            $this->lockScope((int) $schedule->price_year, $schedule->inventory_id);
            /** @var SpotLengthIndexSchedule $locked */
            $locked = SpotLengthIndexSchedule::query()->whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            $this->assertEditable($locked);

            $referenced = DB::table('calculation_positions')->where('spot_length_index_schedule_id', $locked->id)->exists()
                || DB::table('dispo_order_positions')->where('spot_length_index_schedule_id', $locked->id)->exists();
            if ($referenced) {
                throw ValidationException::withMessages([
                    'status' => 'Historisch referenzierte Staffeln dürfen nicht gelöscht werden.',
                ]);
            }

            $before = $this->auditPayload($locked->load('bands'));
            $locked->bands()->delete();
            $locked->delete();
            $this->audit->record($schedule, 'spot_length_index.deleted', $actor, $before, null);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function auditPayload(SpotLengthIndexSchedule $schedule): array
    {
        $schedule->loadMissing(['bands', 'inventory']);

        return [
            'id' => $schedule->id,
            'price_year' => $schedule->price_year,
            'scope' => $schedule->scope->value,
            'inventory_id' => $schedule->inventory_id,
            'version_number' => $schedule->version_number,
            'status' => $schedule->status->value,
            'lock_version' => $schedule->lock_version,
            'bands' => $schedule->bands->map(fn (SpotLengthIndexBand $band): array => [
                'min_seconds' => $band->min_seconds,
                'max_seconds' => $band->max_seconds,
                'index_value' => (string) $band->index_value,
            ])->values()->all(),
        ];
    }

    private function insertDraft(
        int $year,
        SpotLengthIndexScope $scope,
        ?int $inventoryId,
        User $actor,
        mixed $notes,
    ): SpotLengthIndexSchedule {
        $scopeKey = SpotLengthIndexSchedule::scopeKeyFor($inventoryId);
        $nextVersion = (int) SpotLengthIndexSchedule::query()
            ->where('price_year', $year)
            ->where('scope_key', $scopeKey)
            ->max('version_number') + 1;

        $schedule = new SpotLengthIndexSchedule;
        $schedule->fill([
            'price_year' => $year,
            'scope' => $scope,
            'inventory_id' => $inventoryId,
            'scope_key' => $scopeKey,
            'version_number' => max(1, $nextVersion),
            'status' => SpotLengthIndexScheduleStatus::Draft,
            'lock_version' => 1,
            'active_scope_key' => null,
            'created_by_user_id' => $actor->id,
            'notes' => is_string($notes) ? $notes : null,
        ]);
        $schedule->save();

        return $schedule;
    }

    /**
     * @param  list<array{min_seconds: int, max_seconds: int|null, index_value: string, sort: int}>  $bands
     */
    private function replaceBands(SpotLengthIndexSchedule $schedule, array $bands): void
    {
        $schedule->bands()->delete();
        foreach ($bands as $band) {
            $schedule->bands()->create($band);
        }
    }

    private function lockScope(int $year, ?int $inventoryId): void
    {
        SpotLengthIndexSchedule::query()
            ->where('price_year', $year)
            ->where('scope_key', SpotLengthIndexSchedule::scopeKeyFor($inventoryId))
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    private function assertEditable(SpotLengthIndexSchedule $schedule): void
    {
        if (! $schedule->status->isEditable()) {
            throw ValidationException::withMessages([
                'status' => 'Aktivierte oder archivierte Staffeln dürfen nicht inhaltlich verändert werden.',
            ]);
        }
    }

    private function assertLock(SpotLengthIndexSchedule $schedule, int $lockVersion): void
    {
        if ($lockVersion !== (int) $schedule->lock_version) {
            throw new PriceListAdminConflictException('Die Staffel wurde parallel geändert. Bitte neu laden.');
        }
    }

    private function assertYear(mixed $year): int
    {
        if (! is_numeric($year)) {
            throw ValidationException::withMessages(['price_year' => 'Das Preisjahr ist ungültig.']);
        }
        $value = (int) $year;
        if ($value < 1990 || $value > 2100) {
            throw ValidationException::withMessages(['price_year' => 'Das Preisjahr muss zwischen 1990 und 2100 liegen.']);
        }

        return $value;
    }

    private function nullableInventoryId(mixed $inventoryId): ?int
    {
        if ($inventoryId === null || $inventoryId === '' || $inventoryId === 'standard') {
            return null;
        }
        if (! is_numeric($inventoryId)) {
            throw ValidationException::withMessages(['inventory_id' => 'Das Inventar ist ungültig.']);
        }
        $id = (int) $inventoryId;
        Inventory::query()->whereKey($id)->firstOrFail();

        return $id;
    }
}
