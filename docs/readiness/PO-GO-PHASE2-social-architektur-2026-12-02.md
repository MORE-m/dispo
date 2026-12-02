# Phase 2 – Social Media Architektur (P2-PO-02)

**Status:** PO-GO WP-P2-03 – S01–S07 entschieden; Implementierung auf `feat/wp-p2-03-social-media` (Basis origin/main)  
**Datum:** 2026-12-02  
**Verbindlich:** P2-PO-02, SOC-001…006

## 1. Entschieden

- Admin-Standardpreise **und** individuell vereinbarte Preise müssen unterstützt werden.
- Medienpreis und Booster getrennt (SOC-004/006).
- Influencer als Unterpositionen (SOC-003).
- Pakete mit mehreren Elementen (SOC-002).
- Rabatt/AE initial aus (SOC-005 / Katalogflags); keine pauschale Freigabe.
- Keine Spotsekundenpreise zweckentfremden.
- Keine bloße Free-Position-Freischaltung, wenn Pakete/Booster/Influencer verloren gehen.

## 2. Ist-Zustand lokal

| Medium | Kind | Methoden | Rabatt/AE |
|---|---|---|---|
| `online_facebook` / `instagram` / `instagram_influencer` / `tiktok` | `spot_classic` inherit | keine (Kategorie `social_online` ohne Assignments) | 0 / 0 |

Keine Social-Preisfamilie, keine Booster-Zeile, keine Influencer-Unterpositions-Persistenz.

## 3. Empfohlene Zielarchitektur (noch nicht vollständig gebaut)

1. **Positionsmodell:** strukturierte Social-Position mit Elementzeilen (Menge × Einzelpreis) und optionalen Influencer-Unterzeilen.
2. **Preisquelle je Zeile:** `admin_list` | `individual` (nachvollziehbar, Snapshot-gebunden).
3. **Admin-Preise:** eigene Social-Preisfamilie (natürlicher Schlüssel: Inventar × Medium/Plattform × Leistungsart × Preisjahr) – **nur** wenn vorhandene Preisfamilien nachweislich nicht reichen; Transfer-Kompatibilität Pflicht.
4. **Booster:** separate Zeile/Feld, nicht Produktionskosten.
5. **Engine:** Free-Position-Kern für Geldbetrag wiederverwenden; Social-Struktur **darüber**, keine zweite Geldberechnungsengine.

## 4. PO-Fragen – abgelöst durch S01–S07

Siehe `docs/entscheidungen/P2-PO-02-S01-S07-social-media.md`. Offene Strukturfragen aus diesem Dokument sind durch S01–S07 verbindlich beantwortet.

## 5. Implementierungsleitplanken (WP-P2-03)

- Eigenes Profil/Kind `social_media` (keine pauschale Free-Position-Freischaltung).
- Geldberechnung: Commercial-/Free-Kern wiederverwenden.
- Kein Apply auf `dispo_mat_core` in diesem Auftrag.
- Keine erfundenen Verkaufspreise; Fixtures nur isoliert.
