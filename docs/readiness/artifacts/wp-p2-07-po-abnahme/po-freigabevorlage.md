# PO-Freigabe – WP-P2-07 Closure (verbindlich erteilt)

**Produkt-SHA Abnahme:** `bbaae887…`  
**Evidenz:** `docs/readiness/artifacts/wp-p2-07-po-abnahme/`  
**Final:** Harness 80/80 · Browser UI-Closure **15/15** · Matrix 285 LiveBookability  
**PO-Freigabedatum:** **2026-12-06**

Dieses Dokument war die Entscheidungsvorlage; die PO-Entscheidung ist erteilt und unten festgehalten.  
Führende Nachweise: [`PO-GO-P2-P3-local-acceptance-2026-12-06.md`](../../PO-GO-P2-P3-local-acceptance-2026-12-06.md), Matrix READY-Artefakt `po-go-phase2-buchbarkeit-2026-12-07-po-accepted/`.

| # | Bereich | Evidenz (kurz) | PO-Entscheidung 06.12.2026 |
|---:|---|---|---|
| 1 | Spot-Kalkulation inkl. Produktion | AT-01 Browser 33600/22848/23448 + Harness | **FREIGEGEBEN / ACCEPTED** |
| 2 | Sonderwerbeformen | AT-06/07/11 Harness | **FREIGEGEBEN / ACCEPTED** |
| 3 | Online Audio | AT-08 Browser 56×100k=5600 + CI TKP-E2E | **FREIGEGEBEN / ACCEPTED** |
| 4 | Native / Off-Air | AT-09/10 + FP-Supplement | **FREIGEGEBEN / ACCEPTED** |
| 5 | Barter + BAR-07 | AT-12/13 Browser | **FREIGEGEBEN / ACCEPTED** (REP weiter aus) |
| 6 | Social inkl. S4 | 15 Combos + 4 Plattformen UI; S4 1500 Harness | **FREIGEGEBEN / ACCEPTED** |
| 7 | Dispo-Workflow | AT-17 UI; AT-18–20 CI-E2E zugeordnet | **FREIGEGEBEN / ACCEPTED** (Kern) |
| 8 | Rollen/Rechte | 5 Rollen PASS | **FREIGEGEBEN / ACCEPTED** |
| 9 | Historische Preisstabilität | AT-21 | **FREIGEGEBEN / ACCEPTED** |
| 10 | Lokale Stammdaten Phase-3-fähig | Spot/Prod/OA/Social verifiziert | **FREIGEGEBEN lokal / ACCEPTED** |
| 11 | Phase 2 Abschluss | Abnahme + UI-Closure | **ACCEPTED** (lokal) |
| 12 | Phase 3 Abschluss | lokal verifiziert | **ACCEPTED** (lokal; kein Staging-Transfer) |
| 13 | Vorbereitung Phase 4 | nach Freigabe 1–12 | **GO Vorbereitung** (kein Deploy/Apply) |

## S4

Kundenpreis = 800 Medien + 150 Booster + 200 Prod + 100 Fremd + 250 Influencer = **1.500 EUR**.  
☑ PO bestätigt S4-Ist · ☐ andere Aufteilung

Zusätzlich: `media_gross` 800 · Rabatt/AE deaktiviert · Individualpreise zulässig · Steuer/Fakturierung außerhalb Tool.

## Matrix READY

☑ Spot · ☑ SWF · ☑ OA · ☑ Social · ☑ Barter/Native/Off-Air  

Zielstand nach Freigabe: READY **285** / NA **137** / Gesamt **422**.

## Zusätzliche Freigaben / explizite Nicht-Freigaben

- ☑ Merge PR #305 nach finaler grüner CI
- ☑ Phase-4-Vorbereitung
- ☐ Operativer Staging-Apply
- ☐ Deployment
- ☐ CRM-Import
- ☐ Testdatenbereinigung
- ☐ Produktionsänderungen

Unterschrift PO / Datum: **erteilt 06.12.2026**
