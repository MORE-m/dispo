# DISPO-UX-02 – Fortschritt (2026-12-18)

**Branch:** `feat/dispo-ux-02-period`  
**Basis:** `main` @ `0cb07324` (#319 + #320 gemerged)  
**Worktree:** `dispo-wt-dispo-ux-02-period`  
**Kein Staging-Deploy. Kein Merge ohne neues GO.**

## A. Umgesetzt

| Thema | Stand |
|---|---|
| PERIOD-01 Produktions-Exemption | Deriver überspringt `line_role=production` |
| PERIOD-02/05 Create-Seed | Nach `deriveAndPersist` operativer Kopfzeitraum aus Ableitung |
| PERIOD-04 Submit | `DispoOrderPositionPeriodSubmitValidator` + Endpoint Zeitraum-Ausnahme |
| PERIOD-04 UI Calc/Dispo | Ausnahme-Checkbox + Begründung (Default **nicht** vorausgewählt) |
| PERIOD-06 UX Kopf | Ein primärer Kampagnenzeitraum; keine manuelle Gesamt-Überschreibung |
| UX-02/03 | `campaign` / `product_title` bearbeitbar + Audit |
| UX-04 | Bestehende Rechnung-per-Ende sichtbar; Entscheidungsvorlage A–D |
| UX-05 | Rechnungsempfänger-Pflicht bei Submit unverändert |
| UX-06 | `updated_at` + `latest_approval_request.submitted_at` |
| UX-07 | Positions-Summary (Zeitraum + N/N) + Ausnahme-Block |
| Migration | `period_unknown_exception` / `period_unknown_reason` |
| Tests | Deriver T05/T24; Submit-Validator; Feature Create-Seed/Ausnahme |

## B. Bewusst offen / nach Review

- Vollständige Browsernachweise/Screenshots je Produkttyp (lokal nach CI)
- PERIOD-T-Matrix Restfälle als gezielte Ergänzungstests
- Inventarlogo in Dispo-Positionskarte (Freeze-Pfad Logo noch nicht am Dispo-Snapshot)
- Calc-Serverpersistenz Gesamtzeitraum-Parity-Härtung (Preview vorhanden)

## C. Migration 87 (Logo) – Vertrag (aus #319)

- Staging hat `2026_12_17_111500_backfill_inventory_logo_paths_mat_core` bereits (Batch 5).
- `down()` ist Preserve/no-op (kein Nullen von `logo_path`).
- Nicht erneut ausführen, nicht aus `migrations` entfernen.

## D. Schutz

Keine Änderungen an `dispo_mat_core`, Staging-Stammdaten, CRM-Import, OA-Preislisten, K-23/K-27.
Keine operative Auto-Abrechnungsregel.
