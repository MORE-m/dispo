# 06 – Soll/Ist-Verifikationscheckliste WP-P4-INITIAL-CLONE

**Verwendung:** (a) im Clone nach Bereinigung (Spalte *Clone*), (b) auf der Generalprobe-DB, (c) auf Staging nach C5 (Spalte *Staging*). „Ist“ wird vom Operator eingetragen; ein leeres Feld = nicht geprüft = **kein PASS**. Soll-Werte = `dispo_mat_core` am 08.12.2026 (exakte Zählung) – **vor** dem operativen Lauf per `01-readonly-inventory.sh` neu messen und hier aktualisieren, falls sich lokal etwas ändert.

## S1 – Transfersatz (Stammdaten) – Soll = Clone = Staging nach Cutover

| Tabelle | Soll | Clone | Probe | Staging |
|---|---:|---|---|---|
| `organizations` | 1 | ☐ | ☐ | ☐ |
| `calculation_methods` | 6 | ☐ | ☐ | ☐ |
| `advertising_categories` | 6 | ☐ | ☐ | ☐ |
| `advertising_category_calculation_methods` | 5 | ☐ | ☐ | ☐ |
| `advertising_media` | **42** | ☐ | ☐ | ☐ |
| `advertising_medium_calculation_methods` | 51 | ☐ | ☐ | ☐ |
| `inventories` | **14** | ☐ | ☐ | ☐ |
| `inventory_medium_rules` | **202** | ☐ | ☐ | ☐ |
| `price_lists` | 17 (16 active 2026/2027 je 8; 1 archived) | ☐ | ☐ | ☐ |
| `price_list_items` | 1074 | ☐ | ☐ | ☐ |
| `production_price_lists` | 17 (16 active, 2027 aktiv = **8**; 1 archived) | ☐ | ☐ | ☐ |
| `oa_platforms` / `oa_platform_medium_rules` | 5 / 9 | ☐ | ☐ | ☐ |
| `oa_targeting_definitions` / `oa_adserver_surcharges` | 2 / 0 | ☐ | ☐ | ☐ |
| `oa_tkp_price_lists` / `_items` | 2 (active) / 82 | ☐ | ☐ | ☐ |
| `field_definitions` / `_revisions` / `_revision_options` | 5 / 5 / 0 | ☐ | ☐ | ☐ |
| `field_sets` / `_versions` / `_version_fields` | 2 / 2 / 5 | ☐ | ☐ | ☐ |
| `field_rules` / `field_set_assignments` | 1 / 0 | ☐ | ☐ | ☐ |
| `social_service_types` | **17** | ☐ | ☐ | ☐ |

## S2 – Fachliche Sollwerte (ACCEPTED-Basis Phase 2/3)

| Prüfung | Soll | Ist |
|---|---|---|
| Buchbarkeitsmatrix READY (LiveBookability) | **285/285**, PARTIAL 0, BLOCKED 0, UNKNOWN 0, NA 137 | ☐ |
| Staging-Medienkonflikte (17 Altkonflikte, IDs 1…27) | **gegenstandslos**: Medienkatalog = Clone-Katalog (42, alle Codes aus `conflict-matrix.json` mit Soll-Konfiguration) | ☐ |
| Social-Standardpreise (`social_price_lists`) | **0** | ☐ |
| Sparse-Spotzellen (75 nicht buchbar/Jahr) | unverändert wie lokal | ☐ |
| Contest / Off-Air / Barter / SWF / Sondersendung (Variante C) | lokal ACCEPTED-Konfiguration identisch | ☐ |
| Preislisten-Status | wie Clone (kein Status-Apply) | ☐ |
| **OA-TKP**: Status `active` (2) – **S7-PO-04 nicht behoben/umgangen** | wie D-03 entschieden; im Bericht ausdrücklich vermerkt | ☐ |

## S3 – Preserve-from-Staging (**unverändert** vor/nach Cutover; Vergleich C2 ↔ C5)

| Tabelle | Soll | Ist vorher | Ist nachher |
|---|---|---|---|
| `users` (Anzahl, IDs, Rollen, `is_active`; **keine** Hash-Ausgabe) | wie C2 | ☐ | ☐ |
| `calculations`, `dispo_orders` (+ Positionen) | 0 | ☐ | ☐ |
| `calculation_number_sequences` | 1 (nicht zurückgesetzt) | ☐ | ☐ |
| `dispo_order_number_sequences`, `standard_offer_number_sequences` | wie C2 | ☐ | ☐ |
| `notification_outbox` | wie C2 (keine lokalen Mails) | ☐ | ☐ |
| `audit_events` | ≥ vor Cutover (nur Wachstum) | ☐ | ☐ |
| `crm_imports`, `crm_conflicts`, `price_list_imports` | wie C2 | ☐ | ☐ |
| `migrations` | 80 | ☐ | ☐ |
| `.env`-Werte (`APP_ENV`, `APP_DEBUG`, `MAIL_*`, Guard) | unverändert | ☐ | ☐ |

## S4 – CRM (abhängig von D-02)

| Modus | Soll | Ist |
|---|---|---|
| `exclude` | `crm_accounts` Staging unverändert (Ist C2, bisher 3486; Min/Max-ID unverändert) | ☐ |
| `include` | `crm_accounts` = **3453** (7 provisorische Testkunden entfernt); provisional = 0; `created_by_id`/`crm_import_id` = NULL; referenzierte Accounts in Calc/Dispo = 0 Zeilen (keine) | ☐ |
| beide | Rechnungs-E-Mail-Daten nicht in Evidenz; Orphan-Check `crm_*` = 0 | ☐ |
| beide | P4-E (CSV `Acc Meridian_Dispotool-2026-12-05-…csv`, 3749 Zeilen, SHA256 `d784a6a9…`) bleibt **separat** und offen | ☐ |

## S5 – Integrität

| Prüfung | Soll | Ist |
|---|---|---|
| Orphan-Check einspaltiger FKs (`04-verify-clone.sh` V5 / Postchecks) | 0 | ☐ |
| 7 zusammengesetzte FKs – Stichprobe manuell (Abfragen aus `information_schema.key_column_usage`) | 0 verwaiste Zeilen | ☐ |
| `configuration_snapshots` + Kinder | 0 | ☐ |
| `SELECT COUNT(*) FROM information_schema.tables` | 83 | ☐ |
| AUTO_INCREMENT der Transfertabellen ≥ MAX(id)+1 | ja | ☐ |

## S6 – Anwendungs-Smoke Staging (nach C6, **lesend**)

| Prüfung | Soll | Ist |
|---|---|---|
| `GET /login` über HTTPS | 200 | ☐ |
| Admin-Login mit **Staging**-Account | OK | ☐ |
| Admin → Inventare / Werbemittel / Preislisten | 14 / 42 / 17 sichtbar | ☐ |
| Kalkulations-Wizard: Medium-/Methodenauswahl lädt (kein Speichern) | keine 500er | ☐ |
| `storage/logs` nach Smoke | keine neuen ERROR | ☐ |
| Mail | keine Zustellung, Outbox-Zähler unverändert | ☐ |

## S7 – Freigabestatus

| Status | Bedeutung |
|---|---|
| Alle S1–S6 `☑` + Evidenz | Arbeitspaket `VERIFIED` (Staging-Erstbefüllung technisch belegt) |
| `ACCEPTED` | **nur** durch ausdrückliche PO-Freigabe; hier **nicht** vergeben |
