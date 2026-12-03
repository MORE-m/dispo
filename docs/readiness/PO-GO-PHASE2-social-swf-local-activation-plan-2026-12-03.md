# Phase 2 – Lokaler Aktivierungsplan Social + SWF

**Datum:** 2026-12-03  
**Main (nach Hardening):** `31b7bb2ea662bfe2b16911e23d456269ce9c7814`  
**DB:** `dispo_mat_core`  
**Status:** **EXECUTED lokal** – siehe [`PO-GO-PHASE2-social-swf-activation-abschluss-2026-12-03.md`](PO-GO-PHASE2-social-swf-activation-abschluss-2026-12-03.md)

## Verbindlicher Scope (Gate B)

- 4 Social + 8 Trailer + 4 Spot-Classic + 2 Single + 3 Online-FP = **21 Medien**
- 14 On-Air-SWF + 3 Online-SWF = **17 SWF gesamt** (nicht 17+3)
- Ausgeschlossen: `special_broadcast`

## Ausgeführte Reihenfolge

1. Hardening-PRs #299/#300 + Post-Merge-CI  
2. Voll-Backup + isolierte Restore-Probe  
3. Migration `2026_12_02_140000_wp_p2_03_social_media` (Probe → mat_core)  
4. Social-Repair Apply  
5. SWF-Override Apply (14)  
6. Free-Position Apply (3 Online; Off-Air untouched)  
7. Bestandsschutz + LiveBookability + Matrix-Reconciliation  

## CLI (gehärtet, verifiziert)

```bash
php artisan dispo:repair-social-media-media --dry-run --confirm-database=dispo_mat_core
php artisan dispo:repair-social-media-media --apply --confirm-database=dispo_mat_core

php artisan dispo:repair-swf-method-overrides --dry-run --confirm-database=dispo_mat_core
php artisan dispo:repair-swf-method-overrides --apply --confirm-database=dispo_mat_core

php artisan dispo:repair-free-position-media --dry-run --confirm-database=dispo_mat_core
php artisan dispo:repair-free-position-media --apply --confirm-database=dispo_mat_core
```

## Backup

`local-backups/wp-p2-social-swf-activation-20261203-180905/` (nicht committen)

## Verbleibend nach Execute

- Social-Leistungsarten / optional Standardpreise (Lieferliste 2026-12-03)
- S4 Fachabnahme, BAR-07 UI, `special_broadcast`
- Kein Staging/Prod/MDT/CRM in diesem Auftrag

## STOP

Kein weiteres Apply, keine Preispflege, kein Deployment – bis separates PO-GO.
