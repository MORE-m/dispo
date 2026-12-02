# Phase 2 – Social Media Architektur (P2-PO-02)

**Status:** PO-GO WP-P2-03 – S01–S07 entschieden; Implementierung auf `feat/wp-p2-03-social-media` (Draft-PR #287)  
**Datum:** 2026-12-02  
**Verbindlich:** P2-PO-02, SOC-001…006; `docs/entscheidungen/P2-PO-02-S01-S07-social-media.md`

## 1. Entschieden

- Admin-Standardpreise **und** individuell vereinbarte Preise müssen unterstützt werden.
- Medienpreis und Booster getrennt (SOC-004/006).
- Influencer als Unterpositionen (SOC-003).
- Pakete mit mehreren Elementen (SOC-002).
- Rabatt/AE initial aus (SOC-005 / Katalogflags); keine pauschale Freigabe.
- Keine Spotsekundenpreise zweckentfremden.
- Keine bloße Free-Position-Freischaltung, wenn Pakete/Booster/Influencer verloren gehen.

## 2. Ist-Zustand lokal (`dispo_mat_core`)

| Medium | Kind | Methoden | Rabatt/AE |
|---|---|---|---|
| `online_facebook` / `instagram` / `instagram_influencer` / `tiktok` | noch `spot_classic` inherit bis Config-Apply | keine operativen Assignments bis Repair-Apply | 0 / 0 |

Config-Dry-Run WP-P2-03: 4× `would_change`, `applied=0`. Keine realen Social-Standardpreise.

## 3. Zielarchitektur (in Draft-PR #287 umgesetzt)

1. **Positionsmodell:** strukturierte Social-Position mit Elementzeilen und optionalen Influencer-Unterzeilen.
2. **Preisquelle je Zeile:** `admin_list` | `individual` (Snapshot-gebunden).
3. **Admin-Preise:** Social-Preisfamilie (Inventar × Leistungsart × Jahr × Revision).
4. **Booster:** separate Zeile, nicht Produktionskosten.
5. **Engine:** Profil/Kind/Methode `social_media`; Geldberechnung über Commercial-Kern.

## 4. PO-Fragen – abgelöst durch S01–S07

Siehe `docs/entscheidungen/P2-PO-02-S01-S07-social-media.md`.

## 5. Implementierungsleitplanken (WP-P2-03)

- Eigenes Profil/Kind `social_media` (keine pauschale Free-Position-Freischaltung).
- Geldberechnung: Commercial-/Free-Kern wiederverwenden.
- Kein Apply auf `dispo_mat_core` in diesem Auftrag.
- Keine erfundenen Verkaufspreise; Fixtures nur isoliert.
