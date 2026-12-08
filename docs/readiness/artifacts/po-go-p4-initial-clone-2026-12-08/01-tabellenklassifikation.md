# 01 – Tabellenklassifikation WP-P4-INITIAL-CLONE (83 Tabellen)

**Stand:** 2026-12-08 · **Schema:** 83 Tabellen, `migrations` 80/80 identisch Lokal ↔ Staging-Backup 08.12.  
**Erweitert** [`EPIC-03-F-table-classification-2-0-0`](../../EPIC-03-F-table-classification-2-0-0.md) (74 Tabellen, MDT-Sicht) um die seither neuen Social-Tabellen (`social_service_types`, `social_price_lists`, `calculation_position_social_*`, `dispo_order_position_social_*`). Die MDT-Klassifikation bleibt unverändert und gilt für spätere Deltas weiter.  
**Maschinenlesbar:** `scripts/p4-initial-clone/tables.sh` (muss mit dieser Datei synchron bleiben; `01-readonly-inventory.sh` und `03/04` brechen bei unklassifizierten Tabellen ab).

## Legende

| Klasse | Bedeutung | Im bereinigten Clone | Auf Staging beim Cutover |
|---|---|---|---|
| `TRANSFER` | Stammdaten/Konfiguration, die Staging initial füllen | bleibt unverändert | **wird ersetzt** (DELETE + INSERT aus Clone, eine Transaktion) |
| `TRANSFER_CRM (D-02)` | CRM-Stammdaten – Teil des Transfers **nur bei `--crm=include`** | `include`: Testkandidaten entfernt, User-/Import-Referenzen genullt · `exclude`: geleert | `include`: ersetzt · `exclude`: **PRESERVE** |
| `STRIP` | Bewegungs-, Benutzer-, Betriebs-, Test-/Driftdaten | wird geleert (nie `dispo_mat_core`) | **PRESERVE** – Staging-Bestand wird nicht angefasst |
| `KEEP` | `migrations` | unverändert | unverändert; Gate: Menge identisch (80) |

**Preserve-from-Staging (explizit):** `users` (Staging-Admin), `password_reset_tokens`, `sessions`, `audit_events`, `notification_outbox`, `crm_imports`, `crm_conflicts`, `price_list_imports`, alle Nummernkreise, `cache*`/`jobs*`, `migrations`; plus Datei-/Umgebungsgeheimnisse (`.env`, `APP_KEY`, Storage). Bei `--crm=exclude` zusätzlich `crm_*`.

## Spezielle Befunde (maßgeblich für Methodik)

1. **FK-Zyklen** im Transfersatz (`field_definitions ↔ field_definition_revisions`, `field_sets ↔ field_set_versions`, `crm_accounts ↔ crm_account_versions`) und im Strip-Satz (`calculations ↔ configuration_snapshots ↔ standard_offer_versions`). → DELETE/INSERT nur in einer Transaktion mit `SET FOREIGN_KEY_CHECKS=0` (Session) **plus** nachgelagertem Orphan-Check (`04-verify-clone.sh` V5 / Postchecks).
2. **`configuration_snapshots` → `advertising_categories`, `advertising_media`, `field_sets`, `field_set_versions`** (FK). Der auf Staging verbliebene 1 Snapshot (nach Bereinigung 07.12.) würde nach Ersatz der Parent-Tabellen verwaist → **Precondition:** Snapshot-Tabellen auf Staging leer (Snapshot-Löschung nur mit eigenem GO im Cutover-Schritt).
3. **`crm_account_versions.created_by_id` (FK → users) und `crm_import_id` (FK → crm_imports)**: lokal verweisen 3458 Versionen auf lokalen User 7 und 3453 auf lokale Importläufe. Staging-User-IDs/Importläufe sind unabhängig → bei `include` im Clone auf `NULL` setzen (beide Spalten nullable, `ON DELETE SET NULL`).
4. **CRM-PK-Räume sind unabhängig:** 0 Accounts mit gleicher PK **und** gleicher Salesforce-ID zwischen Lokal und Staging (Lokal 1…3463, Staging 1…3486). Solange auf Staging **keine** Kalkulationen/Dispoaufträge existieren (0/0), ist ein Ersatz FK-sicher; er ist aber **nicht** referenzstabil (siehe D-02).
5. **`price_lists`/`production_price_lists`/`oa_tkp_price_lists`** kommen mit lokalem Status (`active`/`archived`). Der MDT-Guard S7-PO-04 greift beim Clone **nicht** (siehe D-03).
6. **7 zusammengesetzte FKs** werden vom Orphan-Check nicht automatisch geprüft (Befund im Skript ausgewiesen; manuelle Stichprobe in Soll/Ist-Checkliste).
7. **`social_price_lists`:** 1 Zeile lokal (Drift außerhalb ACCEPTED-Umfang) → STRIP (Soll Staging: 0 Standardpreise).
8. **Dateien:** `dispo_order_uploads` lokal 1 Zeile – referenzierte Dateien werden **nicht** übertragen (STRIP). Kein Storage-Sync.

## Klassifikation je Tabelle

### A) Stammdaten / Konfiguration (TRANSFER)

| Tabelle | Zeilen lokal | Zeilen Staging-Probe 08.12. | Klasse | Im Clone | Auf Staging | Hinweis |
|---|---:|---:|---|---|---|---|
| `advertising_categories` | 6 | 6 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt |  |
| `advertising_category_calculation_methods` | 5 | 5 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt |  |
| `advertising_media` | 42 | 27 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt | Werbemittelkatalog; ersetzt die 17 Konfliktmedien |
| `advertising_medium_calculation_methods` | 51 | 4 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt |  |
| `calculation_methods` | 6 | 5 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt | Berechnungsmethoden (lokal 6 / Staging 5) |
| `field_definition_revision_options` | 0 | 0 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt |  |
| `field_definition_revisions` | 5 | 5 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt |  |
| `field_definitions` | 5 | 5 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt |  |
| `field_rules` | 1 | 1 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt |  |
| `field_set_assignments` | 0 | 0 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt | 0 Zeilen lokal und Staging |
| `field_set_version_fields` | 5 | 5 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt |  |
| `field_set_versions` | 2 | 2 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt |  |
| `field_sets` | 2 | 2 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt |  |
| `inventories` | 14 | 1 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt | Inventare (lokal 14) |
| `inventory_medium_rules` | 202 | 27 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt | Buchbarkeitsregeln (202) |
| `oa_adserver_surcharges` | 0 | 0 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt |  |
| `oa_platform_medium_rules` | 9 | 0 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt |  |
| `oa_platforms` | 5 | 0 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt |  |
| `oa_targeting_definitions` | 2 | 0 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt |  |
| `oa_tkp_price_list_items` | 82 | 0 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt | OA-TKP-Positionen (82) |
| `oa_tkp_price_lists` | 2 | 0 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt | **S7-PO-04 umgangen** (2× active) – D-03 |
| `organizations` | 1 | 1 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt | Mandant; identisch benannt |
| `price_list_items` | 1074 | 144 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt | Spotpreise |
| `price_lists` | 17 | 2 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt | Status wie lokal (16 active / 1 archived) – siehe D-03/D-05 |
| `production_price_lists` | 17 | 1 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt | Produktionspreise 2026/2027 (8+8 aktiv) |
| `social_service_types` | 17 | 0 | `TRANSFER` | übertragen (ersetzt Staging-Tabelle) | wird ersetzt | 17 Leistungsarten (Staging 0) |

### B) CRM (D-02: include/exclude)

| Tabelle | Zeilen lokal | Zeilen Staging-Probe 08.12. | Klasse | Im Clone | Auf Staging | Hinweis |
|---|---:|---:|---|---|---|---|
| `crm_account_versions` | 3460 | 3486 | `TRANSFER_CRM (D-02)` | nur `--crm=include` | `include`: ersetzt · `exclude`: bleibt (PRESERVE) |  |
| `crm_accounts` | 3460 | 3486 | `TRANSFER_CRM (D-02)` | nur `--crm=include` | `include`: ersetzt · `exclude`: bleibt (PRESERVE) |  |
| `crm_shared_email_domains` | 6 | 6 | `TRANSFER_CRM (D-02)` | nur `--crm=include` | `include`: ersetzt · `exclude`: bleibt (PRESERVE) |  |

### C) Benutzer / Zugang

| Tabelle | Zeilen lokal | Zeilen Staging-Probe 08.12. | Klasse | Im Clone | Auf Staging | Hinweis |
|---|---:|---:|---|---|---|---|
| `password_reset_tokens` | 3 | 1 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) | Zugangsgeheimnisse |
| `sessions` | 1 | 25 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) | technische Sessions |
| `users` | 8 | 1 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) | lokale Testuser (8); Staging-Admin bleibt; keine Hash-/Identitätskopie |

### D) Kalkulation (Bewegung)

| Tabelle | Zeilen lokal | Zeilen Staging-Probe 08.12. | Klasse | Im Clone | Auf Staging | Hinweis |
|---|---:|---:|---|---|---|---|
| `budget_proposals` | 0 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `calculation_field_values` | 5 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `calculation_number_sequences` | 1 | 1 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) | Staging-Nummernkreis bleibt (keine Rücksetzung ohne GO) |
| `calculation_order_discounts` | 0 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `calculation_position_components` | 0 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `calculation_position_discounts` | 0 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `calculation_position_field_values` | 14 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `calculation_position_oa_platform_allocations` | 0 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `calculation_position_oa_targeting_selections` | 0 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `calculation_position_planner_entries` | 0 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `calculation_position_production_lines` | 0 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `calculation_position_social_boosters` | 1 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `calculation_position_social_groups` | 0 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `calculation_position_social_lines` | 2 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `calculation_position_time_ranges` | 4 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `calculation_positions` | 7 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `calculations` | 14 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `spot_classic_plan_rows` | 16 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |

### E) Dispo (Bewegung)

| Tabelle | Zeilen lokal | Zeilen Staging-Probe 08.12. | Klasse | Im Clone | Auf Staging | Hinweis |
|---|---:|---:|---|---|---|---|
| `dispo_order_approval_requests` | 3 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `dispo_order_comments` | 4 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `dispo_order_field_values` | 15 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `dispo_order_number_sequences` | 0 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) | Staging-Nummernkreis bleibt |
| `dispo_order_position_field_values` | 48 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `dispo_order_position_social_boosters` | 2 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `dispo_order_position_social_groups` | 0 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `dispo_order_position_social_lines` | 4 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `dispo_order_positions` | 27 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `dispo_order_status_events` | 11 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `dispo_order_uploads` | 1 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `dispo_orders` | 15 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |

### F) Snapshots

| Tabelle | Zeilen lokal | Zeilen Staging-Probe 08.12. | Klasse | Im Clone | Auf Staging | Hinweis |
|---|---:|---:|---|---|---|---|
| `configuration_snapshot_source_fields` | 246 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `configuration_snapshot_source_rules` | 59 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `configuration_snapshot_sources` | 113 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `configuration_snapshots` | 75 | 1 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) | Bewegung/Freeze; FK auf Transfertabellen – Staging-Bestand (1) vor Cutover mit GO entfernen |
| `snapshot_field_definitions` | 152 | 3 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `snapshot_field_rules` | 46 | 1 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |

### G) Standardangebote / Import- und Social-Preisreste

| Tabelle | Zeilen lokal | Zeilen Staging-Probe 08.12. | Klasse | Im Clone | Auf Staging | Hinweis |
|---|---:|---:|---|---|---|---|
| `price_list_imports` | 3 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) | lokale XLSX-Importläufe (user_id NOT NULL) |
| `social_price_lists` | 1 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) | Drift (1× unit_price 1234) außerhalb ACCEPTED (keine Social-Standardpreise) – D-06 |
| `standard_offer_number_sequences` | 0 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) | Staging-Nummernkreis bleibt |
| `standard_offer_versions` | 0 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |
| `standard_offers` | 0 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) |  |

### H) Betrieb / Infrastruktur / Schema

| Tabelle | Zeilen lokal | Zeilen Staging-Probe 08.12. | Klasse | Im Clone | Auf Staging | Hinweis |
|---|---:|---:|---|---|---|---|
| `audit_events` | 3726 | 3496 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) | Historie der Umgebung; Staging-Audit bleibt |
| `cache` | 10 | 20 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) | volatil |
| `cache_locks` | 0 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) | volatil |
| `crm_conflicts` | 0 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) | Betriebszustand |
| `crm_imports` | 12 | 3 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) | Importläufe der Umgebung (user_id NOT NULL → Staging-User) |
| `failed_jobs` | 0 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) | volatil |
| `job_batches` | 0 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) | volatil |
| `jobs` | 0 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) | volatil |
| `migrations` | 80 | 80 | `KEEP` | unverändert (Gate: Menge identisch) | bleibt |  |
| `notification_outbox` | 4 | 0 | `STRIP` | im Clone leeren | **PRESERVE** (nicht anfassen) | Mail-Versandzustand – nie übertragen (Mailrisiko) |

## Zählung

| Klasse | Anzahl |
|---|---:|
| TRANSFER (Konfiguration) | 26 |
| TRANSFER_CRM (D-02) | 3 |
| KEEP (`migrations`) | 1 |
| STRIP (Clone leeren / Staging PRESERVE) | 53 |
| **Summe** | **83** |

(`exclude`: die 3 CRM-Tabellen zählen zusätzlich zu STRIP/PRESERVE.)

## Pflege

Bei jeder neuen Migration: Tabelle hier **und** in `tables.sh` einordnen, bevor ein Clone angelegt wird (Skripte verweigern sonst die Arbeit). `MasterDataTransferContractV2::{WRITE_WHITELIST_TABLES, EXCLUDED_TABLES}` bleiben davon unberührt.
