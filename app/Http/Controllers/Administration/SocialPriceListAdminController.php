<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Models\Influencer;
use App\Models\Inventory;
use App\Models\SocialPriceList;
use App\Models\SocialServiceType;
use App\Services\Social\Admin\SocialPriceListAdminWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * WP-P2-03: Admin Social-Standardpreise.
 */
class SocialPriceListAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('access-administration');

        $lists = SocialPriceList::query()
            ->with(['inventory', 'serviceType', 'advertisingMedium'])
            ->orderByDesc('year')
            ->orderByDesc('revision_number')
            ->limit(200)
            ->get()
            ->map(fn (SocialPriceList $list): array => [
                'id' => $list->id,
                'name' => $list->name,
                'inventory_id' => $list->inventory_id,
                'inventory_name' => $list->inventory?->name,
                'inventory_code' => $list->inventory?->code,
                'medium_code' => $list->advertisingMedium?->code,
                'service_type_code' => $list->serviceType?->code,
                'service_type_name' => $list->serviceType?->name,
                'influencer_id' => $list->influencer_id,
                'influencer_name' => $list->influencer_id !== null
                    ? Influencer::query()->whereKey($list->influencer_id)->value('display_name')
                    : null,
                'year' => $list->year,
                'revision_number' => $list->revision_number,
                'status' => $list->status->value,
                'unit_price' => (string) $list->unit_price,
                'lock_version' => $list->lock_version,
            ]);

        return Inertia::render('administration/social-prices/index', [
            'lists' => $lists,
            'inventories' => Inventory::query()->orderBy('name')->get(['id', 'code', 'name']),
            'serviceTypes' => SocialServiceType::query()->orderBy('name')->get(['id', 'code', 'name', 'advertising_medium_id']),
            'influencers' => Influencer::query()
                ->where('is_active', true)
                ->with(['inventories:id', 'advertisingMedia:id'])
                ->orderBy('display_name')
                ->get()
                ->map(fn (Influencer $influencer): array => [
                    'id' => $influencer->id,
                    'display_name' => $influencer->display_name,
                    'inventory_ids' => $influencer->inventories->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                    'advertising_medium_ids' => $influencer->advertisingMedia->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                ]),
        ]);
    }

    public function store(Request $request, SocialPriceListAdminWriter $writer): RedirectResponse
    {
        $this->authorize('access-administration');
        $writer->createDraft($request->all(), $request->user());

        return redirect()->route('administration.social-prices.index')
            ->with('success', 'Social-Preislisten-Entwurf angelegt.');
    }

    public function update(Request $request, SocialPriceList $socialPriceList, SocialPriceListAdminWriter $writer): RedirectResponse
    {
        $this->authorize('access-administration');
        $writer->updateDraft($socialPriceList, $request->all(), $request->user());

        return redirect()->route('administration.social-prices.index')
            ->with('success', 'Entwurf gespeichert.');
    }

    public function activate(Request $request, SocialPriceList $socialPriceList, SocialPriceListAdminWriter $writer): RedirectResponse
    {
        $this->authorize('access-administration');
        $writer->activate($socialPriceList, $request->all(), $request->user());

        return redirect()->route('administration.social-prices.index')
            ->with('success', 'Social-Preisliste aktiviert.');
    }
}
