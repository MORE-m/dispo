# Traceability AT-01…AT-21 – finaler Phase-5-Stand

**Stand:** 2026-12-26  
**Release:** `92c31daaff97e1e9bc640f3ba2988cb3016824e7`

> **Historische Kennzeichnung 31.12.2026:** Diese Matrix bleibt der AT-Nachweis auf `92c31daa`. Der aktuelle Staging-Release ist `578d6bbc` mit 93 Migrationen. AT-01…21 wurden nicht wiederholt. Aktuelle Freigabevorlage: [`../po-go-dispo-ux-02-final-2026-12-22/01-phase5-freigabevorlage.md`](../po-go-dispo-ux-02-final-2026-12-22/01-phase5-freigabevorlage.md).  
**Katalog:** `docs/test-und-abnahmekatalog.md`  
**Historische Matrix 17.12.:** [`../po-go-phase5-final-closure-2026-12-17/at-matrix/AT-01-21-traceability.md`](../po-go-phase5-final-closure-2026-12-17/at-matrix/AT-01-21-traceability.md) unverändert  

Keine Soft-PASS. Nicht wiederholte Staging-Replays sind keine Lücke, wenn der Katalog durch vorhandene Nachweise gedeckt ist.

## Bewertungsregel

| Status | Bedeutung |
|---|---|
| `FULLY_EVIDENCED` | Katalogerwartung durch passenden Nachweis belegt |
| `NEEDS_SUPPLEMENT` | Belege vorhanden, Katalog oder der ausdrücklich geforderte Zusatznachweis ist nicht vollständig |
| `ACTUAL_BUG` | reproduzierter Produktfehler |
| `MISSING_CONFIG` | fachlich blockiert durch fehlende Staging-Konfiguration |

Unterschieden wird zwischen Produktfehler, fehlendem Nachweis, Konfigurationsaufgabe und nicht reproduziertem Finding.

## Wiederverwendete Nachweise

- WP-P2-07 lokal ACCEPTED 06.12.2026
- Phase-5-Matrix 17.12.2026
- AT-09 / AT-20 PASS 22./25.12.2026 [`../po-go-dispo-ux-02-final-2026-12-22/`](../po-go-dispo-ux-02-final-2026-12-22/)
- Produktkorrekturen #324 und Hotfix #326, operative Berichte 25./26.12.2026
- AT-11 Menge 0 / Pin und PRO-005-Oberfläche 26.12.2026
- AT-11-Zusatznachweis Restore-Kopie 26.12.2026 einschließlich Sonderfreigabe und Abschluss
- AT-11 Save/Reopen/Edit auf dem deployten Release `92c31daa`

## Matrix

| AT | Katalogerwartung | Status | Kurzbeleg | Was fehlt |
|---|---|---|---|---|
| AT-01 | Mo–Fr, zwei Zeiträume, Summe, Index/Rundung | `FULLY_EVIDENCED` | Feature AT-01 808,50; WP 23.448 | kein neuer Staging-Zwei-Zeitraum-Browser, Katalogformel belegt |
| AT-02 | Planer Mo–Fr/Sa/So, Zellenpreis, ein Preisjahr | `FULLY_EVIDENCED` | `SpotClassicCalendarCalculationTest` | kein vollständiger Wochenmatrix-Browser auf Staging |
| AT-03 | Single 46 s Hinweis, 46/100 s Index 95 | `FULLY_EVIDENCED` | Feature + Vitest `SPT_010` | nichts an der Katalogerwartung |
| AT-04 | Hauptspot + Allonge; Tandem/Tridem | `FULLY_EVIDENCED` | 600 / 760 | Abbinder bewusst offen, kein Phase-5-Befund |
| AT-05 | Trailer 20 s, +30 %, kein Spotindex | `FULLY_EVIDENCED` | 520,00 | Admin-Zeitschienen auf Staging nicht erneut |
| AT-06 | 10 % dann 5 % = 14,5 %; +10 % Auftrag = 23,05 % | `FULLY_EVIDENCED` | Feature + Staging 7.200 | Katalogformel belegt |
| AT-07 | 15 % AE nur auf AE-fähiger Basis nach Rabatt | `FULLY_EVIDENCED` | Feature 654,08 / AE 115,43 | kein neuer Staging-Mischbrowser |
| AT-08 | Targeting additiv; V1 ohne Plattform | `FULLY_EVIDENCED` | Staging 56+25→81 / 8.100, Save/Reopen/Dispo; nach S7 erneut Screenshot 26.12. | Plattformteil Future |
| AT-09 | Unter Mindest-TKP speicherbar; Sonderfreigabe; OA-Festpreis immer Sonderfreigabe | `FULLY_EVIDENCED` | PASS 22.12. Restore: Unter-Min und Festpreis 5.000, Vier-Augen | vorhandener PASS-Nachweis erhalten, nicht wiederholt |
| AT-10 | Story/Reel/Booster, Medien-/Boostertrennung | `FULLY_EVIDENCED` | Staging Save/Reopen/Dispo; Isolat Standardpreis | SOC-V2-T01…20 nicht komplett, Katalogkern belegt |
| AT-11 | Menge 0, regulär und Sonstiges; Pin; Override nur mit Begründung/Freigabe | `FULLY_EVIDENCED` | Menge 0 Restore; Pin 600; Override 400 mit Begründung; Save/Reopen/Edit auf `92c31daa`; Erteilung und Abschluss auf Restore | kein Soft-PASS; AT-11 VERIFIED |
| AT-12 | Ersteller kann eigene Freigabe nicht erteilen | `FULLY_EVIDENCED` | Feature Vier-Augen; Restore-Kopie UX-02/Hotfix | keine Mitarbeiter-Rollenläufe auf Staging |
| AT-13 | CC archivieren bei `at_disposition` → `draft` | `FULLY_EVIDENCED` | Feature | kein Staging-Browser dieses Übergangs |
| AT-14 | Admin ändert Feld/Preis; alter Vorgang unverändert | `FULLY_EVIDENCED` | Feature Snapshot/Pin | kein Staging-Admin-Rename |
| AT-15 | Position in zwei Dispos; unabhängige Snapshots | `FULLY_EVIDENCED` | Feature; Staging K-50 mit zwei Dispos 26.12. lesend sichtbar | kein neuer Browserlauf in diesem Auftrag |
| AT-16 | Ohne Upload nur mit Ausnahmegrund | `FULLY_EVIDENCED` | Feature | kein Staging-Upload-Lauf |
| AT-17 | Rückfrage/Antwort, Historie | `FULLY_EVIDENCED` | Feature + E2E | Mail = `log` |
| AT-18 | Abschluss ohne Rechnungsmonat blockiert | `FULLY_EVIDENCED` | Feature; UX-02 Screenshot fehlender Monat blockiert | kein neuer Staging-Abschluss in diesem Lauf |
| AT-19 | Storno nach Abschluss | `FULLY_EVIDENCED` | Feature | kein Staging-Storno |
| AT-20 | Änderung/Download/Export/Kommentar; Ansicht nicht | `FULLY_EVIDENCED` | PASS 22.12. Live-Staging | vorhandener PASS-Nachweis erhalten, nicht wiederholt |
| AT-21 | Fehlerhafte Preisdatei: Vorschau, keine Teilaktivierung | `FULLY_EVIDENCED` | Feature | bewusst kein Staging-Import |

**Zählung:** alle 21 Katalogfälle `FULLY_EVIDENCED`. AT-11 einschließlich Zusatznachweis VERIFIED. Kein Soft-PASS.

## AT-11 / PRO-005 – vollständige Bewertung

Finaler Nachweis: [`at-11-reopen-final/00-nachweis.md`](at-11-reopen-final/00-nachweis.md)  
Historischer Reopen-Fehler auf `abe16017`: [`at-11-supplement/00-nachweis.md`](at-11-supplement/00-nachweis.md)

| Teil | Status | Klasse |
|---|---|---|
| Menge 0 | PASS | Nachweis |
| Preislistenpin | PASS | Nachweis |
| Regulärer Listenpreis | PASS | Nachweis |
| Typ Sonstiges | PASS | Nachweis |
| Override ohne Begründung abgelehnt | PASS | Nachweis |
| Override mit Begründung speichern | PASS | DB 400 / 600 / Begründung |
| Override speichern und wiederöffnen | PASS | Liste 600, Begründung sichtbar und editierbar |
| Erneutes Speichern ohne Datenverlust | PASS | Live `92c31daa` |
| Override mit Begründung in Dispo | PASS | `DA-2026-00052-01` |
| Sonderfreigabe erforderlich | PASS | Live und Restore |
| Ersteller kann eigene Freigabe nicht erteilen | PASS | Restore-Kopie |
| Sonderfreigabe durch zweite Person erteilt | PASS | Restore-Freigeber, Audit `dispo_order.approved` |
| Override-Auftrag bis Abgeschlossen ohne Admin-Override | PASS | Status `completed`, `override=false` |
| Eingefrorene Preise, Begründung, Pin, Rechnungsmonat | PASS | 400 / 600 / Begründung / Liste 1 / Restore `2027-03` |

AT-11 einschließlich Zusatznachweis ist **VERIFIED**.

## Weitere Einordnung

| Thema | Status | Klasse |
|---|---|---|
| UI-STALE-01 | OPEN, nicht reproduziert | nicht reproduziertes Finding |
| Social-Sidebar „Noch keine Menge“ | Anzeige, Betrag korrekt | kein Rechenfehler |
| S7-PO-04 | Option 1 operativ | Konfiguration abgeschlossen |
| CRM-Import | 3500 / 5 Imports · Import 5 `applied` | Phase 4 `ACCEPTED`, kein AT-Fall |
| Staging-Rollenläufe | nur Admin | Phase-6-Aufgabe |

## Nächster sinnvoller Schritt

PO prüft die einzige Phase-5-Freigabevorlage. Keine Wiederholung der übrigen AT-Fälle. UI-STALE-01 bleibt OPEN.
