<?php

namespace App\Services\Social\Admin;

use App\Models\AdvertisingMedium;
use App\Models\Influencer;
use App\Models\Inventory;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\Advertising\CanonicalAdvertisingCategories;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * SOCIAL-V2: Admin-Lifecycle Influencer-Stamm (kein Hard Delete referenzierter Datensätze).
 */
final class InfluencerAdminWriter
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(array $payload, User $actor): Influencer
    {
        return DB::transaction(function () use ($payload, $actor): Influencer {
            $name = $this->assertDisplayName((string) ($payload['display_name'] ?? ''));
            $inventoryIds = $this->assertInventoryIds($payload['inventory_ids'] ?? []);
            $mediumIds = $this->assertSocialMediumIds($payload['advertising_medium_ids'] ?? []);

            $influencer = Influencer::query()->create([
                'display_name' => $name,
                'is_active' => (bool) ($payload['is_active'] ?? true),
                'lock_version' => 1,
            ]);
            $influencer->inventories()->sync($inventoryIds);
            $influencer->advertisingMedia()->sync($mediumIds);

            $fresh = $influencer->fresh(['inventories', 'advertisingMedia']) ?? $influencer;
            $this->audit->record($fresh, 'influencer.created', $actor, null, $this->auditPayload($fresh));

            return $fresh;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(Influencer $influencer, array $payload, User $actor): Influencer
    {
        return DB::transaction(function () use ($influencer, $payload, $actor): Influencer {
            /** @var Influencer $locked */
            $locked = Influencer::query()->whereKey($influencer->id)->lockForUpdate()->firstOrFail();
            $this->assertLock($locked, (int) ($payload['lock_version'] ?? 0));

            $before = $this->auditPayload($locked->load(['inventories', 'advertisingMedia']));
            $locked->display_name = $this->assertDisplayName(
                (string) ($payload['display_name'] ?? $locked->display_name),
            );
            if (array_key_exists('is_active', $payload)) {
                $locked->is_active = (bool) $payload['is_active'];
            }
            $locked->lock_version = $locked->lock_version + 1;
            $locked->save();

            if (array_key_exists('inventory_ids', $payload)) {
                $locked->inventories()->sync($this->assertInventoryIds($payload['inventory_ids'] ?? []));
            }
            if (array_key_exists('advertising_medium_ids', $payload)) {
                $locked->advertisingMedia()->sync(
                    $this->assertSocialMediumIds($payload['advertising_medium_ids'] ?? []),
                );
            }

            $fresh = $locked->fresh(['inventories', 'advertisingMedia']) ?? $locked;
            $this->audit->record($fresh, 'influencer.updated', $actor, $before, $this->auditPayload($fresh));

            return $fresh;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function deactivate(Influencer $influencer, array $payload, User $actor): Influencer
    {
        $payload['is_active'] = false;

        return $this->update($influencer, $payload, $actor);
    }

    private function assertDisplayName(string $name): string
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 255) {
            throw ValidationException::withMessages([
                'display_name' => 'Anzeigename ist erforderlich (max. 255 Zeichen).',
            ]);
        }

        return $name;
    }

    /**
     * @param  mixed  $ids
     * @return list<int>
     */
    private function assertInventoryIds(mixed $ids): array
    {
        if (! is_array($ids)) {
            throw ValidationException::withMessages([
                'inventory_ids' => 'Inventar-Zuordnungen müssen eine Liste sein.',
            ]);
        }
        $normalized = array_values(array_unique(array_map('intval', $ids)));
        if ($normalized === []) {
            return [];
        }
        $found = Inventory::query()->whereIn('id', $normalized)->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (count($found) !== count($normalized)) {
            throw ValidationException::withMessages([
                'inventory_ids' => 'Mindestens ein Inventar ist unbekannt.',
            ]);
        }

        return $normalized;
    }

    /**
     * @param  mixed  $ids
     * @return list<int>
     */
    private function assertSocialMediumIds(mixed $ids): array
    {
        if (! is_array($ids)) {
            throw ValidationException::withMessages([
                'advertising_medium_ids' => 'Werbemittel-Zuordnungen müssen eine Liste sein.',
            ]);
        }
        $normalized = array_values(array_unique(array_map('intval', $ids)));
        if ($normalized === []) {
            return [];
        }
        $found = AdvertisingMedium::query()
            ->whereIn('id', $normalized)
            ->whereHas('category', fn ($q) => $q->where('key', CanonicalAdvertisingCategories::SOCIAL_ONLINE))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
        if (count($found) !== count($normalized)) {
            throw ValidationException::withMessages([
                'advertising_medium_ids' => 'Nur Social-Online-Werbemittel dürfen zugeordnet werden.',
            ]);
        }

        return $normalized;
    }

    private function assertLock(Influencer $influencer, int $clientLock): void
    {
        if ($clientLock !== (int) $influencer->lock_version) {
            throw ValidationException::withMessages([
                'lock_version' => 'Der Datensatz wurde zwischenzeitlich geändert. Bitte neu laden.',
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(Influencer $influencer): array
    {
        return [
            'id' => $influencer->id,
            'display_name' => $influencer->display_name,
            'is_active' => $influencer->is_active,
            'lock_version' => $influencer->lock_version,
            'inventory_ids' => $influencer->inventories->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            'advertising_medium_ids' => $influencer->advertisingMedia->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
        ];
    }
}
