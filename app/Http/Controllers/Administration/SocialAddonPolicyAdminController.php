<?php

namespace App\Http\Controllers\Administration;

use App\Enums\SocialAddonKey;
use App\Enums\SocialAddonState;
use App\Http\Controllers\Controller;
use App\Models\AdvertisingMedium;
use App\Models\Inventory;
use App\Models\InventoryMediumRule;
use App\Models\SocialAddonPolicy;
use App\Models\SocialServiceType;
use App\Services\Social\Admin\SocialAddonPolicyAdminWriter;
use App\Support\Advertising\CanonicalAdvertisingCategories;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * SOCIAL-CONFIG-01: Admin Social-Zusatzbereiche (Booster, Influencer-Unterpositionen, Zusatzkostenarten).
 */
class SocialAddonPolicyAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('access-administration');

        $policies = SocialAddonPolicy::query()
            ->with(['advertisingMedium', 'inventory', 'serviceType'])
            ->orderBy('advertising_medium_id')
            ->orderBy('addon_key')
            ->orderBy('inventory_id')
            ->orderBy('social_service_type_id')
            ->get()
            ->map(fn (SocialAddonPolicy $policy): array => [
                'id' => $policy->id,
                'advertising_medium_id' => $policy->advertising_medium_id,
                'advertising_medium_name' => $policy->advertisingMedium?->name,
                'inventory_id' => $policy->inventory_id,
                'inventory_name' => $policy->inventory?->name,
                'social_service_type_id' => $policy->social_service_type_id,
                'service_type_name' => $policy->serviceType?->name,
                'addon_key' => $policy->addon_key->value,
                'addon_label' => $policy->addon_key->label(),
                'state' => $policy->state->value,
                'state_label' => $policy->state->label(),
            ]);

        $media = AdvertisingMedium::query()
            ->whereHas('category', fn ($q) => $q->where('key', CanonicalAdvertisingCategories::SOCIAL_ONLINE))
            ->orderBy('sort')
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        $mediaIds = $media->pluck('id')->all();
        $inventoriesByMedium = [];
        foreach (InventoryMediumRule::query()->whereIn('advertising_medium_id', $mediaIds)->get(['inventory_id', 'advertising_medium_id']) as $rule) {
            $inventoriesByMedium[(int) $rule->advertising_medium_id][] = (int) $rule->inventory_id;
        }

        return Inertia::render('administration/social-addon-policies/index', [
            'policies' => $policies,
            'media' => $media,
            'inventories' => Inventory::query()->orderBy('name')->get(['id', 'code', 'name']),
            'inventoriesByMedium' => (object) $inventoriesByMedium,
            'serviceTypes' => SocialServiceType::query()
                ->whereIn('advertising_medium_id', $mediaIds)
                ->orderBy('sort')
                ->orderBy('name')
                ->get(['id', 'code', 'name', 'advertising_medium_id']),
            'addons' => collect(SocialAddonKey::cases())->map(fn (SocialAddonKey $key): array => [
                'value' => $key->value,
                'label' => $key->label(),
            ])->values(),
            'states' => collect(SocialAddonState::cases())->map(fn (SocialAddonState $state): array => [
                'value' => $state->value,
                'label' => $state->label(),
            ])->values(),
        ]);
    }

    public function save(Request $request, SocialAddonPolicyAdminWriter $writer): RedirectResponse
    {
        $this->authorize('access-administration');
        $policy = $writer->save($request->all(), $request->user());

        return redirect()->route('administration.social-addon-policies.index')
            ->with('success', $policy === null
                ? 'Konfiguration entfernt (Erben der übergeordneten Ebene).'
                : 'Konfiguration gespeichert.');
    }
}
