<?php

namespace App\Services\Social\Admin;

use App\Enums\SocialAddonKey;
use App\Enums\SocialAddonState;
use App\Models\AdvertisingMedium;
use App\Models\Inventory;
use App\Models\InventoryMediumRule;
use App\Models\SocialAddonPolicy;
use App\Models\SocialServiceType;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\Advertising\CanonicalAdvertisingCategories;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * SOCIAL-CONFIG-01: Admin-Pflege der Social-Zusatzbereiche (hidden | optional | required | erben).
 *
 * "Erben" (state = inherit) entfernt den Konfigurationssatz; die nächstallgemeinere Ebene gilt.
 * Wirkt nur auf neue Eingaben im Kalkulator; gespeicherte Kalkulationen/Dispos bleiben unverändert.
 */
final class SocialAddonPolicyAdminWriter
{
    public const INHERIT = 'inherit';

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function save(array $payload, User $actor): ?SocialAddonPolicy
    {
        return DB::transaction(function () use ($payload, $actor): ?SocialAddonPolicy {
            $medium = $this->assertSocialMedium((int) ($payload['advertising_medium_id'] ?? 0));
            $inventory = $this->assertInventory($payload['inventory_id'] ?? null, $medium);
            $type = $this->assertServiceType($payload['social_service_type_id'] ?? null, $medium);
            $addon = $this->assertAddon($payload['addon_key'] ?? null);
            $rawState = is_string($payload['state'] ?? null) ? $payload['state'] : '';

            $scopeKey = SocialAddonPolicy::scopeKeyFor(
                (int) $medium->id,
                $inventory?->id !== null ? (int) $inventory->id : null,
                $type?->id !== null ? (int) $type->id : null,
                $addon,
            );

            /** @var SocialAddonPolicy|null $existing */
            $existing = SocialAddonPolicy::query()->where('scope_key', $scopeKey)->lockForUpdate()->first();

            if ($rawState === self::INHERIT) {
                if ($existing !== null) {
                    $before = $this->auditPayload($existing);
                    $this->audit->record($existing, 'social_addon_policy.removed', $actor, $before, null);
                    $existing->delete();
                }

                return null;
            }

            $state = SocialAddonState::tryFrom($rawState);
            if ($state === null) {
                throw ValidationException::withMessages([
                    'state' => 'Zustand muss „Ausgeblendet“, „Optional“, „Pflicht“ oder „Erben“ sein.',
                ]);
            }

            if ($existing === null) {
                $policy = SocialAddonPolicy::query()->create([
                    'advertising_medium_id' => $medium->id,
                    'inventory_id' => $inventory?->id,
                    'social_service_type_id' => $type?->id,
                    'addon_key' => $addon,
                    'state' => $state,
                    'scope_key' => $scopeKey,
                    'lock_version' => 1,
                ]);
                $this->audit->record($policy, 'social_addon_policy.created', $actor, null, $this->auditPayload($policy));

                return $policy;
            }

            $before = $this->auditPayload($existing);
            $existing->state = $state;
            $existing->lock_version = $existing->lock_version + 1;
            $existing->save();
            $this->audit->record($existing, 'social_addon_policy.updated', $actor, $before, $this->auditPayload($existing));

            return $existing;
        });
    }

    private function assertSocialMedium(int $id): AdvertisingMedium
    {
        $medium = AdvertisingMedium::query()->with('category')->find($id);
        if ($medium === null || $medium->category === null) {
            throw ValidationException::withMessages([
                'advertising_medium_id' => 'Social-Werbemittel ist unbekannt.',
            ]);
        }
        if ($medium->category->key !== CanonicalAdvertisingCategories::SOCIAL_ONLINE) {
            throw ValidationException::withMessages([
                'advertising_medium_id' => 'Zusatzbereiche gelten nur für Social-Online-Werbemittel.',
            ]);
        }

        return $medium;
    }

    private function assertInventory(mixed $raw, AdvertisingMedium $medium): ?Inventory
    {
        if ($raw === null || $raw === '' || (int) $raw === 0) {
            return null;
        }

        $inventory = Inventory::query()->find((int) $raw);
        if ($inventory === null) {
            throw ValidationException::withMessages([
                'inventory_id' => 'Inventar ist unbekannt.',
            ]);
        }

        $hasRule = InventoryMediumRule::query()
            ->where('inventory_id', $inventory->id)
            ->where('advertising_medium_id', $medium->id)
            ->exists();
        if (! $hasRule) {
            throw ValidationException::withMessages([
                'inventory_id' => 'Für dieses Inventar existiert keine Kombination mit diesem Werbemittel.',
            ]);
        }

        return $inventory;
    }

    private function assertServiceType(mixed $raw, AdvertisingMedium $medium): ?SocialServiceType
    {
        if ($raw === null || $raw === '' || (int) $raw === 0) {
            return null;
        }

        $type = SocialServiceType::query()->find((int) $raw);
        if ($type === null || (int) $type->advertising_medium_id !== (int) $medium->id) {
            throw ValidationException::withMessages([
                'social_service_type_id' => 'Leistungsart ist unbekannt oder gehört nicht zu diesem Werbemittel.',
            ]);
        }

        return $type;
    }

    private function assertAddon(mixed $raw): SocialAddonKey
    {
        $addon = is_string($raw) ? SocialAddonKey::tryFrom($raw) : null;
        if ($addon === null) {
            throw ValidationException::withMessages([
                'addon_key' => 'Zusatzbereich ist unbekannt.',
            ]);
        }

        return $addon;
    }

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(SocialAddonPolicy $policy): array
    {
        return [
            'id' => $policy->id,
            'advertising_medium_id' => $policy->advertising_medium_id,
            'inventory_id' => $policy->inventory_id,
            'social_service_type_id' => $policy->social_service_type_id,
            'addon_key' => $policy->addon_key->value,
            'state' => $policy->state->value,
            'lock_version' => $policy->lock_version,
        ];
    }
}
