# WP-P2-03 Social Media – Implementierungsstatus

**Branch:** `feat/wp-p2-03-social-media`  
**Draft-PR:** https://github.com/MORE-m/dispo/pull/287  
**Base:** `origin/main` @ `d8a3a23` (PR #286 Events/Barter bewusst nicht als Basis)  
**Phase 2:** bleibt `IN_PROGRESS` – kein ACCEPTED

## Umgesetzt

| Teil | Stand |
|---|---|
| A Wizard/Calculator | SocialMediaEditor + Wizard-Anbindung (Leistungen, Booster, Zusatzkosten, Influencer-Gruppen) |
| B Persistenz | CalculationWriter Sync + Reload-Props; Roundtrip-Feature-Tests |
| C Dispo | SnapshotMapper + Spiegelkinder + Production-Adopt über `productionLines()` |
| D Kaufmännisch | Medienpreis/Booster/Zusatzkosten getrennt; AE/Rabatt deaktiviert; Vertragslücke Zusatzkosten-Weiterberechnung fail-closed |
| E MDT | Schema 2.1.0, DATA_FILES, Exporter/Importer Slice, Familie `social`, Bewegungsdaten excluded |
| F Admin | Leistungsarten + Standardpreise UI/Writer + Feature-Lifecycle-Tests |
| G Config | Repairer Dry-Run gegen `dispo_mat_core` (`would_change=4`, `applied=0`) |
| H Tests | Unit/Feature/Admin/MDT + isolierter Playwright-Workflow |
| I Screenshots | unter `docs/readiness/artifacts/wp-p2-03-social/` (aus isolierter E2E) |

## Buchbarkeit (Ist vs. Code)

| Ebene | Social |
|---|---|
| Code/Registry | `social_media×social_media` released/v1 |
| Lokal `dispo_mat_core` | **nicht buchbar** – Migration/Config-Apply/Stammdatenpflege ausstehend |
| Isolierte Tests | buchbar mit Testkatalog |

## STOP eingehalten

Kein Merge, kein Staging-Apply, kein `dispo_mat_core`-Schreiben, keine realen Preise, kein CRM-Import.
