# EPIC-03-C – Staging-Pilot Radio Hamburg – Ausführung

**Datum:** 2026-11-22  
**Scope:** `inv_radio_hamburg`  
**Deploy-/Merge-SHA:** `fdf1d8f2601e99c37d09132a7889f77d9d3ffe72`  
**Bezug Readiness:** PR #269 Prep-Doku (Worktree unangetastet); dieses Dokument = Ist-Ausführung

**STOP vor `--apply`.** Keine Preislistenaktivierung, kein Produktion-Deploy, kein SMTP, keine Writes auf `dispo_mat_core`.

---

## 1. Merge #268 und Post-Merge-CI

| Punkt | Ist |
|---|---|
| PR | https://github.com/MORE-m/dispo/pull/268 **MERGED** |
| Merge-Commit | `fdf1d8f2601e99c37d09132a7889f77d9d3ffe72` |
| Post-Merge-CI | https://github.com/MORE-m/dispo/actions/runs/45049762075 **success** (`ci`/`mysql`/`e2e-spt008`) |
| `dispo-main` | synchron mit `origin/main` @ `fdf1d8f` |

---

## 2. Staging-Deployment

| Punkt | Ist |
|---|---|
| Host | `staging.dispo.more-marketing.de` |
| Jail | `/www/staging.dispo.more-marketing.de/` |
| Vorher | `32852af12b162d17ee7416dc3ec7042cf1a0ad4f` |
| Nachher `RELEASE_SHA.txt` | `fdf1d8f2601e99c37d09132a7889f77d9d3ffe72` |
| Status | `laravel_public_active_migrated` (UTC `20261122T181546Z`) |
| PHP | 8.4.28 |
| Laravel | 13.42.0 |
| Env | `staging`, Debug OFF |
| DB | `spn26jz7_dispo_staging` |
| Migrationen | 79 Ran, **0 Pending** (`Nothing to migrate`) |
| `MAIL_MAILER` | `log` (unverändert; kein SMTP) |
| MDT-CLI | `dispo:export-master-data` / `dispo:import-master-data` vorhanden |
| Scheduler | `schedule:list` OK (Outbox + Queue); Crontab nicht geändert |
| HTTP | `/` und `/login` → **401** (vorgelagerte Auth; App bootet) |
| Admin | 1 User, `role=admin`, aktiv – unverändert |
| Inventare vor Import | 0 |

**Deploy-Hinweis:** Release-Vendor aus lokalem Worktree hatte Composer-`baseDir` auf `dispo-wt-deps-maintenance`. Auf dem Host behoben mit `composer install --no-dev --no-scripts` + Package-Discover (Production-Manifest). Code-Rollback-Tar: `/files/dispo-staging/backups/pre-deploy-code-20261122T181328Z-32852af….tgz`.

**Bewusst nicht:** `storage:link` (war `NOT LINKED`; für Dry-Run nicht nötig), SMTP, Scheduler-Crontab.

---

## 3. DB-Backup, Integrität, Restore-Gate

| Punkt | Ist |
|---|---|
| Gate | `/files/dispo-staging/backups/BACKUP_GATE.txt` → **PASS** |
| Dump | `pre-deploy-20261122T173113Z-fdf1d8f.sql` (158 683 Bytes, mode 600) |
| SHA256 | `207140a76fbf74ae2a020795b4462e0890357562cf844194d4c832d64bd07009` |
| Restore | `same_db_import_verified` (kein CREATE-DATABASE-Priv für Temp-DB) |
| Code-Backup | `pre-deploy-code-20261122T181328Z-32852af….tgz` |

---

## 4. Export-Paket (Quelle read-only `dispo_mat_core`)

```text
php artisan dispo:export-master-data \
  --inventory=inv_radio_hamburg \
  --path=/tmp/mdt-rh-export \
  --git-sha=fdf1d8f2601e99c37d09132a7889f77d9d3ffe72
```

| Feld | Ist |
|---|---|
| Schema | `1.0.0` |
| Source-DB | `dispo_mat_core` |
| Scope | nur `inv_radio_hamburg`; Jahre 2026/2027; `includes_online_audio=false`; `price_lists_export_as_draft=true` |
| inventories | **1** |
| advertising_media | **27** |
| inventory_medium_rules | **27** (alle `inv_radio_hamburg`) |
| price_lists | **2** (`import_status=draft`), je **72** Items |
| production_price_lists | **1** (2026, `unit_price=600.00`, `import_status=draft`) |
| production 2027 | **fehlt in Quelle** (dokumentiert, nicht erfunden) |
| checksums.sha256 | alle Dateien **OK** |
| Transfer-Tar SHA256 | `4a2caa6bfee322f76a1c22fccc3db0c51901a4be7e293dfcc7af8a0d2bf7d0fc` |
| Staging-Pfad | `/files/dispo-staging/transfers/mdt-rh-inv_radio_hamburg-fdf1d8f/` (außerhalb Webroot) |

---

## 5. Dry-Run-Report

```text
php artisan dispo:import-master-data \
  /files/dispo-staging/transfers/mdt-rh-inv_radio_hamburg-fdf1d8f \
  --dry-run --confirm-database=spn26jz7_dispo_staging
```

| Metrik | Ist |
|---|---|
| Ergebnis | **Dry-Run OK** |
| created | **61** |
| unchanged | **9** |
| update | **1** (Kategorie `special_advertising_formats`, nicht-destruktive Metadaten) |
| conflicts | **0** |
| skipped | **0** |
| Report | `storage/logs/master-data-import-report-20261122181703.json` |
| Nach Dry-Run DB | inventories=0, price_lists=0, users/admins unverändert → **keine Writes** |

### counts by entity

| Entity | create | unchanged | update |
|---|---:|---:|---:|
| organization | 1 | | |
| calculation_method | | 5 | |
| advertising_category | | 1 | 1 |
| inventory | 1 | | |
| advertising_medium | 27 | | |
| category_method | 2 | 3 | |
| inventory_medium_rule | 27 | | |
| price_list | 2 | | |
| production_price_list | 1 | | |

---

## 6. Soll/Ist Radio Hamburg

| Soll | Ist Export/Dry-Run | Bewertung |
|---|---|---|
| 1 Inventar Radio Hamburg | `inv_radio_hamburg` create | OK |
| Werbemittel `spot_classic` | vorhanden + create | OK |
| Methode `average` | vorhanden (unchanged) + Kategorie Spots default average | OK |
| Spot-/SWF-Rules | 27 Rules RH (inkl. spot_classic + SWF) | OK (breiter als „nur spot_classic“, deckt RH-Matrix) |
| Spotpreisliste 2026 = 72 | 72 Items, draft | OK |
| Spotpreisliste 2027 = 72 | 72 Items, draft | OK |
| Produktion 2026 = 600,00 € | `600.00`, draft | OK |
| Produktion 2027 fehlt | nicht im Paket | OK (dokumentiert) |
| Import-Zielstatus draft | `import_status=draft` | OK |
| Keine OA-/Social-/Events-/Barter-Produktbereiche | `includes_online_audio=false`; keine OA-Entities; Medium `event_announcement` = SWF-Name, kein Events-Modul | OK mit Hinweis |
| Staging-Admin unverändert | 1 Admin nach Dry-Run | OK |

Abweichung zur engen Formulierung „nur spot_classic“: Paket enthält die **vollständige aktive RH-Medien-/Rule-Matrix (27)**, nicht ausschließlich `spot_classic`. Das entspricht der Prep-Erwartung in #269 („Spot + SWF-Medien aus Rules“) und der Quelle.

---

## 7. GO/STOP für späteren schreibenden Import

| Entscheidung | Status |
|---|---|
| Phase 1 Merge #268 + Post-Merge-CI | **GO (erledigt)** |
| Phase 2 Staging-Deploy `fdf1d8f` + Backup-Gate | **GO (erledigt)** |
| Phase 3 Export + Dry-Run | **GO (erledigt)** |
| Schreibender Import `--apply` | **STOP – PO-Abnahme dieses Dry-Run-Berichts** |
| Preislisten-Aktivierung | **STOP** |
| Produktion-Deploy / SMTP / `dispo_mat_core`-Write | **STOP** |

**Empfehlung (vor Apply):** Nach PO-Freigabe des Dry-Runs ist `--apply` fachlich **bedingt GO** (conflicts=0, Draft-only, Admin stabil). Vor Apply: frisches DB-Backup wiederholen (Gate-Hinweis aus #269).

---

## 8. Apply-Ausführung (PO-GO inkl. SWF-Default)

**PO-Freigabe:** `advertising_categories.special_advertising_formats.default_calculation_method_id` `null → 1 (average)`.

| Schritt | Ergebnis |
|---|---|
| Preflight | `APP_ENV=staging`, DB `spn26jz7_dispo_staging@127.0.0.1`, SHA `fdf1d8f`, `MAIL_MAILER=log`, Admin aktiv, 0 pending |
| Backup | `pre-apply-rh-20261122T20261122T183520Z-fdf1d8f.sql` · SHA256 `fa8d3058d8af8ec0c15e5c6f407403912ab051020b9c73bd4c1b73b7b453a480` · 157652 B · Gate PASS |
| Paket | unverändert; Tar-SHA256 `4a2caa6bfee322f76a1c22fccc3db0c51901a4be7e293dfcc7af8a0d2bf7d0fc`; Manifest/Dateiprüfungen OK |
| Final-Dry-Run | created=61 unchanged=9 update=1 conflicts=0 skipped=0; Update nur SWF-Default |
| Apply | **OK** einmalig; created=61 unchanged=9 update=1 conflicts=0 |
| Post-Import | 1 Inventar, 27 Medien, 27 Rules, 2×72 Spot draft, Prod 2026 600,00 draft; 144/144 Preise match; Admin 1 |
| Idempotenz-Dry-Run | created=0 update=0 conflicts=0 unchanged=71 |

**STOP (vor Aktivierung):** kein Prod-Deploy, kein SMTP, kein `dispo_mat_core`-Write.

---

## 9. Preislistenaktivierung (PO-GO)

| Liste | ID | Vorher | Nachher | Items/Preis | Vorgänger | Audit |
|---|---:|---|---|---|---|---|
| Spot 2026 | 1 | draft / lock 1 | **active** / lock 2 | 72 | keine | `price_list.activated` id=1, user_id=1 |
| Spot 2027 | 2 | draft / lock 1 | **active** / lock 2 | 72 | keine | `price_list.activated` id=2, user_id=1 |
| Produktion 2026 | 1 | draft / lock 1 | **active** / lock 2 | 600,00 € | keine | `production_price_list.activated` id=3, user_id=1 |

- Backup: `pre-activate-rh-20261122T184635Z-fdf1d8f.sql` · SHA256 `71534a3744031831a8251f37d6bcd4ecac5ceaefd969a6cf691ee8004368aac9`
- Resolver: Spot 2026/2027 aktiv; Prod 2026 = 600,00; Prod 2027 = null (fail-closed erwartet)
- 144/144 Preise unverändert; keine Archivierung; 1 Inventar
- Weg: `PriceListAdminWriter` / `ProductionPriceListAdminWriter` (kein SQL-Statusupdate)

**STOP:** kein Browser-Calc/Dispo-Smoke ohne neues PO-GO; kein Prod-2027 anlegen; kein SMTP/Prod-Deploy.
