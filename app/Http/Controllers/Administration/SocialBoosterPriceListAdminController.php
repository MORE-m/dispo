<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Models\AdvertisingMedium;
use App\Models\Influencer;
use App\Models\Inventory;
use App\Models\InventoryMediumRule;
use App\Models\SocialBoosterPriceList;
use App\Models\SocialServiceType;
use App\Services\Social\Admin\SocialBoosterPriceListAdminWriter;
use App\Support\Advertising\CanonicalAdvertisingCategories;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * SOCIAL-CONFIG-02: Admin Booster-Standardbeträge (einmaliger Gesamtbetrag je Position).
 */
class SocialBoosterPriceListAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('access-administration');

        $lists = SocialBoosterPriceList::query()
            ->with(['inventory', 'serviceType', 'advertisingMedium', 'influencer'])
            ->orderByDesc('year')
            ->orderByDesc('revision_number')
            ->limit(200)
            ->get()
            ->map(fn (SocialBoosterPriceList $list): array => [
                'id' => $list->id,
                'name' => $list->name,
                'inventory_id' => $list->inventory_id,
                'inventory_name' => $list->inventory?->name,
                'inventory_code' => $list->inventory?->code,
                'advertising_medium_id' => $list->advertising_medium_id,
                'medium_name' => $list->advertisingMedium?->name,
                'social_service_type_id' => $list->social_service_type_id,
                'service_type_name' => $list->serviceType?->name,
                'influencer_id' => $list->influencer_id,
                'influencer_name' => $list->influencer?->display_name,
                'year' => $list->year,
                'revision_number' => $list->revision_number,
                'status' => $list->status->value,
                'amount' => (string) $list->amount,
                'lock_version' => $list->lock_version,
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

        $influencers = Influencer::query()
            ->where('is_active', true)
            ->with(['inventories:id', 'advertisingMedia:id'])
            ->orderBy('display_name')
            ->get()
            ->map(fn (Influencer $influencer): array => [
                'id' => $influencer->id,
                'display_name' => $influencer->display_name,
                'inventory_ids' => $influencer->inventories->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                'advertising_medium_ids' => $influencer->advertisingMedia->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            ]);

        return Inertia::render('administration/social-booster-prices/index', [
            'lists' => $lists,
            'media' => $media,
            'inventories' => Inventory::query()->orderBy('name')->get(['id', 'code', 'name']),
            'inventoriesByMedium' => (object) $inventoriesByMedium,
            'serviceTypes' => SocialServiceType::query()
                ->whereIn('advertising_medium_id', $mediaIds)
                ->orderBy('sort')
                ->orderBy('name')
                ->get(['id', 'code', 'name', 'advertising_medium_id']),
            'influencers' => $influencers,
        ]);
    }

    public function store(Request $request, SocialBoosterPriceListAdminWriter $writer): RedirectResponse
    {
        $this->authorize('access-administration');
        $writer->createDraft($request->all(), $request->user());

        return redirect()->route('administration.social-booster-prices.index')
            ->with('success', 'Booster-Standardbetrag als Entwurf angelegt.');
    }

    public function update(Request $request, SocialBoosterPriceList $socialBoosterPriceList, SocialBoosterPriceListAdminWriter $writer): RedirectResponse
    {
        $this->authorize('access-administration');
        $writer->updateDraft($socialBoosterPriceList, $request->all(), $request->user());

        return redirect()->route('administration.social-booster-prices.index')
            ->with('success', 'Entwurf gespeichert.');
    }

    public function activate(Request $request, SocialBoosterPriceList $socialBoosterPriceList, SocialBoosterPriceListAdminWriter $writer): RedirectResponse
    {
        $this->authorize('access-administration');
        $writer->activate($socialBoosterPriceList, $request->all(), $request->user());

        return redirect()->route('administration.social-booster-prices.index')
            ->with('success', 'Booster-Standardbetrag aktiviert.');
    }
}
