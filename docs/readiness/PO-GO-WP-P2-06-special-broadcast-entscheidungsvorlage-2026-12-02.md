# WP-P2-06 – Entscheidungsvorlage: Sondersendung 4 × 90 Sekunden (`special_broadcast`)

**Datum:** 2026-12-02 (Entscheidung 04.12.2026)  
**Status:** **PO-ENTSCHIEDEN – Variante C** (Implementierung Feature-Branch; Apply nach Merge/CI)  
**Basis:** lokaler Bestand `dispo_mat_core` (schreibfrei bis Apply) + vorhandene Free-Position-Architektur

## PO-Entscheidung (04.12.2026) – verbindlich

| Feld | Wert |
|---|---|
| Variante | **C** – frei vereinbarter Gesamtpreis + Planungshinweise |
| Kind | `free_position` |
| Method-Mode | `override` |
| Methode / Profil | `free_position` × `free_position` |
| Preis | Individuell vereinbarter Gesamtpreis (`free_price`) |
| Leistungsumfang | Fachlich weiterhin **4 Beiträge à 90 Sekunden**; Gesamtpreis **nicht** ×4 |
| Architektur | Wiederverwendung `dispo:repair-free-position-media` / FreePositionEngine – **keine** neue Engine, **keine** 4-Komponenten-Architektur |

## Ist-Zustand vor Apply (lokal verifiziert 04.12.2026)

| Feld | Wert |
|---|---|
| Key | `special_broadcast` |
| Name | Sondersendung (4x90Sek) |
| Kind | `spot_classic` |
| Method-Mode | `inherit` |
| Medium-Methoden | keine |
| Effektives Profil (Kategorie) | `swf_trailer` × average/calendar |
| Kategorie | `special_advertising_formats` |
| Aktive Inventarregeln | 4 (RH, ROCK, OLDIE, CARAVAN) |
| Aufschlag | `0.0000` (explizit) |
| Default-Länge (Medium/Regel) | 30 s (nicht 90) – **bleibt**; Free-Position setzt Positionslänge `0` und blendet Längen-UI aus |
| Buchungskennzeichen | `SWF (K)` / `UC` |
| Matrix vor Code-Apply | 8× BLOCKED (average+calendar) |

## Soll-Zustand nach Repair/Apply

| Feld | Wert |
|---|---|
| Kind | `free_position` |
| Method-Mode | `override` |
| Medium-Methoden | genau 1: `free_position` @ `free_position` sort 10 |
| Inventarregeln / Kennzeichen / Rabatt-/AE-Flags | unverändert |
| Default-Länge 30 s | unverändert belassen (wie Off-Air/Online-FP); **nicht** preiswirksam, **nicht** als Ausstrahlungslänge dargestellt |
| Leistungsumfang | Produktname `Sondersendung (4x90Sek)` + bestehende dynamische Felder / Planungshinweise / Kampagnenfeld |

## Verworfene Varianten

- **A** Vier separate 90-s-Positionen – nicht gewählt.  
- **B** Neue 4-Komponenten-Architektur – nicht gewählt.  
- **D** Trailer-/360-s-Spotlogik – nicht gewählt.

## Technische Umsetzung

- Target in `FreePositionMediumRepairer` / CLI `dispo:repair-free-position-media`.  
- Katalogdefinition `InitialCatalogDefinitions`: Kind `free_position`.  
- Isolierte Tests: `WpP206SpecialBroadcastFreePositionTest`.  
- **Kein** operativer DB-Write vor Merge + grüner CI + Pre-Apply-Backup.
