# PO-GO Phase 2/3 – Abschließende lokale Stammdatenpflege (Abschlussbericht)

**Datum:** 2026-12-04  
**Main-SHA:** `c8b217937e0b16615196af02aca19361c11bfda6`  
**DB:** `dispo_mat_core` (`APP_ENV=local`)  
**Backup:** `local-backups/wp-p2-p3-final-stammdaten-20261204-145100/`  
**Code-Fix-PR:** keiner (Gate B PASS)

## Kurzfazit

Lokale Anlage der 17 Social-Leistungsarten und der sieben fehlenden Produktionspreislisten 2027 erfolgreich. Sparse-Spotstunden als bewusst nicht buchbar verifiziert (fail-closed, keine Preis-Writes). Matrix: BLOCKED 15 → 0, PARTIAL 270 → 285. Kein READY, kein Staging, kein Deploy.

## A. Repository

| Item | Wert |
|---|---|
| Branch | `main` = `origin/main` |
| SHA | `c8b2179…` (Merge PR #303 BAR-07) |
| PR #302 / #303 | MERGED; Post-Merge-CI SUCCESS (unabhängige Verifikation) |
| Fix-PR Spotstunden | nicht erforderlich |

## B. Backup

| Item | Wert |
|---|---|
| Pfad | `local-backups/wp-p2-p3-final-stammdaten-20261204-145100/` |
| Full dump | `dispo_mat_core-full.sql` (~8.2M) |
| SHA256 Full | `37898492ffdb279021feac547a0967f46d65dd59a2794de949d2eb1a00027345` |
| Restore-Probe | isolierte DB `dispo_mat_core_restore_probe_p2p3` PASS; Live-DB unberührt |

## C. Social-Leistungsarten (17)

| Medium | Codes (aktiv) | Einheit |
|---|---|---|
| `online_facebook` | post/story/reel/video/package | piece×4, package×1 |
| `online_instagram` | post/story/reel/video/package | piece×4, package×1 |
| `online_instagram_influencer` | post/story/reel/package | piece×3, package×1 |
| `online_tiktok` | video / influencer_video / package | piece×2, package×1 |

- Writer: `SocialServiceTypeAdminWriter` (kein Direkt-SQL)
- Social-Preislisten: **0** (keine Standardpreise)
- Idempotenter Re-Apply: alle KEEP

## D. Social-Buchbarkeit (15)

15/15 PASS: Medium aktiv, Methode/Profil `social_media`, ≥1 Leistungsart, Individualpreis ohne Liste, Rabatt/AE aus, Buchungskennzeichen US/UI bzw. UC erhalten.  
ROCK ANTENNE × TikTok weiterhin ohne Inventarregel (nicht in den 15 Matrixzeilen).  
Isolierte Tests: `SocialMediaHttpRoundtripTest`, `SocialMediaEngineTest`, MDT-Social-Export – PASS.

## E. Produktionspreise 2027

| Inventar | Preis | Version/Revision | Op |
|---|---:|---|---|
| MORE Hamburg-Kombi | 600,00 | v1r1 | PROTECT |
| MORE Hamburg-Kombi+ | 600,00 | v1r1 | CREATE_ACTIVATE |
| Radio Hamburg | 600,00 | v1r1 | CREATE_ACTIVATE |
| ROCK ANTENNE Hamburg | 400,00 | v1r1 | CREATE_ACTIVATE |
| 80er 90er OLDIE ANTENNE Hamburg | 400,00 | v1r1 | CREATE_ACTIVATE |
| CARAVAN.fm | 400,00 | v1r1 | CREATE_ACTIVATE |
| ffn Hamburg Plus | 400,00 | v1r1 | CREATE_ACTIVATE |
| RADIO BOLLERWAGEN DAB+ Hamburg | 400,00 | v1r1 | CREATE_ACTIVATE |

- Writer: `ProductionPriceListAdminWriter` Draft→Active  
- `is_discountable=0`, `is_ae_eligible=0` (wie 2026-Referenz)  
- `ProductionPriceResolver::findActive` 8/8 OK

## F. Bewusst nicht buchbare Stunden

| Inventar | Stundenindizes | je Preisjahr | × Tagesgruppen |
|---|---|---:|---|
| MORE Hamburg-Kombi+ | 0–4, 19–23 | 30 | mo_fr/sa/so |
| ffn Hamburg Plus | 0–4, 19–23 | 30 | mo_fr/sa/so |
| RADIO BOLLERWAGEN DAB+ Hamburg | 0–4 | 15 | mo_fr/sa/so |

- **75 Zellen je Preisjahr** (2026 und 2027); **150 gesamt** jahresübergreifend  
- Historische „75“ = pro Jahr / Import-Raster; keine sonstigen Sparse-Zellen  
- Average/Calendar/Backend: fail-closed ohne Nullpreis (25+ isolierte Tests PASS)  
- Calendar-UI: nur Stunden aus Preisliste sichtbar  
- **Keine Preis-Writes**

## G. Preisvollständigkeit

| Familie | Stand |
|---|---|
| Spot-Werbung | Buchbare Stunden mit Preis; Sparse = bewusst nicht buchbar; keine sonstigen Lücken in den 8 Inventaren |
| Produktion 2027 | 8/8 aktive Listen |
| OA-TKP 2027 | aktiv, **41** Items |
| Social | 17 Leistungsarten; keine Standardlisten; Individualpreis OK |
| Verbleibende Preisblocker | **keine** im freigegebenen Spot-/Produktions-/OA-Scope |

## H. Bestandsschutz

Erwartete Deltas ausschließlich:

- `social_service_types` 0 → 17  
- `production_price_lists` 10 → 17  

CRM, Users, Calc/Dispo, Spotpreislisten 2026/2027, Produktionspreise 2026, OA, Inventarregeln, Medien, Methodenzuordnungen: unverändert. Idempotenz-Re-Apply: KEEP.

## I. Matrix

Vorher 0/270/15/0/137 → Nachher **0/285/0/0/137**, n=422.  
Artefakt: `docs/readiness/artifacts/po-go-phase2-buchbarkeit-2026-12-04-post-social-prod-stammdaten/`.

## J. MDT

Exportvertrag deckt `social_service_types` und `production_price_lists` ab (isolierte Exporter-/Social-Tests PASS). Kein operativer Apply. Sicherheitsgates (Backup, Receipt, One-Active, Pin, CRM-/Bewegungsdaten-Ausschluss) unverändert.

## K. Masterplan

Version **1.9.6**. Phase 2 weiter `IN_PROGRESS`. Phase 3 Spotproduktionspreise 2027 für die acht Inventare lokal `VERIFIED` (operativ); Gesamtphase 3 nicht ACCEPTED.

## L. Fachabnahme

Liste: [`PO-GO-WP-P2-07-fachliche-abnahmeliste-2026-12-04.md`](PO-GO-WP-P2-07-fachliche-abnahmeliste-2026-12-04.md). Keine Abnahme im Namen des PO.

## M. Nächster Schritt

**Vollständige lokale fachliche Funktionsabnahme WP-P2-07** anhand der Abnahmeliste.
