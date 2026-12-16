<?php

namespace Tests\Unit\Calculation\SocialMedia;

use App\Enums\SocialPriceSource;
use App\Services\Calculation\SocialMedia\SocialMediaBoosterInput;
use App\Services\Calculation\SocialMedia\SocialMediaEngine;
use App\Services\Calculation\SocialMedia\SocialMediaGroupInput;
use App\Services\Calculation\SocialMedia\SocialMediaInput;
use App\Services\Calculation\SocialMedia\SocialMediaLineInput;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SocialMediaEngineTest extends TestCase
{
    public function test_sums_multiple_lines_and_keeps_booster_separate(): void
    {
        $engine = new SocialMediaEngine;
        $result = $engine->calculatePosition(new SocialMediaInput(
            groups: [
                new SocialMediaGroupInput(clientKey: 'inf-a', label: 'Influencer A', sort: 10, sortKey: 0),
            ],
            lines: [
                $this->line('l1', 0, '2', '450.00', '900.00'),
                $this->line('l2', 0, '1', '1300.00', '1300.00'),
            ],
            booster: new SocialMediaBoosterInput(
                amount: '150.00',
                startsOn: '2027-01-01',
                endsOn: '2027-01-14',
                planningNotes: 'Boost Kampagne',
            ),
        ));

        $this->assertSame('2200.00', $result->mediaGross);
        $this->assertSame('150.00', $result->boosterAmount);
        $this->assertSame('0.00', $result->positionDiscountAmount);
        $this->assertSame('0.00', $result->aeAmount);
        $this->assertSame('2350.00', $result->nnInvest);
        $this->assertFalse($result->isDiscountable);
        $this->assertFalse($result->isAeEligible);
    }

    public function test_rejects_zero_media_total(): void
    {
        $this->expectException(ValidationException::class);

        (new SocialMediaEngine)->calculatePosition(new SocialMediaInput(
            groups: [],
            lines: [],
            booster: new SocialMediaBoosterInput(amount: '0.00', startsOn: null, endsOn: null, planningNotes: null),
        ));
    }

    public function test_production_lines_add_to_nn_without_discount(): void
    {
        $result = (new SocialMediaEngine)->calculatePosition(
            new SocialMediaInput(
                groups: [],
                lines: [$this->line('l1', null, '1', '100.00', '100.00')],
                booster: new SocialMediaBoosterInput(amount: '0.00', startsOn: null, endsOn: null, planningNotes: null),
            ),
            [
                [
                    'production_type' => 'social_media_production',
                    'label' => 'Produktion',
                    'quantity' => '1',
                    'unit_price' => '50.00',
                    'sort' => 10,
                ],
            ],
        );

        $this->assertSame('100.00', $result->mediaGross);
        $this->assertSame('50.00', $result->productionGross);
        $this->assertSame('150.00', $result->nnInvest);
        $this->assertCount(1, $result->productionLines);
    }

    public function test_s4_canonical_1500_case(): void
    {
        // media 800 + booster 100+50 + prod 200 + fremd 100 + influencer 250 = 1500
        $result = (new SocialMediaEngine)->calculatePosition(
            new SocialMediaInput(
                groups: [],
                lines: [
                    $this->line('reel', null, '1', '500.00', '500.00', boosterAmount: '100.00'),
                    $this->line('story', null, '1', '300.00', '300.00', boosterAmount: '50.00'),
                ],
                booster: new SocialMediaBoosterInput(amount: '0.00', startsOn: null, endsOn: null, planningNotes: null),
                boosterModel: 'per_line',
            ),
            [
                [
                    'production_type' => 'social_media_production',
                    'label' => 'Produktion',
                    'quantity' => '1',
                    'unit_price' => '200.00',
                    'sort' => 10,
                ],
                [
                    'production_type' => 'external_costs',
                    'label' => 'Fremdkosten',
                    'quantity' => '1',
                    'unit_price' => '100.00',
                    'sort' => 20,
                ],
                [
                    'production_type' => 'influencer_production',
                    'label' => 'Influencer-Kosten',
                    'quantity' => '1',
                    'unit_price' => '250.00',
                    'sort' => 30,
                ],
            ],
        );

        $this->assertSame('800.00', $result->mediaGross);
        $this->assertSame('150.00', $result->boosterAmount);
        $this->assertSame('0.00', $result->aeAmount);
        $this->assertSame('1500.00', $result->nnInvest);
    }

    public function test_legacy_position_booster_when_lines_have_zero_booster(): void
    {
        $result = (new SocialMediaEngine)->calculatePosition(new SocialMediaInput(
            groups: [],
            lines: [$this->line('l1', null, '1', '800.00', '800.00', boosterAmount: '0.00')],
            booster: new SocialMediaBoosterInput(amount: '150.00', startsOn: null, endsOn: null, planningNotes: null),
            boosterModel: 'legacy',
        ));

        $this->assertSame('800.00', $result->mediaGross);
        $this->assertSame('150.00', $result->boosterAmount);
        $this->assertSame('950.00', $result->nnInvest);
    }

    public function test_per_line_zero_ignores_derived_position_aggregate(): void
    {
        // REV-03: nach Entfernen der Line-Booster darf gespeicherte Aggregat-Summe (150) nicht zurückkehren.
        $result = (new SocialMediaEngine)->calculatePosition(new SocialMediaInput(
            groups: [],
            lines: [
                $this->line('a', null, '1', '400.00', '400.00', boosterAmount: '0.00'),
                $this->line('b', null, '1', '400.00', '400.00', boosterAmount: '0.00'),
            ],
            booster: new SocialMediaBoosterInput(amount: '150.00', startsOn: null, endsOn: null, planningNotes: null),
            boosterModel: 'per_line',
        ));

        $this->assertSame('800.00', $result->mediaGross);
        $this->assertSame('0.00', $result->boosterAmount);
        $this->assertSame('800.00', $result->nnInvest);
    }

    private function line(
        string $clientKey,
        ?int $groupKey,
        string $qty,
        string $unitPrice,
        string $total,
        string $boosterAmount = '0.00',
    ): SocialMediaLineInput {
        return new SocialMediaLineInput(
            clientKey: $clientKey,
            socialGroupSortKey: $groupKey,
            serviceTypeId: 1,
            serviceTypeCode: 'story',
            serviceTypeName: 'Story',
            description: null,
            quantity: $qty,
            unit: 'piece',
            unitPrice: $unitPrice,
            listUnitPrice: $unitPrice,
            priceSource: SocialPriceSource::AdminList,
            socialPriceListId: 1,
            socialPriceListVersion: '1',
            socialPriceListYear: 2027,
            socialPriceListRevision: 1,
            lineTotal: $total,
            planningNotes: null,
            sort: 10,
            boosterAmount: $boosterAmount,
        );
    }
}
