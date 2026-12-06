# WP-P2-07 – Fachliche Funktionsabnahme (PO-Checkliste)

**Datum:** 2026-12-04 (Abnahmeausführung 2026-12-06)  
**Stand Daten:** Abnahme-DB `dispo_mat_core_po_wp_p2_07_abnahme` (Klon nach Social-/Produktionspreis-Stand)  
**Main-SHA:** `bbaae887fd0a7b61b5570612abd638d916dc3ec9`  
**Matrix:** READY 0 / PARTIAL 285 / BLOCKED 0 / NA 137 / n=422 – LiveBookability 285/285 VERIFIED  
**Abnahmeartefakte:** [`artifacts/wp-p2-07-po-abnahme/summary.md`](artifacts/wp-p2-07-po-abnahme/summary.md)  
**Kein ACCEPTED ohne explizite PO-Abnahme.**

## Zweck

Ausführbare Testreihenfolge für die lokale fachliche Funktionsabnahme. Keine 422 manuellen Einzelfälle. S4 (Social kaufmännisch) bleibt Abnahmepunkt.

## Priorisierte Testreihenfolge

| # | Thema | Fokus | Erwartung |
|---:|---|---|---|
| 1 | Spot Classic Average | Buchbare Stunden; Durchschnitt nur über vorhandene Preise | Kalkulation ok; fehlende Stunden fail-closed |
| 2 | Spot Classic Calendar | Nur Preisliste-Stunden wählbar | Keine Buchung in Sparse-Stunden; Backend lehnt ab |
| 3 | Spot-Festpreis-Settlement | Settlement auf Average/Calendar | Keine Regression |
| 4 | Tandem/Tridem | Bestehender Pfad | Keine Regression |
| 5 | Single | Bestehender Pfad / MAT-003 | Keine Regression |
| 6 | Trailer + weitere SWF | 18 individuelle SWF | PARTIAL bestätigt; kein READY ohne Abnahme |
| 7 | Contest | `contest_payoff` | Buchbar; Fachabnahme |
| 8 | Online Audio / Podcast | OA-TKP 2026/2027 (41 Items) | Preisauflösung ok |
| 9 | Native Advertising | Free Position | Keine Regression |
| 10 | Off-Air | Free Position | Keine Regression |
| 11 | Sondersendung 4×90 | `special_broadcast` Free Position | Variante C bestätigt |
| 12 | Barter | Kennzeichen B, Average/Calendar | BAR-04-A; keine Tool-Fakturierung |
| 13 | BAR-07 Filter/Summen | Calc-/Dispo-Anwenderauswertung | Filter/Summen; REP weiter aus |
| 14 | Social Media | 4 Medien × Leistungsarten; Individualpreis; Paket; Booster; Zusatzkosten; Dispo | 17 Leistungsarten; keine Standardpreise; **S4** |
| 15 | Produktionspreise 2027 | 8 Inventare Spotproduktion | Exakte PO-Preise; Draft→Active Historie unberührt |
| 16 | Bewusst nicht buchbare Stunden | Kombi+, ffn+, Bollerwagen | Keine Preise ergänzt; UI/Backend fail-closed |
| 17 | Calc→Dispo End-to-End | Speichern/Wiederöffnen/Übernahme | Freeze/Snapshots stabil |
| 18 | Statuswechsel / Sonderfreigaben | Bestehende Workflows | Keine Regression |
| 19 | Rückfragen / Kundenbestätigung | Bestehende Workflows | Keine Regression |
| 20 | Revisionen / Uploads | Bestehende Workflows | Keine Regression |
| 21 | Historische Preisstabilität | Pins/Referenzen 2026 | Unverändert |

## Social S4 (kaufmännisch) – explizit offen

- Individualpreisvereinbarung ohne Standardliste (S05) fachlich bestätigt?
- Pakete, Booster, Zusatzkosten (Produktion/Fremd/Influencer) fachlich ok?
- Rabatt/AE weiterhin deaktiviert fachlich ok?
- Keine erzwungenen Feldsets ohne Freigabe?

## Abnahmesignale

- PARTIAL → READY nur nach PO-Abnahme je Bereich.
- Kein Staging-/Produktions-Apply in diesem Schritt.
- Verbleibende BLOCKED-Matrixzeilen: **0** (technisch); fachliche READY weiter 0.
