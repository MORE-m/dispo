<?php

namespace App\Services\Calculation\SocialMedia;

use App\Enums\CalculationKind;
use App\Enums\CalculationMethodMode;
use App\Enums\EngineCapabilityStatus;
use App\Enums\PriceListStatus;
use App\Enums\PricingSettlementMode;
use App\Enums\ProductionType;
use App\Enums\SocialAddonKey;
use App\Enums\SocialAddonState;
use App\Enums\SocialBoosterModel;
use App\Enums\SocialPriceSource;
use App\Enums\SpotCalculationMethod;
use App\Models\AdvertisingMedium;
use App\Models\CalculationPosition;
use App\Models\CalculationPositionSocialBooster;
use App\Models\Influencer;
use App\Models\Inventory;
use App\Models\InventoryMediumRule;
use App\Models\SocialPriceList;
use App\Models\SocialServiceType;
use App\Services\Calculation\Decimal;
use App\Support\Calculation\CalculationMethodFreezeDescriptor;
use App\Support\Calculation\CalculationPositionMethodKeyNormalizer;
use App\Support\Calculation\EngineProfileRegistry;
use App\Support\InventoryMediumRule\InventoryMediumRuleOperativeContract;
use Illuminate\Validation\ValidationException;

/**
 * WP-P2-03: löst Social-Media-Payload-Positionen für den CalculationWriter auf.
 *
 * Server-autoritativ: Rabatt/AE für Medienpreis immer aus; Preisquelle und
 * Listen-Snapshots werden serverseitig gesetzt. Kein Medium-Code-Branching:
 * Berechtigung über kind=social_media und Methoden-Zuordnung.
 */
final class SocialMediaWriterPositionResolver
{
    public function __construct(
        private readonly SocialAddonPolicyService $addonPolicies = new SocialAddonPolicyService,
        private readonly SocialBoosterPricingService $boosterPricing = new SocialBoosterPricingService,
    ) {}

    public const METHOD_KEY = 'social_media';

    public const PAIR_NOT_RELEASED_MESSAGE = 'Kalkulationsart Social Media ist noch nicht freigegeben.';

    /**
     * @param  array<string, mixed>  $position
     */
    public static function payloadSignals(array $position): bool
    {
        $intent = (new CalculationPositionMethodKeyNormalizer)->normalize($position);

        return $intent['present'] && $intent['key'] === self::METHOD_KEY;
    }

    public static function isStored(?CalculationPosition $existing): bool
    {
        if ($existing === null) {
            return false;
        }

        return (string) ($existing->engine_profile_key ?? '') === EngineProfileRegistry::PROFILE_SOCIAL_MEDIA
            && (string) ($existing->calculation_method_key ?? '') === self::METHOD_KEY;
    }

    /**
     * @param  array<string, mixed>  $position
     */
    public static function isSocialMediaRequest(array $position, ?CalculationPosition $existing): bool
    {
        $intent = (new CalculationPositionMethodKeyNormalizer)->normalize($position);

        if ($intent['present']) {
            return $intent['key'] === self::METHOD_KEY;
        }

        return self::isStored($existing);
    }

    /**
     * @param  array<string, mixed>  $position
     * @return array<string, string>
     */
    public static function foreignFieldViolations(array $position): array
    {
        $errors = [];
        $message = 'Dieses Feld wird für Social Media nicht unterstützt.';

        foreach ([
            'components',
            'plan_rows',
            'time_ranges',
            'planner_entries',
            'oa_platform_allocations',
            'oa_targeting_selections',
            'free_price',
        ] as $key) {
            if ($key === 'free_price') {
                if (self::isFilled($position[$key] ?? null)) {
                    $errors[$key] = $message;
                }

                continue;
            }
            if (isset($position[$key]) && is_array($position[$key]) && $position[$key] !== []) {
                $errors[$key] = $message;
            }
        }

        foreach ([
            'basis_tkp',
            'impressions',
            'expected_price_list_id',
            'expected_oa_tkp_price_list_id',
            'component_calculation_strategy',
            'component_profile',
        ] as $key) {
            if (self::isFilled($position[$key] ?? null)) {
                $errors[$key] = $message;
            }
        }

        if (isset($position['total_spot_count']) && (int) $position['total_spot_count'] > 0) {
            $errors['total_spot_count'] = $message;
        }

        $mode = $position['pricing_settlement_mode'] ?? null;
        if (self::isFilled($mode) && (string) $mode !== PricingSettlementMode::Normal->value) {
            $errors['pricing_settlement_mode'] = $message;
        }

        if (self::isFilled($position['fixed_price_nn'] ?? null)) {
            $errors['fixed_price_nn'] = $message;
        }

        // SOC-005 / S07: Rabatt-/AE-Manipulation serverseitig abweisen.
        $discounts = $position['position_discounts'] ?? [];
        if (is_array($discounts) && $discounts !== []) {
            $errors['position_discounts'] = 'Rabatte sind für Social-Media-Leistungen deaktiviert.';
        }
        $legacyDiscount = (string) ($position['position_discount_percent'] ?? '0');
        if (Decimal::cmp($legacyDiscount === '' ? '0' : $legacyDiscount, '0') > 0) {
            $errors['position_discount_percent'] = 'Rabatte sind für Social-Media-Leistungen deaktiviert.';
        }
        $aePercent = (string) ($position['ae_percent'] ?? '0');
        if (Decimal::cmp($aePercent === '' ? '0' : $aePercent, '0') > 0) {
            $errors['ae_percent'] = 'AE ist für Social-Media-Leistungen deaktiviert.';
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $position
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function resolve(array $position, ?CalculationPosition $existing, int $index, array $payload = []): array
    {
        $prefix = "positions.{$index}";

        if ($existing !== null && ! self::isStored($existing)) {
            throw ValidationException::withMessages([
                $prefix => 'Eine bestehende Position kann nicht auf Social Media umgestellt werden. Bitte eine neue Position anlegen.',
            ]);
        }

        $this->assertPairReleased($prefix);

        $inventoryId = (int) ($position['inventory_id'] ?? 0);
        $mediumId = (int) ($position['advertising_medium_id'] ?? 0);

        $inventory = Inventory::query()->find($inventoryId);
        if ($inventory === null) {
            throw ValidationException::withMessages([
                "{$prefix}.inventory_id" => 'Sender oder Kombi ist unbekannt.',
            ]);
        }

        $medium = AdvertisingMedium::query()->find($mediumId);
        if ($medium === null) {
            throw ValidationException::withMessages([
                "{$prefix}.advertising_medium_id" => 'Das Werbemittel ist unbekannt.',
            ]);
        }

        $samePair = $existing !== null
            && (int) $existing->inventory_id === (int) $inventory->id
            && (int) $existing->advertising_medium_id === (int) $medium->id;

        if (! $samePair) {
            if (! $inventory->is_active) {
                throw ValidationException::withMessages([
                    "{$prefix}.inventory_id" => 'Sender oder Kombi ist unbekannt oder inaktiv.',
                ]);
            }
            $this->assertMediumHasSocialAssignment($medium, $prefix);
        }

        $freeze = $this->resolveFreeze($existing, $prefix);

        $rule = InventoryMediumRule::query()
            ->where('inventory_id', $inventory->id)
            ->where('advertising_medium_id', $medium->id)
            ->where('is_active', true)
            ->first();

        if ($samePair) {
            $combination = InventoryMediumRuleOperativeContract::freezeFromStoredPosition(
                $existing->booking_code ?? null,
                $existing->planning_responsibility_key ?? null,
                $existing->planning_responsibility_label ?? null,
                $existing->combination_hint_text ?? null,
            );
            $ruleId = $existing->inventory_medium_rule_id !== null ? (int) $existing->inventory_medium_rule_id : null;
        } else {
            if ($rule === null) {
                throw ValidationException::withMessages([
                    "{$prefix}.inventory_id" => 'Die Kombination Sender/Werbemittel ist nicht zulässig.',
                ]);
            }
            InventoryMediumRuleOperativeContract::assertAllowedForPlanning($rule, "{$prefix}.inventory_id");
            $combination = [
                'booking_code' => null,
                'planning_responsibility_key' => null,
                'planning_responsibility_label' => null,
                'combination_hint_text' => null,
            ];
            if (InventoryMediumRuleOperativeContract::normalizeBookingCode($rule->booking_code) !== null
                && InventoryMediumRuleOperativeContract::normalizePlanningKey($rule->planning_responsibility_key) !== null
            ) {
                $combination = InventoryMediumRuleOperativeContract::freezeFromRule($rule);
            }
            $ruleId = (int) $rule->id;
        }

        foreach (self::foreignFieldViolations($position) as $field => $message) {
            throw ValidationException::withMessages(["{$prefix}.{$field}" => $message]);
        }

        $storedInfluencerIds = [];
        if ($existing !== null) {
            $existing->loadMissing('socialGroups');
            foreach ($existing->socialGroups as $storedGroup) {
                if ($storedGroup->influencer_id !== null) {
                    $storedInfluencerIds[(int) $storedGroup->influencer_id] = true;
                }
            }
        }
        [$groups, $groupKeyByClient] = $this->normalizeGroups(
            $position,
            $prefix,
            (int) $inventory->id,
            (int) $medium->id,
            $storedInfluencerIds,
        );
        $lines = $this->normalizeLines(
            $position,
            $medium,
            $inventory,
            $groupKeyByClient,
            $groups,
            $prefix,
            $existing,
        );
        $booster = $this->normalizeBooster($position, $prefix);
        $productionLines = $this->normalizeProductionLines($position, $prefix);

        $serviceTypeIds = array_values(array_unique(array_map(
            static fn (SocialMediaLineInput $line): int => (int) ($line->serviceTypeId ?? 0),
            $lines,
        )));

        $boosterModel = $this->resolveBoosterModel($position, $existing);
        $lineBoosterSum = '0.00';
        foreach ($lines as $line) {
            $lineBoosterSum = Decimal::roundMoney(Decimal::add($lineBoosterSum, $line->boosterAmount));
        }

        $effective = $this->addonPolicies->resolveForPosition(
            (int) $medium->id,
            (int) $inventory->id,
            $serviceTypeIds,
        );

        $this->assertInfluencerRequirements(
            $effective,
            $groups,
            $lines,
            $prefix,
        );

        // SOCIAL-V2 REV-05: Line-Booster-Policies immer bei per_line prüfen (auch Betrag 0).
        if ($boosterModel === SocialBoosterModel::PerLine) {
            $existingByClient = null;
            if ($existing !== null) {
                $existing->loadMissing('socialLines');
                $existingByClient = [];
                foreach ($existing->socialLines as $storedLine) {
                    $key = (string) ($storedLine->client_key ?? '');
                    if ($key === '') {
                        continue;
                    }
                    $existingByClient[$key] = [
                        'amount' => (string) ($storedLine->booster_amount ?? '0'),
                        'has_extra' => $storedLine->booster_starts_on !== null
                            || $storedLine->booster_ends_on !== null
                            || ($storedLine->booster_planning_notes !== null
                                && trim((string) $storedLine->booster_planning_notes) !== ''),
                    ];
                }
            }
            $this->addonPolicies->assertLineBoostersAllowed(
                $this->addonPolicies->resolveByServiceType(
                    (int) $medium->id,
                    (int) $inventory->id,
                    $serviceTypeIds,
                ),
                $lines,
                $existingByClient,
                $prefix,
            );
            // Positionsweite Booster-Pflicht gilt nicht mehr – Line-Policies sind maßgeblich.
            $effective[SocialAddonKey::Booster->value] = SocialAddonState::Optional->value;
            // Abgeleitete Positions-Summe für Persistenz/Anzeige; Engine ignoriert sie bei per_line.
            $booster = new SocialMediaBoosterInput(
                amount: $lineBoosterSum,
                startsOn: null,
                endsOn: null,
                planningNotes: null,
                priceSource: SocialPriceSource::Individual->value,
            );
        } else {
            // Legacy: positionsweite Preisquelle (Policy unten gemeinsam).
            $booster = $this->applyBoosterPricing(
                $booster,
                (int) $inventory->id,
                (int) $medium->id,
                (int) ($position['price_year'] ?? now()->year),
                $serviceTypeIds,
                $existing,
            );
        }

        // SOCIAL-CONFIG-01: Zusatzbereiche; bei per_line ist Booster positionsweit optional.
        $this->addonPolicies->assertPayloadAllowed(
            $effective,
            SocialAddonPolicyService::payloadCounts($booster, $groups, $productionLines),
            $existing === null ? null : SocialAddonPolicyService::storedCounts($existing),
            $prefix,
            Decimal::cmp($booster->amount, '0') > 0,
        );

        $input = new SocialMediaInput(
            groups: $groups,
            lines: $lines,
            booster: $booster,
            aePercent: '0',
            isDiscountable: false,
            isAeEligible: false,
            positionKey: null,
            inventoryName: (string) $inventory->name,
            boosterModel: $boosterModel->value,
        );

        return [
            'is_social_media' => true,
            'freeze' => $freeze,
            'inventory' => $inventory,
            'medium' => $medium,
            'social_input' => $input,
            'production_line_payloads' => $productionLines,
            'inventory_medium_rule_id' => $ruleId,
            'booking_code' => $combination['booking_code'],
            'planning_responsibility_key' => $combination['planning_responsibility_key'],
            'planning_responsibility_label' => $combination['planning_responsibility_label'],
            'combination_hint_text' => $combination['combination_hint_text'],
            'is_discountable' => false,
            'is_ae_eligible' => false,
            'position_discounts' => [],
            'ae_percent' => '0',
            'priceList' => null,
            'spot_method' => SpotCalculationMethod::SocialMedia,
            'length_seconds' => 0,
            'total_spot_count' => 0,
            'rows' => [],
            'time_ranges' => [],
            'planner_entries' => [],
            'components' => [],
            'component_calculation_strategy' => null,
            'component_profile' => null,
            'production_lines' => $productionLines,
            'production_ae_percent' => '0',
            'needs_spot_redistribution' => false,
            'pricing_settlement_mode' => PricingSettlementMode::Normal,
            'fixed_price_nn' => null,
            'surcharge_percent' => '0',
            'rule' => $rule,
        ];
    }

    private function assertPairReleased(string $prefix): void
    {
        $pair = EngineProfileRegistry::pairStatus(EngineProfileRegistry::PROFILE_SOCIAL_MEDIA, self::METHOD_KEY);
        $current = EngineProfileRegistry::currentReleasedVersion(
            EngineProfileRegistry::PROFILE_SOCIAL_MEDIA,
            self::METHOD_KEY,
        );

        if ($pair !== EngineCapabilityStatus::Released || $current !== SocialMediaEngine::ALGORITHM_VERSION) {
            throw ValidationException::withMessages([
                $prefix => self::PAIR_NOT_RELEASED_MESSAGE,
            ]);
        }
    }

    private function resolveFreeze(?CalculationPosition $existing, string $prefix): CalculationMethodFreezeDescriptor
    {
        if ($existing !== null) {
            $stored = (string) ($existing->algorithm_version ?? '');
            if ($stored !== SocialMediaEngine::ALGORITHM_VERSION) {
                throw ValidationException::withMessages([
                    $prefix => 'Die eingefrorene Algorithmusversion der Social-Media-Position ist unbekannt und kann nicht ausgeführt werden.',
                ]);
            }
        }

        return new CalculationMethodFreezeDescriptor(
            engineProfileKey: EngineProfileRegistry::PROFILE_SOCIAL_MEDIA,
            calculationMethodKey: self::METHOD_KEY,
            calculationMethodName: SpotCalculationMethod::SocialMedia->label(),
            algorithmVersion: SocialMediaEngine::ALGORITHM_VERSION,
        );
    }

    private function assertMediumHasSocialAssignment(AdvertisingMedium $medium, string $prefix): void
    {
        $medium->loadMissing([
            'category.calculationMethodAssignments.calculationMethod',
            'calculationMethodAssignments.calculationMethod',
        ]);

        $category = $medium->category;
        if (! $medium->is_active || $category === null || ! $category->is_active) {
            throw ValidationException::withMessages([
                "{$prefix}.advertising_medium_id" => 'Das Werbemittel ist deaktiviert oder hat keine aktive Oberkategorie.',
            ]);
        }

        $kindRaw = trim((string) ($medium->getAttributes()['kind'] ?? ''));
        if (CalculationKind::tryFrom($kindRaw) !== CalculationKind::SocialMedia) {
            throw ValidationException::withMessages([
                "{$prefix}.advertising_medium_id" => 'Dieses Werbemittel ist nicht für Social Media vorgesehen.',
            ]);
        }

        $assignments = $medium->calculation_method_mode === CalculationMethodMode::Override
            ? $medium->calculationMethodAssignments
            : $category->calculationMethodAssignments;

        foreach ($assignments as $assignment) {
            if (! $assignment->is_active) {
                continue;
            }
            $method = $assignment->calculationMethod;
            if ($method === null || ! $method->is_active || $method->key !== self::METHOD_KEY) {
                continue;
            }
            if (trim((string) $assignment->engine_profile_key) === EngineProfileRegistry::PROFILE_SOCIAL_MEDIA) {
                return;
            }
        }

        throw ValidationException::withMessages([
            "{$prefix}.advertising_medium_id" => 'Dieses Werbemittel ist für Social Media nicht zugeordnet.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $position
     * @param  array<int, true>  $storedInfluencerIds  bereits gespeicherte Influencer (Bestandsschutz)
     * @return array{0: list<SocialMediaGroupInput>, 1: array<string, int>}
     */
    private function normalizeGroups(
        array $position,
        string $prefix,
        int $inventoryId,
        int $mediumId,
        array $storedInfluencerIds,
    ): array {
        $raw = $position['social_groups'] ?? [];
        if (! is_array($raw)) {
            throw ValidationException::withMessages([
                "{$prefix}.social_groups" => 'Social-Gruppen müssen eine Liste sein.',
            ]);
        }

        $groups = [];
        $byClient = [];
        foreach (array_values($raw) as $index => $row) {
            if (! is_array($row)) {
                throw ValidationException::withMessages([
                    "{$prefix}.social_groups.{$index}" => 'Ungültige Influencer-Unterposition.',
                ]);
            }
            $influencerId = isset($row['influencer_id']) && (int) $row['influencer_id'] > 0
                ? (int) $row['influencer_id']
                : null;
            $influencerDisplayName = isset($row['influencer_display_name'])
                ? trim((string) $row['influencer_display_name'])
                : null;
            if ($influencerDisplayName === '') {
                $influencerDisplayName = null;
            }

            if ($influencerId !== null) {
                $influencer = Influencer::query()
                    ->with(['inventories:id', 'advertisingMedia:id'])
                    ->whereKey($influencerId)
                    ->first();
                if ($influencer === null) {
                    throw ValidationException::withMessages([
                        "{$prefix}.social_groups.{$index}.influencer_id" => 'Influencer ist unbekannt.',
                    ]);
                }
                $assignedInventory = $influencer->inventories->contains(
                    static fn ($inventory): bool => (int) $inventory->id === $inventoryId,
                );
                $assignedMedium = $influencer->advertisingMedia->contains(
                    static fn ($medium): bool => (int) $medium->id === $mediumId,
                );
                if (! $assignedInventory || ! $assignedMedium) {
                    throw ValidationException::withMessages([
                        "{$prefix}.social_groups.{$index}.influencer_id" => 'Influencer ist für diese Inventar-/Werbemittel-Kombination nicht freigegeben.',
                    ]);
                }
                $wasAlreadyStored = isset($storedInfluencerIds[$influencerId]);
                if (! $influencer->is_active && ! $wasAlreadyStored) {
                    throw ValidationException::withMessages([
                        "{$prefix}.social_groups.{$index}.influencer_id" => 'Deaktivierte Influencer können nicht neu ausgewählt werden.',
                    ]);
                }
                if ($influencerDisplayName === null) {
                    $influencerDisplayName = (string) $influencer->display_name;
                }
            }

            $label = trim((string) ($row['label'] ?? ''));
            if ($label === '' && $influencerDisplayName !== null) {
                $label = $influencerDisplayName;
            }
            if ($label === '') {
                throw ValidationException::withMessages([
                    "{$prefix}.social_groups.{$index}.label" => 'Bezeichnung der Influencer-Unterposition ist erforderlich.',
                ]);
            }
            $clientKey = trim((string) ($row['client_key'] ?? ('group-'.($index + 1))));
            $sort = (int) ($row['sort'] ?? (($index + 1) * 10));
            $groups[] = new SocialMediaGroupInput(
                clientKey: $clientKey,
                label: $label,
                sort: $sort,
                sortKey: $index,
                influencerId: $influencerId,
                influencerDisplayName: $influencerDisplayName ?? $label,
            );
            $byClient[$clientKey] = $index;
        }

        return [$groups, $byClient];
    }

    /**
     * @param  array<string, mixed>  $position
     * @param  array<string, int>  $groupKeyByClient
     * @param  list<SocialMediaGroupInput>  $groups
     * @return list<SocialMediaLineInput>
     */
    private function normalizeLines(
        array $position,
        AdvertisingMedium $medium,
        Inventory $inventory,
        array $groupKeyByClient,
        array $groups,
        string $prefix,
        ?CalculationPosition $existing,
    ): array {
        $raw = $position['social_lines'] ?? [];
        if (! is_array($raw) || $raw === []) {
            throw ValidationException::withMessages([
                "{$prefix}.social_lines" => 'Mindestens eine Social-Leistungsposition ist erforderlich.',
            ]);
        }

        $priceYear = (int) ($position['price_year'] ?? now()->year);
        $lines = [];
        $storedByClient = [];
        if ($existing !== null) {
            $existing->loadMissing('socialLines');
            foreach ($existing->socialLines as $storedLine) {
                if ($storedLine->client_key !== null && $storedLine->client_key !== '') {
                    $storedByClient[(string) $storedLine->client_key] = $storedLine;
                }
            }
        }

        foreach (array_values($raw) as $index => $row) {
            if (! is_array($row)) {
                throw ValidationException::withMessages([
                    "{$prefix}.social_lines.{$index}" => 'Ungültige Leistungsposition.',
                ]);
            }

            $serviceType = $this->resolveServiceType($row, $medium, $prefix, $index);
            $quantity = $this->assertQuantity((string) ($row['quantity'] ?? ''), "{$prefix}.social_lines.{$index}.quantity");
            $clientPriceSource = SocialPriceSource::tryFrom((string) ($row['price_source'] ?? ''));
            $unitPriceRaw = $row['unit_price'] ?? null;

            $groupClient = isset($row['social_group_client_key']) ? trim((string) $row['social_group_client_key']) : '';
            $groupSortKey = null;
            $influencerId = null;
            if ($groupClient !== '') {
                if (! array_key_exists($groupClient, $groupKeyByClient)) {
                    throw ValidationException::withMessages([
                        "{$prefix}.social_lines.{$index}.social_group_client_key" => 'Unbekannte Influencer-Unterposition.',
                    ]);
                }
                $groupSortKey = $groupKeyByClient[$groupClient];
                $influencerId = $groups[$groupSortKey]->influencerId ?? null;
            }

            $activeList = $this->resolveActiveSocialPriceList(
                (int) $inventory->id,
                (int) $serviceType->id,
                $priceYear,
                $influencerId,
            );

            $listUnitPrice = $activeList !== null ? Decimal::roundMoney((string) $activeList->unit_price) : null;
            $agreed = $unitPriceRaw !== null && self::isFilled($unitPriceRaw)
                ? $this->assertUnitPrice((string) $unitPriceRaw, "{$prefix}.social_lines.{$index}.unit_price")
                : $listUnitPrice;

            if ($agreed === null) {
                throw ValidationException::withMessages([
                    "{$prefix}.social_lines.{$index}.unit_price" => 'Kein Admin-Standardpreis vorhanden – individueller Einzelpreis ist erforderlich.',
                ]);
            }

            $priceSource = SocialPriceSource::Individual;
            $listId = null;
            $listVersion = null;
            $listYear = null;
            $listRevision = null;

            if ($activeList !== null && Decimal::cmp($agreed, (string) $activeList->unit_price) === 0
                && ($clientPriceSource === null || $clientPriceSource === SocialPriceSource::AdminList)
            ) {
                $priceSource = SocialPriceSource::AdminList;
                $listId = (int) $activeList->id;
                $listVersion = (string) $activeList->version;
                $listYear = (int) $activeList->year;
                $listRevision = (int) $activeList->revision_number;
            } elseif ($activeList !== null) {
                // Abweichung vom Standardpreis = individuelle Vereinbarung (S07); Liste unverändert.
                $listId = (int) $activeList->id;
                $listVersion = (string) $activeList->version;
                $listYear = (int) $activeList->year;
                $listRevision = (int) $activeList->revision_number;
                $listUnitPrice = Decimal::roundMoney((string) $activeList->unit_price);
            }

            $lineTotal = Decimal::roundMoney(Decimal::mul($quantity, $agreed));
            $boosterAmount = $this->assertUnitPrice(
                (string) ($row['booster_amount'] ?? '0'),
                "{$prefix}.social_lines.{$index}.booster_amount",
                allowZero: true,
            );

            $clientKey = trim((string) ($row['client_key'] ?? ('line-'.($index + 1))));
            $line = new SocialMediaLineInput(
                clientKey: $clientKey,
                socialGroupSortKey: $groupSortKey,
                serviceTypeId: (int) $serviceType->id,
                serviceTypeCode: (string) $serviceType->code,
                serviceTypeName: (string) $serviceType->name,
                description: isset($row['description']) ? trim((string) $row['description']) : null,
                quantity: $quantity,
                unit: $serviceType->unit->value,
                unitPrice: $agreed,
                listUnitPrice: $listUnitPrice,
                priceSource: $priceSource,
                socialPriceListId: $listId,
                socialPriceListVersion: $listVersion,
                socialPriceListYear: $listYear,
                socialPriceListRevision: $listRevision,
                lineTotal: $lineTotal,
                planningNotes: isset($row['planning_notes']) ? trim((string) $row['planning_notes']) : null,
                sort: (int) ($row['sort'] ?? (($index + 1) * 10)),
                boosterAmount: $boosterAmount,
                boosterStartsOn: $this->nullableDate($row['booster_starts_on'] ?? null, "{$prefix}.social_lines.{$index}.booster_starts_on"),
                boosterEndsOn: $this->nullableDate($row['booster_ends_on'] ?? null, "{$prefix}.social_lines.{$index}.booster_ends_on"),
                boosterPlanningNotes: isset($row['booster_planning_notes'])
                    ? trim((string) $row['booster_planning_notes'])
                    : null,
            );

            $lines[] = $this->applyLineBoosterPricing(
                $line,
                (int) $inventory->id,
                (int) $medium->id,
                $priceYear,
                $influencerId,
                $storedByClient[$clientKey] ?? null,
            );
        }

        return $lines;
    }

    private function resolveActiveSocialPriceList(
        int $inventoryId,
        int $serviceTypeId,
        int $year,
        ?int $influencerId,
    ): ?SocialPriceList {
        $base = SocialPriceList::query()
            ->where('inventory_id', $inventoryId)
            ->where('social_service_type_id', $serviceTypeId)
            ->where('year', $year)
            ->where('status', PriceListStatus::Active->value);

        if ($influencerId !== null) {
            $specific = (clone $base)
                ->where('influencer_scope_id', SocialPriceList::influencerScopeId($influencerId))
                ->orderByDesc('revision_number')
                ->first();
            if ($specific !== null) {
                return $specific;
            }
        }

        return (clone $base)
            ->where('influencer_scope_id', 0)
            ->orderByDesc('revision_number')
            ->first();
    }

    /**
     * SOCIAL-V2: Preisquelle je Line-Booster; gespeicherte Beträge nicht neu bepreisen.
     */
    private function applyLineBoosterPricing(
        SocialMediaLineInput $line,
        int $inventoryId,
        int $mediumId,
        int $year,
        ?int $influencerId,
        mixed $storedLine,
    ): SocialMediaLineInput {
        if (Decimal::cmp($line->boosterAmount, '0') <= 0) {
            return $line;
        }

        if ($storedLine !== null
            && Decimal::cmp((string) ($storedLine->booster_amount ?? '0'), $line->boosterAmount) === 0
        ) {
            return new SocialMediaLineInput(
                clientKey: $line->clientKey,
                socialGroupSortKey: $line->socialGroupSortKey,
                serviceTypeId: $line->serviceTypeId,
                serviceTypeCode: $line->serviceTypeCode,
                serviceTypeName: $line->serviceTypeName,
                description: $line->description,
                quantity: $line->quantity,
                unit: $line->unit,
                unitPrice: $line->unitPrice,
                listUnitPrice: $line->listUnitPrice,
                priceSource: $line->priceSource,
                socialPriceListId: $line->socialPriceListId,
                socialPriceListVersion: $line->socialPriceListVersion,
                socialPriceListYear: $line->socialPriceListYear,
                socialPriceListRevision: $line->socialPriceListRevision,
                lineTotal: $line->lineTotal,
                planningNotes: $line->planningNotes,
                sort: $line->sort,
                boosterAmount: $line->boosterAmount,
                boosterStartsOn: $line->boosterStartsOn,
                boosterEndsOn: $line->boosterEndsOn,
                boosterPlanningNotes: $line->boosterPlanningNotes,
                boosterPriceSource: $storedLine->booster_price_source,
                boosterListAmount: $storedLine->booster_list_amount === null
                    ? null
                    : Decimal::roundMoney((string) $storedLine->booster_list_amount),
                socialBoosterPriceListId: $storedLine->social_booster_price_list_id === null
                    ? null
                    : (int) $storedLine->social_booster_price_list_id,
                boosterPriceListVersion: $storedLine->booster_price_list_version,
                boosterPriceListYear: $storedLine->booster_price_list_year === null
                    ? null
                    : (int) $storedLine->booster_price_list_year,
                boosterPriceListRevision: $storedLine->booster_price_list_revision === null
                    ? null
                    : (int) $storedLine->booster_price_list_revision,
                boosterPriceListScope: $storedLine->booster_price_list_scope,
            );
        }

        $meta = $this->boosterPricing->metadata($inventoryId, $mediumId, $year);
        $default = SocialBoosterPricingService::pickForLine(
            $meta,
            $line->serviceTypeId,
            $influencerId,
        );

        if ($default === null) {
            return new SocialMediaLineInput(
                clientKey: $line->clientKey,
                socialGroupSortKey: $line->socialGroupSortKey,
                serviceTypeId: $line->serviceTypeId,
                serviceTypeCode: $line->serviceTypeCode,
                serviceTypeName: $line->serviceTypeName,
                description: $line->description,
                quantity: $line->quantity,
                unit: $line->unit,
                unitPrice: $line->unitPrice,
                listUnitPrice: $line->listUnitPrice,
                priceSource: $line->priceSource,
                socialPriceListId: $line->socialPriceListId,
                socialPriceListVersion: $line->socialPriceListVersion,
                socialPriceListYear: $line->socialPriceListYear,
                socialPriceListRevision: $line->socialPriceListRevision,
                lineTotal: $line->lineTotal,
                planningNotes: $line->planningNotes,
                sort: $line->sort,
                boosterAmount: $line->boosterAmount,
                boosterStartsOn: $line->boosterStartsOn,
                boosterEndsOn: $line->boosterEndsOn,
                boosterPlanningNotes: $line->boosterPlanningNotes,
                boosterPriceSource: SocialPriceSource::Individual->value,
            );
        }

        $isStandard = Decimal::cmp($line->boosterAmount, $default['amount']) === 0;

        return new SocialMediaLineInput(
            clientKey: $line->clientKey,
            socialGroupSortKey: $line->socialGroupSortKey,
            serviceTypeId: $line->serviceTypeId,
            serviceTypeCode: $line->serviceTypeCode,
            serviceTypeName: $line->serviceTypeName,
            description: $line->description,
            quantity: $line->quantity,
            unit: $line->unit,
            unitPrice: $line->unitPrice,
            listUnitPrice: $line->listUnitPrice,
            priceSource: $line->priceSource,
            socialPriceListId: $line->socialPriceListId,
            socialPriceListVersion: $line->socialPriceListVersion,
            socialPriceListYear: $line->socialPriceListYear,
            socialPriceListRevision: $line->socialPriceListRevision,
            lineTotal: $line->lineTotal,
            planningNotes: $line->planningNotes,
            sort: $line->sort,
            boosterAmount: $line->boosterAmount,
            boosterStartsOn: $line->boosterStartsOn,
            boosterEndsOn: $line->boosterEndsOn,
            boosterPlanningNotes: $line->boosterPlanningNotes,
            boosterPriceSource: ($isStandard ? SocialPriceSource::AdminList : SocialPriceSource::Individual)->value,
            boosterListAmount: Decimal::roundMoney((string) $default['amount']),
            socialBoosterPriceListId: $default['social_booster_price_list_id'],
            boosterPriceListVersion: $default['version'],
            boosterPriceListYear: $default['year'],
            boosterPriceListRevision: $default['revision_number'],
            boosterPriceListScope: $default['scope'],
        );
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function resolveServiceType(array $row, AdvertisingMedium $medium, string $prefix, int $index): SocialServiceType
    {
        $id = isset($row['social_service_type_id']) ? (int) $row['social_service_type_id'] : 0;
        $code = trim((string) ($row['service_type_code'] ?? ''));

        $query = SocialServiceType::query()->where('advertising_medium_id', $medium->id);
        if ($id > 0) {
            $type = (clone $query)->whereKey($id)->first();
        } elseif ($code !== '') {
            $type = (clone $query)->where('code', $code)->first();
        } else {
            throw ValidationException::withMessages([
                "{$prefix}.social_lines.{$index}.social_service_type_id" => 'Leistungsart ist erforderlich.',
            ]);
        }

        if ($type === null) {
            throw ValidationException::withMessages([
                "{$prefix}.social_lines.{$index}.social_service_type_id" => 'Leistungsart ist unbekannt oder nicht diesem Social-Medium zugeordnet.',
            ]);
        }

        if (! $type->is_active && $id <= 0) {
            // Neue Auswahl nur über Code: inaktive Typen nicht wählbar.
            // Historische Zeilen mit ID bleiben speicherbar (S02).
            throw ValidationException::withMessages([
                "{$prefix}.social_lines.{$index}.social_service_type_id" => 'Diese Leistungsart ist deaktiviert und für neue Kalkulationen nicht wählbar.',
            ]);
        }

        return $type;
    }

    /**
     * @param  array<string, mixed>  $position
     */
    private function normalizeBooster(array $position, string $prefix): SocialMediaBoosterInput
    {
        $raw = $position['social_booster'] ?? null;
        if ($raw === null || $raw === []) {
            return new SocialMediaBoosterInput(amount: '0.00', startsOn: null, endsOn: null, planningNotes: null);
        }
        if (! is_array($raw)) {
            throw ValidationException::withMessages([
                "{$prefix}.social_booster" => 'Booster muss ein Objekt sein.',
            ]);
        }

        $amount = $this->assertUnitPrice((string) ($raw['amount'] ?? '0'), "{$prefix}.social_booster.amount", allowZero: true);
        $starts = isset($raw['starts_on']) && self::isFilled($raw['starts_on']) ? (string) $raw['starts_on'] : null;
        $ends = isset($raw['ends_on']) && self::isFilled($raw['ends_on']) ? (string) $raw['ends_on'] : null;

        if ($starts !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $starts) !== 1) {
            throw ValidationException::withMessages([
                "{$prefix}.social_booster.starts_on" => 'Booster-Startdatum muss YYYY-MM-DD sein.',
            ]);
        }
        if ($ends !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $ends) !== 1) {
            throw ValidationException::withMessages([
                "{$prefix}.social_booster.ends_on" => 'Booster-Enddatum muss YYYY-MM-DD sein.',
            ]);
        }
        if ($starts !== null && $ends !== null && $ends < $starts) {
            throw ValidationException::withMessages([
                "{$prefix}.social_booster.ends_on" => 'Booster-Enddatum darf nicht vor dem Startdatum liegen.',
            ]);
        }

        return new SocialMediaBoosterInput(
            amount: $amount,
            startsOn: $starts,
            endsOn: $ends,
            planningNotes: isset($raw['planning_notes']) ? trim((string) $raw['planning_notes']) : null,
        );
    }

    /**
     * SOCIAL-CONFIG-02: Preisquelle des Boosters setzen. Betrag > 0 und gleich Standard = admin_list,
     * abweichend/ohne Standard = individual. Unverändert gespeicherte Booster behalten ihren Snapshot.
     *
     * @param  list<int>  $serviceTypeIds
     */
    private function applyBoosterPricing(
        SocialMediaBoosterInput $booster,
        int $inventoryId,
        int $mediumId,
        int $year,
        array $serviceTypeIds,
        ?CalculationPosition $existing,
    ): SocialMediaBoosterInput {
        if (Decimal::cmp($booster->amount, '0') <= 0) {
            return $booster;
        }

        $stored = $existing?->socialBooster;
        if ($stored instanceof CalculationPositionSocialBooster
            && Decimal::cmp((string) $stored->amount, $booster->amount) === 0
        ) {
            return new SocialMediaBoosterInput(
                amount: $booster->amount,
                startsOn: $booster->startsOn,
                endsOn: $booster->endsOn,
                planningNotes: $booster->planningNotes,
                priceSource: $stored->price_source,
                listAmount: $stored->list_amount === null ? null : Decimal::roundMoney((string) $stored->list_amount),
                priceListId: $stored->social_booster_price_list_id === null ? null : (int) $stored->social_booster_price_list_id,
                priceListVersion: $stored->price_list_version,
                priceListYear: $stored->price_list_year === null ? null : (int) $stored->price_list_year,
                priceListRevision: $stored->price_list_revision === null ? null : (int) $stored->price_list_revision,
                priceListScope: $stored->price_list_scope,
            );
        }

        $default = $this->boosterPricing->resolveDefault($inventoryId, $mediumId, $year, $serviceTypeIds);
        if ($default === null) {
            return new SocialMediaBoosterInput(
                amount: $booster->amount,
                startsOn: $booster->startsOn,
                endsOn: $booster->endsOn,
                planningNotes: $booster->planningNotes,
                priceSource: SocialPriceSource::Individual->value,
            );
        }

        $isStandard = Decimal::cmp($booster->amount, $default['amount']) === 0;

        return new SocialMediaBoosterInput(
            amount: $booster->amount,
            startsOn: $booster->startsOn,
            endsOn: $booster->endsOn,
            planningNotes: $booster->planningNotes,
            priceSource: ($isStandard ? SocialPriceSource::AdminList : SocialPriceSource::Individual)->value,
            listAmount: $default['amount'],
            priceListId: $default['social_booster_price_list_id'],
            priceListVersion: $default['version'],
            priceListYear: $default['year'],
            priceListRevision: $default['revision_number'],
            priceListScope: $default['scope'],
        );
    }

    /**
     * @param  array<string, mixed>  $position
     * @return list<array<string, mixed>>
     */
    private function normalizeProductionLines(array $position, string $prefix): array
    {
        $raw = $position['production_lines'] ?? [];
        if (! is_array($raw) || $raw === []) {
            return [];
        }

        $out = [];
        foreach (array_values($raw) as $index => $row) {
            if (! is_array($row)) {
                throw ValidationException::withMessages([
                    "{$prefix}.production_lines.{$index}" => 'Ungültige Zusatzkostenzeile.',
                ]);
            }
            $type = ProductionType::tryFrom((string) ($row['production_type'] ?? ''));
            if ($type === null) {
                throw ValidationException::withMessages([
                    "{$prefix}.production_lines.{$index}.production_type" => 'Unbekannter Zusatzkostentyp.',
                ]);
            }
            if ($type === ProductionType::SpotProduction) {
                throw ValidationException::withMessages([
                    "{$prefix}.production_lines.{$index}.production_type" => 'Spotproduktion ist in Social-Positionen nicht vorgesehen.',
                ]);
            }

            $label = trim((string) ($row['label'] ?? $type->label()));
            if ($label === '') {
                $label = $type->label();
            }

            $out[] = [
                'client_key' => isset($row['client_key']) ? (string) $row['client_key'] : null,
                'production_type' => $type->value,
                'label' => $label,
                'quantity' => (string) ($row['quantity'] ?? '1'),
                'unit_price' => (string) ($row['unit_price'] ?? '0'),
                'remark' => isset($row['remark']) ? (string) $row['remark'] : null,
                'production_price_list_id' => $row['production_price_list_id'] ?? null,
                'production_price_list_version' => (string) ($row['production_price_list_version'] ?? ''),
                'sort' => (int) ($row['sort'] ?? (($index + 1) * 10)),
            ];
        }

        return $out;
    }

    /**
     * @return numeric-string
     */
    private function assertQuantity(string $raw, string $field): string
    {
        $normalized = str_replace(',', '.', trim($raw));
        if ($normalized === '' || preg_match('/^\d+(?:\.\d{1,4})?$/', $normalized) !== 1) {
            throw ValidationException::withMessages([
                $field => 'Menge muss numerisch sein (max. 4 Nachkommastellen).',
            ]);
        }
        if (Decimal::cmp($normalized, '0') <= 0) {
            throw ValidationException::withMessages([
                $field => 'Menge muss größer als 0 sein.',
            ]);
        }

        if (! is_numeric($normalized)) {
            throw ValidationException::withMessages([
                $field => 'Menge muss numerisch sein (max. 4 Nachkommastellen).',
            ]);
        }

        return $normalized;
    }

    /**
     * @return numeric-string
     */
    private function assertUnitPrice(string $raw, string $field, bool $allowZero = false): string
    {
        $normalized = str_replace(',', '.', trim($raw));
        if ($normalized === '' || preg_match('/^\d+(?:\.\d{1,2})?$/', $normalized) !== 1) {
            throw ValidationException::withMessages([
                $field => 'Einzelpreis muss numerisch sein (max. 2 Nachkommastellen).',
            ]);
        }
        if (! $allowZero && Decimal::cmp($normalized, '0') <= 0) {
            throw ValidationException::withMessages([
                $field => 'Einzelpreis muss größer als 0 sein.',
            ]);
        }
        if ($allowZero && Decimal::cmp($normalized, '0') < 0) {
            throw ValidationException::withMessages([
                $field => 'Betrag darf nicht negativ sein.',
            ]);
        }

        return Decimal::roundMoney($normalized);
    }

    /**
     * REV-03: Neue Social-Positionen = per_line; gespeicherter Vertrag bleibt erhalten.
     *
     * @param  array<string, mixed>  $position
     */
    private function resolveBoosterModel(array $position, ?CalculationPosition $existing): SocialBoosterModel
    {
        if (isset($position['social_booster_model'])) {
            return SocialBoosterModel::tryFromMixed($position['social_booster_model']);
        }

        if ($existing !== null) {
            $stored = $existing->social_booster_model ?? null;
            if ($stored !== null && $stored !== '') {
                return SocialBoosterModel::tryFromMixed($stored);
            }
        }

        // Neue Position ohne explizites Feld → V2-Vertrag.
        return $existing === null ? SocialBoosterModel::PerLine : SocialBoosterModel::Legacy;
    }

    /**
     * REV-04: Bei Pflicht-Influencer muss jede Leistungszeile einem gültigen Stammdaten-Influencer gehören.
     *
     * @param  array<string, string>  $effective
     * @param  list<SocialMediaGroupInput>  $groups
     * @param  list<SocialMediaLineInput>  $lines
     */
    private function assertInfluencerRequirements(
        array $effective,
        array $groups,
        array $lines,
        string $prefix,
    ): void {
        $state = SocialAddonState::tryFrom(
            (string) ($effective[SocialAddonKey::InfluencerGroups->value] ?? ''),
        ) ?? SocialAddonState::default();

        if ($state !== SocialAddonState::Required) {
            // Auch optional: wenn Gruppen mit influencer_id gesetzt sind, müssen Lines zuordenbar sein –
            // die Zuordnungsprüfung in normalizeGroups deckt Inventar/Medium bereits ab.
            return;
        }

        if ($groups === []) {
            throw ValidationException::withMessages([
                "{$prefix}.social_groups" => 'Für dieses Werbemittel ist ein Influencer erforderlich. Bitte Influencer auswählen oder im Admin zuordnen.',
            ]);
        }

        foreach ($groups as $index => $group) {
            if ($group->influencerId === null || $group->influencerId <= 0) {
                throw ValidationException::withMessages([
                    "{$prefix}.social_groups.{$index}.influencer_id" => 'Bei verpflichtendem Influencer-Werbemittel ist ein gültiger Influencer aus den Stammdaten erforderlich (kein Freitext).',
                ]);
            }
        }

        $groupBySort = [];
        foreach ($groups as $group) {
            $groupBySort[$group->sortKey] = $group;
        }

        foreach ($lines as $index => $line) {
            if ($line->socialGroupSortKey === null || ! isset($groupBySort[$line->socialGroupSortKey])) {
                throw ValidationException::withMessages([
                    "{$prefix}.social_lines.{$index}.social_group_client_key" => 'Jede Leistung muss dem ausgewählten Influencer zugeordnet sein.',
                ]);
            }
            $group = $groupBySort[$line->socialGroupSortKey];
            if ($group->influencerId === null) {
                throw ValidationException::withMessages([
                    "{$prefix}.social_lines.{$index}.social_group_client_key" => 'Leistungen benötigen einen gültigen Influencer.',
                ]);
            }
        }
    }

    private function nullableDate(mixed $raw, string $field): ?string
    {
        if (! self::isFilled($raw)) {
            return null;
        }
        $value = (string) $raw;
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            throw ValidationException::withMessages([
                $field => 'Datum muss YYYY-MM-DD sein.',
            ]);
        }

        return $value;
    }

    private static function isFilled(mixed $value): bool
    {
        if ($value === null) {
            return false;
        }

        return ! is_string($value) || trim($value) !== '';
    }
}
