# C3 – Legacy-Konfigurationssnapshot: Klassifikation und geprüfter Löschplan

**Status:** vorbereitet, **keine operative Löschung in diesem Auftrag**  
**Bezug:** PO-GO PR #313 / Clone-Review 3.4 · Runbook C3 (eigenes GO)

## Klassifikation

| Objekt | Rolle | Cutover-Klassifikation |
|--------|--------|-------------------------|
| `configuration_snapshots` | Freeze-Stand Feldkonfiguration | **STRIP** im Clone; auf Staging **PRESERVE** (nicht übertragen) |
| `configuration_snapshot_sources` | Snapshot-Herkunft | Kind von Snapshot · STRIP/PRESERVE analog |
| `configuration_snapshot_source_fields` | Snapshot-Felder | Kind |
| `configuration_snapshot_source_rules` | Snapshot-Regeln | Kind |
| `snapshot_field_definitions` | eingefrorene Felddefinitionen | Kind |
| `snapshot_field_rules` | eingefrorene Regeln | Kind |

**Abhängigkeit:** FKs von `configuration_snapshots` auf Transfer-Tabellen (`advertising_categories` / `advertising_media` / `field_sets` / `field_set_versions`). Nach fachlichem Tabellenersatz würden Staging-Snapshot-Zeilen verwaisen.

**Staging-Bestand (dokumentiert):** genau **1** Legacy-Konfigurationssnapshot nach Bereinigung 07.12. – laut Bereinigungsbericht „nie bewegungsgebunden“.  
**Isolierte Generalprobe:** Snapshot-Tabellen vor Apply geleert (Precondition-Gate).  
**Lokal `dispo_mat_core`:** eigene Snapshot-Historie – **nicht** Gegenstand dieses Staging-Löschplans.

## Preconditions vor Löschung (fail-closed)

1. Separate **PO-Freigabe GO C3** (dieses Dokument allein reicht nicht).
2. Frisches Staging-Backup + Restore-Nachweis **vor** Löschung und vor Apply.
3. Counts dokumentieren (nur Aggregates, keine Inhalte):

```sql
SELECT 'configuration_snapshots' t, COUNT(*) c FROM configuration_snapshots
UNION ALL SELECT 'configuration_snapshot_sources', COUNT(*) FROM configuration_snapshot_sources
UNION ALL SELECT 'configuration_snapshot_source_fields', COUNT(*) FROM configuration_snapshot_source_fields
UNION ALL SELECT 'configuration_snapshot_source_rules', COUNT(*) FROM configuration_snapshot_source_rules
UNION ALL SELECT 'snapshot_field_definitions', COUNT(*) FROM snapshot_field_definitions
UNION ALL SELECT 'snapshot_field_rules', COUNT(*) FROM snapshot_field_rules;
```

4. Erwartung: `configuration_snapshots` = **1** (oder bereits 0 → Löschung überspringen).  
   Bei **>1** → **STOP**, erneute fachliche Klärung.
5. Bewegungsdaten weiterhin 0 (C2); Exklusivität/Wartungsfenster aktiv.

## Geprüfter Löschplan (nur nach GO C3)

Eine Transaktion; Client ohne `--force`; Fehler ⇒ Rollback.

```sql
SET FOREIGN_KEY_CHECKS=0;
START TRANSACTION;
DELETE FROM snapshot_field_rules;
DELETE FROM snapshot_field_definitions;
DELETE FROM configuration_snapshot_source_rules;
DELETE FROM configuration_snapshot_source_fields;
DELETE FROM configuration_snapshot_sources;
DELETE FROM configuration_snapshots;
COMMIT;
SET FOREIGN_KEY_CHECKS=1;
```

Danach Counts erneut = 0 für alle sechs Tabellen; C2/Preflight-Fingerprint neu erfassen (`CUTOVER_TARGET_BASELINE_SHA`).

## Bewusst nicht in diesem Auftrag

- Keine Löschung auf Staging.
- Keine Löschung in `dispo_mat_core`.
- Kein Live-Apply / Cutover.
