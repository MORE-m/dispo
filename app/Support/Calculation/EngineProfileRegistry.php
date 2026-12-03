<?php

namespace App\Support\Calculation;

use App\Enums\EngineCapabilityStatus;
use InvalidArgumentException;

/**
 * ADV-001c1: rein codebasierte, nicht administrierbare Engine-Capability-Registry.
 *
 * Späterer Runtime-Dispatch:
 * (engine_profile_key, calculation_method_key, algorithm_version)
 *
 * Mehrversionsmodell je Profil-/Methodenpaar:
 * - pair_status (für neue Vorgänge)
 * - current_released_version (explizit, nie aus Array-Reihenfolge)
 * - versions[version] => status
 *
 * In diesem Slice an CatalogResolver / CalculationWriter / FreezeResolver angebunden.
 * Keine Handler-Auflösung.
 */
final class EngineProfileRegistry
{
    public const PROFILE_SPOT_CLASSIC = 'spot_classic';

    /**
     * BL-P5-01a: SWF Trailer (nur Methode average; Spot-Sekundenpreise × Länge × Aufschlag, ohne Spotlängenindex).
     */
    public const PROFILE_SWF_TRAILER = 'swf_trailer';

    /**
     * PO-ALLONGE-1: SWF-Medium Allonge (nur Methode average; Spot-Sekundenpreise × Länge × Aufschlag, ohne Spotlängenindex).
     */
    public const PROFILE_SWF_ALLONGE = 'swf_allonge';

    /**
     * PO-SWF-PROMO-1: SWF-Medium Promo/Moderation (nur Methode average; Spot-Sekundenpreise × Länge × Aufschlag, ohne Spotlängenindex).
     */
    public const PROFILE_SWF_PROMO = 'swf_promo';

    /**
     * PO-SWF-CONTEST-1: SWF-Medium Gewinnspiel/Pay-Off (nur Methode average; Spot-Sekundenpreise × Länge × Aufschlag, ohne Spotlängenindex).
     */
    public const PROFILE_SWF_CONTEST = 'swf_contest';

    /**
     * PO-CALC-TKP-1A/1D4d-REL: Online-Audio-TKP-Kern; Pair Normal-TKP v1 freigegeben.
     */
    public const PROFILE_OA_TKP = 'oa_tkp';

    /**
     * PO-OA-NATIVE-1 / NATIVE-5: generische Free-Position-Engine (User-Ausgangspreis).
     * Pair free_position×free_position = released/v1 (Native-Ad V1).
     */
    public const PROFILE_FREE_POSITION = 'free_position';

    /**
     * WP-P2-03 / P2-PO-02: Social Media mit strukturierten Leistungspositionen.
     * Pair social_media×social_media = released/v1 (Geldberechnung über Commercial-Kern).
     */
    public const PROFILE_SOCIAL_MEDIA = 'social_media';

    /**
     * Test-only: simuliert Domain-Release für oa_tkp×tkp ohne produktiven CATALOG-Flip.
     * null = Katalog; gesetztes Array = Override nur für dieses Paar.
     *
     * @var array{
     *     pair_status: EngineCapabilityStatus,
     *     current_released_version: string|null,
     *     versions: array<string, EngineCapabilityStatus>
     * }|null
     */
    private static ?array $oaTkpPairOverrideForTests = null;

    /**
     * Test-only (NATIVE-2): simuliert Domain-Release für free_position×free_position ohne
     * produktiven CATALOG-Flip. null = Katalog; gesetztes Array = Override nur für dieses Paar.
     *
     * @var array{
     *     pair_status: EngineCapabilityStatus,
     *     current_released_version: string|null,
     *     versions: array<string, EngineCapabilityStatus>
     * }|null
     */
    private static ?array $freePositionPairOverrideForTests = null;

    /**
     * Test-only (WP-P2-03): social_media×social_media als released/v1 simulieren.
     *
     * @var array{
     *     pair_status: EngineCapabilityStatus,
     *     current_released_version: string|null,
     *     versions: array<string, EngineCapabilityStatus>
     * }|null
     */
    private static ?array $socialMediaPairOverrideForTests = null;

    /**
     * Kanonischer Katalog. Altversionen dürfen später nicht entfernt werden.
     *
     * @var array<string, array<string, array{
     *     pair_status: EngineCapabilityStatus,
     *     current_released_version: string|null,
     *     versions: array<string, EngineCapabilityStatus>
     * }>>
     */
    private const CATALOG = [
        self::PROFILE_OA_TKP => [
            // PO-CALC-TKP-1D4d-REL: Normal-TKP v1 freigegeben (OA-003 Festpreis bleibt OUT).
            'tkp' => [
                'pair_status' => EngineCapabilityStatus::Released,
                'current_released_version' => 'v1',
                'versions' => [
                    'v1' => EngineCapabilityStatus::Released,
                ],
            ],
        ],
        // NATIVE-5: Free Position v1 produktiv freigegeben (Native-Ad Initial-Medium).
        self::PROFILE_FREE_POSITION => [
            'free_position' => [
                'pair_status' => EngineCapabilityStatus::Released,
                'current_released_version' => 'v1',
                'versions' => [
                    'v1' => EngineCapabilityStatus::Released,
                ],
            ],
        ],
        // WP-P2-03: Social Media v1 freigegeben (Struktur + Commercial-Kern).
        self::PROFILE_SOCIAL_MEDIA => [
            'social_media' => [
                'pair_status' => EngineCapabilityStatus::Released,
                'current_released_version' => 'v1',
                'versions' => [
                    'v1' => EngineCapabilityStatus::Released,
                ],
            ],
        ],
        self::PROFILE_SPOT_CLASSIC => [
            'average' => [
                'pair_status' => EngineCapabilityStatus::Released,
                'current_released_version' => 'v1',
                'versions' => [
                    'v1' => EngineCapabilityStatus::Released,
                ],
            ],
            'calendar' => [
                'pair_status' => EngineCapabilityStatus::Released,
                'current_released_version' => 'v1',
                'versions' => [
                    'v1' => EngineCapabilityStatus::Released,
                ],
            ],
            'fixed_price' => [
                'pair_status' => EngineCapabilityStatus::Planned,
                'current_released_version' => null,
                'versions' => [],
            ],
        ],
        self::PROFILE_SWF_TRAILER => [
            'average' => [
                'pair_status' => EngineCapabilityStatus::Released,
                'current_released_version' => 'v1',
                'versions' => [
                    'v1' => EngineCapabilityStatus::Released,
                ],
            ],
            // PO-SWF-CALENDAR-1: Calendar ohne Spotlängenindex (SWF-001).
            'calendar' => [
                'pair_status' => EngineCapabilityStatus::Released,
                'current_released_version' => 'v1',
                'versions' => [
                    'v1' => EngineCapabilityStatus::Released,
                ],
            ],
        ],
        self::PROFILE_SWF_ALLONGE => [
            'average' => [
                'pair_status' => EngineCapabilityStatus::Released,
                'current_released_version' => 'v1',
                'versions' => [
                    'v1' => EngineCapabilityStatus::Released,
                ],
            ],
            'calendar' => [
                'pair_status' => EngineCapabilityStatus::Released,
                'current_released_version' => 'v1',
                'versions' => [
                    'v1' => EngineCapabilityStatus::Released,
                ],
            ],
        ],
        self::PROFILE_SWF_PROMO => [
            'average' => [
                'pair_status' => EngineCapabilityStatus::Released,
                'current_released_version' => 'v1',
                'versions' => [
                    'v1' => EngineCapabilityStatus::Released,
                ],
            ],
            'calendar' => [
                'pair_status' => EngineCapabilityStatus::Released,
                'current_released_version' => 'v1',
                'versions' => [
                    'v1' => EngineCapabilityStatus::Released,
                ],
            ],
        ],
        self::PROFILE_SWF_CONTEST => [
            'average' => [
                'pair_status' => EngineCapabilityStatus::Released,
                'current_released_version' => 'v1',
                'versions' => [
                    'v1' => EngineCapabilityStatus::Released,
                ],
            ],
            'calendar' => [
                'pair_status' => EngineCapabilityStatus::Released,
                'current_released_version' => 'v1',
                'versions' => [
                    'v1' => EngineCapabilityStatus::Released,
                ],
            ],
        ],
    ];

    /**
     * SWF-Längenprofile (Trailer/Allonge/Promo/Contest): Länge × Aufschlag ohne Spotlängenindex
     * (Index fest 100) für Average und Calendar. Settlement (pricing_settlement_mode) ist für
     * dieselben Profile freigegeben (PO-SWF-SETTLEMENT-1); Method-Key fixed_price bleibt OUT.
     */
    public static function usesLengthWithoutIndex(string $engineProfileKey): bool
    {
        return $engineProfileKey === self::PROFILE_SWF_TRAILER
            || $engineProfileKey === self::PROFILE_SWF_ALLONGE
            || $engineProfileKey === self::PROFILE_SWF_PROMO
            || $engineProfileKey === self::PROFILE_SWF_CONTEST;
    }

    /**
     * PO-SWF-SETTLEMENT-1: Festpreis-Abschluss (pricing_settlement_mode) für operative SWF.
     * Identisch zur Längen-ohne-Index-Menge – keine automatische Freigabe anderer Medien.
     */
    public static function supportsFixedPriceSettlement(string $engineProfileKey): bool
    {
        return self::usesLengthWithoutIndex($engineProfileKey);
    }

    /**
     * @deprecated Alias für {@see usesLengthWithoutIndex()} (Average- und Calendar-Pfad).
     */
    public static function usesAverageLengthWithoutIndex(string $engineProfileKey): bool
    {
        return self::usesLengthWithoutIndex($engineProfileKey);
    }

    public static function hasProfile(string $engineProfileKey): bool
    {
        return array_key_exists($engineProfileKey, self::catalog());
    }

    public static function hasMethodForProfile(string $engineProfileKey, string $calculationMethodKey): bool
    {
        $catalog = self::catalog();

        return isset($catalog[$engineProfileKey][$calculationMethodKey]);
    }

    /**
     * ADV-001c3b1: alle Registry-Paare für einen Methoden-Key (profil→methode).
     *
     * Deterministisch nach engine_profile_key ASC. Keine Heuristik „ein Status
     * je Methode“ – mehrere Profile pro Methode sind strukturell möglich.
     *
     * @return list<array{
     *     engine_profile_key: string,
     *     pair_status: string,
     *     current_released_version: string|null
     * }>
     */
    public static function pairsForMethodKey(string $calculationMethodKey): array
    {
        $pairs = [];
        foreach (self::catalog() as $profileKey => $methods) {
            if (! isset($methods[$calculationMethodKey])) {
                continue;
            }
            $pair = $methods[$calculationMethodKey];
            $pairs[] = [
                'engine_profile_key' => $profileKey,
                'pair_status' => $pair['pair_status']->value,
                'current_released_version' => $pair['current_released_version'],
            ];
        }

        usort(
            $pairs,
            static fn (array $a, array $b): int => strcmp($a['engine_profile_key'], $b['engine_profile_key']),
        );

        return $pairs;
    }

    /**
     * Test-only: oa_tkp×tkp als released/v1 simulieren (WIRE/REL-Tests).
     * Wirft außerhalb von Unit-/Feature-Tests – kein produktiver Schalter.
     */
    public static function fakeOaTkpPairReleasedForTests(): void
    {
        if (! app()->runningUnitTests()) {
            throw new \LogicException(
                'OA-TKP Registry-Pair-Fake ist nur in Unit-/Feature-Tests erlaubt.',
            );
        }

        self::$oaTkpPairOverrideForTests = [
            'pair_status' => EngineCapabilityStatus::Released,
            'current_released_version' => 'v1',
            'versions' => [
                'v1' => EngineCapabilityStatus::Released,
            ],
        ];
    }

    /**
     * Test-only: Pair-Override zurücksetzen (tearDown).
     */
    public static function clearOaTkpPairFakeForTests(): void
    {
        self::$oaTkpPairOverrideForTests = null;
    }

    /**
     * Test-only (NATIVE-2): free_position×free_position als released/v1 simulieren.
     * Wirft außerhalb von Unit-/Feature-Tests – kein produktiver Schalter.
     */
    public static function fakeFreePositionPairReleasedForTests(): void
    {
        if (! app()->runningUnitTests()) {
            throw new \LogicException(
                'Free-Position Registry-Pair-Fake ist nur in Unit-/Feature-Tests erlaubt.',
            );
        }

        self::$freePositionPairOverrideForTests = [
            'pair_status' => EngineCapabilityStatus::Released,
            'current_released_version' => 'v1',
            'versions' => [
                'v1' => EngineCapabilityStatus::Released,
            ],
        ];
    }

    /**
     * Test-only: Free-Position-Pair-Override zurücksetzen (tearDown).
     */
    public static function clearFreePositionPairFakeForTests(): void
    {
        self::$freePositionPairOverrideForTests = null;
    }

    /**
     * Test-only (WP-P2-03): social_media×social_media als released/v1 simulieren.
     */
    public static function fakeSocialMediaPairReleasedForTests(): void
    {
        if (! app()->runningUnitTests()) {
            throw new \LogicException(
                'Social-Media Registry-Pair-Fake ist nur in Unit-/Feature-Tests erlaubt.',
            );
        }

        self::$socialMediaPairOverrideForTests = [
            'pair_status' => EngineCapabilityStatus::Released,
            'current_released_version' => 'v1',
            'versions' => [
                'v1' => EngineCapabilityStatus::Released,
            ],
        ];
    }

    /**
     * Test-only: Social-Media-Pair-Override zurücksetzen (tearDown).
     */
    public static function clearSocialMediaPairFakeForTests(): void
    {
        self::$socialMediaPairOverrideForTests = null;
    }

    /**
     * Fachlicher Pair-Status für neue Vorgänge.
     */
    public static function pairStatus(string $engineProfileKey, string $calculationMethodKey): EngineCapabilityStatus
    {
        return self::pair($engineProfileKey, $calculationMethodKey)['pair_status'];
    }

    /**
     * Explizite aktuelle freigegebene Algorithmusversion (nie aus Reihenfolge abgeleitet).
     */
    public static function currentReleasedVersion(string $engineProfileKey, string $calculationMethodKey): ?string
    {
        return self::pair($engineProfileKey, $calculationMethodKey)['current_released_version'];
    }

    /**
     * @return list<string>
     */
    public static function knownAlgorithmVersions(string $engineProfileKey, string $calculationMethodKey): array
    {
        return array_keys(self::pair($engineProfileKey, $calculationMethodKey)['versions']);
    }

    /**
     * Fail-closed Auflösung einer konkreten historischen Version.
     * Unbekannte Versionen werfen – kein stiller Fallback.
     */
    public static function statusForVersion(
        string $engineProfileKey,
        string $calculationMethodKey,
        string $algorithmVersion,
    ): EngineCapabilityStatus {
        $pair = self::pair($engineProfileKey, $calculationMethodKey);
        if (! array_key_exists($algorithmVersion, $pair['versions'])) {
            throw new InvalidArgumentException(
                "Unbekannte algorithm_version „{$algorithmVersion}“ für "
                ."{$engineProfileKey}/{$calculationMethodKey} (fail-closed, kein Fallback).",
            );
        }

        return $pair['versions'][$algorithmVersion];
    }

    public static function assertKnownProfile(string $engineProfileKey): void
    {
        if (! self::hasProfile($engineProfileKey)) {
            throw new InvalidArgumentException(
                "Unbekanntes engine_profile_key „{$engineProfileKey}“ (fail-closed).",
            );
        }
    }

    public static function assertKnownMethodForProfile(string $engineProfileKey, string $calculationMethodKey): void
    {
        if (! self::hasMethodForProfile($engineProfileKey, $calculationMethodKey)) {
            throw new InvalidArgumentException(
                "Unbekannte calculation_method_key „{$calculationMethodKey}“ für Profil "
                ."„{$engineProfileKey}“ (fail-closed).",
            );
        }
    }

    /**
     * Zentrale Invariantenprüfung für Katalogdefinitionen (auch für Tests mit
     * synthetischen Strukturen). Wirft bei Inkonsistenz – fail-closed.
     *
     * @param  array<mixed>  $definitions
     */
    public static function validateDefinitions(array $definitions): void
    {
        foreach ($definitions as $profileKey => $methods) {
            if (! is_string($profileKey) || $profileKey === '' || ! is_array($methods)) {
                throw new InvalidArgumentException(
                    'ADV-001c1 Registry: ungültiger engine_profile_key oder Methodenblock.',
                );
            }

            foreach ($methods as $methodKey => $pair) {
                if (! is_string($methodKey) || $methodKey === '' || ! is_array($pair)) {
                    throw new InvalidArgumentException(
                        "ADV-001c1 Registry: ungültige Methode unter Profil „{$profileKey}“.",
                    );
                }

                if (! isset($pair['pair_status']) || ! $pair['pair_status'] instanceof EngineCapabilityStatus) {
                    throw new InvalidArgumentException(
                        "ADV-001c1 Registry: pair_status fehlt/ungültig für {$profileKey}/{$methodKey}.",
                    );
                }

                if (! array_key_exists('current_released_version', $pair)) {
                    throw new InvalidArgumentException(
                        "ADV-001c1 Registry: current_released_version fehlt für {$profileKey}/{$methodKey}.",
                    );
                }

                $current = $pair['current_released_version'];
                if ($current !== null && (! is_string($current) || $current === '')) {
                    throw new InvalidArgumentException(
                        "ADV-001c1 Registry: current_released_version muss string|null sein ({$profileKey}/{$methodKey}).",
                    );
                }

                if (! isset($pair['versions']) || ! is_array($pair['versions'])) {
                    throw new InvalidArgumentException(
                        "ADV-001c1 Registry: versions fehlt/ungültig für {$profileKey}/{$methodKey}.",
                    );
                }

                $seenVersions = [];
                foreach ($pair['versions'] as $versionKey => $versionStatus) {
                    if (! is_string($versionKey) || $versionKey === '') {
                        throw new InvalidArgumentException(
                            "ADV-001c1 Registry: leerer/ungültiger Versionskey für {$profileKey}/{$methodKey}.",
                        );
                    }
                    if (isset($seenVersions[$versionKey])) {
                        throw new InvalidArgumentException(
                            "ADV-001c1 Registry: doppelte Version „{$versionKey}“ für {$profileKey}/{$methodKey}.",
                        );
                    }
                    $seenVersions[$versionKey] = true;

                    if (! $versionStatus instanceof EngineCapabilityStatus) {
                        throw new InvalidArgumentException(
                            "ADV-001c1 Registry: Versionsstatus ungültig für {$profileKey}/{$methodKey}/{$versionKey}.",
                        );
                    }
                }

                if ($current !== null) {
                    if (! array_key_exists($current, $pair['versions'])) {
                        throw new InvalidArgumentException(
                            "ADV-001c1 Registry: current_released_version „{$current}“ fehlt in versions "
                            ."({$profileKey}/{$methodKey}).",
                        );
                    }
                    if ($pair['versions'][$current] !== EngineCapabilityStatus::Released) {
                        throw new InvalidArgumentException(
                            "ADV-001c1 Registry: aktuelle Version „{$current}“ muss released sein "
                            ."({$profileKey}/{$methodKey}).",
                        );
                    }
                    if ($pair['pair_status'] !== EngineCapabilityStatus::Released) {
                        throw new InvalidArgumentException(
                            'ADV-001c1 Registry: pair_status muss released sein, wenn current_released_version gesetzt ist '
                            ."({$profileKey}/{$methodKey}).",
                        );
                    }
                } elseif ($pair['pair_status'] === EngineCapabilityStatus::Released) {
                    throw new InvalidArgumentException(
                        'ADV-001c1 Registry: pair_status=released erfordert current_released_version '
                        ."({$profileKey}/{$methodKey}).",
                    );
                }
            }
        }
    }

    /**
     * @return array{
     *     pair_status: EngineCapabilityStatus,
     *     current_released_version: string|null,
     *     versions: array<string, EngineCapabilityStatus>
     * }
     */
    private static function pair(string $engineProfileKey, string $calculationMethodKey): array
    {
        self::assertKnownProfile($engineProfileKey);
        self::assertKnownMethodForProfile($engineProfileKey, $calculationMethodKey);

        if (
            self::$oaTkpPairOverrideForTests !== null
            && $engineProfileKey === self::PROFILE_OA_TKP
            && $calculationMethodKey === 'tkp'
        ) {
            return self::$oaTkpPairOverrideForTests;
        }

        if (
            self::$freePositionPairOverrideForTests !== null
            && $engineProfileKey === self::PROFILE_FREE_POSITION
            && $calculationMethodKey === 'free_position'
        ) {
            return self::$freePositionPairOverrideForTests;
        }

        if (
            self::$socialMediaPairOverrideForTests !== null
            && $engineProfileKey === self::PROFILE_SOCIAL_MEDIA
            && $calculationMethodKey === 'social_media'
        ) {
            return self::$socialMediaPairOverrideForTests;
        }

        return self::catalog()[$engineProfileKey][$calculationMethodKey];
    }

    /**
     * @return array<string, array<string, array{
     *     pair_status: EngineCapabilityStatus,
     *     current_released_version: string|null,
     *     versions: array<string, EngineCapabilityStatus>
     * }>>
     */
    private static function catalog(): array
    {
        static $validated = false;
        if (! $validated) {
            self::validateDefinitions(self::CATALOG);
            $validated = true;
        }

        return self::CATALOG;
    }
}
