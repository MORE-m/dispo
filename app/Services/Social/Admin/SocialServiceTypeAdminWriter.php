<?php

namespace App\Services\Social\Admin;

use App\Enums\SocialServiceUnit;
use App\Models\AdvertisingMedium;
use App\Models\SocialServiceType;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\Advertising\CanonicalAdvertisingCategories;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * WP-P2-03 / S02: Admin-Lifecycle für Social-Leistungsarten (kein Hard Delete).
 */
final class SocialServiceTypeAdminWriter
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(array $payload, User $actor): SocialServiceType
    {
        return DB::transaction(function () use ($payload, $actor): SocialServiceType {
            $medium = $this->assertSocialMedium((int) ($payload['advertising_medium_id'] ?? 0));
            $code = $this->assertCode((string) ($payload['code'] ?? ''));
            $name = $this->assertName((string) ($payload['name'] ?? ''));
            $unit = $this->assertUnit($payload['unit'] ?? SocialServiceUnit::Piece->value);

            if (SocialServiceType::query()->where('code', $code)->exists()) {
                throw ValidationException::withMessages([
                    'code' => 'Der Schlüssel der Leistungsart ist bereits vergeben.',
                ]);
            }

            $type = SocialServiceType::query()->create([
                'code' => $code,
                'name' => $name,
                'description' => $this->nullableString($payload['description'] ?? null),
                'advertising_medium_id' => $medium->id,
                'unit' => $unit->value,
                'sort' => (int) ($payload['sort'] ?? 0),
                'is_active' => (bool) ($payload['is_active'] ?? true),
                'lock_version' => 1,
            ]);

            $this->audit->record($type, 'social_service_type.created', $actor, null, $this->auditPayload($type));

            return $type->fresh(['advertisingMedium']) ?? $type;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(SocialServiceType $type, array $payload, User $actor): SocialServiceType
    {
        return DB::transaction(function () use ($type, $payload, $actor): SocialServiceType {
            /** @var SocialServiceType $locked */
            $locked = SocialServiceType::query()->whereKey($type->id)->lockForUpdate()->firstOrFail();
            $this->assertLock($locked, (int) ($payload['lock_version'] ?? 0));

            if (array_key_exists('code', $payload) && (string) $payload['code'] !== $locked->code) {
                throw ValidationException::withMessages([
                    'code' => 'Der natürliche Schlüssel einer Leistungsart darf nicht geändert werden.',
                ]);
            }
            if (array_key_exists('advertising_medium_id', $payload)
                && (int) $payload['advertising_medium_id'] !== (int) $locked->advertising_medium_id
            ) {
                throw ValidationException::withMessages([
                    'advertising_medium_id' => 'Die Medium-Zuordnung einer Leistungsart darf nicht geändert werden.',
                ]);
            }

            $before = $this->auditPayload($locked);
            $locked->name = $this->assertName((string) ($payload['name'] ?? $locked->name));
            $locked->description = array_key_exists('description', $payload)
                ? $this->nullableString($payload['description'])
                : $locked->description;
            $locked->unit = $this->assertUnit($payload['unit'] ?? $locked->unit->value);
            $locked->sort = (int) ($payload['sort'] ?? $locked->sort);
            if (array_key_exists('is_active', $payload)) {
                $locked->is_active = (bool) $payload['is_active'];
            }
            $locked->lock_version = $locked->lock_version + 1;
            $locked->save();

            $fresh = $locked->fresh(['advertisingMedium']) ?? $locked;
            $this->audit->record($fresh, 'social_service_type.updated', $actor, $before, $this->auditPayload($fresh));

            return $fresh;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function deactivate(SocialServiceType $type, array $payload, User $actor): SocialServiceType
    {
        $payload['is_active'] = false;

        return $this->update($type, $payload, $actor);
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
                'advertising_medium_id' => 'Leistungsarten dürfen nur Social-Online-Werbemitteln zugeordnet werden.',
            ]);
        }

        return $medium;
    }

    private function assertCode(string $raw): string
    {
        $code = Str::lower(trim($raw));
        if ($code === '' || preg_match('/^[a-z][a-z0-9_]{1,63}$/', $code) !== 1) {
            throw ValidationException::withMessages([
                'code' => 'Schlüssel muss mit einem Buchstaben beginnen und darf nur a-z, 0-9 und _ enthalten.',
            ]);
        }

        return $code;
    }

    private function assertName(string $raw): string
    {
        $name = trim($raw);
        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => 'Anzeigename ist erforderlich.',
            ]);
        }

        return $name;
    }

    private function assertUnit(mixed $raw): SocialServiceUnit
    {
        $unit = is_string($raw) ? SocialServiceUnit::tryFrom($raw) : null;
        if ($unit === null) {
            throw ValidationException::withMessages([
                'unit' => 'Unbekannte Einheit.',
            ]);
        }

        return $unit;
    }

    private function assertLock(SocialServiceType $type, int $clientLock): void
    {
        if ($clientLock !== (int) $type->lock_version) {
            throw ValidationException::withMessages([
                'lock_version' => 'Die Leistungsart wurde zwischenzeitlich geändert. Bitte neu laden.',
            ]);
        }
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(SocialServiceType $type): array
    {
        return [
            'id' => $type->id,
            'code' => $type->code,
            'name' => $type->name,
            'advertising_medium_id' => $type->advertising_medium_id,
            'unit' => $type->unit->value,
            'sort' => $type->sort,
            'is_active' => $type->is_active,
            'lock_version' => $type->lock_version,
        ];
    }
}
