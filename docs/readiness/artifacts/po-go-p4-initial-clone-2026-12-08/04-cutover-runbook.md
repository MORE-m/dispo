# 04 – Operatives Cutover-Runbook WP-P4-INITIAL-CLONE (**nicht ausgeführt**)

**Ziel-DB:** `spn26jz7_dispo_staging` · **Ziel-URL:** `https://staging.dispo.more-marketing.de` · **Release:** `1192abe65a148dc965175605c159f633e4ed3c2c` (Code unverändert, **kein** Deploy in diesem Paket)  
**Variante:** **A – tabellenweiser Ersatz des Transfersatzes in einer Transaktion** (Empfehlung; Alternative B siehe D-01).  
**Ablösung:** Dieses Runbook ersetzt für die **Erstbefüllung** die Schritte P4-C/P4-D aus [`po-go-phase4-prep-2026-12-07/08-phase4-runbook.md`](../po-go-phase4-prep-2026-12-07/08-phase4-runbook.md). P4-C/P4-D/MDT bleiben für **spätere inkrementelle Änderungen** definiert, P4-E (CRM-Import) bleibt eigener Schritt.

> **Kein Schritt ohne schriftliches PO-GO je Schritt-Block (C1, C2, C3, C4).** Pauschales GO gilt nicht. Jeder Block endet mit Evidenz und STOP bis zum nächsten GO.

Platzhalter: `<SSH>` Speedit-SSH-Ziel laut ADR-003, `<APP>` = `/www/staging.dispo.more-marketing.de`, `<TS>` UTC-Zeitstempel, `<OUT>` = `~/dispo-local-backups/p4-initial-clone-<datum>`. Zugangsdaten **nie** in Befehlen/Doku; Host-`mysql` über `--defaults-extra-file` (Datei außerhalb Webroot, Rechte 600).

---

## C0 – Eintrittsbedingungen (alle ✔, sonst STOP)

| # | Bedingung | Nachweis |
|---|---|---|
| E1 | PO-Entscheidungen D-01 (Variante), D-02 (CRM include/exclude), D-03 (OA-Status) **schriftlich** | `07-…` ausgefüllt |
| E2 | Generalprobe `03-…` vollständig PASS (G-R1…G-R9) inkl. beider CRM-Modi, falls D-02 spät fällt | Evidenz-Ordner |
| E3 | Clone bereinigt, `04-verify-clone.sh` PASS; Quelle `dispo_mat_core` seit Clone-Anlage unverändert (`CHECKSUM TABLE` der Transfertabellen identisch zu damals) | Log |
| E4 | `05-build-cutover-sql.sh` erzeugt `transfer-<TS>.sql`, `SHA256SUMS`; Hashes im PO-GO genannt | Datei |
| E5 | Staging-Code = `1192abe…`, `php artisan migrate:status` ohne Pending (80/80) | `<SSH>` Ausgabe |
| E6 | Security-Gates aus `05-security-gates.md` **Vorab-Block** erfüllt (kein echter Mailversand; `APP_DEBUG=false`) | Checkliste |
| E7 | Wartungsfenster vereinbart; keine parallelen Staging-Nutzer/Cron-Schreiber | PO |
| E8 | LiveBookability-Prüfskript vorhanden und in Generalprobe PASS (285/285) | `03-… R5` |

---

## C1 – Freeze und Backup A (**GO C1**)

```bash
OUT=~/dispo-local-backups/p4-initial-clone-20261209; mkdir -p "$OUT/staging-backups"
TS=$(date -u +%Y%m%dT%H%M%SZ)

# 1) Wartungsmodus (verhindert neue Writes über die App)
ssh <SSH> "cd <APP> && php artisan down --retry=60"

# 2) Backup A per SSH-Pipe (keine Remote-Dateischreibung)
ssh <SSH> "mysqldump --defaults-extra-file=~/.my-staging.cnf --single-transaction --routines --triggers --no-tablespaces spn26jz7_dispo_staging" \
  > "$OUT/staging-backups/pre-cutover-$TS.sql"
shasum -a 256 "$OUT/staging-backups/pre-cutover-$TS.sql" | tee "$OUT/staging-backups/pre-cutover-$TS.sql.sha256"
head -n 40 "$OUT/staging-backups/pre-cutover-$TS.sql" | grep -E "Database: spn26jz7_dispo_staging" || echo "ABBRUCH: falsche DB im Dump"

# 3) Mini-Restore-Beweis (isoliert, lokal)
mysql -h127.0.0.1 -uroot -e "CREATE DATABASE dispo_initial_clone_restoreproof_$TS CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -h127.0.0.1 -uroot dispo_initial_clone_restoreproof_$TS < "$OUT/staging-backups/pre-cutover-$TS.sql"
scripts/p4-initial-clone/01-readonly-inventory.sh --db dispo_initial_clone_restoreproof_$TS
```

**STOP-Bedingungen:** Dump-Header ≠ Staging-DB · Restore-Fehler · Tabellenanzahl ≠ 83 · `migrations` ≠ 80.  
**Evidenz:** SHA256, Größe, Restore-Counts. **Backup A = Rollback-Quelle** (siehe C7).

## C2 – Preconditions auf Staging (read-only, **GO C2**)

```bash
scp "$OUT/cutover/preconditions-staging.sql" <SSH>:/tmp/   # oder per stdin-Pipe
ssh <SSH> "mysql --defaults-extra-file=~/.my-staging.cnf -t spn26jz7_dispo_staging < /tmp/preconditions-staging.sql"
```

| Prüfung | Soll | Bei Abweichung |
|---|---|---|
| `target_db` | `spn26jz7_dispo_staging` | **STOP** |
| `calculations`, `dispo_orders`, `calculation_positions`, `dispo_order_positions`, `standard_offers`, `standard_offer_versions`, `budget_proposals`, `spot_classic_plan_rows` | 0 | **STOP** (Bewegungsdaten dürfen nicht an ersetzten Stammdaten hängen; erneute PO-02-Bereinigung mit eigenem GO) |
| `configuration_snapshots` | 0, **oder** 1 Bestandssnapshot (nach Bereinigung 07.12.) → C3 | >1 ⇒ **STOP** |
| aktiver Admin | ≥ 1 | **STOP** |
| `migrations` | 80 | **STOP** |
| CRM (`crm_accounts`) Min/Max-ID | nur Information | bei `include`: D-02-Abgleich |

## C3 – Snapshot-Bestand entfernen (nur falls `configuration_snapshots` = 1; **eigenes GO C3**)

Begründung: FK `configuration_snapshots → advertising_categories/media/field_sets/field_set_versions` würde nach dem Ersatz verwaisen. Der Snapshot ist laut Bereinigungsbericht 07.12. „nie bewegungsgebunden“.

```sql
-- eine Transaktion; vorher: SELECT COUNT(*) für jede Tabelle dokumentieren
SET FOREIGN_KEY_CHECKS=0; START TRANSACTION;
DELETE FROM snapshot_field_rules;
DELETE FROM snapshot_field_definitions;
DELETE FROM configuration_snapshot_source_rules;
DELETE FROM configuration_snapshot_source_fields;
DELETE FROM configuration_snapshot_sources;
DELETE FROM configuration_snapshots;
COMMIT; SET FOREIGN_KEY_CHECKS=1;
```

Die Tabellen enthalten laut Preconditions ausschließlich diesen Bestand. Danach C2 wiederholen (Snapshots = 0).

## C4 – Transfer (**GO C4**, Kernschritt)

```bash
# Hash prüfen: Datei lokal und auf Host identisch
shasum -a 256 "$OUT/cutover/transfer-<TS>.sql"
ssh <SSH> "cat > /tmp/transfer.sql" < "$OUT/cutover/transfer-<TS>.sql"
ssh <SSH> "sha256sum /tmp/transfer.sql"        # == lokaler Hash, sonst STOP

# Ausführung: KEIN --force (erster Fehler bricht ab ⇒ kein COMMIT ⇒ Rollback)
time ssh <SSH> "mysql --defaults-extra-file=~/.my-staging.cnf spn26jz7_dispo_staging < /tmp/transfer.sql"
echo "exit=$?"
ssh <SSH> "shred -u /tmp/transfer.sql /tmp/preconditions-staging.sql 2>/dev/null || rm -f /tmp/transfer.sql /tmp/preconditions-staging.sql"
```

Erwartung: Exit 0, keine Ausgabe. **Exit ≠ 0:** Transaktion nicht committed ⇒ Zustand unverändert; Ursache klären, **nicht** wiederholen ohne neuen Beschluss.

## C5 – Postchecks (read-only)

```bash
ssh <SSH> "mysql --defaults-extra-file=~/.my-staging.cnf -t spn26jz7_dispo_staging" < "$OUT/cutover/postchecks-staging.sql" | tee "$OUT/evidence/postchecks-$TS.txt"
```

Weiter mit `06-soll-ist-checkliste.md` Abschnitte S1–S6. Jede Transfertabelle: `ist == soll_clone`; Users/Calc/Dispo/Outbox unverändert zu C2.

## C6 – Anwendungsstand, Caches, Öffnen

```bash
ssh <SSH> "cd <APP> && php artisan migrate:status | tail -n 3"            # keine Pending
ssh <SSH> "cd <APP> && php artisan optimize:clear"                          # Hinweis: config:cache ggf. durch open_basedir eingeschränkt (DEPLOY_STATUS-Historie)
ssh <SSH> "cd <APP> && php artisan up"
```

Danach (ohne Datenanlage): HTTPS-Login-Seite 200, Admin-Login, Katalog-Admin sichtbar (14 Inventare/42 Medien), **keine** Kalkulation speichern. Mail bleibt `log`.

## C7 – Rollback (nur mit separatem GO „Rollback“)

| Fall | Maßnahme |
|---|---|
| Fehler **vor** `COMMIT` (C4 Exit ≠ 0) | automatisch zurückgerollt; `php artisan up`; Bericht |
| Postchecks FAIL nach Commit, keine neuen Writes seit C1 | Backup A einspielen: `ssh <SSH> "mysql … spn26jz7_dispo_staging" < pre-cutover-<TS>.sql` (Dump enthält `DROP TABLE IF EXISTS`), danach C5 mit Zustand = C2; `php artisan up` |
| Fehler erst nach Öffnung / neue Writes | **Kein** automatischer Restore; PO-Entscheidung (Datenverlust abwägen) |

Rollback ist die **einzige** zulässige Staging-weite Wiederherstellung in diesem Paket und braucht eigenes GO. Kein `migrate:fresh`, kein pauschales `TRUNCATE`.

## C8 – Abschluss

1. Evidenz-Ordner `po-go-p4-initial-clone-2026-12-08/evidence/` (Hashes, Counts, PASS/FAIL).
2. Masterplan: WP-PRE-UAT-01 `VERIFIED` (nicht `ACCEPTED`), Phase 4 bleibt `IN_PROGRESS` bis P4-E (CRM, falls `exclude`/Import 12-05) und Phase-4-Gate vollständig.
3. Nächster Schritt: **P4-E** (regulärer CRM-Import, eigenes GO) bzw. Pre-UAT-Security (`05-…`).

---

## Anhang: Variante B (Alternative zu D-01 – nur bei PO-Wunsch „komplette DB-Kopie“)

Vollständiger Ersatz der Staging-DB durch eine Clone-Voll-Dump-Datei (inkl. DDL). **Zusätzliche Risiken:** überschreibt Users/Audit/Nummernkreise/Importläufe, `APP_KEY`-gebundene Daten, Staging-Schema bei Drift; Users müssen separat reinjiziert werden. **Nicht empfohlen**, solange Variante A alle Zielgrößen erreicht. Würde einen eigenen Generalprobe-Satz erfordern (neu `03-…`).

## Dauer-/Risikoabschätzung (zu messen in Generalprobe)

Transfersatz: ca. 1.500 Zeilen Fachdaten (+ ca. 7.000 CRM-Zeilen bei `include`) → erwartet Sekunden bis wenige Minuten; die Messung G-R9 ist maßgeblich.
