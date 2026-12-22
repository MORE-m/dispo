# DISPO-UX-02 – REV-01…10 Korrekturbericht (PR #321)

**Branch:** `feat/dispo-ux-02-period`  
**Basis:** `main` @ `0cb07324`  
**Worktree:** `dispo-wt-dispo-ux-02-period`  
**Kein Merge ohne neues GO. Kein Staging.**

## REV-01 Zeitraum-Ausnahme

- `DispoOrderPositionPeriodSubmitValidator`: Legacy-`period_open` allein reicht nicht.
- Ausnahme nur mit `period_unknown_exception` + nicht-leerer Begründung.
- Ungültige/unvollständige Flights sind nicht per Ausnahme heilbar.
- Wizard setzt Ausnahme nicht automatisch.
- Browser G/H/I und Feature/API-Negativtests: abgelehnte Einreichung lässt Status auf Entwurf.

## REV-02 Positionszeitraum alle Medien

- Operativer Positionszeitraum für alle Medienpositionen, nicht nur OA-TKP.
- Planerzeitraum bleibt ohne redundante Eingabe.
- Konkretisierung schließt die offene Ausnahme; Begründung/Audit bleiben.
- OA-Abschluss-Gate bleibt OA-spezifisch.

## REV-03 Einheitliche Ableitung

- Priorität: Planer → operativer Flight → Calc-Flight.
- Konkreter gültiger Flight zählt auch bei internem `period_open=true`.
- Frontend, persistierter Gesamtzeitraum und Submit nutzen denselben Vertrag.
- Kopfzeitraum folgt der Ableitung, auch beim Leeren/Verkürzen.

## REV-04 Header-Gesamtzeitraum

- Unabhängige `operational_campaign_*` werden abgelehnt.
- Header-Editor sendet die Keys nicht.
- Kampagne/Produkt bleiben editierbar, ohne den Zeitraum zu ändern (Browser L).

## REV-05 Kalkulation

- Ausnahme-Checkbox startet ungesetzt (Browser O, Screenshot `calc-new-exception-unchecked.png`).
- Leere Daten bleiben Entwurf, keine Auto-Ausnahme.
- Referenzableitung 01.03.–28.03.2027 nach Save/Reopen (Screenshot `calc-three-positions-period.png`).

## REV-06 Dispo-UX

- Ein prominenter Kampagnenzeitraum.
- Historie und technische Positionsdetails einklappbar.
- Positionskarte: Logo, Inventar, Werbemittel, Influencer soweit vorhanden, effektiver Zeitraum, Ausnahme, Rechnung per Ende, N/N.
- Screenshots Spot/OA/Social unter `screenshots/`.

## REV-07 Rechnungsempfänger

- Entwurf ohne Empfänger speicherbar.
- Einreichen ohne Empfänger abgelehnt, Fehler am Feld.
- Kunde und Agentur mit gültigem Account: Einreichen PASS.
- Keine stillschweigende Vorauswahl.

## REV-08 Rechnung per Ende

- Manuelle Monatsauswahl unverändert.
- Browser: Disposition setzt März+April, Reload erhält die Auswahl, Vertrieb sieht Readonly.
- Entscheidungsvorlage A–D unverändert; keine Auto-Abrechnung.

## REV-09 PERIOD-Matrix

Siehe `01-period-testmatrix.md`. T01–T24 und A–P ohne DEFERRED/COVERED.

## REV-10 CI

- PHPStan 0 Errors, keine Ignores.
- Lokale SQLite-Pest, relevante Playwright-Suiten und SPT-008 PASS.
- GitHub-CI `50665212832` auf `79aa2f1a`: `ci`, `mysql`, `e2e-spt008` PASS. Erstlauf `e2e-spt008` scheiterte nur an Microsoft-Apt-403 beim Browser-Install; Rerun desselben Jobs grün.

## Migration

- Probe auf Restore-Kopie: nur `2026_12_18_123403_add_period_unknown_exception_to_positions`.
- Migration 87 unverändert, Restore-Quelle 87, `dispo_mat_core` unangetastet.
- Historische Preise/Snapshots/Logo-Pfade auf der Probe unverändert.

## Schutz (unverändert offen Phase-5)

S7, UI-STALE-01, CRM, AT-09/11/20 unangetastet.  
Kein mat_core, kein Staging, kein CRM-Import, keine OA-Preisliste.
