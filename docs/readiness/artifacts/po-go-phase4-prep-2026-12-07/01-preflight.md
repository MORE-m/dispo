# Phase-4-Preflight (schreibfrei)

**Datum:** 2026-12-07  
**Quell-Workspace:** `dispo-main` / Branch `docs/wp-p2-07-acceptance-closure` (PR #305) → nach Merge `main`

## 1. Repository / Code

| Größe | Wert |
|---|---|
| `origin/main` vor Merge #305 | `bbaae887fd0a7b61b5570612abd638d916dc3ec9` |
| Feature-HEAD Closure-Nachzug | `9fe2114b5c743488c8f99606a682ee0a00ef92c0` |
| Staging ausgeliefert (`RELEASE_SHA.txt`) | `2283d5fc0c836998e2c59253d24a821373762f79` |
| Staging Deploy-Status | `laravel_public_active_code_only` · 2026-11-25 · PO-REFOCUS-8 |
| Staging Frontend-Manifest SHA16 | `668a9d192328fe11` |
| Fehlende Migration ggü. lokalem Stand | `2026_12_02_140000_wp_p2_03_social_media.php` (Datei fehlt auf Staging-Code) |

**Schluss:** Staging-Code ist deutlich hinter dem lokalen ACCEPTED-Stand. Vor MDT-Apply ist Staging-Code-Update inkl. Migration und kongruentem Frontend-Build erforderlich (ADR-003). Kein Deployment in diesem Auftrag.

## 2. Datenbanken

| Umgebung | DB | Rolle |
|---|---|---|
| Lokal Quelle | `dispo_mat_core` | Freigegebene Stammdaten-Quelle |
| PO-Abnahme | `dispo_mat_core_po_wp_p2_07_abnahme` | **keine** Transferquelle |
| Staging | `spn26jz7_dispo_staging` | Ziel (operativ STOP) |

### Quell-Counts `dispo_mat_core` (schreibfrei 07.12.2026)

| Entität | Count |
|---|---:|
| Inventare | 14 |
| Werbemittel | 42 |
| `inventory_medium_rules` | 202 |
| Social-Leistungsarten aktiv | 17 |
| Social-Preislisten | 0 |
| Spotpreislisten active 2026/2027 | 8 / 8 |
| Produktionspreislisten active 2027 | 8 |
| OA-TKP active | 2 |

### Staging Live-Counts (schreibfrei SSH 07.12.2026)

| Entität | Count |
|---|---:|
| Inventare | 1 |
| Werbemittel | 27 |
| `inventory_medium_rules` | 27 |
| Spotpreislisten active | 2 |
| Produktionspreislisten active | 1 |
| OA-TKP | 0 |
| Social-Tabellen | fehlen (Code/Schema alt) |
| Kalkulationen | 19 |
| Dispoaufträge | 18 |
| CRM-Accounts | 3486 |
| Benutzer | 1 |

Bewegungsdaten und Benutzer auf Staging sind geschützt und werden nicht überschrieben/gelöscht.

## 3. MDT-Vertrag (Code)

| Konstante | Wert |
|---|---|
| Package-Schema | **2.1.0** (`MasterDataTransferContractV2::SCHEMA_VERSION`) |
| Processing | **2.2.0** (`PROCESSING_CONTRACT_VERSION`) |
| Operative Zieldatenbank | `spn26jz7_dispo_staging` |
| `includes_crm` | immer `false` |

Historische Runbook-Texte mit Schema „2.0.0“ / Processing „2.1.0“ bleiben Historie; aktueller Code ist maßgeblich. CLI-Hilfe erwähnt teils noch „2.0.0“, akzeptiert faktisch `2.1.0`.

## 4. Deployment-Vertrag

ADR-003: Speedit SSH, PHP 8.3, Composer `--no-dev`, CI-gebauter Frontend-Build, `migrate --force` nur nach Backup, Cache/Queue laut Runbook. Automatisierte GitHub-Deploy-Workflow-Datei ist im Repo derzeit **nicht** vorhanden (`tests.yml` only) – operatives Deploy folgt dem bestehenden Host-/SSH-Verfahren.
