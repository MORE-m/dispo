<?php

namespace App\Services\Calculation\SocialMedia;

use App\Enums\SocialAddonKey;
use App\Enums\SocialAddonState;
use App\Models\CalculationPosition;
use App\Models\SocialAddonPolicy;
use App\Services\Calculation\Decimal;
use Illuminate\Validation\ValidationException;

/**
 * SOCIAL-CONFIG-01: Sichtbarkeit/Pflicht der Social-Zusatzbereiche (Booster, Influencer-Unterpositionen,
 * Zusatzkostenarten) – Auflösung und serverseitige Validierung.
 *
 * Auflösungsreihenfolge je Zusatzbereich (spezifischste Ebene gewinnt):
 *   1. Medium × Inventar × Leistungsart
 *   2. Medium × Leistungsart
 *   3. Medium × Inventar
 *   4. Medium (Default je Social-Medium)
 *   5. kompatibler Default: optional (Verhalten wie bisher)
 *
 * Mehrere Leistungsarten in einer Position: stärkster Zustand gewinnt
 * (Pflicht > Optional > Ausgeblendet; "ausgeblendet" nur, wenn alle ausgeblendet sind).
 *
 * Berührt die Berechnung (SocialMediaEngine) nicht.
 */
final class SocialAddonPolicyService
{
    /**
     * Effektive Zustände ohne Leistungsart-Bezug (Medium + optional Inventar).
     *
     * @return array<string, string> addon_key => state
     */
    public function resolveDefault(int $mediumId, ?int $inventoryId): array
    {
        return $this->resolveScope($this->loadPolicies($mediumId, $inventoryId), $inventoryId, null);
    }

    /**
     * @param  list<int>  $serviceTypeIds
     * @return array<int, array<string, string>> service_type_id => addon_key => state
     */
    public function resolveByServiceType(int $mediumId, ?int $inventoryId, array $serviceTypeIds): array
    {
        $policies = $this->loadPolicies($mediumId, $inventoryId);
        $out = [];
        foreach (array_values(array_unique($serviceTypeIds)) as $typeId) {
            $out[$typeId] = $this->resolveScope($policies, $inventoryId, $typeId);
        }

        return $out;
    }

    /**
     * Zusammengeführter Zustand einer Position.
     *
     * @param  list<int>  $serviceTypeIds
     * @return array<string, string>
     */
    public function resolveForPosition(int $mediumId, ?int $inventoryId, array $serviceTypeIds): array
    {
        $serviceTypeIds = array_values(array_unique(array_filter($serviceTypeIds, static fn (int $id): bool => $id > 0)));
        if ($serviceTypeIds === []) {
            return $this->resolveDefault($mediumId, $inventoryId);
        }

        return self::combine(array_values($this->resolveByServiceType($mediumId, $inventoryId, $serviceTypeIds)));
    }

    /**
     * @param  list<array<string, string>>  $sets
     * @return array<string, string>
     */
    public static function combine(array $sets): array
    {
        $out = [];
        foreach (SocialAddonKey::cases() as $addon) {
            $best = null;
            foreach ($sets as $set) {
                $state = SocialAddonState::tryFrom((string) ($set[$addon->value] ?? '')) ?? SocialAddonState::default();
                if ($best === null || $state->strength() > $best->strength()) {
                    $best = $state;
                }
            }
            $out[$addon->value] = ($best ?? SocialAddonState::default())->value;
        }

        return $out;
    }

    /**
     * SOCIAL-V2: Booster-Policy je Leistungszeile (nicht positionsweit kombinieren).
     *
     * @param  array<int, array<string, string>>  $byServiceType
     * @param  list<SocialMediaLineInput>  $lines
     * @param  array<string, array{amount: string, has_extra: bool}>|null  $existingByClientKey  client_key => gespeicherter Line-Booster
     *
     * @throws ValidationException
     */
    public function assertLineBoostersAllowed(
        array $byServiceType,
        array $lines,
        ?array $existingByClientKey,
        string $prefix,
    ): void {
        $errors = [];
        $defaultState = SocialAddonState::default();

        foreach ($lines as $index => $line) {
            $typeId = (int) ($line->serviceTypeId ?? 0);
            $state = SocialAddonState::tryFrom(
                (string) ($byServiceType[$typeId][SocialAddonKey::Booster->value] ?? $defaultState->value),
            ) ?? $defaultState;

            $amountPositive = Decimal::cmp($line->boosterAmount, '0') > 0;
            $hasContent = $amountPositive
                || ($line->boosterStartsOn !== null && $line->boosterStartsOn !== '')
                || ($line->boosterEndsOn !== null && $line->boosterEndsOn !== '')
                || ($line->boosterPlanningNotes !== null && trim($line->boosterPlanningNotes) !== '');

            $stored = $existingByClientKey[$line->clientKey] ?? null;
            $storedHasContent = $stored !== null && (
                Decimal::cmp($stored['amount'], '0') > 0 || $stored['has_extra']
            );
            $isExistingUnchangedLine = $existingByClientKey !== null && array_key_exists($line->clientKey, $existingByClientKey);

            $field = "{$prefix}.social_lines.{$index}.booster_amount";

            if ($state === SocialAddonState::Hidden && $hasContent && ! $storedHasContent) {
                $errors[$field] = 'Booster ist für diese Leistungsart nicht vorgesehen und kann nicht neu erfasst werden.';

                continue;
            }

            if ($state === SocialAddonState::Required && ! $amountPositive) {
                // Bestandsschutz nur für unveränderte historische Zeilen ohne Booster – nicht für neue Lines.
                if ($isExistingUnchangedLine && ! $storedHasContent) {
                    continue;
                }
                $errors[$field] = 'Booster ist für diese Leistungsart Pflicht (Betrag größer 0 erforderlich).';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Serverseitige Prüfung unzulässiger Kombinationen.
     *
     * - Ausgeblendet: nichts Neues erlaubt; bereits gespeicherte Bestände (bestehende Position)
     *   dürfen bestehen bleiben, aber nicht anwachsen (Zusatzkosten werden nie still verworfen).
     * - Pflicht: neue Positionen brauchen den Bereich; bestehende Positionen nur, wenn sie ihn bereits
     *   enthalten (keine rückwirkende Pflicht für historische Positionen).
     *
     * @param  array<string, string>  $effective
     * @param  array<string, int>  $payloadCounts
     * @param  array<string, int>|null  $existingCounts  null = neue Position
     *
     * @throws ValidationException
     */
    public function assertPayloadAllowed(
        array $effective,
        array $payloadCounts,
        ?array $existingCounts,
        string $prefix,
        bool $boosterAmountPositive,
    ): void {
        $errors = [];

        foreach (SocialAddonKey::cases() as $addon) {
            $state = SocialAddonState::tryFrom((string) ($effective[$addon->value] ?? '')) ?? SocialAddonState::default();
            $count = (int) ($payloadCounts[$addon->value] ?? 0);
            $stored = $existingCounts === null ? 0 : (int) ($existingCounts[$addon->value] ?? 0);
            $field = $this->errorField($prefix, $addon);

            if ($state === SocialAddonState::Hidden && $count > $stored) {
                $errors[$field] = sprintf(
                    '%s ist für diese Social-Konfiguration nicht vorgesehen und kann nicht neu erfasst werden.',
                    $addon->label(),
                );

                continue;
            }

            if ($state !== SocialAddonState::Required) {
                continue;
            }

            if ($existingCounts !== null && $stored === 0) {
                continue;
            }

            if ($addon === SocialAddonKey::Booster) {
                if (! $boosterAmountPositive) {
                    $errors[$field] = 'Booster ist für diese Social-Konfiguration Pflicht (Betrag größer 0 erforderlich).';
                }

                continue;
            }

            if ($count === 0) {
                $errors[$field] = sprintf('%s ist für diese Social-Konfiguration Pflicht.', $addon->label());
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @param  list<SocialMediaGroupInput>  $groups
     * @param  list<array<string, mixed>>  $productionLines
     * @return array<string, int>
     */
    public static function payloadCounts(SocialMediaBoosterInput $booster, array $groups, array $productionLines): array
    {
        $counts = array_fill_keys(SocialAddonKey::values(), 0);
        $counts[SocialAddonKey::Booster->value] = self::boosterHasContent(
            $booster->amount,
            $booster->startsOn,
            $booster->endsOn,
            $booster->planningNotes,
        ) ? 1 : 0;
        $counts[SocialAddonKey::InfluencerGroups->value] = count($groups);
        foreach ($productionLines as $line) {
            $key = (string) ($line['production_type'] ?? '');
            if (array_key_exists($key, $counts)) {
                $counts[$key]++;
            }
        }

        return $counts;
    }

    /**
     * @return array<string, int>
     */
    public static function storedCounts(CalculationPosition $position): array
    {
        $counts = array_fill_keys(SocialAddonKey::values(), 0);
        $position->loadMissing(['socialBooster', 'socialGroups', 'productionLines']);

        $booster = $position->socialBooster;
        if ($booster !== null && self::boosterHasContent(
            (string) $booster->amount,
            $booster->starts_on?->toDateString(),
            $booster->ends_on?->toDateString(),
            $booster->planning_notes,
        )) {
            $counts[SocialAddonKey::Booster->value] = 1;
        }
        $counts[SocialAddonKey::InfluencerGroups->value] = $position->socialGroups->count();
        foreach ($position->productionLines as $line) {
            $key = (string) $line->production_type;
            if (array_key_exists($key, $counts)) {
                $counts[$key]++;
            }
        }

        return $counts;
    }

    private static function boosterHasContent(string $amount, ?string $startsOn, ?string $endsOn, ?string $notes): bool
    {
        return Decimal::cmp($amount === '' ? '0' : $amount, '0') > 0
            || ($startsOn !== null && $startsOn !== '')
            || ($endsOn !== null && $endsOn !== '')
            || ($notes !== null && trim($notes) !== '');
    }

    private function errorField(string $prefix, SocialAddonKey $addon): string
    {
        return match ($addon) {
            SocialAddonKey::Booster => "{$prefix}.social_booster.amount",
            SocialAddonKey::InfluencerGroups => "{$prefix}.social_groups",
            default => "{$prefix}.production_lines",
        };
    }

    /**
     * @return array<int, SocialAddonPolicy>
     */
    private function loadPolicies(int $mediumId, ?int $inventoryId): array
    {
        return SocialAddonPolicy::query()
            ->where('advertising_medium_id', $mediumId)
            ->where(function ($query) use ($inventoryId): void {
                $query->whereNull('inventory_id');
                if ($inventoryId !== null && $inventoryId > 0) {
                    $query->orWhere('inventory_id', $inventoryId);
                }
            })
            ->get()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, SocialAddonPolicy>  $policies
     * @return array<string, string>
     */
    private function resolveScope(array $policies, ?int $inventoryId, ?int $serviceTypeId): array
    {
        $inventoryId = $inventoryId !== null && $inventoryId > 0 ? $inventoryId : null;
        $out = [];

        foreach (SocialAddonKey::cases() as $addon) {
            $candidates = [];
            if ($serviceTypeId !== null) {
                $candidates[] = [$inventoryId, $serviceTypeId];
                $candidates[] = [null, $serviceTypeId];
            }
            $candidates[] = [$inventoryId, null];
            $candidates[] = [null, null];

            $state = SocialAddonState::default();
            foreach ($candidates as [$candInventory, $candType]) {
                $hit = $this->find($policies, $addon, $candInventory, $candType);
                if ($hit !== null) {
                    $state = $hit->state;
                    break;
                }
            }
            $out[$addon->value] = $state->value;
        }

        return $out;
    }

    /**
     * @param  array<int, SocialAddonPolicy>  $policies
     */
    private function find(array $policies, SocialAddonKey $addon, ?int $inventoryId, ?int $serviceTypeId): ?SocialAddonPolicy
    {
        foreach ($policies as $policy) {
            if ($policy->addon_key === $addon
                && ($policy->inventory_id === null ? null : (int) $policy->inventory_id) === $inventoryId
                && ($policy->social_service_type_id === null ? null : (int) $policy->social_service_type_id) === $serviceTypeId
            ) {
                return $policy;
            }
        }

        return null;
    }
}
