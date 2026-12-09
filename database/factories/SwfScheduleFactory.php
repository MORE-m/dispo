<?php

namespace Database\Factories;

use App\Enums\DayGroup;
use App\Models\AdvertisingMedium;
use App\Models\SwfSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Nur für Tests: synthetische Zeitschiene (keine produktiven Zeiten).
 *
 * @extends Factory<SwfSchedule>
 */
class SwfScheduleFactory extends Factory
{
    protected $model = SwfSchedule::class;

    public function definition(): array
    {
        return [
            'name' => 'Testschiene '.fake()->unique()->numerify('###'),
            'advertising_medium_id' => AdvertisingMedium::factory(),
            'inventory_id' => null,
            'start_hour' => 8,
            'end_hour_exclusive' => 10,
            'day_group' => DayGroup::MoFr,
            'sort' => 10,
            'is_active' => true,
            'lock_version' => 1,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
