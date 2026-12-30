<?php

namespace App\Services\StandardOffer;

use App\Enums\DiscountType;
use App\Enums\ProductionPriceSource;
use App\Models\Calculation;
use App\Models\CalculationPosition;
use App\Models\CalculationPositionProductionLine;
use App\Models\User;
use App\Services\Calculation\CalculationEngine;
use App\Services\Calculation\Decimal;
use App\Services\Calculation\DiscountInput;
use App\Services\Calculation\SpecialApprovalAssessor;
use App\Services\ProductionPrice\ProductionPriceResolver;
use Illuminate\Validation\ValidationException;

/**
 * PO-PRE-UAT-UX-03 / WP-11: Produktionspreise bei Übernahme eines Standardangebots
 * kontrolliert neu auflösen. Media-Freeze bleibt unverändert.
 */
final class StandardOfferProductionTakeover
{
    public function __construct(
        private readonly ProductionPriceResolver $productionPrices,
        private readonly CalculationEngine $engine,
        private readonly SpecialApprovalAssessor $specialApproval,
    ) {}

    public function rebind(Calculation $calculation, User $user): Calculation
    {
        unset($user);

        $calculation->load(['positions.productionLines', 'positions.priceList', 'positions.discounts', 'positions.inventory', 'orderDiscounts']);

        $hasProduction = $calculation->positions->contains(
            static fn (CalculationPosition $position): bool => $position->productionLines->isNotEmpty(),
        );
        if (! $hasProduction) {
            return $calculation;
        }

        $notices = [];
        $requiresConfirmation = false;
        $mediaGross = '0.00';
        $positionDiscountTotal = '0.00';
        $orderDiscountTotal = '0.00';
        $aeTotal = '0.00';
        $nnInvest = '0.00';

        foreach ($calculation->positions as $index => $position) {
            $frozenLines = $position->productionLines;
            if ($frozenLines->isEmpty()) {
                $this->accumulatePosition($position, $mediaGross, $positionDiscountTotal, $orderDiscountTotal, $aeTotal, $nnInvest);

                continue;
            }

            $year = $position->priceList !== null ? (int) $position->priceList->year : ($position->price_year !== null ? (int) $position->price_year : null);
            $payloadLines = [];
            foreach ($frozenLines as $line) {
                $payloadLines[] = $this->payloadFromFrozenLine($line, $notices);
            }

            try {
                $resolved = $this->productionPrices->resolveLinesForPosition(
                    $payloadLines,
                    null,
                    $position->inventory,
                    $year,
                    $position->spot_method,
                    $position->kind,
                    $position->pricing_settlement_mode,
                    (int) $index,
                    (string) ($position->advertising_medium_code ?? 'spot_classic'),
                );
            } catch (ValidationException $exception) {
                $payloadLines = [];
                foreach ($frozenLines as $line) {
                    $fallback = $this->payloadFromFrozenLine($line, $notices);
                    $fallback['unit_price'] = (string) $line->unit_price;
                    $payloadLines[] = $fallback;
                    $notices[] = 'Position '.((int) $index + 1).': Produktionspreis für „'.$line->label.'“ konnte nicht als aktueller Listenpreis aufgelöst werden und wird als individuell vereinbart zur Bestätigung angeboten.';
                }
                $resolved = $this->productionPrices->resolveLinesForPosition(
                    $payloadLines,
                    null,
                    $position->inventory,
                    $year,
                    $position->spot_method,
                    $position->kind,
                    $position->pricing_settlement_mode,
                    (int) $index,
                    (string) ($position->advertising_medium_code ?? 'spot_classic'),
                );
                unset($exception);
            }

            foreach ($resolved as $lineResult) {
                $frozen = $frozenLines->firstWhere('client_key', $lineResult->clientKey);
                if ($frozen !== null
                    && $frozen->list_unit_price !== null
                    && $lineResult->listUnitPrice !== null
                    && Decimal::cmp((string) $frozen->list_unit_price, (string) $lineResult->listUnitPrice, 2) !== 0
                ) {
                    $notices[] = 'Position '.((int) $index + 1).': Listenpreis für „'.$lineResult->label.'“ hat sich von '.$frozen->list_unit_price.' auf '.$lineResult->listUnitPrice.' geändert.';
                }
            }

            $discounts = $this->discountInputs($position);
            $production = $this->engine->calculateProductionTotals(
                $resolved,
                $discounts,
                (string) $position->position_discount_percent,
                $this->orderDiscountInputs($calculation),
                (string) $position->ae_percent,
            );

            $mediaNn = Decimal::roundMoney(Decimal::sub((string) $position->nn_invest, (string) ($position->production_nn_invest ?? '0.00')));
            $position->forceFill([
                'production_gross' => $production['gross'],
                'production_nn_invest' => $production['nn'],
                'nn_invest' => Decimal::roundMoney(Decimal::add($mediaNn, $production['nn'])),
            ]);
            $position->save();

            $position->productionLines()->delete();
            foreach ($production['lines'] as $lineResult) {
                $source = $lineResult->priceSource;
                $needsConfirmation = $source === ProductionPriceSource::Individual->value;
                if ($needsConfirmation) {
                    $requiresConfirmation = true;
                    $notices[] = 'Position '.((int) $index + 1).': individuell vereinbarter Produktionspreis „'.$lineResult->label.'“ muss vor Verwendung bestätigt oder bearbeitet werden.';
                }

                $model = new CalculationPositionProductionLine;
                $model->fill([
                    'client_key' => $lineResult->clientKey,
                    'production_type' => $lineResult->productionType,
                    'label' => $lineResult->label,
                    'quantity' => $lineResult->quantity,
                    'unit_price' => $lineResult->unitPrice,
                    'list_unit_price' => $lineResult->listUnitPrice,
                    'override_reason' => $lineResult->overrideReason,
                    'price_source' => $lineResult->priceSource,
                    'requires_adoption_confirmation' => $needsConfirmation,
                    'line_gross' => $lineResult->lineGross,
                    'remark' => $lineResult->remark,
                    'production_price_list_id' => $lineResult->productionPriceListId,
                    'production_price_list_version' => $lineResult->productionPriceListVersion,
                    'is_discountable' => $lineResult->isDiscountable,
                    'is_ae_eligible' => $lineResult->isAeEligible,
                    'ae_percent' => $lineResult->aePercent,
                    'position_discount_percent' => $lineResult->positionDiscountPercent,
                    'position_discounts_snapshot' => $lineResult->positionDiscountsSnapshot,
                    'position_discount_amount' => $lineResult->positionDiscountAmount,
                    'order_discount_amount' => $lineResult->orderDiscountAmount,
                    'ae_amount' => $lineResult->aeAmount,
                    'nn_invest' => $lineResult->nnInvest,
                    'sort' => $lineResult->sort,
                ]);
                $model->calculationPosition()->associate($position);
                $model->save();
            }

            $position->unsetRelation('productionLines');
            $position->load('productionLines');
            $this->accumulatePosition($position, $mediaGross, $positionDiscountTotal, $orderDiscountTotal, $aeTotal, $nnInvest);
        }

        $calculation->forceFill([
            'media_gross' => $mediaGross,
            'nn_invest' => $nnInvest,
            'production_takeover_review' => $notices === [] ? null : [
                'notices' => array_values(array_unique($notices)),
                'requires_confirmation' => $requiresConfirmation,
            ],
        ]);
        $calculation->save();

        $fresh = $calculation->fresh(['positions.productionLines', 'positions.inventory', 'positions.discounts', 'orderDiscounts']) ?? $calculation;
        $assessment = $this->specialApproval->assessFromCalculation($fresh, $fresh->positions);
        $fresh->requires_special_approval = $assessment->requiresSpecialApproval;
        $fresh->special_approval_reasons = $assessment->reasons === [] ? null : $assessment->reasons;
        $fresh->save();

        return $fresh;
    }

    /**
     * @param  list<string>  $notices
     * @return array<string, mixed>
     */
    private function payloadFromFrozenLine(CalculationPositionProductionLine $line, array &$notices): array
    {
        $payload = [
            'client_key' => $line->client_key,
            'production_type' => $line->production_type,
            'label' => $line->label,
            'quantity' => (string) $line->quantity,
            'remark' => $line->remark,
            'sort' => (int) $line->sort,
        ];

        $source = (string) ($line->price_source ?? '');
        $isOverride = $source === ProductionPriceSource::ListOverride->value
            || ($line->list_unit_price !== null && Decimal::cmp((string) $line->unit_price, (string) $line->list_unit_price, 2) !== 0);
        $isIndividual = $source === ProductionPriceSource::Individual->value
            || $line->production_price_list_id === null;

        if ($isIndividual || $isOverride) {
            $payload['unit_price'] = (string) $line->unit_price;
            $payload['override_reason'] = $line->override_reason;
        }

        if ($isOverride) {
            $notices[] = 'Listenpreisabweichung bei „'.$line->label.'“ wird nach aktuellen Regeln erneut geprüft.';
        }

        return $payload;
    }

    /**
     * @return list<DiscountInput>
     */
    private function discountInputs(CalculationPosition $position): array
    {
        $inputs = [];
        foreach ($position->discounts as $discount) {
            $inputs[] = new DiscountInput(
                type: $discount->type,
                percent: (string) $discount->percent,
                customLabel: $discount->custom_label,
            );
        }

        return $inputs;
    }

    /**
     * @return list<DiscountInput>
     */
    private function orderDiscountInputs(Calculation $calculation): array
    {
        $inputs = [];
        foreach ($calculation->orderDiscounts as $discount) {
            $inputs[] = new DiscountInput(
                type: $discount->type,
                percent: (string) $discount->percent,
                customLabel: $discount->custom_label,
            );
        }

        if ($inputs === [] && Decimal::cmp((string) $calculation->order_discount_percent, '0') > 0) {
            $inputs[] = new DiscountInput(DiscountType::Quantity, (string) $calculation->order_discount_percent);
        }

        return $inputs;
    }

    private function accumulatePosition(
        CalculationPosition $position,
        string &$mediaGross,
        string &$positionDiscountTotal,
        string &$orderDiscountTotal,
        string &$aeTotal,
        string &$nnInvest,
    ): void {
        $mediaGross = Decimal::roundMoney(Decimal::add($mediaGross, (string) $position->media_gross));
        $positionDiscountTotal = Decimal::roundMoney(Decimal::add($positionDiscountTotal, (string) $position->position_discount_amount));
        $orderDiscountTotal = Decimal::roundMoney(Decimal::add($orderDiscountTotal, (string) $position->order_discount_amount));
        $aeTotal = Decimal::roundMoney(Decimal::add($aeTotal, (string) $position->ae_amount));
        $nnInvest = Decimal::roundMoney(Decimal::add($nnInvest, (string) $position->nn_invest));
    }
}
