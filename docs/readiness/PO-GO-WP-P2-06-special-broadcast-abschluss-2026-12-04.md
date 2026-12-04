# PO-GO-WP-P2-06 Completion – Sondersendung Free Position (Abschluss)

**Datum:** 2026-12-04  
**Branch:** `feat/wp-p2-06-special-broadcast-free-position`  
**Base:** `origin/main` @ `68bf0d737ac7df299efb1449c227b5f7233ba536`  
**Status:** Code + isolierte Tests + Docs + Draft-PR – **Apply auf `dispo_mat_core` erst nach Merge + grüner CI + Backup**

## A. PO-Entscheidung und Zielkonfiguration

| | |
|---|---|
| Entscheidung | **Variante C** (04.12.2026) |
| Medium | `special_broadcast` / Sondersendung (4x90Sek) |
| Kind | `free_position` |
| Method-Mode | `override` |
| Methode × Profil | `free_position` × `free_position` |
| Preis | Individueller Gesamtpreis (`free_price`) – **nicht** ×4 |
| Inventare | RH, ROCK, OLDIE, CARAVAN (Regeln/Kennzeichen erhalten) |

## B. Geänderte Dateien (Kern)

- `app/Services/InventoryMediumRule/Catalog/FreePositionMediumRepairer.php`
- `app/Console/Commands/RepairFreePositionMediaCommand.php`
- `app/Support/InventoryMediumRule/Catalog/InitialCatalogDefinitions.php`
- `app/Services/InventoryMediumRule/Catalog/InitialCatalogBootstrapper.php`
- `app/Support/Advertising/AdvertisingKindCategoryCompatibility.php` (Kommentar)
- Tests: `WpP206SpecialBroadcastFreePositionTest.php` + Anpassungen SWF-/Bootstrap-/Catalog-Tests
- Docs: Entscheidungsvorlage, Matrix-Reconciliation, dieser Abschluss, Masterplan, Entscheidungslog
- Artefakt: `artifacts/po-go-wp-p2-06-special-broadcast-2026-12-04/`

## C. Wiederverwendete Free-Position-Architektur

- Engine `FreePositionEngine` / Writer / Wizard / Dispo-Freeze unverändert.  
- Repairer-Target ergänzt (neben Off-Air + 3 Online-SWF).  
- Keine neue CLI, keine neue Engine, keine Komponentenstruktur.

## D. Calculator-/Dispo-Nachweise (isoliert)

`WpP206SpecialBroadcastFreePositionTest`: LiveBookability 4 Inventare; Create/Preview Gesamtpreis; Save/Reopen/Edit; Dispo-Übernahme; Buchungskennzeichen `SWF (K)` / `UC`; kein Average/Calendar; Bestandsschutz Native/Off-Air/Online-FP.

## E. Leistungsumfang 4 × 90 Sekunden

- Produktname bleibt `Sondersendung (4x90Sek)`.  
- Position: `length_seconds=0`, UI ohne Längenfeld (Free-Position-Vertrag).  
- Default-Länge 30 s an Medium/Regel **unverändert** (wie andere FP-Medien) – nicht preiswirksam, nicht als Ausstrahlungslänge ausgegeben.  
- Planung: bestehendes Kampagnenfeld / dynamische Felder / Planungshinweise – keine neue Pflichtstruktur.  
- Keine automatische 360-s-Umstellung, keine vier Calc-/Dispo-Positionen.

## F. Tests und CI

- Lokal: `WpP206SpecialBroadcast*` + SWF-/Bootstrap-/Phase2-/FreePosition-Regression **130 PASS**.  
- CI-Gates (Draft-PR): `ci`, `mysql`, `e2e-spt008` – nach Push.

## G. PR und Merge-SHA

- Draft-PR: [#302](https://github.com/MORE-m/dispo/pull/302) (`9849aa1b436b9667f1137c9fef291e4db42848ba`)  
- Merge-SHA / Post-Merge-CI: nach Review PASS nachziehen.

## H–K. Backup / Apply / Bestandsschutz

**STOP bis Merge + CI grün.** Geplant:

```bash
php artisan dispo:repair-free-position-media --dry-run --confirm-database=dispo_mat_core
# Backup + SHA256
php artisan dispo:repair-free-position-media --apply --confirm-database=dispo_mat_core
php artisan dispo:repair-free-position-media --dry-run --confirm-database=dispo_mat_core  # unchanged
```

Erwartung Apply: nur `special_broadcast` = `installed_fresh`; Off-Air/Online-FP/`native_ad` = unchanged.

## L. Matrix

Soll nach Apply: READY 0 / PARTIAL **270** / BLOCKED **15** / NA **137** / **n=422**.  
Details: [`PO-GO-PHASE2-matrix-reconciliation-special-broadcast-2026-12-04.md`](PO-GO-PHASE2-matrix-reconciliation-special-broadcast-2026-12-04.md).

## M. Masterplan

P2-PO-05 / `special_broadcast` fachlich entschieden (Variante C); Phase 2 bleibt `IN_PROGRESS`.

## N. Verbleibende Blocker

- Social-Leistungsarten / optionale Standardpreise / S4  
- BAR-07 teilweise  
- Fachabnahme (READY)  
- Verbleibende Preis-/Stammdatenpflege  
- Operativer MDT / CRM-Import / Staging / Produktion  
- Parallel: Produktionspreise 2027 (außerhalb dieses SWF-Pakets)

## O. Empfohlener nächster PO-Arbeitsschritt

**Nach Merge + grüner CI:** lokales Apply-GO für `special_broadcast` auf `dispo_mat_core` (Backup → Dry-Run → Apply → Post-Dry-Run → Fingerprints) – **oder**, falls Social-Priorität höher: Social-Leistungsarten in Admin pflegen.
