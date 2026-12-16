<?php

namespace App\Services\Social\Admin;

use App\Enums\PriceListStatus;
use App\Models\AdvertisingMedium;
use App\Models\Influencer;
use App\Models\Inventory;
use App\Models\InventoryMediumRule;
use App\Models\SocialBoosterPriceList;
use App\Models\SocialServiceType;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Calculation\Decimal;
use App\Support\Advertising\CanonicalAdvertisingCategories;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * SOCIAL-CONFIG-02: Admin-Lifecycle der Booster-Standardbeträge (Entwurf → aktiv → archiviert),
 * analog SocialPriceListAdminWriter. Es werden keine Beträge vorbelegt.
 *
 * Scope: Inventar × Medium × optional Leistungsart × Jahr; Revisionen je Scope.
 * Betrag = einmaliger Booster-Gesamtbetrag je Position (nicht je Tag/Einheit).
 */
final class SocialBoosterPriceListAdminWriter
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function createDraft(array $payload, User $actor): SocialBoosterPriceList
    {
        return DB::transaction(function () use ($payload, $actor): SocialBoosterPriceList {
            $medium = $this->assertSocialMedium((int) ($payload['advertising_medium_id'] ?? 0));
            $inventory = $this->assertInventory((int) ($payload['inventory_id'] ?? 0), $medium);
            $type = $this->assertServiceType($payload['social_service_type_id'] ?? null, $medium);
            $influencerId = $this->assertOptionalInfluencerId(
                $payload['influencer_id'] ?? null,
                (int) $inventory->id,
                (int) $medium->id,
            );
            $year = $this->assertYear($payload['year'] ?? null);
            $name = $this->assertName((string) ($payload['name'] ?? ''));
            $amount = $this->assertAmount($payload['amount'] ?? null);

            $scopeKey = SocialBoosterPriceList::scopeKeyFor(
                (int) $inventory->id,
                (int) $medium->id,
                $type?->id !== null ? (int) $type->id : null,
                $year,
                $influencerId,
            );
            $this->lockScope($scopeKey);

            $revision = (int) (SocialBoosterPriceList::query()
                ->where('scope_key', $scopeKey)
                ->max('revision_number') ?? 0) + 1;

            $list = SocialBoosterPriceList::query()->create([
                'inventory_id' => $inventory->id,
                'advertising_medium_id' => $medium->id,
                'social_service_type_id' => $type?->id,
                'influencer_id' => $influencerId,
                'influencer_scope_id' => SocialBoosterPriceList::influencerScopeId($influencerId),
                'year' => $year,
                'name' => $name,
                'version' => (string) $revision,
                'revision_number' => $revision,
                'lock_version' => 1,
                'status' => PriceListStatus::Draft,
                'amount' => $amount,
                'scope_key' => $scopeKey,
            ]);

            $this->audit->record($list, 'social_booster_price_list.created', $actor, null, $this->auditPayload($list));

            return $list;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function updateDraft(SocialBoosterPriceList $list, array $payload, User $actor): SocialBoosterPriceList
    {
        return DB::transaction(function () use ($list, $payload, $actor): SocialBoosterPriceList {
            $this->lockScope((string) $list->scope_key);
            /** @var SocialBoosterPriceList $locked */
            $locked = SocialBoosterPriceList::query()->whereKey($list->id)->lockForUpdate()->firstOrFail();
            $this->assertLock($locked, (int) ($payload['lock_version'] ?? 0));
            $this->assertDraft($locked);

            $before = $this->auditPayload($locked);
            $locked->name = $this->assertName((string) ($payload['name'] ?? $locked->name));
            $locked->amount = $this->assertAmount($payload['amount'] ?? $locked->amount);
            $locked->lock_version = $locked->lock_version + 1;
            $locked->save();

            $this->audit->record($locked, 'social_booster_price_list.updated', $actor, $before, $this->auditPayload($locked));

            return $locked;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function activate(SocialBoosterPriceList $list, array $payload, User $actor): SocialBoosterPriceList
    {
        return DB::transaction(function () use ($list, $payload, $actor): SocialBoosterPriceList {
            $this->lockScope((string) $list->scope_key);

            /** @var SocialBoosterPriceList $locked */
            $locked = SocialBoosterPriceList::query()->whereKey($list->id)->lockForUpdate()->firstOrFail();
            $this->assertLock($locked, (int) ($payload['lock_version'] ?? 0));
            $this->assertDraft($locked);

            $predecessors = SocialBoosterPriceList::query()
                ->where('scope_key', $locked->scope_key)
                ->where('status', PriceListStatus::Active->value)
                ->where('id', '!=', $locked->id)
                ->lockForUpdate()
                ->get();

            foreach ($predecessors as $predecessor) {
                $predecessor->status = PriceListStatus::Archived;
                $predecessor->archived_at = Carbon::now();
                $predecessor->lock_version = $predecessor->lock_version + 1;
                $predecessor->save();
            }

            $before = $this->auditPayload($locked);
            $locked->status = PriceListStatus::Active;
            $locked->published_at = Carbon::now();
            $locked->archived_at = null;
            $locked->lock_version = $locked->lock_version + 1;
            $locked->save();

            $this->audit->record($locked, 'social_booster_price_list.activated', $actor, $before, $this->auditPayload($locked));

            return $locked;
        });
    }

    private function lockScope(string $scopeKey): void
    {
        SocialBoosterPriceList::query()
            ->where('scope_key', $scopeKey)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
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
                'advertising_medium_id' => 'Booster-Standardbeträge gelten nur für Social-Online-Werbemittel.',
            ]);
        }

        return $medium;
    }

    private function assertInventory(int $id, AdvertisingMedium $medium): Inventory
    {
        $inventory = Inventory::query()->find($id);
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

    private function assertOptionalInfluencerId(mixed $raw, int $inventoryId, int $mediumId): ?int
    {
        if ($raw === null || $raw === '' || (int) $raw === 0) {
            return null;
        }

        $id = (int) $raw;
        /** @var Influencer|null $influencer */
        $influencer = Influencer::query()->whereKey($id)->first();
        if ($influencer === null || ! $influencer->is_active) {
            throw ValidationException::withMessages([
                'influencer_id' => 'Influencer ist unbekannt oder nicht aktiv.',
            ]);
        }

        $assignedInventory = $influencer->inventories()->whereKey($inventoryId)->exists();
        $assignedMedium = $influencer->advertisingMedia()->whereKey($mediumId)->exists();
        if (! $assignedInventory || ! $assignedMedium) {
            throw ValidationException::withMessages([
                'influencer_id' => 'Influencer ist für dieses Inventar bzw. Werbemittel nicht zugeordnet.',
            ]);
        }

        return $id;
    }

    private function assertYear(mixed $raw): int
    {
        $year = is_numeric($raw) ? (int) $raw : 0;
        if ($year < 2000 || $year > 2100) {
            throw ValidationException::withMessages([
                'year' => 'Preisjahr ist ungültig.',
            ]);
        }

        return $year;
    }

    private function assertName(string $raw): string
    {
        $name = trim($raw);
        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => 'Name ist erforderlich.',
            ]);
        }

        return $name;
    }

    /**
     * @return numeric-string
     */
    private function assertAmount(mixed $raw): string
    {
        $normalized = str_replace(',', '.', trim((string) $raw));
        if ($normalized === '' || preg_match('/^\d+(?:\.\d{1,2})?$/', $normalized) !== 1) {
            throw ValidationException::withMessages([
                'amount' => 'Booster-Betrag muss numerisch sein (max. 2 Nachkommastellen).',
            ]);
        }
        $value = Decimal::of($normalized);
        if (Decimal::cmp($value, '0') <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Booster-Betrag muss größer als 0 sein.',
            ]);
        }

        return Decimal::roundMoney($value);
    }

    private function assertDraft(SocialBoosterPriceList $list): void
    {
        if ($list->status !== PriceListStatus::Draft) {
            throw ValidationException::withMessages([
                'status' => 'Nur Entwürfe können bearbeitet oder aktiviert werden.',
            ]);
        }
    }

    private function assertLock(SocialBoosterPriceList $list, int $clientLock): void
    {
        if ($clientLock !== (int) $list->lock_version) {
            throw ValidationException::withMessages([
                'lock_version' => 'Der Booster-Standardbetrag wurde zwischenzeitlich geändert. Bitte neu laden.',
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(SocialBoosterPriceList $list): array
    {
        return [
            'id' => $list->id,
            'inventory_id' => $list->inventory_id,
            'advertising_medium_id' => $list->advertising_medium_id,
            'social_service_type_id' => $list->social_service_type_id,
            'influencer_id' => $list->influencer_id,
            'influencer_scope_id' => $list->influencer_scope_id,
            'year' => $list->year,
            'revision_number' => $list->revision_number,
            'status' => $list->status->value,
            'amount' => (string) $list->amount,
            'lock_version' => $list->lock_version,
        ];
    }
}
