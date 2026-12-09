# scripts/p4-initial-clone – WP-P4-INITIAL-CLONE (PO-08, 08./09.12.2026)

Dry-run-sichere Hilfsskripte für die **initiale** Staging-Befüllung per bereinigtem lokalem Clone. Doku: `docs/readiness/artifacts/po-go-p4-initial-clone-2026-12-08/`.

| Skript | Wirkung | Default |
|---|---|---|
| `01-readonly-inventory.sh` | Zeilenzahlen, Klassifikationsabdeckung | read-only |
| `02-create-isolated-clone.sh` | legt `dispo_initial_clone_<suffix>` aus `dispo_mat_core` an | Dry-Run; `--apply` |
| `03-cleanup-clone.sh` | Strip + D-06 in **einer** Transaktion; Commit nur nach Integritätsgates | Dry-Run; `--apply` |
| `04-verify-clone.sh` | Soll/Ist inkl. fail-closed unklassifizierte Tabellen | read-only |
| `05-build-cutover-sql.sh` | Transfer-SQL mit Orphan-/Rowcount-Gates **vor** COMMIT, Hash, Apply-Wrapper | nur Dateien unter `--out` |
| `06-negative-integrity-tests.sh` | Negativfälle auf isolierter Kopie (kein Commit bei Fehler) | schreibt nur Clone-DBs |

Guards: nur lokaler Host; `dispo_mat_core`, `spn26jz7_*`, `*staging*`, `*prod*` als Ziel verboten; Clone-Namen `^dispo_initial_clone_[a-z0-9_]{3,40}$`; Marker-Tabelle; `--crm=include|exclude` Pflicht (D-02). Kein `DROP`/`TRUNCATE` der Quelle. Kein `--force` auf SQL-Clients.

**Transfer** enthält u. a. `social_price_lists` (D-06 entfernt nur die Testzeile 1.234 EUR / „Festpreeeis“), sowie nach Feature-Migration `social_addon_policies`, `social_booster_price_lists`, `swf_schedules`. Unklassifizierte neue Tabellen → STOP.

Keine hartcodierte Migrationsanzahl als Soll – Schema-Fingerprint (Migrationen, Tabellen, Spalten, Indizes, FKs).

D-08 robots/noindex: siehe `docs/readiness/artifacts/po-go-p4-initial-clone-2026-12-08/10-staging-robots-noindex-prep.md` (nicht operativ anwenden).

Operativer Staging-Apply nur mit gesonderter Cutover-Freigabe.
