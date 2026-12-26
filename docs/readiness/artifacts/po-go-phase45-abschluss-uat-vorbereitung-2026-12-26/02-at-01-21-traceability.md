# Traceability AT-01…AT-21 – finaler Phase-5-Stand

**Stand:** 2026-12-26  
**Release:** `abe1601774bf2749b9ca117a33c74b54849569b5`  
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
| AT-11 | Menge 0, regulär und Sonstiges; Pin; Override nur mit Begründung/Freigabe | `FULLY_EVIDENCED` für den Katalogtext | Menge 0 Restore; Pin 600 nach Preisänderung; Live Listenpreis, Sonstiges, Override fail-closed ohne Grund, Dispo mit Listen- und vereinbartem Preis | siehe Zusatznachweis unten; kein Soft-PASS für Abschluss |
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

**Zählung Katalogtext:** `FULLY_EVIDENCED` 21 · `NEEDS_SUPPLEMENT` 0 · `ACTUAL_BUG` 0 · `MISSING_CONFIG` 0.

## AT-11 / PRO-005 – vollständige Bewertung

| Teil | Status | Klasse |
|---|---|---|
| Menge 0 | PASS | Nachweis |
| Preislistenpin | PASS | Nachweis |
| Regulärer Listenpreis | PASS | Nachweis |
| Typ Sonstiges | PASS | Nachweis |
| Override ohne Begründung abgelehnt | PASS | Nachweis |
| Override mit Begründung in Dispo | PASS | Nachweis |
| Sonderfreigabe erforderlich | PASS | Nachweis, `DA-2026-00045-01` |
| Sonderfreigabe durch zweite Person erteilt | `NEEDS_SUPPLEMENT` | fehlender Nachweis, kein Produktfehler |
| Override-Auftrag bis Abgeschlossen | `NEEDS_SUPPLEMENT` | fehlender Nachweis. FINAL-01 belegt allgemeinen Produktionsabschluss, nicht den PRO-005-Override-Abschluss |

Der Katalogtext von AT-11 ist gedeckt. Der im aktuellen Auftrag zusätzlich verlangte Abschlussnachweis ist nicht vollständig. Das bleibt getrennt von der Katalogmatrix und wird nicht als Soft-PASS geführt.

## Weitere Einordnung

| Thema | Status | Klasse |
|---|---|---|
| UI-STALE-01 | OPEN, nicht reproduziert | nicht reproduziertes Finding |
| Social-Sidebar „Noch keine Menge“ | Anzeige, Betrag korrekt | kein Rechenfehler |
| S7-PO-04 | Option 1 operativ | Konfiguration abgeschlossen, PO-Bestätigung offen |
| CRM-Import | 3486 / 3 Imports | Phase-4-Nachweis fehlt, kein AT-Fall |
| Staging-Rollenläufe | nur Admin | Phase-6-Aufgabe |

## Nächster sinnvoller Schritt

PO entscheidet, ob der AT-11-Zusatznachweis vor der formalen Phase-5-Abnahme auf einer Restore-Kopie nachgezogen wird. Keine Wiederholung der übrigen AT-Fälle.
