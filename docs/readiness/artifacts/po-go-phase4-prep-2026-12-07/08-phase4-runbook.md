# Operatives Phase-4-Runbook (ausführbar, Stand 07.12.2026)

**Aktualisierung 07.12.2026:** Testdatenbereinigung + P4-B auf Staging ausgeführt.  
MDT-Inhalts-/Status-Apply und CRM weiter **STOP**.  
Schema/Processing: **2.1.0 / 2.2.0**. Ziel-DB: `spn26jz7_dispo_staging`. Release: `1192abe…`.

> **Nachtrag 08.12.2026 (PO-08, Masterplan 1.9.11):** Die **initiale** Befüllung von Staging erfolgt per bereinigtem lokalen Clone, **nicht** per MDT-Apply – siehe [`po-go-p4-initial-clone-2026-12-08`](../po-go-p4-initial-clone-2026-12-08/00-overview.md). P4-C/P4-D unten sind für die **Erstbefüllung ersetzt (nicht ausgeführt, nicht „erledigt“)** und bleiben für **spätere inkrementelle Änderungen (MDT-Deltas)** gültig; P4-E (CRM) bleibt eigener Schritt. S7-PO-04/OA ist **nicht behoben**.

Aktueller Paket-Hash (Vorbereitungsexport):  
`ee30b8e09e8ef5d919e379d65bb6a95630d04376255cfe880c272ced89232ba3`  
Vor operativem Apply: bei Quelländerung **neu exportieren** und Hash ersetzen.

---

## Reihenfolge (verbindlich)

0. **P4-0 Testdatenbereinigung** (PO-02 Nachtrag) – **DONE** Calc/Dispo 0/0.
1. **P4-B Staging-Code** – **DONE** `1192abe…` + Social-Migration.
1b. **Medienkonfliktklärung** – **OFFEN** (17 Konflikte unverändert nach Bereinigung).
2. **P4-C Inhalts-Apply** erst nach Konfliktfreigabe.
3. **P4-D Status-Apply** erst nach Inhalts-Apply + Backup B + Receipt.
4. **P4-E CRM-Import** unabhängig vom MDT, nach eigenem PO-GO.
5. **P4-F Verifikation** → Übergang Phase 5.

---

## P4-A – Operatives Preflight

| | |
|---|---|
| Voraussetzung | Schriftliches PO-GO für den konkreten Schritt; Umgebungstrennung bestätigt |
| Ziel | Staging Host + lokale Ops-Maschine |
| Erwartung | Release-SHA, Paket-Hash, frische Sicherung, Restore-Pfad dokumentiert |
| STOP | Hash drift, fehlende Ebene C, parallele Writes, falsche DB |

Checks:

- `git rev-parse origin/main` = vorgesehener Release-SHA
- Paket-SHA256 erneut berechnen
- Exklusivität: keine parallelen Stammdaten-/Preis-Writes
- Restore-Ebene C für **frisches** Backup A nachgewiesen

---

## P4-B – Staging-Code aktualisieren

| | |
|---|---|
| Voraussetzung | Separates PO-GO **Deployment** |
| Verfahren | ADR-003 / Speedit SSH (kein GitHub-Deploy-Workflow im Repo) |
| Erwartung | `RELEASE_SHA.txt` = Release; Migration inkl. Social; Frontend-Build = Backend-SHA |
| STOP | CI rot, Backup fehlt, Frontend/Backend mismatch (F-ENV-01-Lehre) |

Nach Deploy (nur mit GO):

```bash
cd /www/staging.dispo.more-marketing.de
php artisan migrate --force
php artisan migrate:status
# Health/Smoke: HTTPS Login-Seite, APP_ENV=staging, APP_DEBUG=false
```

Caches nur gemäß bestehendem Host-Runbook; `config:cache` auf Speedit ggf. durch `open_basedir` eingeschränkt (Historie DEPLOY_STATUS).

---

## P4-C – MDT-Inhalts-Apply

| | |
|---|---|
| Voraussetzung | Code/Schema aktuell; **Medien-Konflikte gelöst**; separates PO-GO Inhalts-Apply |
| STOP | Dry-Run Konflikte/BLOCKED; Backup-Proof ungültig/älter als Max-Age |

```bash
# 1) Frisches Backup A (Host), lokal/ops ablegen, SHA256 notieren
# 2) Backup-Proof A
php artisan dispo:master-data-backup-proof <DUMP_A> \
  --output-dir=<PROOF_A_DIR> \
  --phase=pre_content_apply \
  --package-sha256=<PACKAGE_SHA256> \
  --confirm-database=spn26jz7_dispo_staging \
  --restore-path=same_db_import_verified

# 3) Ziel-Dry-Run
php artisan dispo:import-master-data <PACKAGE_DIR> \
  --dry-run \
  --confirm-database=spn26jz7_dispo_staging \
  --require-package-sha256=<PACKAGE_SHA256>

# 4) Bei PASS + PO-GO: Inhalts-Apply
php artisan dispo:import-master-data <PACKAGE_DIR> \
  --apply \
  --confirm-database=spn26jz7_dispo_staging \
  --require-package-sha256=<PACKAGE_SHA256> \
  --require-backup-proof=<PROOF_A_DIR>
```

Erwartung: Draft-Preislisten; Apply-Receipt persistent; Bewegungsdaten/Users unberührt.

---

## P4-D – Preisstatus-Apply

| | |
|---|---|
| Voraussetzung | Inhalts-Apply PASS; Receipt; separates PO-GO Status-Apply; S7-PO-01…05 |
| STOP | Pin-/Referenzschutz; unvollständige Listen; Receipt/Hash mismatch |

```bash
# Backup B nach Inhalts-Apply
php artisan dispo:master-data-backup-proof <DUMP_B> \
  --output-dir=<PROOF_B_DIR> \
  --phase=post_content_apply \
  --package-sha256=<PACKAGE_SHA256> \
  --confirm-database=spn26jz7_dispo_staging \
  --content-receipt=<CONTENT_RECEIPT> \
  --restore-path=same_db_import_verified

php artisan dispo:import-master-data <PACKAGE_DIR> \
  --dry-run-price-status \
  --confirm-database=spn26jz7_dispo_staging \
  --require-package-sha256=<PACKAGE_SHA256> \
  --require-backup-proof=<PROOF_B_DIR> \
  --require-content-apply-receipt=<CONTENT_RECEIPT>

# Plan-Hash aus Dry-Run übernehmen, dann mit PO-GO:
php artisan dispo:import-master-data <PACKAGE_DIR> \
  --apply-price-status \
  --confirm-database=spn26jz7_dispo_staging \
  --require-package-sha256=<PACKAGE_SHA256> \
  --require-backup-proof=<PROOF_B_DIR> \
  --require-content-apply-receipt=<CONTENT_RECEIPT> \
  --require-price-status-plan-hash=<PLAN_HASH>
```

---

## P4-E – Regulärer CRM-Import

| | |
|---|---|
| Voraussetzung | Freigegebene CSV; Qualitätsgate; Backup; separates PO-GO |
| Datei-Stand Vorbereitung | `Acc Meridian_Dispotool-2026-12-05-08-00-10.csv` · SHA256 `d784a6a9…` · 3749 Zeilen |
| STOP | Header drift, ID-Konflikte, referenzierte Accounts gefährdet |

Bestehenden CRM-Importbefehl laut `PO-CRM-IMPORT-PATH-1` / App-CLI verwenden (kein MDT). Vorab Importvorschau, sofern im vorhandenen Vertrag vorgesehen.

---

## P4-F – Staging-Transfer-Verifikation

- Stammdatenumfang lokal freigegeben (14/42/202/17 Social/Preise)
- 285 READY-Kombinationen fachlich vorgesehen (Staging-Buchbarkeit nach Transfer prüfen)
- Historische Referenzen/Pins geschützt
- Keine lokalen Bewegungs-/Testuser-Übernahmen
- Mail/Security-Checks
- Übergang Phase 5
