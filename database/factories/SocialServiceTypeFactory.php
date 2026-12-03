<?php

namespace Database\Factories;

use App\Enums\SocialServiceUnit;
use App\Models\AdvertisingMedium;
use App\Models\SocialServiceType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<SocialServiceType> */
class SocialServiceTypeFactory extends Factory
{
    protected $model = SocialServiceType::class;

    public function definition(): array
    {
        $code = 'svc_'.Str::lower(Str::random(8));

        return [
            'code' => $code,
            'name' => 'Leistungsart '.$code,
            'description' => null,
            'advertising_medium_id' => AdvertisingMedium::factory(),
            'unit' => SocialServiceUnit::Piece,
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
