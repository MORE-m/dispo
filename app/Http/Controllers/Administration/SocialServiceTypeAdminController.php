<?php

namespace App\Http\Controllers\Administration;

use App\Enums\SocialServiceUnit;
use App\Http\Controllers\Controller;
use App\Models\AdvertisingMedium;
use App\Models\SocialServiceType;
use App\Services\Social\Admin\SocialServiceTypeAdminWriter;
use App\Support\Advertising\CanonicalAdvertisingCategories;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * WP-P2-03 / S02: Admin CRUD Social-Leistungsarten.
 */
class SocialServiceTypeAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('access-administration');

        $types = SocialServiceType::query()
            ->with('advertisingMedium')
            ->orderBy('sort')
            ->orderBy('name')
            ->get()
            ->map(fn (SocialServiceType $type): array => [
                'id' => $type->id,
                'code' => $type->code,
                'name' => $type->name,
                'description' => $type->description,
                'advertising_medium_id' => $type->advertising_medium_id,
                'advertising_medium_name' => $type->advertisingMedium?->name,
                'advertising_medium_code' => $type->advertisingMedium?->code,
                'unit' => $type->unit->value,
                'unit_label' => $type->unit->label(),
                'sort' => $type->sort,
                'is_active' => $type->is_active,
                'lock_version' => $type->lock_version,
            ]);

        $media = AdvertisingMedium::query()
            ->whereHas('category', fn ($q) => $q->where('key', CanonicalAdvertisingCategories::SOCIAL_ONLINE))
            ->orderBy('sort')
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        return Inertia::render('administration/social-service-types/index', [
            'types' => $types,
            'media' => $media,
            'units' => collect(SocialServiceUnit::cases())->map(fn ($u) => [
                'value' => $u->value,
                'label' => $u->label(),
            ]),
        ]);
    }

    public function store(Request $request, SocialServiceTypeAdminWriter $writer): RedirectResponse
    {
        $this->authorize('access-administration');
        $writer->create($request->all(), $request->user());

        return redirect()->route('administration.social-service-types.index')
            ->with('success', 'Leistungsart angelegt.');
    }

    public function update(Request $request, SocialServiceType $socialServiceType, SocialServiceTypeAdminWriter $writer): RedirectResponse
    {
        $this->authorize('access-administration');
        $writer->update($socialServiceType, $request->all(), $request->user());

        return redirect()->route('administration.social-service-types.index')
            ->with('success', 'Leistungsart gespeichert.');
    }

    public function deactivate(Request $request, SocialServiceType $socialServiceType, SocialServiceTypeAdminWriter $writer): RedirectResponse
    {
        $this->authorize('access-administration');
        $writer->deactivate($socialServiceType, $request->all(), $request->user());

        return redirect()->route('administration.social-service-types.index')
            ->with('success', 'Leistungsart deaktiviert.');
    }
}
