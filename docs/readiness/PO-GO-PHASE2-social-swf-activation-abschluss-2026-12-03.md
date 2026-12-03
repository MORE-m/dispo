# Abschlussbericht – Lokale Aktivierung Social + SWF (WP-P2-03 / WP-P2-06)

**Datum:** 2026-12-03  
**DB:** ausschließlich `dispo_mat_core`  
**Code-SHA (nach Hardening):** `31b7bb2ea662bfe2b16911e23d456269ce9c7814`  
**Backup:** `local-backups/wp-p2-social-swf-activation-20261203-180905/`  
**Status:** lokal applied / technisch verifiziert – **kein READY**, **kein ACCEPTED**, **STOP** bis nächstes PO-GO

## A. Hardening

| Lücke | Korrektur |
|---|---|
| Kein `--confirm-database` | Analog SWF/FP: Confirm + APP_ENV + Config/Live-DB + Prod-Sperre + Testing-Schutz |
| Keine übergreifende Transaktion / Preflight | Alle 4 Ziele vor Writes prüfen; fehlende Medien/Konflikte → STOP; Writes inkl. Methodenanlage in einer Transaktion |
| Fresh-Inherit Realign | Historischer `kind=spot_classic` nur bei inherit/leer erlaubt (PR #300) |

- Tests: `tests/Feature/InventoryMediumRule/SocialMediaMediumRepairTest.php` (11)
- PR [#299](https://github.com/MORE-m/dispo/pull/299) MERGED `a31fc9c…` – Feature-CI `47146277485` SUCCESS; Post-Merge `47158495569` SUCCESS
- PR [#300](https://github.com/MORE-m/dispo/pull/300) MERGED `31b7bb2…` – Feature-CI `47158653833` SUCCESS; Post-Merge `47168853979` SUCCESS

## B. Backup und Restore

| Feld | Wert |
|---|---|
| Pfad | `local-backups/wp-p2-social-swf-activation-20261203-180905/` |
| Full dump | `dispo_mat_core-full.sql` (~8.2M) |
| SHA256 Full | `776d33feee6b44ed4d7c2ccbe406b7dcd1fda730f5e88304c2b8c118159275fb` |
| Restore | `RESTORE.md` |
| Isolierte Probe | DB `dispo_mat_core_social_swf_restore_probe` – Counts CRM 3460 / Users 8 / Calcs 13 / Media 42 PASS |

## C. Migration

- Pending vorher: nur `2026_12_02_140000_wp_p2_03_social_media`
- Isoliert auf Restore-Probe PASS, danach `dispo_mat_core` PASS
- Neu: 2 Social-Stamm + 3 Calc-Kinder + 3 Dispo-Kinder; Spalte `calculation_positions.social_booster_amount`
- Historie: CRM/Users/Calcs/Dispo/Preise unverändert; neue Social-Tabellen leer; Booster-Spalte ohne Wertmutation der Altzeilen

## D. Social Config

CLI (gehärtet):

```bash
php artisan dispo:repair-social-media-media --dry-run|--apply --confirm-database=dispo_mat_core
```

| Schritt | Ergebnis |
|---|---|
| Pre-Dry-Run | PASS; would_change=4 (Facebook/Instagram/Influencer/TikTok) |
| Apply | PASS; applied=4; Methode `social_media` angelegt |
| Post-Dry-Run | PASS; would_change=0; alle 4 unchanged |

Technische Medium-LiveBookability `social_media`: **bookable=yes**.  
Leistungsarten/Standardpreise: **0** → vollständige Anwenderbuchbarkeit weiter **BLOCKED(B)**; S05 Individualpreis bleibt möglich nach Stammdatenpflege.

## E. SWF Config

Scope korrigiert: **14 On-Air + 3 Online-FP = 17**, nicht 17+3.

| Schritt | SWF-Override | Free-Position |
|---|---|---|
| Pre-Dry-Run | PASS; 14 installed_fresh; allonge/promo/contest unchanged | PASS; 3 Online installed_fresh; off_air unchanged |
| Apply | PASS | PASS |
| Post-Dry-Run | alle 17 SWF-Override-Targets (inkl. Allonge/Promo/Contest) unchanged | off_air + 3 Online unchanged |

Profile: Trailer-Familie `swf_trailer` avg+cal; Spot/Single `spot_classic` avg+cal; Online `free_position`.  
`special_broadcast` unverändert unbuchbar / nicht repariert.

## F. Bestandsschutz

Unverändert: CRM 3460, Users 8, Calculations 13, Calc-Pos 6, Dispo 13, Preislisten 17/1074, Produktionspreise 10, Inventare 14, Rules 202, Media 42.  
Geschützt unverändert: Contest, Allonge, Promo, Barter, Off-Air, Native, Trailer Station Voice, `special_broadcast`.  
Erwartete Deltas: `calculation_methods` 5→6 (`social_media`); `advertising_medium_calculation_methods` 15→50.

## G. Matrix (Rechenkette)

Ausgang: READY 0 / PARTIAL 164 / BLOCKED 137 / UNKNOWN 0 / NA 90 / **n=391**.

| Schritt | Δ PARTIAL | Δ BLOCKED | Δ NA | Δ n |
|---|---:|---:|---:|---:|
| 14 On-Air-SWF avg+cal (90 Zeilen C→H) | +90 | −90 | 0 | 0 |
| 3 Online-SWF: 24× avg/cal → NA; +12× free_position PARTIAL(H) | +12 | −24 | +24 | +12 |
| 4 Social: 15× fixed_price → NA; +15× social_media **BLOCKED(B)** | 0 | −15+15 | +15 | +15 |

**Nachher:** READY **0** / PARTIAL **266** / BLOCKED **23** / UNKNOWN **0** / NA **129** / **n=418**.  
Kein READY. Social bleibt Blocker wegen fehlender Leistungsarten/Preise (nicht pauschal PARTIAL).

Details: [`PO-GO-PHASE2-matrix-reconciliation-social-swf-2026-12-03.md`](PO-GO-PHASE2-matrix-reconciliation-social-swf-2026-12-03.md)

## H. Gesamtprojekt

- main: `31b7bb2…` (+ Docs-PR dieses Abschlusses)
- Masterplan: **1.9.4**, Phase 2 **IN_PROGRESS**
- Offen: Social-Stammdatenpflege + S4; BAR-07 UI; `special_broadcast`; Fachabnahmen; MDT/CRM/Staging
- **Nächster PO-Schritt:** Social-Leistungsarten und optional Standardpreise in Admin pflegen (Phase 3 / vor Social-Fachabnahme); S05 Individualpreis ohne Standardpreis bleibt erlaubt
