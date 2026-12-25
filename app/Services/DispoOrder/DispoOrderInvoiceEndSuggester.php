<?php

namespace App\Services\DispoOrder;

use App\Models\DispoOrder;
use App\Models\DispoOrderPosition;
use App\Support\DispoOrder\DerivedCampaignPeriodContract;
use App\Support\DispoOrder\InvoiceEndMonthsContract;
use Illuminate\Support\Carbon;

/**
 * Schlägt alle Monate des effektiven Positionsflights vor.
 * Offene oder unbekannte Zeiträume erzeugen keinen Vorschlag.
 */
final class DispoOrderInvoiceEndSuggester
{
    public function __construct(
        private readonly DispoOrderCampaignPeriodDeriver $campaignPeriodDeriver,
    ) {}

    /**
     * @return list<string>|null
     */
    public function suggestForPosition(DispoOrderPosition $position): ?array
    {
        if ($position->isProductionLine()) {
            return null;
        }

        $effective = $this->campaignPeriodDeriver->effectivePeriodForPosition($position);
        if ($effective['result'] !== DerivedCampaignPeriodContract::RESULT_CONTRIBUTING) {
            return null;
        }

        $start = $effective['start'] ?? null;
        $end = $effective['end'] ?? null;
        if (! is_string($start) || ! is_string($end) || $start === '' || $end === '') {
            return null;
        }

        return $this->monthsBetween($start, $end);
    }

    public function applyForOrder(DispoOrder $order): void
    {
        $order->loadMissing([
            'positions' => fn ($q) => $q->orderBy('sort')->orderBy('id'),
            'positions.fieldValues.snapshotFieldDefinition',
        ]);

        foreach ($order->positions as $position) {
            $this->applyForPosition($position);
        }
    }

    public function applyForPosition(DispoOrderPosition $position): void
    {
        if ($position->isProductionLine()) {
            return;
        }

        $suggested = $this->suggestForPosition($position);
        $current = InvoiceEndMonthsContract::canonicalize(
            is_array($position->invoice_end_months) ? $position->invoice_end_months : [],
        );
        $source = InvoiceEndMonthsContract::inferSource(
            $current,
            is_string($position->invoice_end_selection_source)
                ? $position->invoice_end_selection_source
                : null,
        );

        $position->invoice_end_months_suggested = $suggested;

        if ($source === InvoiceEndMonthsContract::SOURCE_MANUAL
            || $source === InvoiceEndMonthsContract::SOURCE_LEGACY
        ) {
            $position->save();

            return;
        }

        $position->invoice_end_months = $suggested;
        $position->invoice_end_selection_source = $suggested === null
            ? null
            : InvoiceEndMonthsContract::SOURCE_AUTO;
        $position->save();
    }

    /**
     * @return list<string>
     */
    public function monthsBetween(string $start, string $end): array
    {
        $cursor = Carbon::parse($start)->startOfMonth();
        $last = Carbon::parse($end)->startOfMonth();
        $months = [];

        while ($cursor->lte($last)) {
            $months[] = $cursor->format('Y-m');
            $cursor->addMonth();
        }

        return $months;
    }
}
