# MDT-Paketnachweis (lokal, anonymisiert)

**Exportzeitpunkt:** 2026-12-07T12:57:21+00:00  
**Quell-DB:** `dispo_mat_core` (nicht PO-Abnahme-DB)  
**Code-SHA im Manifest:** `9fe2114b5c743488c8f99606a682ee0a00ef92c0`  
**Lokaler Pfad (außerhalb Git):** `/Users/niklasfarin/dispo-local-backups/phase4-prep-20261207/mdt-export/package`

## Vertrag

| Feld | Wert |
|---|---|
| Schema | `2.1.0` |
| Processing | `2.2.0` |
| Package-SHA256 | `84e154b9359e74171800805b0fb029e9e52453fccf44764913b7f88ca74883d3` |
| `includes_crm` | `false` |
| `includes_users` | `false` |
| `includes_calculations` | `false` |
| `includes_dispo_orders` | `false` |
| `price_status_on_apply` | `draft` |

Befehl:

```bash
php artisan dispo:export-master-data \
  --schema=2.1.0 \
  --path=<OUTSIDE_GIT_DIR>/mdt-export/package \
  --git-sha=$(git rev-parse HEAD)
```

## Datensatzanzahlen (Manifest)

| Datei | Count |
|---|---:|
| inventories | 14 |
| advertising_media | 42 |
| inventory_medium_rules | 202 |
| price_lists | 17 |
| production_price_lists | 17 |
| social_service_types | 17 |
| social_price_lists | **0** |
| oa_tkp_price_lists | 2 |
| oa_platforms | 5 |
| calculation_methods | 6 |
| organization | 1 |
| field_* (Summe Dateien) | siehe Manifest |

## Preisstatus-Zusammenfassung (Quelle)

| Familie | active | archived | draft |
|---|---:|---:|---:|
| spot | 16 | 1 | 0 |
| production | 16 | 1 | 0 |
| oa_tkp | 2 | 0 | 0 |
| social | 0 | 0 | 0 |

Produktionspreise 2027: 8 Listen im Paket (`year=2027`). Social-Standardpreise bewusst nicht enthalten.

## Ausschlüsse

Keine Bewegungsdaten, keine Benutzer/Sessions/Tokens, kein CRM, keine Logs/Backups/Queues, keine lokalen `.env`-Geheimnisse im Paket.
