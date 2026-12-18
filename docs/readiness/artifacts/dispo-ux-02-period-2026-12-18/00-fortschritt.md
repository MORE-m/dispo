# DISPO-UX-02 – Fortschritt (2026-12-18, Review-Korrektur)

**Branch:** `feat/dispo-ux-02-period`  
**Basis:** `main` @ `0cb07324` (#319 + #320 gemerged)  
**Worktree:** `dispo-wt-dispo-ux-02-period`  
**Kein Staging-Deploy. Kein Merge ohne neues GO.**

## A. Umgesetzt (inkl. REV-01…10)

| Thema | Stand |
|---|---|
| REV-01 Submit-Ausnahme | Kein Legacy-`period_open`-Bypass; Ausnahme+Begründung Pflicht |
| REV-02 Positionszeitraum | Operativer Flight für alle Medienpositionen |
| REV-03 Ableitung | Planer → operational → Calc-Flight; Kopf sync |
| REV-04 Header | Unabhängiger Gesamtzeitraum serverseitig/UI unterbunden |
| REV-05 Calc | Ausnahme nicht vorausgewählt; Draft ohne Auto-Ausnahme |
| REV-06 UX | Primärer Zeitraum, Logos, einklappbare Historie |
| REV-07/08 | RE + Rechnung per Ende (bestehend, Nachweispfade) |
| REV-09 Matrix | T01–T24 ohne DEFERRED/COVERED-Soft-PASS |
| REV-10 PHPStan | Beide Findings behoben |
| Migration | `period_unknown_*`; Migration 87 unangetastet |

## B. Offen / Abnahme

- Browser-Screenshots Spot/OA/Social + PERIOD-Workflows A–P auf isolierter DB
- CI nach Push vollständig grün bestätigen

## C. Migration 87 (Logo) – Vertrag (aus #319)

- Staging hat `2026_12_17_111500_backfill_inventory_logo_paths_mat_core` bereits (Batch 5).
- `down()` ist Preserve/no-op (kein Nullen von `logo_path`).
- Nicht erneut ausführen, nicht aus `migrations` entfernen.

## D. Schutz

Keine Änderungen an `dispo_mat_core`, Staging-Stammdaten, CRM-Import, OA-Preislisten, K-23/K-27.
Keine operative Auto-Abrechnungsregel.
Phase-5 Openings S7, UI-STALE-01, CRM, AT-09/11/20 unangetastet.
