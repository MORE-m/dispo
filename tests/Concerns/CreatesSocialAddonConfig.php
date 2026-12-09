<?php

namespace Tests\Concerns;

use App\Enums\PriceListStatus;
use App\Enums\SocialAddonKey;
use App\Enums\SocialAddonState;
use App\Models\Calculation;
use App\Models\SocialAddonPolicy;
use App\Models\SocialBoosterPriceList;
use App\Models\SocialServiceType;
use App\Services\Calculation\CalculationWriter;
use App\Support\PriceList\PriceListCalendar;

/**
 * SOCIAL-CONFIG-01/02: Fixtures + HTTP-Payload-Helfer (isoliert, keine realen Preise).
 */
trait CreatesSocialAddonConfig
{
    /**
     * @param  array<string, mixed>  $ctx
     */
    protected function addonPolicy(
        array $ctx,
        SocialAddonKey $addon,
        SocialAddonState $state,
        bool $forInventory = false,
        ?SocialServiceType $type = null,
    ): SocialAddonPolicy {
        $inventoryId = $forInventory ? (int) $ctx['inventory']->id : null;
        $typeId = $type?->id !== null ? (int) $type->id : null;

        return SocialAddonPolicy::query()->create([
            'advertising_medium_id' => $ctx['medium']->id,
            'inventory_id' => $inventoryId,
            'social_service_type_id' => $typeId,
            'addon_key' => $addon,
            'state' => $state,
            'scope_key' => SocialAddonPolicy::scopeKeyFor((int) $ctx['medium']->id, $inventoryId, $typeId, $addon),
            'lock_version' => 1,
        ]);
    }

    /**
     * @param  array<string, mixed>  $ctx
     */
    protected function boosterPrice(
        array $ctx,
        string $amount,
        ?SocialServiceType $type = null,
        PriceListStatus $status = PriceListStatus::Active,
        ?int $year = null,
        int $revision = 1,
    ): SocialBoosterPriceList {
        $year ??= PriceListCalendar::currentYear();
        $typeId = $type?->id !== null ? (int) $type->id : null;

        return SocialBoosterPriceList::query()->create([
            'inventory_id' => $ctx['inventory']->id,
            'advertising_medium_id' => $ctx['medium']->id,
            'social_service_type_id' => $typeId,
            'year' => $year,
            'name' => 'Booster-Test '.$amount,
            'version' => (string) $revision,
            'revision_number' => $revision,
            'lock_version' => 1,
            'status' => $status,
            'amount' => $amount,
            'scope_key' => SocialBoosterPriceList::scopeKeyFor(
                (int) $ctx['inventory']->id,
                (int) $ctx['medium']->id,
                $typeId,
                $year,
            ),
            'published_at' => $status === PriceListStatus::Active ? now() : null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $ctx
     * @return array<string, mixed>
     */
    protected function noAddonPosition(array $ctx, string $boosterAmount = '0'): array
    {
        return $this->socialPosition($ctx, [
            'social_groups' => [],
            'social_lines' => [[
                'client_key' => (string) str()->uuid(),
                'social_group_client_key' => null,
                'social_service_type_id' => (int) $ctx['serviceType']->id,
                'service_type_code' => $ctx['serviceType']->code,
                'description' => null,
                'quantity' => '2',
                'unit_price' => '250.00',
                'price_source' => 'admin_list',
                'planning_notes' => null,
                'sort' => 10,
            ]],
            'social_booster' => [
                'amount' => $boosterAmount,
                'starts_on' => null,
                'ends_on' => null,
                'planning_notes' => null,
            ],
            'production_lines' => [],
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $positions
     * @return array<string, mixed>
     */
    protected function socialPayload(array $positions): array
    {
        return $this->withLiveSchemaFingerprint([
            'planning_mode' => 'manual',
            'order_discount_percent' => '0',
            'ae_enabled' => false,
            'positions' => $positions,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function socialUpdatePayload(Calculation $calculation): array
    {
        $payload = app(CalculationWriter::class)->payloadFromCalculation($calculation->fresh());
        $payload['lock_version'] = $calculation->fresh()->lock_version;
        foreach ($payload['positions'] as $index => $position) {
            unset(
                $payload['positions'][$index]['engine_profile_key'],
                $payload['positions'][$index]['length_seconds'],
                $payload['positions'][$index]['total_spot_count'],
            );
            if (empty($payload['positions'][$index]['client_key'])) {
                $payload['positions'][$index]['client_key'] = (string) str()->uuid();
            }
        }
        $payload['positions'] = $this->withPositionSchemaFingerprints($calculation, $payload['positions']);

        // Der Reload-Payload (payloadFromCalculation) transportiert Zusatzkosten-Einzelpreise nicht;
        // der Wizard hydriert sie aus den Controller-Props. Hier analog aus den gespeicherten Zeilen ergänzen.
        $stored = $calculation->fresh()->positions()->with('productionLines')->get()->keyBy('id');
        foreach ($payload['positions'] as $index => $position) {
            $model = $stored->get($position['id'] ?? 0);
            if ($model === null || ! isset($position['production_lines'])) {
                continue;
            }
            $prices = $model->productionLines->pluck('unit_price', 'client_key');
            foreach ($position['production_lines'] as $lineIndex => $line) {
                $payload['positions'][$index]['production_lines'][$lineIndex]['unit_price'] = (string) ($prices[$line['client_key']] ?? '0');
            }
        }

        return $payload;
    }
}
