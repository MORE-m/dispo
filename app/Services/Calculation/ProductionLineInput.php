<?php

namespace App\Services\Calculation;

/**
 * BL-P5-02a / PRO-005: aufgelöste Produktionszeile als Engine-Eingabe.
 *
 * Spot: Listenpreis aus Pin/Live; vereinbarter Preis darf abweichen, wenn begründet.
 * Sonstiges: freier Preis ohne erfundenen Listenpreis.
 */
final readonly class ProductionLineInput
{
    public function __construct(
        public ?string $clientKey,
        public string $productionType,
        public string $label,
        public string $quantity,
        public string $unitPrice,
        public bool $isDiscountable,
        public bool $isAeEligible,
        public ?string $remark,
        public ?int $productionPriceListId,
        public string $productionPriceListVersion,
        public int $sort = 0,
        public ?string $listUnitPrice = null,
        public ?string $overrideReason = null,
        public string $priceSource = 'individual',
        public bool $requiresAdoptionConfirmation = false,
    ) {}
}
