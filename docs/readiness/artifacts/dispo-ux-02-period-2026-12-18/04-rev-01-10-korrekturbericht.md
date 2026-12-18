# DISPO-UX-02 – REV-01…10 Korrekturbericht (PR #321)

**Branch:** `feat/dispo-ux-02-period`  
**Basis:** `main` @ `0cb07324`  
**Worktree:** `dispo-wt-dispo-ux-02-period`  
**Kein Merge ohne neues GO. Kein Staging.**

## Stand vor Korrektur

- Feature-HEAD zuvor: `08a3d018`
- CI `50298780938`: ci FAIL (2 PHPStan), e2e-spt008 PASS, mysql IN_PROGRESS
- Post-Merge main `50294154630`: IN_PROGRESS

## REV-01 Zeitraum-Ausnahme

- `DispoOrderPositionPeriodSubmitValidator`: Legacy-`period_open` allein reicht nicht mehr.
- Ausnahme nur mit `period_unknown_exception` + nicht-leerer Begründung.
- Ungültige/unvollständige Flights (`invalid`/`incomplete`/`corrupt`) sind nicht per Ausnahme heilbar.
- Wizard setzt Ausnahme nicht automatisch; `period_open` bleibt Draft-/Rule-A-intern.
- Negativtests Unit + Feature (API-Submit).

## REV-02 Positionszeitraum alle Medien

- `DispoOrderOperationalFlightService` für alle Medienpositionen (nicht nur OA-TKP).
- Label: „Operativer Positionszeitraum“.
- OA-Abschluss-Gate bleibt OA-spezifisch.
- Nach Speichern: Ausnahme schließt; Begründung/Audit bleiben.

## REV-03 Einheitliche Ableitung

- Priorität: Planer → operativer Flight → Calc-Flight.
- Konkreter Flight zählt auch ohne erfasstes `period_open=false`.
- Kopfzeitraum wird bei Konkretisierung/Ausnahme an Ableitung angeglichen (auch leeren).

## REV-04 Header-Gesamtzeitraum

- Request + Service lehnen unabhängige `operational_campaign_*` ab.
- Header-Editor sendet die Keys nicht mehr.
- Kampagne/Produkt/Titel bleiben bearbeitbar; Historie ohne Keys = Preserve.

## REV-05 Kalkulation

- Ausnahme-Checkbox default false (unverändert, gehärtet).
- Payload-Kommentar/REV-01-Klarstellung; keine Auto-Ausnahme bei leeren Daten.

## REV-06 Dispo-UX

- Ein prominenter Kampagnenzeitraum im Header-Editor.
- Historische Calc-/Derived-Details einklappbar.
- Positionskarte: Logo (live `Inventory.logo_path`), Inventar, Werbemittel, Influencer, effektiver Zeitraum, N/N.
- Operativer Flight-Editor für Medien ohne Planer-Quelle.
- Calc-Origin-Zeitraum einklappbar.

## REV-07 / REV-08

- Bestehende serverseitige RE-Pflicht und Rechnung-per-Ende unverändert; Nachweis in Browser-/Feature-Matrix.

## REV-09 PERIOD-Matrix

- Unit/Feature für T01–T05, T09–T18, T20, T22–T24 sowie REV-01-Negativfälle.
- Browser-Vollabnahme A–P: siehe aktualisierte `01-period-testmatrix.md`.

## REV-10 CI

- PHPStan: Nullsafe `submitted_at`, redundanter `result`-Fallback entfernt.
- Keine Ignores.

## Migration

- Bestehende Migration `2026_12_18_123403_add_period_unknown_exception_to_positions` unverändert.
- Migration 87 (Logo) nicht erneut ausführen.

## Schutz (unverändert offen Phase-5)

S7, UI-STALE-01, CRM, AT-09/11/20 unangetastet.  
Kein mat_core, kein Staging, kein CRM-Import, keine OA-Preisliste.
