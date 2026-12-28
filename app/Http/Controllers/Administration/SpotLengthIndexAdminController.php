<?php

namespace App\Http\Controllers\Administration;

use App\Enums\InventoryType;
use App\Enums\SpotLengthIndexScheduleStatus;
use App\Enums\SpotLengthIndexScope;
use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\Inventory;
use App\Models\SpotLengthIndexSchedule;
use App\Services\SpotLengthIndex\Admin\SpotLengthIndexScheduleAdminWriter;
use App\Support\Inventory\InventoryIdentity;
use App\Support\PriceList\PriceListCalendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SpotLengthIndexAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('access-administration');

        $status = (string) $request->query('status', 'all');
        $year = $request->query('year');
        $inventoryId = $request->query('inventory_id');
        $scope = (string) $request->query('scope', 'all');

        if (! in_array($status, ['all', ...array_column(SpotLengthIndexScheduleStatus::cases(), 'value')], true)) {
            $status = 'all';
        }
        if (! in_array($scope, ['all', SpotLengthIndexScope::Standard->value, SpotLengthIndexScope::Inventory->value], true)) {
            $scope = 'all';
        }

        $query = SpotLengthIndexSchedule::query()
            ->with(['inventory', 'bands'])
            ->orderByDesc('price_year')
            ->orderBy('scope_key')
            ->orderByDesc('version_number');

        if ($status !== 'all') {
            $query->where('status', $status);
        }
        if ($scope !== 'all') {
            $query->where('scope', $scope);
        }
        if (is_numeric($year)) {
            $query->where('price_year', (int) $year);
        }
        if (is_numeric($inventoryId)) {
            $query->where('inventory_id', (int) $inventoryId);
        }

        $schedules = $query->get();
        $activeStandards = SpotLengthIndexSchedule::query()
            ->where('scope', SpotLengthIndexScope::Standard)
            ->where('status', SpotLengthIndexScheduleStatus::Active)
            ->pluck('price_year')
            ->map(fn ($year): int => (int) $year)
            ->all();

        return Inertia::render('administration/spot-length-indexes/index', [
            'filters' => [
                'status' => $status,
                'scope' => $scope,
                'year' => is_numeric($year) ? (int) $year : null,
                'inventory_id' => is_numeric($inventoryId) ? (int) $inventoryId : null,
            ],
            'inventories' => $this->inventoryOptions(),
            'currentYear' => PriceListCalendar::currentYear(),
            'yearReadiness' => $this->yearReadiness($activeStandards),
            'schedules' => $schedules->map(function (SpotLengthIndexSchedule $schedule) use ($activeStandards): array {
                return $this->serializeRow($schedule, in_array($schedule->price_year, $activeStandards, true));
            })->values()->all(),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('access-administration');

        $copyFrom = (int) $request->query('copy_from', 0);
        $copy = $copyFrom > 0
            ? SpotLengthIndexSchedule::query()->with('bands')->find($copyFrom)
            : null;

        return Inertia::render('administration/spot-length-indexes/create', [
            'inventories' => $this->inventoryOptions(),
            'currentYear' => PriceListCalendar::currentYear(),
            'copySource' => $copy === null ? null : $this->serializeDetail($copy),
            'defaults' => [
                'price_year' => (int) $request->query('price_year', $copy !== null ? $copy->price_year : PriceListCalendar::currentYear()),
                'inventory_id' => $request->query('inventory_id', $copy?->inventory_id),
                'as_individual_from_standard' => $request->boolean('from_standard'),
            ],
        ]);
    }

    public function store(Request $request, SpotLengthIndexScheduleAdminWriter $writer): RedirectResponse
    {
        $this->authorize('access-administration');
        $actor = $request->user();
        abort_if($actor === null, 403);

        $validated = $request->validate([
            'price_year' => ['required', 'integer', 'min:1990', 'max:2100'],
            'inventory_id' => ['nullable', 'integer', 'exists:inventories,id'],
            'notes' => ['nullable', 'string', 'max:500'],
            'copy_from_id' => ['nullable', 'integer', 'exists:spot_length_index_schedules,id'],
            'bands' => ['sometimes', 'array'],
        ]);

        if (! empty($validated['copy_from_id'])) {
            $source = SpotLengthIndexSchedule::query()->findOrFail((int) $validated['copy_from_id']);
            $schedule = $writer->copyAsDraft($source, $validated, $actor);
        } else {
            $schedule = $writer->createDraft($validated, $actor);
        }

        return redirect()
            ->route('administration.spot-length-indexes.show', $schedule)
            ->with('success', 'Staffel-Entwurf gespeichert.');
    }

    public function show(SpotLengthIndexSchedule $spotLengthIndexSchedule): Response
    {
        $this->authorize('access-administration');
        $spotLengthIndexSchedule->load(['bands', 'inventory', 'createdBy', 'activatedBy', 'supersededSchedule']);

        $history = AuditEvent::query()
            ->where('auditable_type', SpotLengthIndexSchedule::class)
            ->where('auditable_id', $spotLengthIndexSchedule->id)
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (AuditEvent $event): array => [
                'id' => $event->id,
                'action' => $event->action,
                'user_id' => $event->user_id,
                'created_at' => optional($event->created_at)?->toIso8601String(),
            ])
            ->values()
            ->all();

        $versions = SpotLengthIndexSchedule::query()
            ->where('price_year', $spotLengthIndexSchedule->price_year)
            ->where('scope_key', $spotLengthIndexSchedule->scope_key)
            ->orderByDesc('version_number')
            ->get(['id', 'version_number', 'status', 'activated_at']);

        $standard = SpotLengthIndexSchedule::query()
            ->where('price_year', $spotLengthIndexSchedule->price_year)
            ->where('scope', SpotLengthIndexScope::Standard)
            ->where('status', SpotLengthIndexScheduleStatus::Active)
            ->first();

        return Inertia::render('administration/spot-length-indexes/show', [
            'schedule' => $this->serializeDetail($spotLengthIndexSchedule),
            'history' => $history,
            'versions' => $versions->map(fn (SpotLengthIndexSchedule $row): array => [
                'id' => $row->id,
                'version_number' => $row->version_number,
                'status' => $row->status->value,
                'status_label' => $row->status->label(),
                'activated_at' => optional($row->activated_at)?->toIso8601String(),
            ])->values()->all(),
            'standardAvailable' => $standard !== null,
            'inventories' => $this->inventoryOptions(),
        ]);
    }

    public function update(Request $request, SpotLengthIndexSchedule $spotLengthIndexSchedule, SpotLengthIndexScheduleAdminWriter $writer): RedirectResponse
    {
        $this->authorize('access-administration');
        $actor = $request->user();
        abort_if($actor === null, 403);

        $validated = $request->validate([
            'lock_version' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:500'],
            'bands' => ['required', 'array'],
        ]);

        $writer->updateDraft($spotLengthIndexSchedule, $validated, $actor);

        return back()->with('success', 'Entwurf gespeichert.');
    }

    public function validateSchedule(SpotLengthIndexSchedule $spotLengthIndexSchedule, SpotLengthIndexScheduleAdminWriter $writer): RedirectResponse
    {
        $this->authorize('access-administration');
        $result = $writer->validateForActivation($spotLengthIndexSchedule);

        return back()->with(
            $result['ok'] ? 'success' : 'error',
            $result['ok'] ? 'Die Staffel ist aktivierbar.' : implode(' ', $result['errors']),
        );
    }

    public function activate(Request $request, SpotLengthIndexSchedule $spotLengthIndexSchedule, SpotLengthIndexScheduleAdminWriter $writer): RedirectResponse
    {
        $this->authorize('access-administration');
        $actor = $request->user();
        abort_if($actor === null, 403);
        $validated = $request->validate(['lock_version' => ['required', 'integer', 'min:1']]);
        $writer->activate($spotLengthIndexSchedule, $validated, $actor);

        return back()->with('success', 'Staffel aktiviert. Bestehende Positionen bleiben unverändert.');
    }

    public function deactivate(Request $request, SpotLengthIndexSchedule $spotLengthIndexSchedule, SpotLengthIndexScheduleAdminWriter $writer): RedirectResponse
    {
        $this->authorize('access-administration');
        $actor = $request->user();
        abort_if($actor === null, 403);
        $validated = $request->validate(['lock_version' => ['required', 'integer', 'min:1']]);
        $writer->deactivateIndividual($spotLengthIndexSchedule, $validated, $actor);

        return back()->with('success', 'Individuelle Staffel deaktiviert. Neue Bindungen nutzen die Standardstaffel.');
    }

    public function copy(Request $request, SpotLengthIndexSchedule $spotLengthIndexSchedule, SpotLengthIndexScheduleAdminWriter $writer): RedirectResponse
    {
        $this->authorize('access-administration');
        $actor = $request->user();
        abort_if($actor === null, 403);
        $validated = $request->validate([
            'price_year' => ['nullable', 'integer', 'min:1990', 'max:2100'],
            'inventory_id' => ['nullable', 'integer', 'exists:inventories,id'],
        ]);
        $copy = $writer->copyAsDraft($spotLengthIndexSchedule, $validated, $actor);

        return redirect()
            ->route('administration.spot-length-indexes.show', $copy)
            ->with('success', 'Staffel als neuer Entwurf kopiert.');
    }

    public function destroy(Request $request, SpotLengthIndexSchedule $spotLengthIndexSchedule, SpotLengthIndexScheduleAdminWriter $writer): RedirectResponse
    {
        $this->authorize('access-administration');
        $actor = $request->user();
        abort_if($actor === null, 403);
        $writer->deleteDraft($spotLengthIndexSchedule, $actor);

        return redirect()
            ->route('administration.spot-length-indexes.index')
            ->with('success', 'Unbenutzter Entwurf gelöscht.');
    }

    /**
     * @param  array<int, int>  $activeStandards
     * @return list<array{price_year: int, standard_available: bool, individual_count: int}>
     */
    private function yearReadiness(array $activeStandards): array
    {
        $current = PriceListCalendar::currentYear();
        $years = [$current, $current + 1];
        $individualCounts = SpotLengthIndexSchedule::query()
            ->where('scope', SpotLengthIndexScope::Inventory)
            ->where('status', SpotLengthIndexScheduleStatus::Active)
            ->selectRaw('price_year, COUNT(*) as aggregate')
            ->groupBy('price_year')
            ->pluck('aggregate', 'price_year');

        $rows = [];
        foreach ($years as $year) {
            $rows[] = [
                'price_year' => $year,
                'standard_available' => in_array($year, $activeStandards, true),
                'individual_count' => (int) ($individualCounts[$year] ?? 0),
            ];
        }

        return $rows;
    }

    /**
     * @return list<array{id: int, name: string, code: string, type: string, type_label: string}>
     */
    private function inventoryOptions(): array
    {
        $options = [];
        foreach (Inventory::query()->orderBy('sort')->orderBy('name')->get(['id', 'name', 'code', 'type']) as $inventory) {
            $options[] = [
                'id' => $inventory->id,
                'name' => $inventory->name,
                'code' => $inventory->code,
                'type' => $inventory->type->value,
                'type_label' => InventoryIdentity::typeLabel($inventory->type),
            ];
        }

        return $options;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeRow(SpotLengthIndexSchedule $schedule, bool $standardAvailable): array
    {
        return [
            'id' => $schedule->id,
            'price_year' => $schedule->price_year,
            'scope' => $schedule->scope->value,
            'scope_label' => $schedule->scope->label(),
            'inventory_id' => $schedule->inventory_id,
            'inventory_name' => $schedule->inventory?->name,
            'inventory_type' => $schedule->inventory?->type?->value,
            'inventory_type_label' => $schedule->inventory?->type instanceof InventoryType
                ? InventoryIdentity::typeLabel($schedule->inventory->type)
                : null,
            'version_number' => $schedule->version_number,
            'status' => $schedule->status->value,
            'status_label' => $schedule->status->label(),
            'band_count' => $schedule->bands->count(),
            'updated_at' => optional($schedule->updated_at)?->toIso8601String(),
            'activated_at' => optional($schedule->activated_at)?->toIso8601String(),
            'standard_available' => $standardAvailable,
            'individual_deviation' => $schedule->scope === SpotLengthIndexScope::Inventory,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeDetail(SpotLengthIndexSchedule $schedule): array
    {
        $schedule->loadMissing(['bands', 'inventory', 'createdBy', 'activatedBy']);

        return [
            ...$this->serializeRow($schedule, true),
            'lock_version' => $schedule->lock_version,
            'editable' => $schedule->status->isEditable(),
            'notes' => $schedule->notes,
            'created_by' => $schedule->createdBy?->name,
            'activated_by' => $schedule->activatedBy?->name,
            'superseded_schedule_id' => $schedule->superseded_schedule_id,
            'bands' => $schedule->bands->map(fn ($band): array => [
                'id' => $band->id,
                'min_seconds' => $band->min_seconds,
                'max_seconds' => $band->max_seconds,
                'index_value' => (string) $band->index_value,
                'sort' => $band->sort,
            ])->values()->all(),
        ];
    }
}
