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

    private function line(
        string $clientKey,
        ?int $groupKey,
        string $qty,
        string $unitPrice,
        string $total,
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
        );
    }
}
