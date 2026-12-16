<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Models\AdvertisingMedium;
use App\Models\Influencer;
use App\Models\Inventory;
use App\Services\Social\Admin\InfluencerAdminWriter;
use App\Support\Advertising\CanonicalAdvertisingCategories;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * SOCIAL-V2: Admin CRUD Influencer-Stamm.
 */
class InfluencerAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('access-administration');

        $influencers = Influencer::query()
            ->with(['inventories:id,code,name', 'advertisingMedia:id,code,name'])
            ->orderBy('display_name')
            ->get()
            ->map(fn (Influencer $influencer): array => [
                'id' => $influencer->id,
                'display_name' => $influencer->display_name,
                'is_active' => $influencer->is_active,
                'lock_version' => $influencer->lock_version,
                'inventory_ids' => $influencer->inventories->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                'inventory_labels' => $influencer->inventories->map(fn (Inventory $inv) => $inv->name)->values()->all(),
                'advertising_medium_ids' => $influencer->advertisingMedia->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                'advertising_medium_labels' => $influencer->advertisingMedia->map(
                    fn (AdvertisingMedium $medium) => $medium->name,
                )->values()->all(),
            ]);

        $inventories = Inventory::query()
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        $media = AdvertisingMedium::query()
            ->whereHas('category', fn ($q) => $q->where('key', CanonicalAdvertisingCategories::SOCIAL_ONLINE))
            ->orderBy('sort')
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        return Inertia::render('administration/influencers/index', [
            'influencers' => $influencers,
            'inventories' => $inventories,
            'media' => $media,
        ]);
    }

    public function store(Request $request, InfluencerAdminWriter $writer): RedirectResponse
    {
        $this->authorize('access-administration');
        $writer->create($request->all(), $request->user());

        return redirect()->route('administration.influencers.index')
            ->with('success', 'Influencer angelegt.');
    }

    public function update(Request $request, Influencer $influencer, InfluencerAdminWriter $writer): RedirectResponse
    {
        $this->authorize('access-administration');
        $writer->update($influencer, $request->all(), $request->user());

        return redirect()->route('administration.influencers.index')
            ->with('success', 'Influencer gespeichert.');
    }

    public function deactivate(Request $request, Influencer $influencer, InfluencerAdminWriter $writer): RedirectResponse
    {
        $this->authorize('access-administration');
        $writer->deactivate($influencer, $request->all(), $request->user());

        return redirect()->route('administration.influencers.index')
            ->with('success', 'Influencer deaktiviert.');
    }
}
