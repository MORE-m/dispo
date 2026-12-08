<?php

namespace App\Http\Controllers\Administration;

use App\Enums\DayGroup;
use App\Http\Controllers\Controller;
use App\Models\AdvertisingMedium;
use App\Models\Inventory;
use App\Models\SwfSchedule;
use App\Services\Swf\Admin\SwfScheduleAdminWriter;
use App\Support\Advertising\CanonicalAdvertisingCategories;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * SWF-SCHEDULE-01 / SWF-008: Admin CRUD für feste SWF-Zeitschienen (keine Löschung, nur Deaktivierung).
 */
class SwfScheduleAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('access-administration');

        $schedules = SwfSchedule::query()
            ->with(['advertisingMedium', 'inventory'])
            ->orderBy('advertising_medium_id')
            ->orderBy('sort')
            ->orderBy('name')
            ->get()
            ->map(fn (SwfSchedule $schedule): array => [
                'id' => $schedule->id,
                'name' => $schedule->name,
                'advertising_medium_id' => $schedule->advertising_medium_id,
                'advertising_medium_name' => $schedule->advertisingMedium?->name,
                'advertising_medium_code' => $schedule->advertisingMedium?->code,
                'inventory_id' => $schedule->inventory_id,
                'inventory_name' => $schedule->inventory?->name,
                'start_hour' => $schedule->start_hour,
                'end_hour_exclusive' => $schedule->end_hour_exclusive,
                'day_group' => $schedule->day_group->value,
                'day_group_label' => $schedule->day_group->label(),
                'sort' => $schedule->sort,
                'is_active' => $schedule->is_active,
                'lock_version' => $schedule->lock_version,
            ]);

        $media = AdvertisingMedium::query()
            ->whereHas('category', fn ($query) => $query->where('key', CanonicalAdvertisingCategories::SPECIAL_ADVERTISING_FORMATS))
            ->orderBy('sort')
            ->orderBy('name')
            ->get(['id', 'code', 'name'])
            ->map(fn (AdvertisingMedium $medium): array => [
                'id' => $medium->id,
                'code' => $medium->code,
                'name' => $medium->name,
                'is_binding' => in_array($medium->code, SwfSchedule::BINDING_MEDIUM_CODES, true),
            ])
            // Verbindliche Medien (Trailer, Promo, Pay-Off) zuerst; sonst Katalogreihenfolge.
            ->sortBy(fn (array $medium): int => $medium['is_binding'] ? 0 : 1)
            ->values();

        return Inertia::render('administration/swf-schedules/index', [
            'schedules' => $schedules,
            'media' => $media,
            'inventories' => Inventory::query()->orderBy('sort')->orderBy('name')->get(['id', 'code', 'name']),
            'dayGroups' => DayGroup::options(),
        ]);
    }

    public function store(Request $request, SwfScheduleAdminWriter $writer): RedirectResponse
    {
        $this->authorize('access-administration');
        $writer->create($request->all(), $request->user());

        return redirect()->route('administration.swf-schedules.index')
            ->with('success', 'Zeitschiene angelegt.');
    }

    public function update(Request $request, SwfSchedule $swfSchedule, SwfScheduleAdminWriter $writer): RedirectResponse
    {
        $this->authorize('access-administration');
        $writer->update($swfSchedule, $request->all(), $request->user());

        return redirect()->route('administration.swf-schedules.index')
            ->with('success', 'Zeitschiene gespeichert.');
    }

    public function deactivate(Request $request, SwfSchedule $swfSchedule, SwfScheduleAdminWriter $writer): RedirectResponse
    {
        $this->authorize('access-administration');
        $writer->deactivate($swfSchedule, $request->all(), $request->user());

        return redirect()->route('administration.swf-schedules.index')
            ->with('success', 'Zeitschiene deaktiviert.');
    }
}
