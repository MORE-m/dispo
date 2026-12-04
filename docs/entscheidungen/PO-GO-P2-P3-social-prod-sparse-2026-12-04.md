# PO-Entscheidung – Social-Leistungsarten, Produktionspreise 2027, Sparse-Spotstunden

**Datum:** 2026-12-04  
**Status:** verbindlich umgesetzt lokal auf `dispo_mat_core`  
**Main-SHA (Code):** `c8b217937e0b16615196af02aca19361c11bfda6`

## Social-Leistungsarten (17)

Freigegeben und aktiv angelegt (keine Standardpreise, keine Preislistenaktivierung):

- Facebook: `facebook_post|story|reel|video|package`
- Instagram: `instagram_post|story|reel|video|package`
- Instagram Influencer: `instagram_influencer_post|story|reel|package`
- TikTok: `tiktok_video|tiktok_influencer_video|tiktok_package`

Individualpreise (S05) zulässig. Rabatt/AE deaktiviert. Booster separat. Pakete als Leistungsart ohne Auto-Zusatzleistungen.

## Produktionspreise 2027 (`spot_production`)

| Inventar | Preis |
|---|---:|
| MORE Hamburg-Kombi | 600,00 (bereits aktiv, geschützt) |
| MORE Hamburg-Kombi+ | 600,00 |
| Radio Hamburg | 600,00 |
| ROCK ANTENNE Hamburg | 400,00 |
| 80er 90er OLDIE ANTENNE Hamburg | 400,00 |
| CARAVAN.fm | 400,00 |
| ffn Hamburg Plus | 400,00 |
| RADIO BOLLERWAGEN DAB+ Hamburg | 400,00 |

## Sparse-Spotpreiszellen = bewusst nicht buchbar

Keine Nachlieferung, keine Nullpreise, kein Fallback.

| Inventar | Stundenindizes |
|---|---|
| MORE Hamburg-Kombi+ | 0–4 und 19–23 |
| ffn Hamburg Plus | 0–4 und 19–23 |
| RADIO BOLLERWAGEN DAB+ Hamburg | 0–4 |

Zählung: **75 Zellen je Preisjahr** (2026 und 2027) über `mo_fr`/`sa`/`so` = **150** jahresübergreifend. Entspricht der historischen Restlieferliste (75) **pro Jahr**.

Technisch: fehlende Basiszeile = nicht buchbar (PO-PRI-HOURS-1); Average/Calendar/Backend fail-closed. Keine Codeänderung erforderlich.
