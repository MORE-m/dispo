# scripts/p4-initial-clone – WP-P4-INITIAL-CLONE (PO-08, 08.12.2026)

Dry-run-sichere Hilfsskripte für die **initiale** Staging-Befüllung per bereinigtem lokalem Clone. Doku: `docs/readiness/artifacts/po-go-p4-initial-clone-2026-12-08/`.

| Skript | Wirkung | Default |
|---|---|---|
| `01-readonly-inventory.sh` | Zeilenzahlen, Klassifikationsabdeckung, optional Vergleich mit lokaler Staging-Restore-Probe | read-only |
| `02-create-isolated-clone.sh` | legt `dispo_initial_clone_<suffix>` aus `dispo_mat_core` an (Quelle nur gelesen) | Dry-Run; `--apply` nötig |
| `03-cleanup-clone.sh` | bereinigt **nur** die Clone-DB (DELETE/UPDATE in einer Transaktion) | Dry-Run; `--apply` nötig |
| `04-verify-clone.sh` | Soll/Ist-Verifikation (Exit 1 bei FAIL) | read-only |
| `05-build-cutover-sql.sh` | erzeugt Transfer-/Precondition-/Postcheck-SQL als Dateien (kein Staging-Kontakt) | schreibt nur nach `--out` (außerhalb Repo) |

Guards: nur lokaler Host; `dispo_mat_core`, `spn26jz7_*`, `*staging*`, `*prod*` sind als Ziel verboten; Clone-Namen müssen `^dispo_initial_clone_[a-z0-9_]{3,40}$` entsprechen; Marker-Tabelle Pflicht; `--crm=include|exclude` ist Pflicht (PO-Entscheidung D-02). Kein `DROP`/`TRUNCATE`. Zugangsdaten nur über `MYSQL_PWD`/`~/.my.cnf`.

**Der Apply auf Staging ist bewusst kein Skript** – er steht als manuell auszuführendes Runbook (`04-cutover-runbook.md`) und braucht je Block ein eigenes PO-GO.

`tables.sh` muss mit `01-tabellenklassifikation.md` synchron bleiben (83 Tabellen).
