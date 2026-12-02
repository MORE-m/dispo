<?php

namespace App\Services\InventoryMediumRule\Catalog;

use App\Enums\CalculationKind;
use App\Support\Calculation\EngineProfileRegistry;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * PO-REFOCUS-6 / WP-P2-01 / WP-P2-06: Gezielte Reparatur für Allonge, Promo, Contest
 * sowie individuelle SWF-Zuordnungen (Trailer-Familie, Spot Classic, Single).
 * Kein vollständiger Initialkatalog-Bootstrap. Keine neuen Engines.
 * `special_broadcast` bleibt bewusst außerhalb der TARGET_CODES.
 */
final class SwfMediumMethodOverrideRepairer
{
    /** @var list<string> */
    public const TARGET_CODES = [
        'allonge',
        'promo_moderation',
        'contest_payoff',
        // WP-P2-06 Gruppe A – Trailer-Logik
        'abbinder',
        'opener',
        'bumper',
        'stinger',
        'closer',
        'event_tip',
        'event_announcement',
        'preseller',
        // WP-P2-06 Gruppe B – Spot Classic
        'influencer_spot',
        'infomercial_professional_tip',
        'visual_dot_de_spot',
        'presenting_spot',
        // WP-P2-06 Gruppe C – Single (spot_classic-Pfad, bestehende Aufschläge)
        'influencer_single_spot',
        'visual_single_spot',
    ];

    /** @var list<string> */
    public const TRAILER_FAMILY_CODES = [
        'abbinder',
        'opener',
        'bumper',
        'stinger',
        'closer',
        'event_tip',
        'event_announcement',
        'preseller',
    ];

    /** @var list<string> */
    public const SPOT_CLASSIC_CODES = [
        'influencer_spot',
        'infomercial_professional_tip',
        'visual_dot_de_spot',
        'presenting_spot',
    ];

    /** @var list<string> */
    public const SINGLE_CODES = [
        'influencer_single_spot',
        'visual_single_spot',
    ];

    public function __construct(
        private readonly SwfLengthMediumOverrideEnsurer $ensurer,
    ) {}

    /**
     * @return array{
     *     status: 'PASS'|'STOP',
     *     mode: 'dry-run'|'apply',
     *     media: list<array<string, mixed>>,
     *     unchanged: list<string>,
     *     changed: list<string>,
     *     conflicts: list<string>,
     *     message: string
     * }
     */
    public function repair(bool $dryRun): array
    {
        $mode = $dryRun ? 'dry-run' : 'apply';
        $media = [];
        $unchanged = [];
        $changed = [];

        try {
            DB::transaction(function () use ($dryRun, &$media, &$unchanged, &$changed): void {
                foreach ($this->targets() as $target) {
                    $result = $this->ensurer->ensure(
                        mediumCode: $target['code'],
                        expectedKind: $target['kind'],
                        engineProfile: $target['profile'],
                        label: $target['label'],
                        dryRun: $dryRun,
                        requireMedium: true,
                    );

                    $media[] = [
                        'code' => $target['code'],
                        'label' => $target['label'],
                        'medium_id' => $result['medium_id'],
                        'outcome' => $result['outcome'],
                        'before' => $result['before'],
                        'after' => $result['after'],
                        'changes' => $result['changes'],
                    ];

                    if ($result['outcome'] === SwfLengthMediumOverrideEnsurer::OUTCOME_UNCHANGED) {
                        $unchanged[] = $target['code'];
                    } else {
                        $changed[] = $target['code'];
                    }
                }
            });
        } catch (Throwable $e) {
            return [
                'status' => 'STOP',
                'mode' => $mode,
                'media' => $media,
                'unchanged' => $unchanged,
                'changed' => $changed,
                'conflicts' => [$e->getMessage()],
                'message' => 'STOP: '.$e->getMessage(),
            ];
        }

        return [
            'status' => 'PASS',
            'mode' => $mode,
            'media' => $media,
            'unchanged' => $unchanged,
            'changed' => $changed,
            'conflicts' => [],
            'message' => $dryRun
                ? 'PASS: Dry-Run ohne Datenänderung.'
                : 'PASS: Reparatur angewendet.',
        ];
    }

    /**
     * @return list<array{code: string, kind: CalculationKind, profile: string, label: string}>
     */
    private function targets(): array
    {
        return [
            [
                'code' => 'allonge',
                'kind' => CalculationKind::SwfAllonge,
                'profile' => EngineProfileRegistry::PROFILE_SWF_ALLONGE,
                'label' => 'Allonge',
            ],
            [
                'code' => 'promo_moderation',
                'kind' => CalculationKind::SwfPromo,
                'profile' => EngineProfileRegistry::PROFILE_SWF_PROMO,
                'label' => 'Promo',
            ],
            [
                'code' => 'contest_payoff',
                'kind' => CalculationKind::SwfContest,
                'profile' => EngineProfileRegistry::PROFILE_SWF_CONTEST,
                'label' => 'Contest',
            ],
            [
                'code' => 'abbinder',
                'kind' => CalculationKind::SwfTrailer,
                'profile' => EngineProfileRegistry::PROFILE_SWF_TRAILER,
                'label' => 'Abbinder',
            ],
            [
                'code' => 'opener',
                'kind' => CalculationKind::SwfTrailer,
                'profile' => EngineProfileRegistry::PROFILE_SWF_TRAILER,
                'label' => 'Opener',
            ],
            [
                'code' => 'bumper',
                'kind' => CalculationKind::SwfTrailer,
                'profile' => EngineProfileRegistry::PROFILE_SWF_TRAILER,
                'label' => 'Bumper',
            ],
            [
                'code' => 'stinger',
                'kind' => CalculationKind::SwfTrailer,
                'profile' => EngineProfileRegistry::PROFILE_SWF_TRAILER,
                'label' => 'Stinger',
            ],
            [
                'code' => 'closer',
                'kind' => CalculationKind::SwfTrailer,
                'profile' => EngineProfileRegistry::PROFILE_SWF_TRAILER,
                'label' => 'Closer',
            ],
            [
                'code' => 'event_tip',
                'kind' => CalculationKind::SwfTrailer,
                'profile' => EngineProfileRegistry::PROFILE_SWF_TRAILER,
                'label' => 'Event-Tipp',
            ],
            [
                'code' => 'event_announcement',
                'kind' => CalculationKind::SwfTrailer,
                'profile' => EngineProfileRegistry::PROFILE_SWF_TRAILER,
                'label' => 'Veranstaltungstipp',
            ],
            [
                'code' => 'preseller',
                'kind' => CalculationKind::SwfTrailer,
                'profile' => EngineProfileRegistry::PROFILE_SWF_TRAILER,
                'label' => 'Preseller',
            ],
            [
                'code' => 'influencer_spot',
                'kind' => CalculationKind::SpotClassic,
                'profile' => EngineProfileRegistry::PROFILE_SPOT_CLASSIC,
                'label' => 'Influencer-Spot',
            ],
            [
                'code' => 'infomercial_professional_tip',
                'kind' => CalculationKind::SpotClassic,
                'profile' => EngineProfileRegistry::PROFILE_SPOT_CLASSIC,
                'label' => 'Infomercial',
            ],
            [
                'code' => 'visual_dot_de_spot',
                'kind' => CalculationKind::SpotClassic,
                'profile' => EngineProfileRegistry::PROFILE_SPOT_CLASSIC,
                'label' => 'Visual-Spot .de',
            ],
            [
                'code' => 'presenting_spot',
                'kind' => CalculationKind::SpotClassic,
                'profile' => EngineProfileRegistry::PROFILE_SPOT_CLASSIC,
                'label' => 'Presenting-Spot',
            ],
            [
                'code' => 'influencer_single_spot',
                'kind' => CalculationKind::SpotClassic,
                'profile' => EngineProfileRegistry::PROFILE_SPOT_CLASSIC,
                'label' => 'Influencer-Single',
            ],
            [
                'code' => 'visual_single_spot',
                'kind' => CalculationKind::SpotClassic,
                'profile' => EngineProfileRegistry::PROFILE_SPOT_CLASSIC,
                'label' => 'Visual-Single',
            ],
        ];
    }
}
