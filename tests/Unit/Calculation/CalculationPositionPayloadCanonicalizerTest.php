<?php

namespace Tests\Unit\Calculation;

use App\Support\Calculation\CalculationPositionPayloadCanonicalizer;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CalculationPositionPayloadCanonicalizerTest extends TestCase
{
    #[Test]
    public function restores_request_order_when_validated_keys_are_shuffled(): void
    {
        $radio = [
            'client_key' => '11111111-1111-4111-8111-111111111111',
            'inventory_id' => 1,
            'advertising_medium_id' => 10,
            'calculation_method_key' => 'average',
        ];
        $oa = [
            'id' => null,
            'client_key' => '22222222-2222-4222-8222-222222222222',
            'inventory_id' => 2,
            'advertising_medium_id' => 20,
            'calculation_method_key' => 'tkp',
        ];
        $social = [
            'id' => null,
            'client_key' => '33333333-3333-4333-8333-333333333333',
            'inventory_id' => 3,
            'advertising_medium_id' => 30,
            'calculation_method_key' => 'social_media',
        ];

        $canonical = (new CalculationPositionPayloadCanonicalizer)->canonicalize(
            [$radio, $oa, $social],
            [1 => $oa, 2 => $social, 0 => $radio],
        );

        $this->assertSame(
            [
                '11111111-1111-4111-8111-111111111111',
                '22222222-2222-4222-8222-222222222222',
                '33333333-3333-4333-8333-333333333333',
            ],
            array_column($canonical, 'client_key'),
        );
        $this->assertSame([10, 20, 30], array_column($canonical, 'advertising_medium_id'));
    }

    #[Test]
    public function rejects_duplicate_client_keys(): void
    {
        $this->expectException(ValidationException::class);

        (new CalculationPositionPayloadCanonicalizer)->canonicalize(
            [
                [
                    'client_key' => '11111111-1111-4111-8111-111111111111',
                    'inventory_id' => 1,
                    'advertising_medium_id' => 10,
                ],
                [
                    'client_key' => '11111111-1111-4111-8111-111111111111',
                    'inventory_id' => 2,
                    'advertising_medium_id' => 20,
                ],
            ],
            [
                [
                    'client_key' => '11111111-1111-4111-8111-111111111111',
                    'inventory_id' => 1,
                    'advertising_medium_id' => 10,
                ],
                [
                    'client_key' => '11111111-1111-4111-8111-111111111111',
                    'inventory_id' => 2,
                    'advertising_medium_id' => 20,
                ],
            ],
        );
    }

    #[Test]
    public function rejects_contradictory_id_and_client_key(): void
    {
        $this->expectException(ValidationException::class);

        (new CalculationPositionPayloadCanonicalizer)->canonicalize(
            [[
                'id' => 5,
                'client_key' => '11111111-1111-4111-8111-111111111111',
                'inventory_id' => 1,
                'advertising_medium_id' => 10,
            ]],
            [
                [
                    'id' => 5,
                    'client_key' => '22222222-2222-4222-8222-222222222222',
                    'inventory_id' => 1,
                    'advertising_medium_id' => 10,
                ],
                [
                    'id' => 6,
                    'client_key' => '11111111-1111-4111-8111-111111111111',
                    'inventory_id' => 2,
                    'advertising_medium_id' => 20,
                ],
            ],
        );
    }
}
