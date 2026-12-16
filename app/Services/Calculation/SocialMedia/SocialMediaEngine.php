<?php

namespace App\Services\Calculation\SocialMedia;

use App\Services\Calculation\Decimal;
use App\Services\Calculation\FreePosition\FreePositionEngine;
use App\Services\Calculation\FreePosition\FreePositionInput;
use App\Services\Calculation\ProductionLineResult;
use Illuminate\Validation\ValidationException;

/**
 * WP-P2-03: Social-Struktur über Free-/Commercial-Geldberechnung.
 *
 * Medienpreis = Summe(Menge × Einzelpreis).
 * Rabatt/AE für Medienpreis hart aus (SOC-005 / S07).
 * Booster und Produktion additiv, nicht rabatt-/AE-fähig.
 */
final class SocialMediaEngine
{
    public const ALGORITHM_VERSION = 'v1';

    public function __construct(
        private readonly FreePositionEngine $freeEngine = new FreePositionEngine,
    ) {}

    /**
     * @param  list<array<string, mixed>>  $productionLinePayloads  bereits normalisierte Zeilen
     */
    public function calculatePosition(
        SocialMediaInput $input,
        array $productionLinePayloads = [],
    ): SocialMediaResult {
        if ($input->lines === []) {
            throw ValidationException::withMessages([
                'social_lines' => 'Mindestens eine Social-Leistungsposition ist erforderlich.',
            ]);
        }

        $mediaGross = '0';
        foreach ($input->lines as $lineIndex => $line) {
            $lineTotal = $this->assertLineTotal($line->quantity, $line->unitPrice, $lineIndex);
            if (Decimal::cmp($lineTotal, $line->lineTotal) !== 0) {
                throw ValidationException::withMessages([
                    "social_lines.{$lineIndex}.line_total" => 'Leistungsgesamtpreis stimmt nicht mit Menge × Einzelpreis überein.',
                ]);
            }
            $mediaGross = Decimal::add($mediaGross, $lineTotal);
        }

        if (Decimal::cmp($mediaGross, '0') <= 0) {
            throw ValidationException::withMessages([
                'social_lines' => 'Der Social-Medienpreis muss größer als 0 sein.',
            ]);
        }

        // SOC-005 / S07: Medienpreis nie rabatt- oder AE-fähig (auch wenn Medium-Flags später wechseln).
        $free = $this->freeEngine->calculatePosition(
            new FreePositionInput(
                freePrice: Decimal::roundMoney($mediaGross),
                positionDiscounts: [],
                positionDiscountPercent: '0',
                aePercent: '0',
                isDiscountable: false,
                isAeEligible: false,
                positionKey: $input->positionKey,
                inventoryName: $input->inventoryName,
            ),
            orderDiscounts: [],
            orderDiscountPercent: '0',
            aeEnabled: false,
        );

        $boosterAmount = $this->resolveBoosterAmount($input);
        $production = $this->calculateProductionLines($productionLinePayloads);

        $nnInvest = Decimal::roundMoney(Decimal::add(
            Decimal::add($free->nnInvest, $boosterAmount),
            $production['nn'],
        ));

        return new SocialMediaResult(
            groups: $input->groups,
            lines: $input->lines,
            booster: new SocialMediaBoosterInput(
                amount: $boosterAmount,
                startsOn: $input->booster->startsOn,
                endsOn: $input->booster->endsOn,
                planningNotes: $input->booster->planningNotes,
                priceSource: $input->booster->priceSource,
                listAmount: $input->booster->listAmount,
                priceListId: $input->booster->priceListId,
                priceListVersion: $input->booster->priceListVersion,
                priceListYear: $input->booster->priceListYear,
                priceListRevision: $input->booster->priceListRevision,
                priceListScope: $input->booster->priceListScope,
            ),
            mediaGross: Decimal::roundMoney($free->mediaGross),
            boosterAmount: $boosterAmount,
            positionDiscountAmount: Decimal::roundMoney($free->positionDiscountAmount),
            afterPositionDiscount: Decimal::roundMoney($free->afterPositionDiscount),
            orderDiscountAmount: Decimal::roundMoney($free->orderDiscountAmount),
            afterOrderDiscount: Decimal::roundMoney($free->afterOrderDiscount),
            aeAmount: Decimal::roundMoney($free->aeAmount),
            mediaNnInvest: Decimal::roundMoney($free->nnInvest),
            productionGross: $production['gross'],
            productionNnInvest: $production['nn'],
            productionLines: $production['lines'],
            nnInvest: $nnInvest,
            effectiveDiscountPercent: $free->effectiveDiscountPercent,
            effectivePayFactorPercent: $free->effectivePayFactorPercent,
            aePercent: '0',
            isDiscountable: false,
            isAeEligible: false,
        );
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array{gross: numeric-string, nn: numeric-string, lines: list<ProductionLineResult>}
     */
    private function calculateProductionLines(array $rows): array
    {
        $gross = '0.00';
        $nn = '0.00';
        $lines = [];

        foreach ($rows as $index => $row) {
            $quantity = $this->assertQuantity((string) ($row['quantity'] ?? '0'), $index);
            $unitPrice = $this->assertMoney((string) ($row['unit_price'] ?? '0'), "production_lines.{$index}.unit_price", allowZero: true);
            $lineGross = Decimal::roundMoney(Decimal::mul($quantity, $unitPrice));

            $lines[] = new ProductionLineResult(
                clientKey: isset($row['client_key']) ? (string) $row['client_key'] : null,
                productionType: (string) ($row['production_type'] ?? 'other'),
                label: (string) ($row['label'] ?? 'Zusatzkosten'),
                quantity: $quantity,
                unitPrice: $unitPrice,
                lineGross: $lineGross,
                isDiscountable: false,
                isAeEligible: false,
                remark: isset($row['remark']) ? (string) $row['remark'] : null,
                productionPriceListId: isset($row['production_price_list_id']) ? (int) $row['production_price_list_id'] : null,
                productionPriceListVersion: (string) ($row['production_price_list_version'] ?? ''),
                positionDiscountAmount: '0.00',
                afterPositionDiscount: $lineGross,
                orderDiscountAmount: '0.00',
                afterOrderDiscount: $lineGross,
                positionDiscountPercent: '0',
                positionDiscountsSnapshot: [],
                aePercent: '0',
                aeAmount: '0.00',
                nnInvest: $lineGross,
                sort: (int) ($row['sort'] ?? (($index + 1) * 10)),
            );

            $gross = Decimal::roundMoney(Decimal::add($gross, $lineGross));
            $nn = Decimal::roundMoney(Decimal::add($nn, $lineGross));
        }

        return ['gross' => $gross, 'nn' => $nn, 'lines' => $lines];
    }

    /**
     * @return numeric-string
     */
    private function assertLineTotal(string $quantity, string $unitPrice, int $index): string
    {
        $qty = $this->assertQuantity($quantity, $index);
        $price = $this->assertMoney($unitPrice, "social_lines.{$index}.unit_price", allowZero: false);

        return Decimal::roundMoney(Decimal::mul($qty, $price));
    }

    /**
     * @return numeric-string
     */
    private function assertQuantity(string $raw, int $index): string
    {
        $normalized = str_replace(',', '.', trim($raw));
        if ($normalized === '' || preg_match('/^\d+(?:\.\d{1,4})?$/', $normalized) !== 1) {
            throw ValidationException::withMessages([
                "social_lines.{$index}.quantity" => 'Menge muss numerisch sein (max. 4 Nachkommastellen).',
            ]);
        }

        if (Decimal::cmp($normalized, '0') <= 0) {
            throw ValidationException::withMessages([
                "social_lines.{$index}.quantity" => 'Menge muss größer als 0 sein.',
            ]);
        }

        if (! is_numeric($normalized)) {
            throw ValidationException::withMessages([
                "social_lines.{$index}.quantity" => 'Menge muss numerisch sein (max. 4 Nachkommastellen).',
            ]);
        }

        return $normalized;
    }

    /**
     * SOCIAL-V2: Summe der Line-Booster; Legacy nur wenn alle Line-Booster 0 und Position-Booster gesetzt.
     *
     * @return numeric-string
     */
    private function resolveBoosterAmount(SocialMediaInput $input): string
    {
        $lineSum = '0.00';
        $hasLineBooster = false;
        foreach ($input->lines as $lineIndex => $line) {
            $amount = $this->assertMoney(
                $line->boosterAmount,
                "social_lines.{$lineIndex}.booster_amount",
                allowZero: true,
            );
            if (Decimal::cmp($amount, '0') > 0) {
                $hasLineBooster = true;
            }
            $lineSum = Decimal::roundMoney(Decimal::add($lineSum, $amount));
        }

        $positionBooster = $this->assertMoney(
            $input->booster->amount,
            'social_booster.amount',
            allowZero: true,
        );

        if ($hasLineBooster) {
            return $lineSum;
        }

        // Legacy: positionsweiter Booster unverändert; keine erfundene Umverteilung auf Lines.
        return $positionBooster;
    }

    /**
     * @return numeric-string
     */
    private function assertMoney(string $raw, string $field, bool $allowZero): string
    {
        $normalized = str_replace(',', '.', trim($raw));
        if ($normalized === '' || preg_match('/^\d+(?:\.\d{1,2})?$/', $normalized) !== 1) {
            throw ValidationException::withMessages([
                $field => 'Betrag muss numerisch sein und höchstens 2 Nachkommastellen haben.',
            ]);
        }

        $value = Decimal::of($normalized);

        if (! $allowZero && Decimal::cmp($value, '0') <= 0) {
            throw ValidationException::withMessages([
                $field => 'Betrag muss größer als 0 sein.',
            ]);
        }

        if ($allowZero && Decimal::cmp($value, '0') < 0) {
            throw ValidationException::withMessages([
                $field => 'Betrag darf nicht negativ sein.',
            ]);
        }

        return Decimal::roundMoney($value);
    }
}
