<?php

namespace App\Services\Social\Admin;

use App\Enums\PriceListStatus;
use App\Models\Inventory;
use App\Models\SocialPriceList;
use App\Models\SocialServiceType;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Calculation\Decimal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * WP-P2-03: Admin-Lifecycle Social-Standardpreise (Familie social, analog Produktion).
 *
 * Natürlicher Schlüssel: inventory × service_type × year × revision.
 */
final class SocialPriceListAdminWriter
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function createDraft(array $payload, User $actor): SocialPriceList
    {
        return DB::transaction(function () use ($payload, $actor): SocialPriceList {
            $inventory = $this->assertInventory((int) ($payload['inventory_id'] ?? 0));
            $serviceType = $this->assertServiceType((int) ($payload['social_service_type_id'] ?? 0));
            $year = $this->assertYear($payload['year'] ?? null);
            $name = $this->assertName((string) ($payload['name'] ?? ''));
            $unitPrice = $this->assertUnitPrice($payload['unit_price'] ?? null);

            $this->lockScope((int) $inventory->id, (int) $serviceType->id, $year);
            $revision = (int) (SocialPriceList::query()
                ->where('inventory_id', $inventory->id)
                ->where('social_service_type_id', $serviceType->id)
                ->where('year', $year)
                ->max('revision_number') ?? 0) + 1;

            $list = SocialPriceList::query()->create([
                'inventory_id' => $inventory->id,
                'advertising_medium_id' => $serviceType->advertising_medium_id,
                'social_service_type_id' => $serviceType->id,
                'year' => $year,
                'name' => $name,
                'version' => (string) $revision,
                'revision_number' => $revision,
                'lock_version' => 1,
                'status' => PriceListStatus::Draft,
                'unit' => $serviceType->unit->value,
                'unit_price' => $unitPrice,
            ]);

            $this->audit->record($list, 'social_price_list.created', $actor, null, $this->auditPayload($list));

            return $list->fresh(['inventory', 'serviceType', 'advertisingMedium']) ?? $list;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function updateDraft(SocialPriceList $list, array $payload, User $actor): SocialPriceList
    {
        return DB::transaction(function () use ($list, $payload, $actor): SocialPriceList {
            $this->lockScope((int) $list->inventory_id, (int) $list->social_service_type_id, (int) $list->year);
            /** @var SocialPriceList $locked */
            $locked = SocialPriceList::query()->whereKey($list->id)->lockForUpdate()->firstOrFail();
            $this->assertLock($locked, (int) ($payload['lock_version'] ?? 0));
            $this->assertDraft($locked);

            $before = $this->auditPayload($locked);
            $locked->name = $this->assertName((string) ($payload['name'] ?? $locked->name));
            $locked->unit_price = $this->assertUnitPrice($payload['unit_price'] ?? $locked->unit_price);
            $locked->lock_version = $locked->lock_version + 1;
            $locked->save();

            $fresh = $locked->fresh(['inventory', 'serviceType', 'advertisingMedium']) ?? $locked;
            $this->audit->record($fresh, 'social_price_list.updated', $actor, $before, $this->auditPayload($fresh));

            return $fresh;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function activate(SocialPriceList $list, array $payload, User $actor): SocialPriceList
    {
        return DB::transaction(function () use ($list, $payload, $actor): SocialPriceList {
            $inventoryId = (int) $list->inventory_id;
            $serviceTypeId = (int) $list->social_service_type_id;
            $year = (int) $list->year;
            $this->lockScope($inventoryId, $serviceTypeId, $year);

            /** @var SocialPriceList $locked */
            $locked = SocialPriceList::query()->whereKey($list->id)->lockForUpdate()->firstOrFail();
            $this->assertLock($locked, (int) ($payload['lock_version'] ?? 0));
            $this->assertDraft($locked);

            $predecessors = SocialPriceList::query()
                ->where('inventory_id', $inventoryId)
                ->where('social_service_type_id', $serviceTypeId)
                ->where('year', $year)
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

            $fresh = $locked->fresh(['inventory', 'serviceType', 'advertisingMedium']) ?? $locked;
            $this->audit->record($fresh, 'social_price_list.activated', $actor, $before, $this->auditPayload($fresh));

            return $fresh;
        });
    }

    private function lockScope(int $inventoryId, int $serviceTypeId, int $year): void
    {
        SocialPriceList::query()
            ->where('inventory_id', $inventoryId)
            ->where('social_service_type_id', $serviceTypeId)
            ->where('year', $year)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    private function assertInventory(int $id): Inventory
    {
        $inventory = Inventory::query()->find($id);
        if ($inventory === null) {
            throw ValidationException::withMessages([
                'inventory_id' => 'Inventar ist unbekannt.',
            ]);
        }

        return $inventory;
    }

    private function assertServiceType(int $id): SocialServiceType
    {
        $type = SocialServiceType::query()->find($id);
        if ($type === null) {
            throw ValidationException::withMessages([
                'social_service_type_id' => 'Leistungsart ist unbekannt.',
            ]);
        }

        return $type;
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
    private function assertUnitPrice(mixed $raw): string
    {
        $normalized = str_replace(',', '.', trim((string) $raw));
        if ($normalized === '' || preg_match('/^\d+(?:\.\d{1,2})?$/', $normalized) !== 1) {
            throw ValidationException::withMessages([
                'unit_price' => 'Einzelpreis muss numerisch sein (max. 2 Nachkommastellen).',
            ]);
        }
        $value = Decimal::of($normalized);
        if (Decimal::cmp($value, '0') <= 0) {
            throw ValidationException::withMessages([
                'unit_price' => 'Einzelpreis muss größer als 0 sein.',
            ]);
        }

        return Decimal::roundMoney($value);
    }

    private function assertDraft(SocialPriceList $list): void
    {
        if ($list->status !== PriceListStatus::Draft) {
            throw ValidationException::withMessages([
                'status' => 'Nur Entwürfe können bearbeitet oder aktiviert werden.',
            ]);
        }
    }

    private function assertLock(SocialPriceList $list, int $clientLock): void
    {
        if ($clientLock !== (int) $list->lock_version) {
            throw ValidationException::withMessages([
                'lock_version' => 'Die Preisliste wurde zwischenzeitlich geändert. Bitte neu laden.',
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(SocialPriceList $list): array
    {
        return [
            'id' => $list->id,
            'inventory_id' => $list->inventory_id,
            'social_service_type_id' => $list->social_service_type_id,
            'year' => $list->year,
            'revision_number' => $list->revision_number,
            'status' => $list->status->value,
            'unit_price' => (string) $list->unit_price,
            'lock_version' => $list->lock_version,
        ];
    }
}
