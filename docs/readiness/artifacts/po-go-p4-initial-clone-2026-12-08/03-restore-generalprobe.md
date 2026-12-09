# 03 – Restore-Generalprobe (nur isolierte lokale Test-DB)

**Ziel:** Den **exakten** Cutover (Transfersatz aus bereinigtem Clone → Staging-Struktur) an einer **Kopie des Staging-Zustands** proben – inklusive Rollback. Live-Staging wird dafür **nicht** verändert. `dispo_mat_core` wird nicht verändert.

**Status:** geplant, **nicht ausgeführt**. Ausführung braucht PO-GO „WP-P4-INITIAL-CLONE Generalprobe“ (lokal, isoliert).

## 1. Eingänge

| Eingang | Quelle | Anforderung |
|---|---|---|
| Staging-Backup R | frischer `mysqldump` von `spn26jz7_dispo_staging` (read-only SSH-Pipe, Verfahren wie `po-go-p4-media-repair-2026-12-08/staging-backup-LATEST.txt`) | SHA256 notiert, Header-DB = `spn26jz7_dispo_staging`, ≤ 24 h alt |
| Bereinigter Clone | `dispo_initial_clone_<suffix>` aus `02-clone-cleanup-methodik.md` | `04-verify-clone.sh` PASS |
| Transfersatz | `05-build-cutover-sql.sh` → `transfer-<ts>.sql`, `preconditions-staging.sql`, `postchecks-staging.sql`, `SHA256SUMS` | Hashes dokumentiert |
| CRM-Modus | PO-Entscheidung D-02 | Probe muss **beide** Modi abdecken, falls D-02 offen |

Bereits vorhandene Probe-DBs (`dispo_staging_media_repair_probe_20261208`, `dispo_probe_rollback_a/b`, `dispo_test`, …) **nicht** wiederverwenden – frische Namen verhindern Altlasten.

## 2. Zielsystem der Probe

| | |
|---|---|
| Name | `dispo_initial_clone_rehearsal_<YYYYMMDD>_<n>` (erfüllt Namensguard, enthält **nie** `spn26jz7`/`staging`) |
| Host | lokal (127.0.0.1) |
| App-Anbindung | nur über temporäre Umgebungsvariablen (`DB_DATABASE=…`, `APP_ENV=testing`); **keine** Änderung an `.env` |

## 3. Schritte

```bash
S=scripts/p4-initial-clone
R=dispo_initial_clone_rehearsal_20261209_1
BACKUP=~/dispo-local-backups/p4-initial-clone-20261209/staging-backups/fresh-staging-<TS>.sql

# R0 Backup-Integrität
shasum -a 256 "$BACKUP"; head -n 30 "$BACKUP" | grep -E "Database|spn26jz7_dispo_staging"

# R1 Staging-Zustand isoliert wiederherstellen (Ebene-C-Ersatz für den Clone-Weg)
mysql -h127.0.0.1 -uroot -e "CREATE DATABASE \`$R\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -h127.0.0.1 -uroot "$R" < "$BACKUP"

# R2 Ausgangswerte festhalten
$S/01-readonly-inventory.sh --db "$R" > rehearsal-before.txt
mysql -h127.0.0.1 -uroot -t "$R" < cutover/preconditions-staging.sql > rehearsal-preconditions.txt   # nur SELECT

# R3 Cutover-Transaktion auf der Probe
mysql -h127.0.0.1 -uroot "$R" < cutover/transfer-<ts>.sql                                          # eine Transaktion

# R4 Nachprüfung
mysql -h127.0.0.1 -uroot -t "$R" < cutover/postchecks-staging.sql > rehearsal-postchecks.txt
$S/04-verify-clone.sh --db "$R" --mode=source --crm=<include|exclude> > rehearsal-verify.txt
$S/01-readonly-inventory.sh --db "$R" --compare-db dispo_initial_clone_<suffix> > rehearsal-after-vs-clone.txt
```

(Hinweis: `04 --mode=source` meldet auf der Probe STRIP-Tabellen nur als INFO, weil Preserve-Daten – z. B. Staging-Admin – absichtlich erhalten bleiben; die harten PASS/FAIL-Prüfungen V1, V3, V5 gelten unverändert.)

### R5 Anwendungsprobe gegen die Probe-DB (kein Schreiben in Fachdaten)

```bash
DB_DATABASE="$R" APP_ENV=testing php artisan migrate:status | tail -n 5          # Soll: keine Pending
DB_DATABASE="$R" APP_ENV=testing php artisan tinker --execute='echo \App\Models\Inventory::count()."/".\App\Models\AdvertisingMedium::count();'   # Soll 14/42
```

- **LiveBookability 285/285:** Prüfmethode wie `po-go-p4-media-repair-2026-12-08/00-abschlussbericht-A-K.md` (F3, Datei `livebookability-ready-check.json`). Es existiert **kein wiederverwendbares Repo-Skript**; vor der Generalprobe als kleines Vorbereitungspaket bereitstellen (reine Leseprüfung gegen die Matrix `po-go-phase2-buchbarkeit-2026-12-07-po-accepted`). Bis dahin gilt R5 als **nicht** erfüllbar.
- Login-/UI-Probe optional lokal mit `DB_DATABASE="$R"` und Test-Admin aus dem Staging-Backup (Passwort **nicht** protokollieren).

### R6 Rollback-Probe

```bash
RB=dispo_initial_clone_rehearsal_20261209_rb
mysql -h127.0.0.1 -uroot -e "CREATE DATABASE \`$RB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -h127.0.0.1 -uroot "$RB" < "$BACKUP"                       # Backup A zurückspielen
$S/01-readonly-inventory.sh --db "$RB" > rehearsal-rollback.txt
diff <(grep -v '^\[' rehearsal-before.txt) <(grep -v '^\[' rehearsal-rollback.txt)   # Soll: identisch
```

R6 beweist **Backup-Wiederherstellbarkeit**, nicht die Reversibilität des Transfersatzes im laufenden System (diese wird durch Transaktion + Backup A gesichert).

### R7 Fehlerinjektion (Transaktions-Atomarität)

Auf einer **dritten** Kopie (`…_rehearsal_…_err`): `transfer-<ts>.sql` so modifizieren, dass der letzte INSERT fehlschlägt (z. B. Tippfehler in Tabellenname in Kopie der Datei). Erwartung: Fehler ⇒ **kein** `COMMIT` ⇒ Vorher-Zustand unverändert (Zeilenzahlen = `rehearsal-before.txt`). Bei fehlender Atomarität (z. B. implizites Commit) ⇒ **STOP** und Runbook-Variante B (Single-File-Import mit `mysql --single-transaction` / Wartungsfenster) prüfen.

## 4. Bestanden, wenn

| ID | Kriterium |
|---|---|
| G-R1 | Backup R wiederherstellbar (R1), Zeilenzahlen = Live-Messung zum Backup-Zeitpunkt |
| G-R2 | Preconditions: Calc/Dispo/Positionen/Standardangebote/Budget = 0, Snapshots = 0 (oder nur mit eigenem GO entfernt), mind. 1 aktiver Admin |
| G-R3 | `transfer-<ts>.sql` läuft fehlerfrei in **einer** Transaktion durch |
| G-R4 | `postchecks-staging.sql`: jede Transfertabelle `ist == soll_clone`; Users/Calc/Dispo/Outbox unverändert zu R2 |
| G-R5 | `04 --mode=source`: V1/V3/V5 PASS (0 FAIL) |
| G-R6 | LiveBookability **285/285** und Medien-Konflikte „gegenstandslos“ (keine Altmedien-IDs mehr, 42 Medien) |
| G-R7 | Rollback-Probe identisch zu R2 |
| G-R8 | Fehlerinjektion belegt Atomarität |
| G-R9 | Messung der Dauer (Transfer-SQL) → Wartungsfenster-Planung |

## 5. Ergebnisdokumentation

Ablage nach Ausführung: `docs/readiness/artifacts/po-go-p4-initial-clone-2026-12-08/evidence/` (nur Auszüge ohne Kundendaten: Zeilenzahlen, Hashes, PASS/FAIL). **Keine Dumps ins Repo** (`local-backups/` und `~/dispo-local-backups/` bleiben außerhalb von Commits).
