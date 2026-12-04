# Buchbarkeitsmatrix – Reconciliation Sondersendung (`special_broadcast`) Free Position

**Datum:** 2026-12-04  
**Basis-Ist vor diesem Slice:** READY 0 / PARTIAL 266 / BLOCKED 23 / UNKNOWN 0 / NA 129 / **n=418**  
([Social/SWF-Reconciliation](PO-GO-PHASE2-matrix-reconciliation-social-swf-2026-12-03.md))  
**Code-Branch:** `feat/wp-p2-06-special-broadcast-free-position`  
**Artefakt:** [`artifacts/po-go-wp-p2-06-special-broadcast-2026-12-04/`](artifacts/po-go-wp-p2-06-special-broadcast-2026-12-04/)

## Scope

- Nur Medium `special_broadcast`.  
- Keine Änderung anderer Werbemittel in diesem Arbeitspaket.  
- Historische Artefakte (`po-go-phase2-buchbarkeit-2026-12-02`, Social/SWF-Rechenkette) bleiben erhalten.

## Zeilenweise Wirkung

### 1) Abgelöste Average/Calendar-Zeilen

**8×** `special_broadcast` × `{average,calendar}` × 4 Inventare: zuvor `BLOCKED(C)` → **`NOT_APPLICABLE`**  
(Methode abgelöst durch Free Position; Variante C).

### 2) Neue Free-Position-Zeilen

**4×** `special_broadcast` × `free_position` × RH / ROCK / OLDIE / CARAVAN: neu als **`PARTIAL(H)`**  
Notes: Kind `free_position`, Override `free_position@free_position`, individueller Gesamtpreis; READY erst nach Fachabnahme.  
Live-Apply auf `dispo_mat_core` PASS 04.12.2026 (PR #302 / Merge `420ffa0`; Backup `local-backups/wp-p2-06-special-broadcast-apply-20261204-120833`).

## Aggregation

| Schritt | PARTIAL | BLOCKED | NA | n |
|---|---:|---:|---:|---:|
| Vorher (Social/SWF) | 266 | 23 | 129 | 418 |
| − 8 avg/cal BLOCKED → NA | 266 | 15 | 137 | 418 |
| + 4 free_position PARTIAL | **270** | **15** | **137** | **422** |

**Führender Iststand nach Code+Apply:** READY **0** / PARTIAL **270** / BLOCKED **15** / UNKNOWN **0** / NA **137** / **n=422**.

### Verbleibende BLOCKED (15)

Ausschließlich Social × Inventar × `social_media` – Ursache **B** (Leistungsarten/Preise fehlen).  
Keine READY-Vergabe ohne vollständige fachliche Abnahme.
