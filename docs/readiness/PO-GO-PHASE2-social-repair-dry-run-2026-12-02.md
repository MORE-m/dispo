# WP-P2-03 – Social Config-Repair Dry-Run (schreibfrei)

**Datum:** 2026-12-02  
**Befehl:** `dispo:repair-social-media-media` (ohne `--apply`)  
**Ziel-DB:** `dispo_mat_core` (nur Lesen)  
**Rohdaten:** `PO-GO-PHASE2-social-repair-dry-run-2026-12-02.json`

## Ergebnis

| Medium-Code | Status | Geplante Änderungen |
|---|---|---|
| `online_facebook` | would_change | kind→social_media, method_mode→override, calculation_method sicherstellen |
| `online_instagram` | would_change | ditto |
| `online_instagram_influencer` | would_change | ditto |
| `online_tiktok` | would_change | ditto |

- `would_change=4`, `applied=0`
- **Kein Apply** in diesem Auftrag

## Hinweis Buchbarkeit

Social bleibt lokal **nicht buchbar**, bis Migration + Config-Apply + Stammdatenpflege (Leistungsarten/Preise) tatsächlich erfolgt sind.
