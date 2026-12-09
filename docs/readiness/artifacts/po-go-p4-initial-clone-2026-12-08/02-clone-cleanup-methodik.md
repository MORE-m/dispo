# 02 – Isolierte Clone-Bereinigung (Methodik)

**Grundsatz:** `dispo_mat_core` wird **nur gelesen**. Bereinigt wird ausschließlich eine **neu angelegte, lokale** Kopie `dispo_initial_clone_<suffix>`. Nichts in diesem Dokument wurde bisher ausgeführt.

## 1. Harte Regeln

| # | Regel | Technische Durchsetzung |
|---|---|---|
| R1 | Quelle nur lesend (`mysqldump --single-transaction`) | `02-create-isolated-clone.sh`; Quelle fest `dispo_mat_core` |
| R2 | Bereinigung nie auf `dispo_mat_core`, nie auf `spn26jz7_*`/Prod | `assert_not_protected_db` + Namensschema `^dispo_initial_clone_[a-z0-9_]{3,40}$` |
| R3 | Nur lokaler MySQL-Host | `assert_local_host` (`MYSQL_HOST` ∈ 127.0.0.1/localhost/::1) |
| R4 | Clone nur, wenn von Skript 02 angelegt | Marker-Tabelle `_initial_clone_marker` mit `source_db=dispo_mat_core` |
| R5 | Kein `DROP`, kein `TRUNCATE`, kein `migrate:fresh` | Skript enthält nur `DELETE`/`UPDATE` in **einer** Transaktion |
| R6 | Default = Dry-Run; Änderung nur mit `--apply` | `03-cleanup-clone.sh` |
| R7 | Unklassifizierte Tabelle ⇒ STOP | Abgleich gegen `tables.sh` |
| R8 | Keine Zugangsdaten in Skripten/Docs | `MYSQL_PWD`/`~/.my.cnf`; Dumps außerhalb des Repos |
| R9 | Keine Datenänderung an Fachdaten (Preise, Medien, Regeln) im Clone | Skript fasst Transfertabellen nie an (Ausnahme CRM-Remap bei `include`) |

## 2. Ablauf (lokal, mit PO-GO „Clone-Bereinigung“ vor Schritt 2b)

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/dispo-tool/dispo-main
export MYSQL_PWD='…'           # nur falls nötig; nie ins Repo
S=scripts/p4-initial-clone
CLONE=dispo_initial_clone_20261209a   # Suffix pro Lauf neu

# 0) Quelle read-only inventarisieren, Abdeckung prüfen
$S/01-readonly-inventory.sh

# 1) Quell-Drift-Bericht (read-only)
$S/04-verify-clone.sh --db dispo_mat_core --mode=source --crm=exclude

# 2) Isolierte Kopie anlegen (Dry-Run, dann real)
$S/02-create-isolated-clone.sh --clone-db "$CLONE"
$S/02-create-isolated-clone.sh --clone-db "$CLONE" --apply

# 2b) Bereinigung: Dry-Run, dann real (CRM-Modus gemäß PO-Entscheidung D-02)
$S/03-cleanup-clone.sh --clone-db "$CLONE" --crm=exclude
$S/03-cleanup-clone.sh --clone-db "$CLONE" --crm=exclude --apply

# 3) Verifikation (muss 0 FAIL liefern)
$S/04-verify-clone.sh --db "$CLONE" --crm=exclude
```

Evidenz je Lauf (außerhalb des Repos ablegen, Auszug in Artefaktordner): Stdout der Schritte, Zeilenzahlen vor/nach, `SHA256` des später erzeugten Transfersatzes.

## 3. Was die Bereinigung tut

| Schritt | Aktion im **Clone** | Zweck |
|---|---|---|
| B1 | `DELETE` aller STRIP-Tabellen (siehe `01-…`), `SET FOREIGN_KEY_CHECKS=0` nur in der Session, Transaktion | entfernt Kalkulationen, Dispo, Snapshots, Standardangebote, Users, Sessions, Tokens, Audit, Outbox, Importläufe, Social-Standardpreis-Drift |
| B2 (`include`) | `DELETE` provisorischer CRM-Accounts (7 lokale Test-/Smoke-Einträge, ohne SF-ID) samt Versionen | keine Testkunden auf Staging |
| B3 (`include`) | `UPDATE crm_account_versions SET created_by_id=NULL, crm_import_id=NULL` | keine Verweise auf lokale Users/Importläufe |
| B4 (`exclude`) | CRM-Tabellen ebenfalls leeren | Staging-CRM bleibt allein maßgeblich |
| B5 | Verifikation: alle STRIP = 0 | Soll/Ist |

**Bewusst nicht** im Clone verändert: Preislisten-Status, Medien, Inventare, Regeln, Feldsets (kein „Reparieren“ der OA-Listen), `migrations`, Auto-Increment-Zähler.

## 4. Verifikation (04-verify-clone.sh)

| ID | Prüfung | Soll |
|---|---|---|
| V1 | unklassifizierte Tabellen | 0 |
| V2 | alle STRIP-Tabellen | 0 Zeilen |
| V3 | Fachdaten: Inventare 14, Medien 42, Regeln 202, Social-Leistungsarten 17, Social-Standardpreise 0, Produktion 2027 aktiv ≥ 8 | wie lokal ACCEPTED |
| V4 | CRM (`include`): provisional 0, `created_by_id`/`crm_import_id` NULL | 0 |
| V5 | Orphan-Check einspaltiger FKs | 0 |
| V6 | `migrations` | 80 |

Zusätzlich manuell: LiveBookability-Probe (285 READY) **auf der Generalprobe-DB** (`03-…`), nicht im Clone allein.

## 5. Abbruch-/Rollback-Verhalten

- Clone ist Wegwerfware: bei FAIL **neue** Clone-DB mit neuem Suffix (kein Überschreiben; `02` verweigert bestehende DBs).
- Bereinigung läuft in einer Transaktion: Fehler ⇒ Rollback ⇒ Clone bleibt unbereinigt.
- Alte Clone-DBs nach Abschluss nur mit separatem Okay (`DROP DATABASE` ist **kein** Teil dieser Skripte).

## 6. Offene Punkte (siehe `07-…`)

D-02 (CRM include/exclude), D-03 (OA-Status), D-06 (`social_price_lists`-Drift entfernen), D-07 (Users: keine lokale Übernahme).
