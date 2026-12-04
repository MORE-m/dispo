<?php

namespace Tests\Feature\InventoryMediumRule;

use App\Enums\CalculationKind;
use App\Enums\CalculationMethodMode;
use App\Enums\Role;
use App\Models\AdvertisingCategory;
use App\Models\AdvertisingCategoryCalculationMethod;
use App\Models\AdvertisingMedium;
use App\Models\AdvertisingMediumCalculationMethod;
use App\Models\InventoryMediumRule;
use App\Models\User;
use App\Services\InventoryMediumRule\Catalog\InitialCatalogBootstrapper;
use App\Services\InventoryMediumRule\Catalog\SwfMediumMethodOverrideRepairer;
use App\Services\InventoryMediumRule\Import\CombinationMatrixImporter;
use App\Support\Advertising\AdvertisingMediumLiveBookability;
use App\Support\Advertising\CanonicalAdvertisingCategories;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTrailerAverageCatalog;
use Tests\TestCase;

/**
 * BL-P5-01a / PO-BLP501A-1 (A1): Initialkatalog + Matrix-Import für Trailer.
 *
 * Matrix-zulässig: Radio Hamburg, ROCK ANTENNE Hamburg, 80er 90er OLDIE ANTENNE Hamburg, CARAVAN.fm.
 * Länge/Aufschlag werden NICHT erfunden (NULL = nicht konfiguriert); Spot-Regeln bleiben 30 s / 0 %.
 */
class SwfTrailerMatCoreCatalogTest extends TestCase
{
    use CreatesTrailerAverageCatalog;
    use RefreshDatabase;

    public function test_bootstrap_marks_only_trailer_as_swf_trailer_and_assigns_category_average(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();

        // P2-PO-05 / WP-P2-06: freigegebene SWF-Medien in special_advertising_formats mit Kind.
        $expectedWithKind = [
            'abbinder',
            'allonge',
            'bumper',
            'closer',
            'contest_payoff',
            'event_announcement',
            'event_tip',
            'influencer_single_spot',
            'influencer_spot',
            'infomercial_professional_tip',
            'online_ad_container',
            'online_gws',
            'online_special_broadcast',
            'opener',
            'preseller',
            'presenting_spot',
            'promo_moderation',
            'special_broadcast',
            'stinger',
            'trailer_station_voice',
            'visual_dot_de_spot',
            'visual_single_spot',
        ];
        $withKind = AdvertisingMedium::query()
            ->whereHas('category', fn ($q) => $q->where('key', CanonicalAdvertisingCategories::SPECIAL_ADVERTISING_FORMATS))
            ->whereNotNull('kind')
            ->pluck('code')
            ->all();
        sort($withKind);
        $this->assertSame($expectedWithKind, $withKind);

        foreach (SwfMediumMethodOverrideRepairer::TRAILER_FAMILY_CODES as $code) {
            $this->assertSame(
                CalculationKind::SwfTrailer,
                AdvertisingMedium::query()->where('code', $code)->firstOrFail()->kind,
                $code,
            );
        }
        foreach ([
            ...SwfMediumMethodOverrideRepairer::SPOT_CLASSIC_CODES,
            ...SwfMediumMethodOverrideRepairer::SINGLE_CODES,
        ] as $code) {
            $this->assertSame(
                CalculationKind::SpotClassic,
                AdvertisingMedium::query()->where('code', $code)->firstOrFail()->kind,
                $code,
            );
        }
        foreach (['online_ad_container', 'online_gws', 'online_special_broadcast', 'special_broadcast'] as $code) {
            $this->assertSame(
                CalculationKind::FreePosition,
                AdvertisingMedium::query()->where('code', $code)->firstOrFail()->kind,
                $code,
            );
        }

        // PO-GO-WP-P2-06 Variante C: special_broadcast Free Position Override.
        $special = AdvertisingMedium::query()->where('code', 'special_broadcast')->firstOrFail();
        $this->assertSame(CalculationKind::FreePosition, $special->kind);
        $this->assertSame(CalculationMethodMode::Override, $special->calculation_method_mode);
        $this->assertSame(1, AdvertisingMediumCalculationMethod::query()
            ->where('advertising_medium_id', $special->id)
            ->count());

        $swf = AdvertisingCategory::query()
            ->where('key', CanonicalAdvertisingCategories::SPECIAL_ADVERTISING_FORMATS)
            ->firstOrFail();
        $assignments = AdvertisingCategoryCalculationMethod::query()
            ->where('advertising_category_id', $swf->id)
            ->with('calculationMethod')
            ->orderBy('sort')
            ->get();
        // PO-SWF-CALENDAR-1: average + calendar am Profil swf_trailer (Kategorie-Vertrag für Trailer Station Voice).
        $this->assertCount(2, $assignments);
        $this->assertSame(['average', 'calendar'], $assignments->pluck('calculationMethod.key')->all());
        $this->assertSame(['swf_trailer', 'swf_trailer'], $assignments->pluck('engine_profile_key')->all());

        // Idempotent.
        app(InitialCatalogBootstrapper::class)->bootstrap();
        $this->assertSame(
            2,
            AdvertisingCategoryCalculationMethod::query()->where('advertising_category_id', $swf->id)->count(),
        );
        $withKindAgain = AdvertisingMedium::query()
            ->whereHas('category', fn ($q) => $q->where('key', CanonicalAdvertisingCategories::SPECIAL_ADVERTISING_FORMATS))
            ->whereNotNull('kind')
            ->pluck('code')
            ->all();
        sort($withKindAgain);
        $this->assertSame($expectedWithKind, $withKindAgain);

        $bookability = app(AdvertisingMediumLiveBookability::class);
        $trailer = AdvertisingMedium::query()->where('code', 'trailer_station_voice')->firstOrFail();
        $this->assertSame(CalculationKind::SwfTrailer, $trailer->kind);
        $this->assertSame(CalculationMethodMode::Inherit, $trailer->calculation_method_mode);
        $this->assertTrue($bookability->evaluate($trailer)->isBookableForNewPositions);

        $promo = AdvertisingMedium::query()->where('code', 'promo_moderation')->firstOrFail();
        $this->assertSame(CalculationKind::SwfPromo, $promo->kind);
        $this->assertTrue($bookability->evaluate($promo)->isBookableForNewPositions);

        $allonge = AdvertisingMedium::query()->where('code', 'allonge')->firstOrFail();
        $this->assertSame(CalculationKind::SwfAllonge, $allonge->kind);
        $contest = AdvertisingMedium::query()->where('code', 'contest_payoff')->firstOrFail();
        $this->assertSame(CalculationKind::SwfContest, $contest->kind);

        // Nicht freigegebene / Social-Medien in SOCIAL_ONLINE bleiben ohne Kind.
        foreach (['online_facebook', 'online_instagram', 'online_tiktok'] as $code) {
            $social = AdvertisingMedium::query()->where('code', $code)->firstOrFail();
            $this->assertNull($social->kind, $code);
            $this->assertFalse($bookability->evaluate($social)->isBookableForNewPositions, $code);
        }
    }

    public function test_matrix_import_leaves_trailer_length_and_surcharge_unconfigured(): void
    {
        app(InitialCatalogBootstrapper::class)->bootstrap();
        app(CombinationMatrixImporter::class)->import();

        $trailer = AdvertisingMedium::query()->where('code', 'trailer_station_voice')->firstOrFail();
        $rules = InventoryMediumRule::query()
            ->where('advertising_medium_id', $trailer->id)
            ->with('inventory')
            ->get();

        $this->assertEqualsCanonicalizing(
            ['Radio Hamburg', 'ROCK ANTENNE Hamburg', '80er 90er OLDIE ANTENNE Hamburg', 'CARAVAN.fm'],
            $rules->pluck('inventory.name')->all(),
        );
        foreach ($rules as $rule) {
            $this->assertNull($rule->default_length_seconds, $rule->inventory->name);
            $this->assertNull($rule->surcharge_percent, $rule->inventory->name);
        }

        $spotRule = InventoryMediumRule::query()
            ->whereHas('inventory', fn ($q) => $q->where('name', 'Radio Hamburg'))
            ->whereHas('advertisingMedium', fn ($q) => $q->where('code', 'spot_classic'))
            ->firstOrFail();
        $this->assertSame(30, $spotRule->default_length_seconds);
        $this->assertSame('0.0000', $spotRule->surcharge_percent);
    }

    public function test_live_bookability_requires_profile_matching_kind(): void
    {
        $catalog = $this->createTrailerAverageCatalog();
        $bookability = app(AdvertisingMediumLiveBookability::class);

        // Trailer-Kind mit Spot-Profil in der Kategorie → nicht buchbar.
        AdvertisingCategoryCalculationMethod::query()
            ->where('advertising_category_id', $catalog['trailer']->category_id)
            ->update(['engine_profile_key' => 'spot_classic']);

        $result = $bookability->evaluate($catalog['trailer']->fresh());
        $this->assertFalse($result->isBookableForNewPositions);
        $this->assertSame(
            'Die Berechnungsmethode passt nicht zur Berechnungsart des Werbemittels.',
            $result->unbookableReason,
        );

        // Spot-Kind mit swf_trailer-Profil → nicht buchbar.
        AdvertisingCategoryCalculationMethod::query()
            ->where('advertising_category_id', $catalog['spot']->category_id)
            ->update(['engine_profile_key' => 'swf_trailer']);
        $this->assertFalse($bookability->evaluate($catalog['spot']->fresh())->isBookableForNewPositions);
    }

    public function test_admin_can_clear_trailer_surcharge_to_null_and_keep_explicit_zero(): void
    {
        $admin = User::factory()->role(Role::Admin)->create();
        $catalog = $this->createTrailerAverageCatalog();
        $rule = $catalog['ruleA'];

        $this->actingAs($admin)->put(route('administration.combinations.update', $rule), [
            'lock_version' => $rule->lock_version,
            'booking_code' => $rule->booking_code,
            'planning_responsibility_key' => $rule->planning_responsibility_key,
            'default_length_seconds' => 20,
            'surcharge_percent' => '',
        ])->assertRedirect();
        $rule->refresh();
        $this->assertNull($rule->surcharge_percent);
        $this->assertSame(20, $rule->default_length_seconds);

        $this->actingAs($admin)->put(route('administration.combinations.update', $rule), [
            'lock_version' => $rule->lock_version,
            'booking_code' => $rule->booking_code,
            'planning_responsibility_key' => $rule->planning_responsibility_key,
            'default_length_seconds' => 20,
            'surcharge_percent' => '0',
        ])->assertRedirect();
        $rule->refresh();
        $this->assertSame('0.0000', $rule->surcharge_percent);

        // Fehlendes Feld bei Trailer = nicht konfiguriert (nie still 0).
        $this->actingAs($admin)->put(route('administration.combinations.update', $rule), [
            'lock_version' => $rule->lock_version,
            'booking_code' => $rule->booking_code,
            'planning_responsibility_key' => $rule->planning_responsibility_key,
            'default_length_seconds' => 20,
        ])->assertRedirect();
        $this->assertNull($rule->fresh()->surcharge_percent);

        // Spot-Regel: fehlendes Feld bleibt wie bisher 0.
        $spotRule = InventoryMediumRule::query()
            ->where('advertising_medium_id', $catalog['spot']->id)
            ->where('inventory_id', $catalog['a']->id)
            ->firstOrFail();
        $this->actingAs($admin)->put(route('administration.combinations.update', $spotRule), [
            'lock_version' => $spotRule->lock_version,
            'booking_code' => $spotRule->booking_code,
            'planning_responsibility_key' => $spotRule->planning_responsibility_key,
            'default_length_seconds' => 30,
        ])->assertRedirect();
        $this->assertSame('0.0000', $spotRule->fresh()->surcharge_percent);
    }
}
