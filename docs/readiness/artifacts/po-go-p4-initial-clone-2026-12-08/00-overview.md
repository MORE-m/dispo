# WP-P4-INITIAL-CLONE – Überblick (Vorbereitung, nichts ausgeführt)

**Stand:** 2026-12-08 · **Masterplan:** `1.9.11` · **Phase 4:** weiter `IN_PROGRESS`  
**Status des Arbeitspakets:** `READINESS` – Dokumentation + dry-run-sichere Skripte. **Kein** Clone angelegt, **kein** Staging-Zugriff, **keine** Änderung an `dispo_mat_core`.

## PO-08 (08.12.2026) – Entscheidung

Die **initiale** Befüllung von Staging (`spn26jz7_dispo_staging`, `https://staging.dispo.more-marketing.de`) erfolgt **nicht** per MDT-Apply, sondern aus einer **bereinigten vollständigen lokalen Datenbankkopie**:

| | |
|---|---|
| Quelle (nur lesen) | `dispo_mat_core` |
| Zwischenstufe | isolierte lokale Clone-DB `dispo_initial_clone_<suffix>` (bereinigt) |
| Ziel | `spn26jz7_dispo_staging` (nur mit eigenem PO-GO je Schritt) |

## Abgrenzung Initial-Clone ↔ MDT (verbindlich für alle Folgedokumente)

| Aspekt | **WP-P4-INITIAL-CLONE** (einmalig, jetzt) | **MDT** (`dispo:import-master-data`, später) |
|---|---|---|
| Zweck | Erstbefüllung / Pre-UAT-Basis | **inkrementelle** Änderungen nach der Erstbefüllung |
| Mechanismus | bereinigte DB-Kopie, tabellenweiser Ersatz des Transfersatzes in **einer Transaktion** | Paket 2.1.0 / Processing 2.2.0, natürliche Schlüssel, Receipts |
| Preislisten-Status | wie lokal (active/archived) – **kein** Status-Apply nötig | Draft-Import → separater Status-Apply (S7) |
| Schutzregeln | eigene Gates (Whitelist-Transfersatz, Preconditions, Orphan-Check) | Importer-Guards (u. a. Medien-Konfliktguard, S7-PO-04) |
| Primärschlüssel | **werden übernommen** (Clone-IDs ersetzen Staging-IDs) | werden **nie** übernommen (Remapping) |
| Status P4-C/P4-D (Runbook 07.12.) | **entfallen für die Erstbefüllung** (nicht „erledigt“) | bleiben für spätere Deltas gültig |
| Medienkonflikte (17) | durch Ersatz der Stammdaten gegenstandslos – **zu verifizieren** (Soll/Ist) | Gate G / Repairer bleiben nur relevant, falls MDT später gegen Staging läuft |

> **Wichtig:** Der Clone **ersetzt** den MDT-Weg nur für die Erstbefüllung. MDT-Vertrag, Guards und Tests bleiben unverändert (kein Code geändert). Ein späterer MDT-Delta-Lauf braucht danach ein **neues** Paket aus dem dann aktuellen lokalen Stand und **neue** Proofs/Backups.

## Nicht behobene Blocker (müssen sichtbar bleiben)

| ID | Blocker | Status |
|---|---|---|
| S7-PO-04 / OA-TKP | OA-TKP-Listen 2026\|r1 und 2027\|r1 enthalten Paare außerhalb der 6 aktiven OA-Zuordnungen → MDT-Status-Apply fail-closed | **NICHT behoben.** Der Clone **umgeht** den MDT-Guard (Status wird 1:1 kopiert, lokal `active`). Siehe Entscheidung D-03. |
| G1 / G3 / G6 | Proof-Max-Age, Schutzbegriff, HMAC-Rotation | weiter offen (nur MDT-relevant) |
| G5 / Ebene C | Restore-Verifikation | für Clone durch Generalprobe `03-restore-generalprobe.md` ersetzt/ergänzt, **nicht** als erledigt gemeldet |

## Dateiindex

| Datei | Inhalt |
|---|---|
| [`01-tabellenklassifikation.md`](01-tabellenklassifikation.md) | alle 83 Tabellen: TRANSFER / STRIP / PRESERVE |
| [`02-clone-cleanup-methodik.md`](02-clone-cleanup-methodik.md) | isolierte Bereinigung, Guards, nie `dispo_mat_core` |
| [`03-restore-generalprobe.md`](03-restore-generalprobe.md) | Generalprobe nur auf isolierter Test-DB |
| [`04-cutover-runbook.md`](04-cutover-runbook.md) | operatives Runbook (nicht ausgeführt) |
| [`05-security-gates.md`](05-security-gates.md) | robots/noindex, `APP_ENV`, Mail, Session … |
| [`06-soll-ist-checkliste.md`](06-soll-ist-checkliste.md) | Verifikation Soll/Ist |
| [`07-po-entscheidungen-und-risiken.md`](07-po-entscheidungen-und-risiken.md) | D-01…D-08 (CRM-ID-Kollision, OA, …) |
| `scripts/p4-initial-clone/` | `tables.sh`, `lib.sh`, `01…05-*.sh` (Dry-Run-Default, Guards) |

## Read-only-Messung 08.12.2026 (Basis der Klassifikation)

Gemessen mit `SELECT`/`information_schema` gegen `dispo_mat_core` und gegen die **isolierte** Staging-Restore-Probe `dispo_staging_media_repair_probe_20261208` (Quelle: Staging-Backup `fresh-staging-20261208T144440Z.sql`, SHA256 `038a2448…addbd9`). **Kein** Live-Staging-Zugriff.

| Messwert | Lokal `dispo_mat_core` | Staging-Probe (Backup 08.12.) |
|---|---:|---:|
| Tabellen | 83 | 83 |
| `migrations` | 80 | 80 (Menge identisch, 0 Differenzen) |
| Spaltendifferenzen (Name/Typ/Nullable) | – | **0** |
| `inventories` / `advertising_media` | 14 / 42 | 1 / 27 |
| `inventory_medium_rules` | 202 | 27 |
| `price_lists` / `production_price_lists` | 17 / 17 | 2 / 1 |
| `oa_tkp_price_lists` (active) | 2 | 0 |
| `social_service_types` | 17 | 0 |
| `social_price_lists` | 1 (Drift, unit_price 1234) | 0 |
| `crm_accounts` | 3460 (davon 7 provisional = Test) | 3486 (1 provisional) |
| CRM gleiche SF-ID in beiden | 3453 | 3453 |
| CRM nur auf Staging (SF-ID) | – | **32** (+1 provisional ohne SF-ID) |
| CRM gleiche PK **und** gleiche SF-ID | **0** | PK-Räume unabhängig |
| `users` | 8 (Testuser) | 1 (Admin) |
| `calculations` / `dispo_orders` | 14 / 15 (lokale Testbewegung) | 0 / 0 |

Interpretation: Schemagleichheit ist die Voraussetzung für den tabellenweisen Ersatz (Variante A, siehe Runbook). **Vor** dem operativen Schritt sind die Werte gegen das dann **frische** Staging-Backup neu zu messen (`01-readonly-inventory.sh --compare-db <Restore-Probe>`).
