<?php

namespace App\Services\Overview;

use App\Models\Calculation;
use App\Models\CalculationPosition;
use App\Models\DispoOrder;
use App\Models\DispoOrderPosition;
use App\Services\Calculation\Decimal;
use App\Support\Barter\GegengeschaeftContract;
use Illuminate\Database\Eloquent\Builder;

/**
 * BAR-07: Gegengeschäft-Filter und Positions-Summen für Calc-/Dispo-Übersichten.
 *
 * Summiert ausschließlich Positionswerte (keine Auftragskopien), damit gemischte
 * Aufträge nicht doppelt gezählt werden. Werte sind kalkulierte Werbewerte:
 * media_gross/media_net = Mediabrutto/-netto; nn_invest = bestehendes Positions-
 * N/N (kann Produktions-/Zusatzkosten enthalten, falls auf der Position vorhanden).
 * Keine zusätzlichen Status-/Revisions-Ausschlüsse – Sichtbarkeit bleibt beim
 * bestehenden Index-/Rechtevertrag; Entwürfe/Ablehnungen/Stornos/Revisionen
 * fließen mit, sofern sie im Index sichtbar sind.
 */
final class TradeTypeOverviewService
{
    /**
     * @param  Builder<Calculation>  $query
     * @return Builder<Calculation>
     */
    public function scopeCalculationsByTradeType(Builder $query, string $filter): Builder
    {
        $filter = GegengeschaeftContract::normalizeFilter($filter);

        return match ($filter) {
            GegengeschaeftContract::FILTER_BARTER => $query->whereHas(
                'positions',
                fn (Builder $positions): Builder => $this->scopeBarterPositions($positions),
            ),
            GegengeschaeftContract::FILTER_REGULAR => $query->whereDoesntHave(
                'positions',
                fn (Builder $positions): Builder => $this->scopeBarterPositions($positions),
            ),
            default => $query,
        };
    }

    /**
     * @param  Builder<DispoOrder>  $query
     * @return Builder<DispoOrder>
     */
    public function scopeDispoOrdersByTradeType(Builder $query, string $filter): Builder
    {
        $filter = GegengeschaeftContract::normalizeFilter($filter);

        return match ($filter) {
            GegengeschaeftContract::FILTER_BARTER => $query->whereHas(
                'positions',
                fn (Builder $positions): Builder => $this->scopeBarterPositions($positions),
            ),
            GegengeschaeftContract::FILTER_REGULAR => $query->whereDoesntHave(
                'positions',
                fn (Builder $positions): Builder => $this->scopeBarterPositions($positions),
            ),
            default => $query,
        };
    }

    /**
     * Positionssummen über alle Treffer der (noch nicht paginierten) Eltern-Query.
     *
     * @param  Builder<Calculation>  $calculationsQuery
     * @return array{
     *     media_gross: string,
     *     media_net: string,
     *     nn_invest: string,
     *     positions_count: int,
     *     value_kind: 'werbewert'
     * }
     */
    public function sumCalculationPositions(Builder $calculationsQuery, string $positionFilter): array
    {
        $query = CalculationPosition::query()
            ->whereIn(
                'calculation_id',
                (clone $calculationsQuery)->select('calculations.id'),
            );

        $this->scopePositionsByTradeType($query, $positionFilter);

        return $this->aggregatePositionMoney($query);
    }

    /**
     * @param  Builder<DispoOrder>  $ordersQuery
     * @return array{
     *     media_gross: string,
     *     media_net: string,
     *     nn_invest: string,
     *     positions_count: int,
     *     value_kind: 'werbewert'
     * }
     */
    public function sumDispoOrderPositions(Builder $ordersQuery, string $positionFilter): array
    {
        $query = DispoOrderPosition::query()
            ->whereIn(
                'dispo_order_id',
                (clone $ordersQuery)->select('dispo_orders.id'),
            );

        $this->scopePositionsByTradeType($query, $positionFilter);

        return $this->aggregatePositionMoney($query);
    }

    /**
     * @param  Builder<CalculationPosition>|Builder<DispoOrderPosition>  $query
     * @return Builder<CalculationPosition>|Builder<DispoOrderPosition>
     */
    public function scopePositionsByTradeType(Builder $query, string $filter): Builder
    {
        $filter = GegengeschaeftContract::normalizeFilter($filter);

        return match ($filter) {
            GegengeschaeftContract::FILTER_BARTER => $this->scopeBarterPositions($query),
            GegengeschaeftContract::FILTER_REGULAR => $query->where(function (Builder $inner): void {
                $inner->whereNull('booking_code')
                    ->orWhere('booking_code', '!=', GegengeschaeftContract::BOOKING_CODE);
            }),
            default => $query,
        };
    }

    /**
     * @param  Builder<CalculationPosition>|Builder<DispoOrderPosition>  $query
     * @return Builder<CalculationPosition>|Builder<DispoOrderPosition>
     */
    private function scopeBarterPositions(Builder $query): Builder
    {
        return $query->where('booking_code', GegengeschaeftContract::BOOKING_CODE);
    }

    /**
     * @param  Builder<CalculationPosition>|Builder<DispoOrderPosition>  $query
     * @return array{
     *     media_gross: string,
     *     media_net: string,
     *     nn_invest: string,
     *     positions_count: int,
     *     value_kind: 'werbewert'
     * }
     */
    private function aggregatePositionMoney(Builder $query): array
    {
        $row = (clone $query)
            ->toBase()
            ->selectRaw('COUNT(*) as positions_count')
            ->selectRaw('COALESCE(SUM(media_gross), 0) as media_gross_sum')
            ->selectRaw('COALESCE(SUM(position_discount_amount), 0) as position_discount_sum')
            ->selectRaw('COALESCE(SUM(order_discount_amount), 0) as order_discount_sum')
            ->selectRaw('COALESCE(SUM(nn_invest), 0) as nn_invest_sum')
            ->first();

        $mediaGross = Decimal::roundMoney((string) ($row->media_gross_sum ?? '0'));
        $mediaNet = Decimal::roundMoney(Decimal::sub(
            Decimal::sub($mediaGross, (string) ($row->position_discount_sum ?? '0')),
            (string) ($row->order_discount_sum ?? '0'),
        ));
        $nnInvest = Decimal::roundMoney((string) ($row->nn_invest_sum ?? '0'));

        return [
            'media_gross' => $mediaGross,
            'media_net' => $mediaNet,
            'nn_invest' => $nnInvest,
            'positions_count' => (int) ($row->positions_count ?? 0),
            'value_kind' => 'werbewert',
        ];
    }
}
