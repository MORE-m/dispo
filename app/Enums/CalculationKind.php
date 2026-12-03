<?php

namespace App\Enums;

enum CalculationKind: string
{
    case SpotClassic = 'spot_classic';

    /** BL-P5-01a / WP-P2-06: Trailer-Logik (trailer_station_voice + Trailer-Familie), kein Spotlängenindex. */
    case SwfTrailer = 'swf_trailer';

    /** PO-ALLONGE-1: SWF-Medium Allonge (nur allonge × Durchschnitt), kein Spotlängenindex. */
    case SwfAllonge = 'swf_allonge';

    /** PO-SWF-PROMO-1: SWF-Medium Promo/Moderation (nur promo_moderation × Durchschnitt), kein Spotlängenindex. */
    case SwfPromo = 'swf_promo';

    /** PO-SWF-CONTEST-1: SWF-Medium Gewinnspiel/Pay-Off (nur contest_payoff × Durchschnitt), kein Spotlängenindex. */
    case SwfContest = 'swf_contest';

    /**
     * PO-CALC-TKP-1B: Online-Audio Normal-TKP (Positions-Freeze-Spiegel).
     * Medium-kind im Katalog bleibt null; Bookability bleibt planned/fail-closed.
     */
    case OaTkp = 'oa_tkp';

    /**
     * PO-OA-NATIVE-1 / NATIVE-5 / P2-PO-03 / WP-P2-06: generische freie Preisposition.
     * Native-Ad, Off-Air und Online-Sonderwerbeformen (nicht Social).
     */
    case FreePosition = 'free_position';

    /**
     * WP-P2-03 / P2-PO-02: Social Media mit strukturierten Leistungspositionen.
     * Geldberechnung über Commercial-/Free-Kern; Struktur oberhalb.
     */
    case SocialMedia = 'social_media';
}
