<?php

namespace Database\Factories;

use App\Enums\PriceListStatus;
use App\Enums\SocialServiceUnit;
use App\Models\AdvertisingMedium;
use App\Models\Inventory;
use App\Models\SocialPriceList;
use App\Models\SocialServiceType;
use App\Support\PriceList\PriceListCalendar;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SocialPriceList> */
class SocialPriceListFactory extends Factory
{
    protected $model = SocialPriceList::class;

    private static int $revisionSequence = 0;

    public function definition(): array
    {
        self::$revisionSequence++;

        return [
            'inventory_id' => Inventory::factory(),
            'advertising_medium_id' => AdvertisingMedium::factory(),
            'social_service_type_id' => SocialServiceType::factory(),
            'year' => PriceListCalendar::currentYear(),
            'name' => 'Social-Standardpreis',
            'version' => (string) self::$revisionSequence,
            'revision_number' => self::$revisionSequence,
            'lock_version' => 1,
            'status' => PriceListStatus::Active,
            'unit' => SocialServiceUnit::Piece,
            'unit_price' => '100.00',
            'published_at' => now(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'status' => PriceListStatus::Draft,
            'published_at' => null,
        ]);
    }
}
