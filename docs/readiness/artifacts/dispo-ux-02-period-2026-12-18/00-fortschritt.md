# DISPO-UX-02 – Fortschritt (Review-Korrektur und Browserabnahme)

**Branch:** `feat/dispo-ux-02-period`  
**Basis:** `main` @ `0cb07324` (#319 + #320 gemerged)  
**Worktree:** `dispo-wt-dispo-ux-02-period`  
**Kein Staging-Deploy. Kein Merge ohne neues GO.**

## A. Umgesetzt (inkl. REV-01…10)

| Thema | Stand |
|---|---|
| REV-01 Submit-Ausnahme | Kein Legacy-`period_open`-Bypass; Ausnahme+Begründung Pflicht |
| REV-02 Positionszeitraum | Operativer Flight für alle Medienpositionen |
| REV-03 Ableitung | Planer → operational → Calc-Flight; konkreter Flight zählt auch bei `period_open=true` |
| REV-04 Header | Unabhängiger Gesamtzeitraum serverseitig/UI unterbunden |
| REV-05 Calc | Ausnahme nicht vorausgewählt; Draft ohne Auto-Ausnahme |
| REV-06 UX | Ein Kampagnenzeitraum; Logos; technische Positionsdetails einklappbar |
| REV-07/08 | RE-Pflicht und Rechnung per Ende im Browser nachgewiesen |
| REV-09 Matrix | T01–T24 und Workflows A–P ohne Soft-PASS |
| REV-10 PHPStan | 0 Errors, keine Ignores |
| Migration | `period_unknown_*` auf Restore-Kopie; Migration 87 unangetastet |

## B. Lokale Nachweise (isoliert)

- SQLite Pest: 2978 Tests, Exit 0
- UX-02 Browser: Period 10/10, OA 1/1, Social 1/1
- Default Playwright: 35/35
- SPT-008: 7/7
- DSP-DCP-001, d3d4, DF-3.2a/b, REST-C, Native-4/5, Spot-Komponenten, Social WP-P2-03: PASS
- PHPStan / Pint / `vp check` / Vitest: PASS
- GitHub-CI `50665212832` auf `79aa2f1a`: `ci` / `mysql` / `e2e-spt008` PASS

## C. Migration 87 (Logo) – Vertrag (aus #319)

- Staging hat `2026_12_17_111500_backfill_inventory_logo_paths_mat_core` bereits (Batch 5).
- `down()` ist Preserve/no-op (kein Nullen von `logo_path`).
- Nicht erneut ausführen, nicht aus `migrations` entfernen.
- Probe auf Kopie `dispo_ux02_mig_probe_20261218`: 87 → 88 durch `2026_12_18_123403_add_period_unknown_exception_to_positions`. Restore-Quelle blieb 87. `dispo_mat_core` unangetastet.

## D. Schutz

Keine Änderungen an `dispo_mat_core`, Staging-Stammdaten, CRM-Import, OA-Preislisten, K-23/K-27.
Keine operative Auto-Abrechnungsregel.
Phase-5 Openings S7, UI-STALE-01, CRM, AT-09/11/20 unangetastet.
