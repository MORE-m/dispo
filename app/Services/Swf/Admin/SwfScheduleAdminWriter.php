<?php

namespace App\Services\Swf\Admin;

use App\Enums\DayGroup;
use App\Models\AdvertisingMedium;
use App\Models\Inventory;
use App\Models\InventoryMediumRule;
use App\Models\SwfSchedule;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\Advertising\CanonicalAdvertisingCategories;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * SWF-SCHEDULE-01 / SWF-008: Admin-Lifecycle für feste SWF-Zeitschienen (kein Hard Delete).
 *
 * Medium und Inventar sind nach dem Anlegen unveränderlich (Positionen verweisen darauf).
 * Änderungen wirken nur auf neue Auswahlen; gespeicherte Preiszeiträume bleiben unberührt.
 */
final class SwfScheduleAdminWriter
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(array $payload, User $actor): SwfSchedule
    {
        return DB::transaction(function () use ($payload, $actor): SwfSchedule {
            $medium = $this->assertSwfMedium((int) ($payload['advertising_medium_id'] ?? 0));
            $inventory = $this->assertInventory($payload['inventory_id'] ?? null, $medium);
            $name = $this->assertName((string) ($payload['name'] ?? ''));
            [$start, $end] = $this->assertHours($payload['start_hour'] ?? null, $payload['end_hour_exclusive'] ?? null);
            $dayGroup = $this->assertDayGroup($payload['day_group'] ?? null);
            $this->assertNameUnique($name, $medium->id, $inventory?->id, null);

            $schedule = SwfSchedule::query()->create([
                'name' => $name,
                'advertising_medium_id' => $medium->id,
                'inventory_id' => $inventory?->id,
                'start_hour' => $start,
                'end_hour_exclusive' => $end,
                'day_group' => $dayGroup->value,
                'sort' => (int) ($payload['sort'] ?? 0),
                'is_active' => (bool) ($payload['is_active'] ?? true),
                'lock_version' => 1,
            ]);

            $this->audit->record($schedule, 'swf_schedule.created', $actor, null, $this->auditPayload($schedule));

            return $schedule->fresh() ?? $schedule;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(SwfSchedule $schedule, array $payload, User $actor): SwfSchedule
    {
        return DB::transaction(function () use ($schedule, $payload, $actor): SwfSchedule {
            /** @var SwfSchedule $locked */
            $locked = SwfSchedule::query()->whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            $this->assertLock($locked, (int) ($payload['lock_version'] ?? 0));

            if (array_key_exists('advertising_medium_id', $payload)
                && (int) $payload['advertising_medium_id'] !== (int) $locked->advertising_medium_id
            ) {
                throw ValidationException::withMessages([
                    'advertising_medium_id' => 'Das Werbemittel einer Zeitschiene darf nicht geändert werden.',
                ]);
            }
            if (array_key_exists('inventory_id', $payload)
                && $this->nullableInt($payload['inventory_id']) !== ($locked->inventory_id === null ? null : (int) $locked->inventory_id)
            ) {
                throw ValidationException::withMessages([
                    'inventory_id' => 'Das Inventar einer Zeitschiene darf nicht geändert werden.',
                ]);
            }

            $before = $this->auditPayload($locked);
            $name = $this->assertName((string) ($payload['name'] ?? $locked->name));
            [$start, $end] = $this->assertHours(
                $payload['start_hour'] ?? $locked->start_hour,
                $payload['end_hour_exclusive'] ?? $locked->end_hour_exclusive,
            );
            $dayGroup = $this->assertDayGroup($payload['day_group'] ?? $locked->day_group->value);
            $this->assertNameUnique($name, (int) $locked->advertising_medium_id, $locked->inventory_id, $locked->id);

            $locked->name = $name;
            $locked->start_hour = $start;
            $locked->end_hour_exclusive = $end;
            $locked->day_group = $dayGroup;
            $locked->sort = (int) ($payload['sort'] ?? $locked->sort);
            if (array_key_exists('is_active', $payload)) {
                $locked->is_active = (bool) $payload['is_active'];
            }
            $locked->lock_version = $locked->lock_version + 1;
            $locked->save();

            $fresh = $locked->fresh() ?? $locked;
            $this->audit->record($fresh, 'swf_schedule.updated', $actor, $before, $this->auditPayload($fresh));

            return $fresh;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function deactivate(SwfSchedule $schedule, array $payload, User $actor): SwfSchedule
    {
        $payload['is_active'] = false;

        return $this->update($schedule, $payload, $actor);
    }

    /**
     * Zeitschienen sind für SWF-Medien (Kategorie „SWF / Sonderwerbeformen“) vorgesehen. Die Zuordnung
     * schaltet das Medium NICHT auf eine Berechnungsart um (kein Auto-Switching).
     */
    private function assertSwfMedium(int $id): AdvertisingMedium
    {
        $medium = AdvertisingMedium::query()->with('category')->find($id);
        if ($medium === null) {
            throw ValidationException::withMessages([
                'advertising_medium_id' => 'Das Werbemittel ist unbekannt.',
            ]);
        }
        if ($medium->category?->key !== CanonicalAdvertisingCategories::SPECIAL_ADVERTISING_FORMATS) {
            throw ValidationException::withMessages([
                'advertising_medium_id' => 'Zeitschienen sind nur für SWF-Werbemittel (z. B. Trailer, Promo, Pay-Off) zulässig.',
            ]);
        }

        return $medium;
    }

    private function assertInventory(mixed $raw, AdvertisingMedium $medium): ?Inventory
    {
        $id = $this->nullableInt($raw);
        if ($id === null) {
            return null;
        }

        $inventory = Inventory::query()->find($id);
        if ($inventory === null) {
            throw ValidationException::withMessages([
                'inventory_id' => 'Das Inventar ist unbekannt.',
            ]);
        }

        $ruleExists = InventoryMediumRule::query()
            ->where('inventory_id', $inventory->id)
            ->where('advertising_medium_id', $medium->id)
            ->exists();
        if (! $ruleExists) {
            throw ValidationException::withMessages([
                'inventory_id' => 'Für dieses Inventar existiert keine Kombination mit dem Werbemittel.',
            ]);
        }

        return $inventory;
    }

    private function assertName(string $raw): string
    {
        $name = trim($raw);
        if ($name === '') {
            throw ValidationException::withMessages(['name' => 'Name ist erforderlich.']);
        }
        if (mb_strlen($name) > 255) {
            throw ValidationException::withMessages(['name' => 'Name ist zu lang (maximal 255 Zeichen).']);
        }

        return $name;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function assertHours(mixed $start, mixed $end): array
    {
        $errors = [];
        if (! $this->isWholeNumber($start) || (int) $start < 0 || (int) $start > 23) {
            $errors['start_hour'] = 'Beginn muss zwischen 00:00 und 23:00 liegen.';
        }
        if (! $this->isWholeNumber($end) || (int) $end < 1 || (int) $end > 24) {
            $errors['end_hour_exclusive'] = 'Ende muss zwischen 01:00 und 24:00 liegen.';
        }
        if ($errors === [] && (int) $end <= (int) $start) {
            $errors['end_hour_exclusive'] = 'Das Ende muss nach dem Beginn liegen.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return [(int) $start, (int) $end];
    }

    private function assertDayGroup(mixed $raw): DayGroup
    {
        $group = is_string($raw) ? DayGroup::tryFrom($raw) : null;
        if ($group === null) {
            throw ValidationException::withMessages(['day_group' => 'Tagesgruppe ist erforderlich.']);
        }

        return $group;
    }

    private function assertNameUnique(string $name, int $mediumId, ?int $inventoryId, ?int $ignoreId): void
    {
        $exists = SwfSchedule::query()
            ->where('advertising_medium_id', $mediumId)
            ->where('inventory_id', $inventoryId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'name' => 'Für dieses Werbemittel (und Inventar) existiert bereits eine Zeitschiene mit diesem Namen.',
            ]);
        }
    }

    private function assertLock(SwfSchedule $schedule, int $clientLock): void
    {
        if ($clientLock !== (int) $schedule->lock_version) {
            throw ValidationException::withMessages([
                'lock_version' => 'Die Zeitschiene wurde zwischenzeitlich geändert. Bitte neu laden.',
            ]);
        }
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function isWholeNumber(mixed $value): bool
    {
        return is_int($value) || (is_string($value) && preg_match('/^-?\d+$/', trim($value)) === 1);
    }

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(SwfSchedule $schedule): array
    {
        return [
            'id' => $schedule->id,
            'name' => $schedule->name,
            'advertising_medium_id' => $schedule->advertising_medium_id,
            'inventory_id' => $schedule->inventory_id,
            'start_hour' => $schedule->start_hour,
            'end_hour_exclusive' => $schedule->end_hour_exclusive,
            'day_group' => $schedule->day_group->value,
            'sort' => $schedule->sort,
            'is_active' => $schedule->is_active,
            'lock_version' => $schedule->lock_version,
        ];
    }
}
