<?php

namespace Tests\Unit\DispoOrder;

use App\Enums\SpotCalculationMethod;
use App\Models\DispoOrder;
use App\Models\DispoOrderPosition;
use App\Models\DispoOrderPositionFieldValue;
use App\Models\SnapshotFieldDefinition;
use App\Services\DispoOrder\DispoOrderPositionPeriodSubmitValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DispoOrderPositionPeriodSubmitValidatorTest extends TestCase
{
    #[Test]
    public function submit_rejects_unresolved_period_without_exception(): void
    {
        $order = $this->orderWithPositions([
            $this->mediaPosition(1, exception: false, reason: null),
        ]);

        $this->expectException(ValidationException::class);

        app(DispoOrderPositionPeriodSubmitValidator::class)->assertReadyForSubmit($order);
    }

    #[Test]
    public function submit_rejects_explicit_exception_without_reason(): void
    {
        $order = $this->orderWithPositions([
            $this->mediaPosition(2, exception: true, reason: null),
        ]);

        try {
            app(DispoOrderPositionPeriodSubmitValidator::class)->assertReadyForSubmit($order);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'positions.2.period_unknown_reason',
                $exception->errors(),
            );
        }
    }

    #[Test]
    public function submit_allows_explicit_exception_with_reason(): void
    {
        $order = $this->orderWithPositions([
            $this->mediaPosition(3, exception: true, reason: 'Flight folgt vom Kunden'),
        ]);

        app(DispoOrderPositionPeriodSubmitValidator::class)->assertReadyForSubmit($order);

        $this->assertTrue(true);
    }

    #[Test]
    public function submit_allows_contributing_flight_period(): void
    {
        $order = $this->orderWithPositions([
            $this->flightPosition(4, start: '2027-03-01', end: '2027-03-14'),
        ]);

        app(DispoOrderPositionPeriodSubmitValidator::class)->assertReadyForSubmit($order);

        $this->assertTrue(true);
    }

    #[Test]
    public function production_lines_are_exempt(): void
    {
        $production = new DispoOrderPosition([
            'sort' => 0,
            'line_role' => DispoOrderPosition::LINE_ROLE_PRODUCTION,
            'inventory_name' => 'Prod',
            'advertising_medium_name' => 'Spotproduktion',
            'spot_method' => SpotCalculationMethod::Average,
            'period_unknown_exception' => false,
        ]);
        $production->id = 5;
        $production->exists = true;
        $production->setRelation('fieldValues', collect());

        $order = $this->orderWithPositions([$production]);

        app(DispoOrderPositionPeriodSubmitValidator::class)->assertReadyForSubmit($order);

        $this->assertTrue(true);
    }

    #[Test]
    public function submit_rejects_legacy_period_open_without_explicit_exception(): void
    {
        $openDef = new SnapshotFieldDefinition;
        $openDef->key = 'period_open';
        $open = new DispoOrderPositionFieldValue;
        $open->value_boolean = true;
        $open->setRelation('snapshotFieldDefinition', $openDef);

        $position = new DispoOrderPosition([
            'sort' => 0,
            'line_role' => DispoOrderPosition::LINE_ROLE_MEDIA,
            'inventory_name' => 'Radio Hamburg',
            'advertising_medium_name' => 'Spot Classic',
            'spot_method' => SpotCalculationMethod::Average,
            'period_unknown_exception' => false,
            'period_unknown_reason' => null,
        ]);
        $position->id = 6;
        $position->exists = true;
        $position->setRelation('fieldValues', collect([$open]));

        $order = $this->orderWithPositions([$position]);

        try {
            app(DispoOrderPositionPeriodSubmitValidator::class)->assertReadyForSubmit($order);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('positions.6.period', $exception->errors());
        }
    }

    #[Test]
    public function submit_rejects_invalid_flight_even_with_exception(): void
    {
        $openDef = new SnapshotFieldDefinition;
        $openDef->key = 'period_open';
        $open = new DispoOrderPositionFieldValue;
        $open->value_boolean = false;
        $open->setRelation('snapshotFieldDefinition', $openDef);

        $flightDef = new SnapshotFieldDefinition;
        $flightDef->key = 'position_flight_period';
        $flight = new DispoOrderPositionFieldValue;
        $flight->value_period_start = '2027-03-14';
        $flight->value_period_end = '2027-03-01';
        $flight->setRelation('snapshotFieldDefinition', $flightDef);

        $position = new DispoOrderPosition([
            'sort' => 0,
            'line_role' => DispoOrderPosition::LINE_ROLE_MEDIA,
            'inventory_name' => 'Radio Hamburg',
            'advertising_medium_name' => 'Spot Classic',
            'spot_method' => SpotCalculationMethod::Average,
            'period_unknown_exception' => true,
            'period_unknown_reason' => 'Begründung vorhanden',
        ]);
        $position->id = 7;
        $position->exists = true;
        $position->setRelation('fieldValues', collect([$open, $flight]));

        $order = $this->orderWithPositions([$position]);

        try {
            app(DispoOrderPositionPeriodSubmitValidator::class)->assertReadyForSubmit($order);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('positions.7.period', $exception->errors());
        }
    }

    /**
     * @param  list<DispoOrderPosition>  $positions
     */
    private function orderWithPositions(array $positions): DispoOrder
    {
        $order = new DispoOrder;
        $order->id = 100;
        $order->exists = true;
        $order->setRelation('positions', collect($positions));

        return $order;
    }

    private function mediaPosition(int $id, bool $exception, ?string $reason): DispoOrderPosition
    {
        $position = new DispoOrderPosition([
            'sort' => 0,
            'line_role' => DispoOrderPosition::LINE_ROLE_MEDIA,
            'inventory_name' => 'Radio Hamburg',
            'advertising_medium_name' => 'Spot Classic',
            'spot_method' => SpotCalculationMethod::Average,
            'period_unknown_exception' => $exception,
            'period_unknown_reason' => $reason,
        ]);
        $position->id = $id;
        $position->exists = true;
        $position->setRelation('fieldValues', collect());

        return $position;
    }

    private function flightPosition(int $id, string $start, string $end): DispoOrderPosition
    {
        $openDef = new SnapshotFieldDefinition;
        $openDef->key = 'period_open';
        $open = new DispoOrderPositionFieldValue;
        $open->value_boolean = false;
        $open->setRelation('snapshotFieldDefinition', $openDef);

        $flightDef = new SnapshotFieldDefinition;
        $flightDef->key = 'position_flight_period';
        $flight = new DispoOrderPositionFieldValue;
        $flight->value_period_start = $start;
        $flight->value_period_end = $end;
        $flight->setRelation('snapshotFieldDefinition', $flightDef);

        $position = new DispoOrderPosition([
            'sort' => 0,
            'line_role' => DispoOrderPosition::LINE_ROLE_MEDIA,
            'inventory_name' => 'Radio Hamburg',
            'advertising_medium_name' => 'Spot Classic',
            'spot_method' => SpotCalculationMethod::Average,
            'period_unknown_exception' => false,
        ]);
        $position->id = $id;
        $position->exists = true;
        $position->setRelation('fieldValues', collect([$open, $flight]));

        return $position;
    }
}
