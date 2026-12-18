# Social-V2 – lokales Release (nach Merge #318)

**Datum:** 2026-12-16  
**Merge-SHA:** `e96ca6ab3e8c67a0ebf1b2975c41c7ec08fdf2fb`  
**Feature-HEAD vor Merge:** `b7f764526ba12d22e8220b2e5c51bbdc63d3d932`  
**Worktree:** `dispo-main` @ `e96ca6ab`

## Gates vor Merge

| Gate | Ergebnis |
|---|---|
| REV-01…10 | geschlossen (siehe `02-rev-01-10-korrekturbericht.md`) |
| CI `ci` / `mysql` / `e2e-spt008` | PASS (Run `49882820550`) |
| Browser Social-V2 | 5/5 PASS |
| WP-P2-03 E2E (Line-Booster) | 3/3 PASS |

## Lokale Aktivierung

| Schritt | Ergebnis |
|---|---|
| `dispo-main` sync | `e96ca6ab` |
| Backup | `local-backups/social-v2-release-20261216-213420/` (8.2M) |
| Restore-Probe `dispo_mat_core_social_v2_restore_probe_20261216` | Migration 140000+180000 DONE; Calcs 14 / Dispo 15 / Users 8 unverändert |
| `dispo_mat_core` migrate | DONE → 86 Migrationen; `social_booster_model` vorhanden; Influencer-Tabellen angelegt |
| Frontend `npm run build` | PASS |
| Bestandsschutz | Calcs 14, Dispo 15, Users 8, CRM 3460 – keine Löschung |

## Post-Merge-CI

Run `49897362986` → **SUCCESS** (https://github.com/MORE-m/dispo/actions/runs/49897362986).

| Job | Ergebnis |
|---|---|
| `ci` | SUCCESS |
| `e2e-spt008` | SUCCESS |
| `mysql` | SUCCESS (nach Re-Run; vorher Docker-Hub `toomanyrequests`) |

## Bewusst nicht

- Staging-Deployment / Staging-Migration / Staging-Cleanup
- CRM-Import
- Produktive Influencer oder Standardpreise
- OA-Preislisten / S7-PO-04 / UI-STALE-01

## Nächster PO-Schritt

Freigabevorlage `01-freigabevorlage.md` für Staging-Deployment, Testdatenbereinigung und Phase-5.
